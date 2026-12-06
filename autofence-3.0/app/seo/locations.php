<?php
declare(strict_types=1);

require_once __DIR__.'/../publication.php';
require_once __DIR__.'/../company.php';

const SEO_TOWN_STATUSES = ['draft'=>'Szkic','review'=>'Do weryfikacji','published'=>'Opublikowana','archived'=>'Archiwalna'];
const SEO_REGIONS = ['podlaskie'=>'Podlaskie','mazowieckie'=>'Mazowieckie','warminsko-mazurskie'=>'Warmińsko-mazurskie'];

const SEO_GEO_SOURCE = 'https://www.geoportal.gov.pl/pl/dane/panstwowy-rejestr-nazw-geograficznych-prng/';

function seoTownDistance(float $lat, float $lon): float
{
    $center = (require __DIR__.'/towns-geo.php')['lomza'];
    $dLat = deg2rad($lat - $center[0]);
    $dLon = deg2rad($lon - $center[1]);
    $arc = sin($dLat/2)**2 + cos(deg2rad($center[0]))*cos(deg2rad($lat))*sin($dLon/2)**2;
    return 6371.0088 * 2 * asin(sqrt(min(1,$arc)));
}

function seoTownDefaults(): array
{
    static $defaults;
    if ($defaults !== null) return $defaults;
    $defaults = [];
    $geo = require __DIR__.'/towns-geo.php';
    foreach (require __DIR__.'/towns-content.php' as $slug=>$raw) {
        [$name,$region,$title,$intro,$site,$transport,$service] = array_pad($raw,7,'');
        $primary = $slug === 'lomza';
        [$lat,$lon,$geoId,$geoDistance] = $geo[$slug] ?? ['','','',null];
        $covered = $primary || ($geoDistance !== null && $geoDistance <= COMPANY_DEFAULTS['service_radius']);
        $defaults[$slug] = compact('slug','name','region','title','intro','site','transport','service') + [
            'status'=>$covered && $intro !== '' ? 'published' : ($intro ? 'draft' : 'review'),'approved'=>$covered,
            'distance'=>$primary ? '0' : '', 'lat'=>(string)$lat, 'lon'=>(string)$lon,
            'source'=>'', 'verified_on'=>'', 'updated_at'=>null,
            'geo_source'=>$geoId !== '' ? SEO_GEO_SOURCE : '', 'geo_id'=>(string)$geoId,
            'geo_verified_on'=>$geoId !== '' ? '2026-12-06' : '', 'geo_distance'=>$geoDistance,
        ];
    }
    return $defaults;
}

function seoTownEligible(array $town): bool
{
    if ($town['status'] !== 'published' || !$town['approved'] || trim($town['name']) === '' || trim($town['title']) === '') return false;
    foreach (['intro','site','transport'] as $field) if (strlen(trim($town[$field])) < 65) return false;
    if ($town['slug'] === 'lomza') return true;
    if (($town['lat'] ?? '') === '' || ($town['lon'] ?? '') === '') return false;
    $road = ($town['distance'] ?? '') !== '' && ($town['source'] ?? '') !== '' && ($town['verified_on'] ?? '') !== '';
    $location = !empty($town['geo_source']) && !empty($town['geo_verified_on'])
        && is_numeric($town['geo_distance'] ?? null) && (float)$town['geo_distance'] <= COMPANY_DEFAULTS['service_radius'];
    return ($road || $location) && (($town['distance'] ?? '') === '' || $road);
}

function seoTowns(?CatalogStore $catalog, bool $all = false): array
{
    $towns = seoTownDefaults();
    if ($catalog) {
        try {
            $entries = $catalog->db->query("SELECT slug,status,payload,approved_by,updated_at FROM af_seo_towns ORDER BY slug");
            foreach ($entries as $entry) {
                $saved = catalogData($entry['payload']);
                $towns[$entry['slug']] = array_replace($towns[$entry['slug']] ?? ['geo_source'=>'','geo_distance'=>null,'geo_verified_on'=>'','geo_id'=>''], $saved, [
                    'slug'=>$entry['slug'], 'status'=>$entry['status'], 'approved'=>$entry['approved_by'] !== null,'updated_at'=>$entry['updated_at'],
                ]);
            }
        } catch (PDOException $error) {
            if ($error->getCode() !== '42S02') throw $error;
        }
    }
    return $all ? $towns : array_filter($towns, 'seoTownEligible');
}

function seoTownPaths(array $towns): array
{
    $paths = ['/obszar-dzialania'=>null];
    foreach ($towns as $slug=>$town) $paths['/miejscowosci/'.$slug] = $town['updated_at'];
    return $paths;
}

function seoTownSave(PDO $db, int $actor, array $post, array $config = []): string
{
    $slug = strtolower(catalogRequireKey($post, 'slug', 90));
    foreach (['name'=>90,'title'=>140,'intro'=>600,'site'=>1300,'transport'=>1300,'source'=>500,'verified_on'=>10,'geo_source'=>500,'geo_verified_on'=>10,'geo_id'=>30,'distance'=>8,'lat'=>12,'lon'=>12] as $key=>$limit) {
        $town[$key] = catalogText($post,$key,$limit);
    }
    $town['region'] = catalogKey($post['region'] ?? '');
    $town['service'] = catalogKey($post['service'] ?? '');
    $town['status'] = catalogKey($post['status'] ?? '');
    $town['approved'] = ($post['approved'] ?? '') === '1';
    $town['slug'] = $slug;
    if ($town['name'] === '' || !isset(SEO_REGIONS[$town['region']],SEO_TOWN_STATUSES[$town['status']])
        || ($town['service'] !== '' && !isset(seoServices()[$town['service']]))) throw new DomainException('Uzupełnij nazwę, region i status. Wybierz usługę z listy.');
    $town['source'] = catalogHttps($town['source']);
    $town['geo_source'] = catalogHttps($town['geo_source']);
    foreach (['distance'=>[0,300],'lat'=>[48,56],'lon'=>[14,25]] as $field=>[$min,$max]) {
        if ($town[$field] === '') continue;
        $value = str_replace(',','.',$town[$field]);
        if (!preg_match('/\A[0-9]{1,3}(?:\.[0-9]{1,6})?\z/D',$value) || (float)$value < $min || (float)$value > $max) {
            throw new DomainException('Sprawdź odległość drogową oraz współrzędne centrum miejscowości.');
        }
        $town[$field] = $value;
    }
    foreach (['verified_on','geo_verified_on'] as $field) {
        if ($town[$field] === '') continue;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d',$town[$field],erpWarsaw());
        if (!$date || $date->format('Y-m-d') !== $town[$field] || $date > new DateTimeImmutable('today',erpWarsaw())) {
            throw new DomainException('Podaj poprawną datę sprawdzenia położenia albo trasy.');
        }
    }
    $town['geo_distance'] = $town['lat'] !== '' && $town['lon'] !== ''
        ? round(seoTownDistance((float)$town['lat'],(float)$town['lon']),1) : null;
    if ($town['distance'] !== '' && $slug !== 'lomza' && ($town['source'] === '' || $town['verified_on'] === '')) {
        throw new DomainException('Odległość drogową zapisz ze źródłem i datą weryfikacji.');
    }
    if ($town['status'] === 'published' && !seoTownEligible($town)) {
        throw new DomainException('Publikacja wymaga zgody właściciela, pełnej treści i zweryfikowanego położenia albo trasy drogowej.');
    }
    if ($town['status'] === 'published' && isset($config['seo_quality_corpus'])) {
        seoQualityAssert($config,'/miejscowosci/'.$slug,seoQualityTown($town));
    }
    $status = $town['status'];
    $approval = $town['approved'] ? $actor : null;
    unset($town['slug'],$town['status'],$town['approved']);
    salesQuery($db, 'INSERT INTO af_seo_towns (slug,status,payload,approved_by) VALUES (?,?,?,?)
        ON DUPLICATE KEY UPDATE status=VALUES(status),payload=VALUES(payload),approved_by=VALUES(approved_by)',
        [$slug,$status,json_encode($town,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),$approval]);
    return $slug;
}

function seoTownPublication(array $entry): array
{
    return array_replace(seoTownDefaults()[$entry['slug']] ?? [], catalogData($entry['payload']), [
        'slug'=>$entry['slug'], 'status'=>'published','approved'=>'1',
    ]);
}

function seoTownPublishBatch(PDO $db, int $actor, array $post, array $config = []): int
{
    $selected = publicationBatch($post['publish'] ?? null);
    return salesAtomic($db, static function() use ($db,$actor,$selected,$config): int {
        if (isset($config['seo_quality_corpus'])) seoSettingsLock($db);
        foreach ($selected as $slug=>$proof) {
            $row = salesOne($db,'SELECT * FROM af_seo_towns WHERE slug=? FOR UPDATE',[$slug]);
            if (!$row || !in_array($row['status'],['draft','review'],true)
                || !hash_equals(publicationSelection('town',(string)$slug,$row),$proof)) {
                throw new DomainException('Miejscowość '.$slug.' zmieniła się. Sprawdź bieżący podgląd.');
            }
            seoTownSave($db,$actor,seoTownPublication($row),$config);
        }
        return count($selected);
    });
}

function seoTownSearch(array $towns, mixed $raw): array
{
    $q = is_string($raw) && preg_match('/\A.{0,80}\z/u',$raw) ? trim($raw) : '';
    $normalize = static fn(string $text): string => strtr(strtolower($text), [
        'ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z',
        'Ą'=>'a','Ć'=>'c','Ę'=>'e','Ł'=>'l','Ń'=>'n','Ó'=>'o','Ś'=>'s','Ź'=>'z','Ż'=>'z',
    ]);
    $matches = array_filter($towns, static fn(array $town): bool => str_contains($normalize($town['name'].' '.SEO_REGIONS[$town['region']]),$normalize($q)));
    $regions = [];
    foreach ($matches as $town) $regions[$town['region']][] = $town;
    return [$q,$regions];
}
