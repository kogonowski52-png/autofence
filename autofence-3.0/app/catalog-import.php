<?php
declare(strict_types=1);

function catalogCsvColumns(): array
{
    return ['record','sku','product_sku','slug','category','brand','name','status','intro','description','material','privacy','usage_text',
        'unit','height_mm','color','price_net','labor_net','approved','spec','gallery','seo_title','seo_description','document_url','sort_order'];
}

function catalogCsvCell(mixed $value): string
{
    $s=(string)$value;
    return preg_match('/\A[=+@\-\t\r]/',$s)?"'".$s:$s;
}

function catalogCsvExport(PDO $db): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="autofence-katalog-1005.csv"');
    $stream=fopen('php://output','wb');
    fwrite($stream,"\xEF\xBB\xBF");
    fputcsv($stream,catalogCsvColumns(),';','"','');
    foreach (['af_catalog_products'=>'product','af_catalog_variants'=>'variant'] as $table=>$kind) {
        $cursor=$db->query("SELECT * FROM $table ORDER BY sku");
        while ($row=$cursor->fetch(PDO::FETCH_ASSOC)) {
            $row['record']=$kind;
            if ($kind==='variant') $row['name']=$row['label'];
            foreach (['price_net','labor_net'] as $field) $row[$field]=$row[$field]===null?'':number_format($row[$field]/100,2,'.','');
            $cells=[];
            foreach (catalogCsvColumns() as $key) $cells[]=catalogCsvCell($row[$key]??'');
            fputcsv($stream,$cells,';','"','');
        }
        $cursor->closeCursor();
    }
    fclose($stream);
}

function catalogCsvRecord(array $row,array $header,int $number): array
{
    if (count($row)!==count($header)) throw new DomainException('Sprawdź liczbę kolumn w wierszu.');
    $raw=array_combine($header,array_map(static function(mixed $value): string {
        $value=(string)$value;
        return preg_match("/\A'[=+@\\-\t\r]/",$value)?substr($value,1):$value;
    },$row));
    $kind=$raw['record']??'';
    if (!in_array($kind,['product','variant'],true)||!catalogKey($raw['sku']??null,65)) throw new DomainException('Podaj typ wiersza i poprawny kod SKU.');
    $out=$raw;
    foreach (['spec','gallery'] as $key) {
        if (($raw[$key]??'')==='') { $out[$key]=[]; continue; }
        $out[$key]=json_decode($raw[$key],true,40);
        if (!is_array($out[$key])) throw new DomainException('Nieprawidłowa zawartość kolumny '.$key.'.');
    }
    $out['label']=$raw['name']??'';
    $out['sort_order']=($raw['sort_order']??'')===''?100:$raw['sort_order'];
    $out['height_mm']=($raw['height_mm']??'')===''?0:$raw['height_mm'];
    return $out;
}

function catalogCsvPreview(CatalogStore $catalog,array $file,array $pricing): array
{
    if (($file['error']??null)!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name']??'')||$file['size']>6000000) {
        throw new DomainException('Wybierz prawidłowy plik CSV do 6 MB.');
    }
    $folder=catalogStorage('catalog-import');
    $id=bin2hex(random_bytes(16));
    $path=$folder.'/'.$id.'.csv';
    if (!move_uploaded_file($file['tmp_name'],$path)) throw new RuntimeException('Nie można zapisać importu.');
    $stream=fopen($path,'rb');
    try {
        $header=fgetcsv($stream,0,';','"','');
        if (!$header||count(array_unique($header))!==count($header)) throw new DomainException('Użyj nagłówków z eksportu CSV.');
        $header[0]=preg_replace('/^\xEF\xBB\xBF/','',$header[0]);
        if (array_diff($header,catalogCsvColumns())||array_diff(['sku','record','name'],$header)) throw new DomainException('Użyj szablonu CSV z panelu. Separatorem jest średnik.');
        $offset=ftell($stream);$count=0;$seen=[];$samples=[];$errors=[];$invalid=[];
        while (($row=fgetcsv($stream,0,';','"',''))!==false) {
            if ($row===[null]) continue;
            if (++$count>4000) throw new DomainException('Jednorazowy plik może zawierać do 4000 pozycji.');
            try {
                $data=catalogCsvRecord($row,$header,$count+1);
                $key=$data['record'].':'.strtoupper($data['sku']);
                if (isset($seen[$key])) throw new DomainException('Powtórzony kod SKU w pliku.');
                $seen[$key]=true;
                if (count($samples)<12) {
                    $exists=$data['record']==='product'?$catalog->product($data['sku'],true):null;
                    if ($data['record']==='product') catalogCheckedSpec($data['spec'],$pricing);
                    $samples[]=['sku'=>$data['sku'],'name'=>$data['name'],'mode'=>$exists?'Aktualizacja':'Wstawienie lub aktualizacja wariantu'];
                }
            } catch (DomainException $e) {
                $invalid[$count]=true;
                if (count($errors)<40) $errors[]='Wiersz '.($count+1).' · '.$e->getMessage();
            }
        }
        if (!$count) throw new DomainException('Plik nie zawiera pozycji.');
        if (!empty($_SESSION['catalog_import']['id'])) {
            $previous=$folder.'/'.$_SESSION['catalog_import']['id'].'.csv';
            if (is_file($previous)) unlink($previous);
        }
        $_SESSION['catalog_import']=['id'=>$id,'header'=>$header,'total'=>$count,'done'=>0,'saved'=>0,'failed'=>0,
            'samples'=>$samples,'cursor'=>$offset,'invalid'=>$invalid,'errors'=>$errors,'created'=>time(),'finished'=>false];
        foreach (glob($folder.'/*.csv')?:[] as $old) if (filemtime($old)<time()-86400) unlink($old);
    } catch (Throwable $e) {
        unlink($path);
        throw $e;
    } finally { fclose($stream); }
    return $_SESSION['catalog_import'];
}

function catalogCsvBatch(CatalogStore $catalog,array $pricing,array $config = []): array
{
    $stage=$_SESSION['catalog_import']??null;
    if (!$stage||$stage['finished']||$stage['created']<time()-86400||!preg_match('/\A[0-9a-f]{32}\z/',$stage['id'])) {
        throw new DomainException('Rozpocznij od podglądu nowego pliku CSV.');
    }
    $path=catalogStorage('catalog-import').'/'.$stage['id'].'.csv';
    $stream=is_file($path)?fopen($path,'rb'):false;
    if (!$stream) throw new DomainException('Plik importu już wygasł. Wczytaj plik ponownie.');
    $db=$catalog->db;
    $db->beginTransaction();
    try {
        fseek($stream,$stage['cursor']);
        $end=min($stage['total'],$stage['done']+25);
        while ($stage['done']<$end&&($row=fgetcsv($stream,0,';','"',''))!==false) {
            if ($row===[null]) continue;
            ++$stage['done'];
            if (isset($stage['invalid'][$stage['done']])) { ++$stage['failed']; continue; }
            $db->exec('SAVEPOINT af_csv_row');
            try {
                $data=catalogCsvRecord($row,$stage['header'],$stage['done']+1);
                if ($data['record']==='product') {
                    if (isset($config['seo_quality_corpus'])) seoSettingsLock($catalog->db);
                    catalogSaveProduct($catalog,$data,$pricing,$config);
                }
                else catalogSaveVariant($catalog,$data,$pricing);
                ++$stage['saved'];
            } catch (DomainException|PDOException $e) {
                $db->exec('ROLLBACK TO SAVEPOINT af_csv_row');
                ++$stage['failed'];
                if (count($stage['errors'])<40) $stage['errors'][]='Wiersz '.($stage['done']+1).' · '.($e instanceof DomainException?$e->getMessage():'Konflikt danych w MySQL.');
            }
            $db->exec('RELEASE SAVEPOINT af_csv_row');
        }
        $stage['cursor']=ftell($stream);
        $stage['finished']=$stage['done']>=$stage['total']||feof($stream);
        catalogAudit($db,'Import partii CSV',(string)$stage['done'].'/'.$stage['total']);
        $db->commit();
        $_SESSION['catalog_import']=$stage;
        if ($stage['finished']) unlink($path);
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    } finally { fclose($stream); }
    return $stage;
}
