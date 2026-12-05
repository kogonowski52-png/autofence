<?php
declare(strict_types=1);

function seoSearchNumber(string $value, bool $integer): int|float
{
    $number = str_replace([',',' ',"\xc2\xa0","\xe2\x80\xaf",'%'],['.','','','',''],trim($value));
    if (!preg_match($integer?'/\A[0-9]{1,10}\z/D':'/\A[0-9]{1,9}(?:\.[0-9]{1,6})?\z/D',$number)) {
        throw new DomainException('W eksporcie występuje nieprawidłowa liczba.');
    }
    return $integer ? (int)$number : (float)$number;
}

function seoSearchCsv($stream): array
{
    $header = fgets($stream, 4096);
    if ($header === false) throw new DomainException('Wybierz plik z danymi Google Search Console.');
    $header = preg_replace('/\A\xEF\xBB\xBF/','',rtrim($header,"\r\n"));
    $separator = str_contains($header,';')?';':',';
    $names = array_map('trim',str_getcsv($header,$separator,'"',''));
    $first = strtolower($names[0] ?? '');
    $dimension = match($first) {
        'top queries','queries','najczęstsze zapytania','zapytania'=>'query',
        'top pages','pages','najpopularniejsze strony','strony'=>'page',
        default=>throw new DomainException('Wybierz eksport Zapytania lub Strony z raportu Skuteczność.'),
    };
    $columns = [['clicks','kliknięcia'],['impressions','wyświetlenia'],['ctr'],['position','pozycja']];
    foreach ($columns as $i=>$options) {
        if (!in_array(strtolower($names[$i+1]??''),$options,true)) throw new DomainException('CSV musi zawierać kolumny kliknięć, wyświetleń, CTR i pozycji.');
    }
    $rows = [];
    while (($line=fgetcsv($stream,8192,$separator,'"','')) !== false) {
        if ($line === [null]) continue;
        if (count($line) !== 5 || count($rows) >= 5000) throw new DomainException('Użyj CSV z pięcioma kolumnami i do 5000 wierszy.');
        [$label,$clicks,$impressions,$ctr,$position] = $line;
        $label = seoEditorialText(['value'=>$label],'value',300);
        if ($label === '') throw new DomainException('Każdy wiersz musi zawierać frazę lub adres.');
        if ($dimension === 'page') {
            if (!str_starts_with($label,SEO_ORIGIN.'/') || seoPath(substr($label,strlen(SEO_ORIGIN))) === null
                || seoProtected(substr($label,strlen(SEO_ORIGIN)))) throw new DomainException('Import stron obsługuje publiczne adresy kanoniczne AutoFence.');
        }
        $clicks=seoSearchNumber($clicks,true); $impressions=seoSearchNumber($impressions,true);
        $ctr=seoSearchNumber($ctr,false); $position=seoSearchNumber($position,false);
        if ($clicks > $impressions || $ctr > 100) throw new DomainException('Sprawdź wartości kliknięć, wyświetleń i CTR.');
        $rows[] = compact('label','clicks','impressions','ctr','position');
    }
    if (!$rows) throw new DomainException('Plik nie zawiera wierszy z pomiarami.');
    return [$dimension,$rows];
}

function seoSearchImport(PDO $db,int $actor,array $file): void
{
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')
        || $file['size']>1200000) throw new DomainException('Prześlij plik CSV do 1,2 MB.');
    $stream = fopen($file['tmp_name'],'rb');
    if ($stream === false) throw new DomainException('Nie udało się odczytać pliku CSV.');
    try { [$dimension,$rows] = seoSearchCsv($stream); }
    finally { fclose($stream); }
    salesQuery($db,'INSERT INTO af_seo_search_imports (dimension_key,rows_json,row_count,created_by) VALUES (?,?,?,?)',
        [$dimension,json_encode($rows,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),count($rows),$actor]);
}

function seoAdminSearchImport(PDO $db,int $actor,array $file): array
{
    seoSearchImport($db,$actor,$file);
    return ['sekcja'=>'search-console'];
}
