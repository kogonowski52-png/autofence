<?php
declare(strict_types=1);

const SEO_LOCAL_SERVICE_STATES = ['draft'=>'Szkic','review'=>'Do weryfikacji','published'=>'Opublikowana','archived'=>'Archiwalna'];

function seoLocalServiceRecords(array $options): array
{
    $records = array_map(static fn(array $entry): array => $entry+['status'=>'published','updated_at'=>null],
        require __DIR__.'/local-content.php');
    foreach ($options as $key=>$value) {
        if (!str_starts_with($key,'seo:local:')) continue;
        $pair = substr($key,10);
        $records[$pair] = array_replace($records[$pair] ?? [],$value);
    }
    return $records;
}

function seoLocalServiceComplete(array $entry): bool
{
    foreach (['title','description','lead','question','answer'] as $name) {
        if (trim($entry[$name] ?? '') === '') return false;
    }
    if (count($entry['sections'] ?? []) < 3) return false;
    foreach ($entry['sections'] as $heading=>$text) if (trim((string)$heading) === '' || trim($text) === '') return false;
    return true;
}

function seoLocalServicePages(array $records,array $towns): array
{
    $pages = [];
    foreach ($records as $pair=>$entry) {
        [$slug,$service] = array_pad(explode('/',$pair,2),2,'');
        if (!isset($towns[$slug],seoServices()[$service]) || ($entry['status'] ?? '') !== 'published' || !seoLocalServiceComplete($entry)) continue;
        $pages['/miejscowosci/'.$pair] = $entry + ['town'=>$slug,'service'=>$service];
    }
    return $pages;
}

function seoLocalServiceSave(PDO $db,array $config,array $post): string
{
    $town = catalogRequireKey($post,'town',90);
    $service = catalogRequireKey($post,'service',90);
    $status = catalogKey($post['status'] ?? '');
    $store = new CatalogStore($db,false);
    if (!isset(seoTowns($store,true)[$town],seoServices()[$service],SEO_LOCAL_SERVICE_STATES[$status])) {
        throw new DomainException('Wybierz miejscowość, usługę i status z listy.');
    }
    $entry = ['status'=>$status];
    foreach (['title'=>140,'description'=>260,'lead'=>1000,'question'=>190,'answer'=>1400] as $field=>$limit) {
        $entry[$field] = catalogText($post,$field,$limit);
    }
    $entry['sections'] = [];
    for ($i=1;$i<=5;$i++) {
        $head = catalogText($post,'heading_'.$i,110);
        $body = catalogText($post,'body_'.$i,2400);
        if ($head === '' && $body === '') continue;
        if ($head === '' || $body === '' || isset($entry['sections'][$head])) throw new DomainException('Każda sekcja wymaga odrębnego nagłówka i treści.');
        $entry['sections'][$head] = $body;
    }
    $entry['related'] = seoPath($post['related'] ?? '') ?? '';
    if ($entry['related'] !== '' && (seoProtected($entry['related']) || !($config['seo_path_exists'])($entry['related']))) {
        throw new DomainException('Wskaż działający publiczny adres powiązanego materiału.');
    }
    if ($status === 'published' && (!isset(seoTowns($store)[$town]) || !seoLocalServiceComplete($entry))) {
        throw new DomainException('Publikacja wymaga opublikowanej miejscowości, kompletnej treści i indywidualnego FAQ.');
    }
    $pair = $town.'/'.$service;
    if ($status === 'published') {
        $publishTown = seoTowns($store)[$town];
        seoQualityAssert($config,'/miejscowosci/'.$pair,seoQualityLocal($entry,$publishTown,$service));
    }
    $key = 'seo:local:'.$pair;
    $row = salesOne($db,'SELECT value_json FROM af_catalog_options WHERE option_key=? FOR UPDATE',[$key]);
    $old = catalogData($row['value_json'] ?? '');
    $before = $old;
    unset($before['updated_at']);
    if ($entry !== $before) {
        $entry['updated_at'] = gmdate('Y-m-d H:i:s');
        catalogSaveOption($db,$key,$entry,'Zapis usługi lokalnej');
    }
    return $pair;
}
