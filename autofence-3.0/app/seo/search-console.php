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
    $queryNames = ['top queries','queries','query','najczęstsze zapytania','zapytania','zapytanie'];
    $pageNames = ['top pages','pages','page','najpopularniejsze strony','strony','strona'];
    $dimension = match (true) {
        in_array($first,$queryNames,true) && in_array(strtolower($names[1]??''),$pageNames,true)=>'query_page',
        in_array($first,$queryNames,true)=>'query',
        in_array($first,$pageNames,true)=>'page',
        default=>throw new DomainException('Wybierz eksport Zapytania lub Strony z raportu Skuteczność.'),
    };
    $offset = $dimension === 'query_page' ? 2 : 1;
    $columns = [['clicks','kliknięcia'],['impressions','wyświetlenia'],['ctr'],['position','pozycja']];
    foreach ($columns as $i=>$options) {
        if (!in_array(strtolower($names[$i+$offset]??''),$options,true)) throw new DomainException('CSV musi zawierać kolumny kliknięć, wyświetleń, CTR i pozycji.');
    }
    $rows = [];
    while (($line=fgetcsv($stream,8192,$separator,'"','')) !== false) {
        if ($line === [null]) continue;
        if (count($line) !== $offset+4 || count($rows) >= 5000) throw new DomainException('Użyj CSV zgodnego z podanym formatem i do 5000 wierszy.');
        [$label] = $line;
        [$clicks,$impressions,$ctr,$position] = array_slice($line,$offset);
        $label = seoEditorialText(['value'=>$label],'value',300);
        if ($label === '') throw new DomainException('Każdy wiersz musi zawierać frazę lub adres.');
        $page = $dimension === 'query_page' ? seoEditorialText(['value'=>$line[1]],'value',300) : ($dimension === 'page' ? $label : '');
        if ($dimension !== 'query') {
            if (!str_starts_with($page,SEO_ORIGIN.'/') || seoPath(substr($page,strlen(SEO_ORIGIN))) === null
                || seoProtected(substr($page,strlen(SEO_ORIGIN)))) throw new DomainException('Import stron obsługuje publiczne adresy kanoniczne AutoFence.');
        }
        $clicks=seoSearchNumber($clicks,true); $impressions=seoSearchNumber($impressions,true);
        $ctr=seoSearchNumber($ctr,false); $position=seoSearchNumber($position,false);
        if ($clicks > $impressions || $ctr > 100) throw new DomainException('Sprawdź wartości kliknięć, wyświetleń i CTR.');
        $rows[] = compact('label','clicks','impressions','ctr','position') + ($dimension === 'query_page' ? compact('page') : []);
    }
    if (!$rows) throw new DomainException('Plik nie zawiera wierszy z pomiarami.');
    return [$dimension,$rows];
}

function seoSearchImport(PDO $db,int $actor,array $file,array $post = []): void
{
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')
        || $file['size']>1200000) throw new DomainException('Prześlij plik CSV do 1,2 MB.');
    $stream = fopen($file['tmp_name'],'rb');
    if ($stream === false) throw new DomainException('Nie udało się odczytać pliku CSV.');
    try { [$dimension,$rows] = seoSearchCsv($stream); }
    finally { fclose($stream); }
    $start = catalogText($post,'period_start',10);
    $end = catalogText($post,'period_end',10);
    if ($start !== '' || $end !== '') {
        foreach ([$start,$end] as $value) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d',$value,erpWarsaw());
            if (!$date || $date->format('Y-m-d') !== $value) throw new DomainException('Podaj obie daty porównywanego okresu.');
        }
        if ($start > $end) throw new DomainException('Data początku musi poprzedzać koniec okresu.');
    }
    salesAtomic($db,static function() use ($db,$actor,$dimension,$rows,$start,$end): void {
        salesQuery($db,'INSERT INTO af_seo_search_imports (dimension_key,rows_json,row_count,created_by) VALUES (?,?,?,?)',
            [$dimension,salesJson($rows),count($rows),$actor]);
        if ($start !== '') {
            salesQuery($db,'INSERT INTO af_catalog_options(option_key,value_json) VALUES(?,?)',
                ['seo:search:period:'.$db->lastInsertId(),salesJson(compact('start','end'))]);
        }
    });
}

function seoSearchSummary(array $rows): array
{
    $clicks = array_sum(array_column($rows,'clicks'));
    $impressions = array_sum(array_column($rows,'impressions'));
    $weighted = array_sum(array_map(static fn(array $item): float => $item['position']*$item['impressions'],$rows));
    return compact('clicks','impressions')+['ctr'=>$impressions ? 100*$clicks/$impressions : 0,
        'position'=>$impressions ? $weighted/$impressions : 0];
}

function seoSearchOverlap(array $rows): array
{
    $queries = [];
    foreach ($rows as $item) {
        if (!empty($item['page']) && $item['impressions'] > 0) $queries[$item['label']][$item['page']] = $item['impressions'];
    }
    return array_filter($queries,static fn(array $paths): bool => count($paths)>1);
}

function seoSearchLeadSources(PDO $db,bool $demo): array
{
    return salesQuery($db,"SELECT entry_path, COUNT(*) AS total FROM af_seo_leads
        WHERE is_demo=? AND entry_path <> '' GROUP BY entry_path ORDER BY total DESC,entry_path LIMIT 100",[(int)$demo])->fetchAll(PDO::FETCH_KEY_PAIR);
}

function seoAdminSearchImport(PDO $db,int $actor,array $file,array $post = []): array
{
    seoSearchImport($db,$actor,$file,$post);
    return ['sekcja'=>'search-console'];
}
