<?php
declare(strict_types=1);

const SEO_QUALITY_STATES = [
    'draft'=>'Szkic','incomplete'=>'Wymaga uzupełnienia','review'=>'Wymaga weryfikacji',
    'similar'=>'Wykryto podobieństwo','ready'=>'Gotowa do zatwierdzenia','approved'=>'Zatwierdzona',
    'published'=>'Opublikowana','archived'=>'Archiwalna',
];

function seoQualityThresholds(array $settings): array
{
    $configured = $settings['quality_thresholds'] ?? [];
    $review = max(45,min(90,(int)($configured['review']??67)));
    return ['review'=>$review,'block'=>max($review+3,min(99,(int)($configured['block']??92)))];
}

function seoQualityNormal(string $value): string
{
    $value = strtolower(strtr($value,[
        'ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z',
        'Ą'=>'a','Ć'=>'c','Ę'=>'e','Ł'=>'l','Ń'=>'n','Ó'=>'o','Ś'=>'s','Ź'=>'z','Ż'=>'z',
    ]));
    return trim(preg_replace('/[^a-z0-9]+/',' ',$value) ?? '');
}

function seoQualityTokens(string $value,array $placeNames=[]): array
{
    $text = seoQualityNormal($value);
    foreach ($placeNames as $name) {
        $word = seoQualityNormal($name);
        if ($word === '') continue;
        $text = preg_replace('/\\b'.preg_quote($word,'/').'\\b/',' ',$text) ?? $text;
        if (!str_contains($word,' ') && strlen($word) >= 5) {
            $stem = rtrim($word,'aoeyi');
            if ($stem !== '') $text = preg_replace('/\\b'.preg_quote($stem,'/').'[a-z]{0,4}\\b/',' ',$text) ?? $text;
        }
    }
    return preg_split('/ +/',trim($text),-1,PREG_SPLIT_NO_EMPTY);
}

function seoQualityVector(array $tokens): array
{
    $grams = [];
    for ($i=0,$length=count($tokens)-2;$i<$length;$i++) {
        $key = $tokens[$i].' '.$tokens[$i+1].' '.$tokens[$i+2];
        $grams[$key] = ($grams[$key] ?? 0)+1;
    }
    return ['grams'=>$grams,'norm'=>sqrt(array_sum(array_map(static fn(int $count): int => $count*$count,$grams))),'length'=>count($tokens)];
}

function seoQualityScore(array $a,array $b): array
{
    $common = array_intersect_key($a['grams'],$b['grams']);
    if (!$common || $a['norm'] === 0.0 || $b['norm'] === 0.0) return ['jaccard'=>0.0,'cosine'=>0.0,'score'=>0];
    $dot = 0;
    foreach ($common as $key=>$count) $dot += $count*$b['grams'][$key];
    $jaccard = count($common)/(count($a['grams'])+count($b['grams'])-count($common));
    $cosine = $dot/($a['norm']*$b['norm']);
    return compact('jaccard','cosine')+['score'=>(int)round(100*($jaccard*.6+$cosine*.4))];
}

function seoQualityDocument(array $entry): array
{
    $place = array_filter([$entry['town_name'] ?? '']);
    if ($entry['type'] === 'miasto + usługa') $place[] = str_replace('-',' ',$entry['service']);
    $text = implode("\n",array_values($entry['sections'] ?? []));
    $lines = preg_split('/(?:\R+|(?<=[.!?])\s+)/u',$text,-1,PREG_SPLIT_NO_EMPTY);
    $fragments = [];
    foreach ([...array_values($entry['sections'] ?? []),...$lines] as $source) {
        $id = implode(' ',seoQualityTokens($source,$place));
        if (strlen($id) >= 65 && count(explode(' ',$id)) >= 9) $fragments[$id] = seoExcerpt($source,190);
    }
    $headingShape = [];
    foreach (array_keys($entry['sections'] ?? []) as $heading) {
        if (is_string($heading)) $headingShape[] = implode(' ',seoQualityTokens($heading,$place));
    }
    return $entry+['text'=>$text,'fragments'=>$fragments,'shape'=>array_filter($headingShape),
        'vector'=>seoQualityVector(seoQualityTokens($text,$place)),
        'normalized'=>array_map('seoQualityNormal',[$entry['title'],$entry['description'],$entry['heading'],$entry['keyword']])];
}

function seoQualityEntry(string $type,string $title,string $description,array $sections,array $links=[],array $extra=[]): array
{
    return $extra + compact('type','title','description','sections','links') + [
        'heading'=>$title,'keyword'=>$title,'secondary'=>'','intent'=>'techniczna',
        'status'=>'published','town'=>'','town_name'=>'','service'=>'','updated_at'=>null,
    ];
}

function seoQualityProduct(array $record): array
{
    $spec = is_array($record['spec']) ? $record['spec'] : catalogData($record['spec']);
    return seoQualityEntry('produkt',$record['seo_title'] ?: $record['name'],$record['seo_description'] ?: seoExcerpt($record['name'].'. '.$record['intro'],165),
        array_filter(['Wprowadzenie'=>$record['intro'],'Zastosowanie'=>$record['description'],'Montaż'=>$spec['installation']??'']),
        ['/katalog/'.$record['category']],['heading'=>$record['name'],'keyword'=>$record['name'],'service'=>ltrim(seoServiceForCategory($record['category']) ?? '','/'),
            'status'=>$record['status'],'intent'=>'zakupowa','updated_at'=>$record['updated_at']??null,'id'=>$record['sku']]);
}

function seoQualityTown(array $town): array
{
    return seoQualityEntry('miejscowość',$town['title'],$town['intro'],array_filter([$town['intro'],$town['site'],$town['transport']]),
        ['/obszar-dzialania','/planer-ogrodzenia','/cennik-ogrodzen','/'.($town['service'] ?: 'montaz-ogrodzen')],['town'=>$town['slug'],'town_name'=>$town['name'],'status'=>$town['status'],
            'keyword'=>($town['slug']==='lomza'?'Pomiar ogrodzenia ':'Ogrodzenia ').$town['name'],'service'=>$town['service'],'intent'=>'lokalna',
            'updated_at'=>$town['updated_at']??null]);
}

function seoQualityArticle(array $article): array
{
    return seoQualityEntry('poradnik',$article['title'],$article['description'],$article['sections'],
        [$article['link'],...array_keys($article['related']??[])],['heading'=>($article['heading']??'') ?: $article['title'],
            'status'=>$article['status']??'published','intent'=>'informacyjna','updated_at'=>$article['updated_at']??null]);
}

function seoQualityLocal(array $entry,array $town,string $service): array
{
    return seoQualityEntry('miasto + usługa',$entry['title'],$entry['description'],array_filter([$entry['lead'],...$entry['sections'],$entry['answer']]),
        ['/'.$service,'/miejscowosci/'.$town['slug'],$entry['related']??''],['town'=>$town['slug'],'town_name'=>$town['name'],'service'=>$service,
            'keyword'=>preg_replace('/ · .*/u','',$entry['title'])??$entry['title'],'status'=>$entry['status'],'intent'=>'lokalno-usługowa','updated_at'=>$entry['updated_at']??null]);
}

function seoQualityCorpus(array $context,?CatalogStore $catalog): array
{
    $out = [];
    $out['/'] = seoQualityEntry('strona główna','Ogrodzenia Łomża – produkcja, sprzedaż i montaż',
        'Ogrodzenia panelowe, palisadowe i betonowe, bramy oraz automatyka. Porównaj koszty, skonfiguruj ogrodzenie i zamów wycenę w Łomży i okolicach.',
        ['Produkujemy i montujemy ogrodzenia oraz bramy. Dobierz technologię, rozplanuj wjazd i przygotuj wycenę dla swojej działki.'],
        ['/uslugi','/obszar-dzialania','/katalog','/konfigurator','/planer-ogrodzenia','/poradniki','/realizacje','/kontakt'],
        ['heading'=>'Ogrodzenia na wymiar w Łomży','keyword'=>'ogrodzenia Łomża','secondary'=>'producent ogrodzeń Łomża, montaż ogrodzeń Łomża, ogrodzenia na wymiar Łomża, bramy i ogrodzenia Łomża, nowoczesne ogrodzenia Łomża','town'=>'lomza','intent'=>'lokalna']);
    foreach (seoServices() as $slug=>$service) {
        $out['/'.$slug] = seoQualityEntry('usługa',$service[0],$service[1],[$service[2],$service[6],$service[7],$service[9],...$service[5]],
            [$service[12],$service[13],...array_map(static fn(string $category): string=>'/katalog/'.$category,$service[10])],['service'=>$slug,'intent'=>'usługowa']);
    }
    $towns = seoTowns($catalog,true);
    foreach ($towns as $slug=>$town) $out['/miejscowosci/'.$slug] = seoQualityTown($town);
    foreach ($context['local'] as $pair=>$entry) {
        [$slug,$service] = explode('/',$pair,2);
        if (isset($towns[$slug])) $out['/miejscowosci/'.$pair] = seoQualityLocal($entry,$towns[$slug],$service);
    }
    foreach ($context['articles'] as $slug=>$article) {
        $article += ['sections'=>[],'link'=>'','description'=>''];
        if (isset($context['public_articles'][$slug])) $article['status'] = 'published';
        $out['/poradniki/'.$slug] = seoQualityArticle($article);
    }
    $projects = $catalog ? catalogMergeProjects($catalog,$context['static_projects'],true) : $context['static_projects'];
    foreach ($projects as $slug=>$project) {
        $out['/realizacje/'.$slug] = seoQualityEntry('realizacja',$project['title'],seoExcerpt($project['description']??'',165),
            array_filter([$project['description']??'']),[!empty($project['town']) && !empty($project['locality_ok']) ? '/miejscowosci/'.$project['town'] : '/realizacje'],
            ['status'=>$project['status']??'published','town'=>!empty($project['locality_ok'])?($project['town']??''):'',
                'service'=>$project['service'],'intent'=>'porównawcza','updated_at'=>$project['updated_at']??null,'id'=>$slug]);
    }
    foreach ($context['calculators'] as $slug=>$item) {
        $out['/kalkulatory/'.$slug] = seoQualityEntry('kalkulator',$item['title'],$item['description'],
            [$item['intro'],...$item['steps']],array_keys($item['related']??[]),['keyword'=>$item['title'],'intent'=>'techniczna']);
    }
    foreach (seoToolPages() as $slug=>$item) {
        $out['/konfigurator/'.$slug] = seoQualityEntry('konfigurator',$item[0],$item[1],[$item[2]],[$item[4],$item[5]]);
    }
    if ($catalog) {
        foreach ($catalog->categories() as $slug=>$item) {
            $out['/katalog/'.$slug] = seoQualityEntry('kategoria',$item['label'].' · katalog ogrodzeń i wyposażenia',$item['description'],
                [$item['description'],$item['answer']],['/katalog'],['heading'=>$item['label'],'intent'=>'zakupowa','id'=>$slug]);
        }
        foreach ($catalog->db->query('SELECT * FROM af_catalog_products ORDER BY category,slug') as $product) {
            $out[catalogUrl($product)] = seoQualityProduct($product);
        }
    }
    $hubs = [
        '/uslugi'=>['Usługi ogrodzeniowe i bramowe',seoServicePaths()],
        '/obszar-dzialania'=>['Obszar działania i dojazd na pomiar',array_keys(seoTownPaths($context['towns']))],
        '/poradniki'=>['Poradniki o ogrodzeniach i bramach',array_map(static fn($slug)=>'/poradniki/'.$slug,array_keys($context['public_articles']))],
        '/kalkulatory'=>['Kalkulatory kosztów i materiałów',array_map(static fn($slug)=>'/kalkulatory/'.$slug,array_keys($context['calculators']))],
        '/realizacje'=>['Realizacje ogrodzeń i bram',array_map(static fn($slug)=>'/realizacje/'.$slug,array_keys($projects))],
        '/cennik-ogrodzen'=>['Cennik ogrodzeń, bram i montażu',seoServicePaths()],
        '/kontakt'=>['Kontakt i zamówienie pomiaru',['/obszar-dzialania','/montaz-ogrodzen','/automatyka-bramowa']],
        '/konfigurator'=>['Konfigurator ogrodzeń 3D',array_map(static fn($slug)=>'/konfigurator/'.$slug,array_keys(seoToolPages()))],
        '/planer-ogrodzenia'=>['Planer ogrodzenia działki',['/konfigurator','/kalkulatory']],
        '/katalog'=>['Katalog ogrodzeń, bram i wyposażenia',array_map(static fn($slug)=>'/katalog/'.$slug,array_keys($catalog?->categories() ?? []))],
    ];
    foreach ($hubs as $path=>[$title,$links]) $out[$path] = seoQualityEntry('informacyjna',$title,'',[],$links);
    foreach ($out as $path=>&$entry) {
        $rule = $context['pages'][$path] ?? [];
        foreach (['title','description','heading','keyword','secondary','intent'] as $key) {
            if (!empty($rule[$key])) $entry[$key] = $rule[$key];
        }
        if (!empty($rule['body'])) $entry['sections']['Treść redakcyjna'] = $rule['body'];
        if (!empty($rule['related'])) $entry['links'][] = $rule['related'];
    }
    unset($entry);
    return $out;
}

function seoQualityIssues(array $a,array $b,array $thresholds): array
{
    $flags = [];
    foreach (['Powielony title','Powielony meta description','Powielony H1','Potencjalna kanibalizacja frazy'] as $index=>$message) {
        if ($a['normalized'][$index] !== '' && $a['normalized'][$index] === $b['normalized'][$index]) $flags[] = $message;
    }
    if (!in_array('Potencjalna kanibalizacja frazy',$flags,true)
        && $a['intent'] === $b['intent'] && $a['town'] === $b['town']
        && $a['service'] === $b['service']) {
        $left = array_unique(seoQualityTokens($a['keyword']));
        $right = array_unique(seoQualityTokens($b['keyword']));
        $common = count(array_intersect($left,$right));
        if ($common >= 3 && $common/count(array_unique([...$left,...$right])) >= .8) {
            $flags[] = 'Potencjalna kanibalizacja frazy';
        }
    }
    if (count($a['shape']) >= 3 && $a['shape'] === $b['shape']) $flags[] = 'Powielony układ nagłówków';
    $metrics = seoQualityScore($a['vector'],$b['vector']);
    $matches = array_intersect_key($a['fragments'],$b['fragments']);
    if ($matches) $flags[] = 'Powtarzalne zdania lub akapity';
    if ($metrics['score'] >= $thresholds['review'] && min($a['vector']['length'],$b['vector']['length']) >= 30) {
        $flags[] = 'Podejrzane podobieństwo po normalizacji';
    }
    $block = (bool)array_intersect($flags,['Powielony title','Powielony meta description','Powielony H1'])
        || ($metrics['score'] >= $thresholds['block'] && min($a['vector']['length'],$b['vector']['length']) >= 30);
    $fragment = $matches ? reset($matches) : '';
    $otherFragment = $matches ? $b['fragments'][array_key_first($matches)] : '';
    if ($fragment === '' && $metrics['score'] >= $thresholds['review']) {
        $fragment = seoExcerpt(implode(' · ',array_keys(array_slice(array_intersect_key($a['vector']['grams'],$b['vector']['grams']),0,12))),190);
        $otherFragment = seoExcerpt($b['text'],190);
    }
    return $metrics+compact('flags','block','fragment','otherFragment');
}

function seoQualityAssert(array $config,string $path,array $entry,bool $respectHold = true): void
{
    if (!isset($config['seo_quality_corpus'])) return;
    if ($respectHold && seoQualityHold($config['seo_quality_review'][$path] ?? [])) {
        throw new DomainException('Adres wstrzymano w audycie jakości. Zatwierdź przegląd treści przed publikacją.');
    }
    if ($entry['type'] !== 'informacyjna' && (empty($entry['sections']) || trim($entry['description']) === '')) throw new DomainException('Uzupełnij treść i opis strony przed publikacją.');
    $candidate = seoQualityDocument($entry);
    $thresholds = seoQualityThresholds($config['seo_settings']);
    foreach (($config['seo_quality_corpus'])() as $other=>$record) {
        if ($other === $path || !in_array($record['status'],['published','scheduled'],true)) continue;
        $result = seoQualityIssues($candidate,seoQualityDocument($record),$thresholds);
        if ($result['block']) throw new DomainException('Kontrola treści wskazuje konflikt z '.$other.' · '.implode(', ',$result['flags']).'.');
    }
}

function seoQualityReviewStates(array $options): array
{
    $routes = [];
    foreach ($options as $key=>$value) {
        if (!str_starts_with($key,'seo:quality:')) continue;
        $path = $value['path'] ?? substr($key,12);
        if (seoPath($path) !== null && isset(SEO_QUALITY_STATES[$value['status']??''])) $routes[$path] = $value;
    }
    return $routes;
}

function seoQualityHold(array $review): bool
{
    return isset($review['status']) && !in_array($review['status'],['approved','published'],true);
}

function seoQualityReport(array $corpus,array $review,array $index,array $thresholds,array $known): array
{
    $docs = array_map('seoQualityDocument',$corpus);
    $inbound = $broken = [];
    foreach ($docs as $path=>$doc) {
        if ($doc['status'] !== 'published') continue;
        foreach ($doc['links'] as $raw) {
            $target = parse_url($raw,PHP_URL_PATH);
            if ($target === null || $target === false || $target === $path) continue;
            if (isset($docs[$target]) && $docs[$target]['status'] === 'published') $inbound[$target][] = $path;
            elseif (!in_array($target,$known,true) && !seoProtected($target) && !str_starts_with($target,'/assets/')) $broken[$path][] = $target;
        }
    }
    $results = [];
    foreach (array_keys($docs) as $path) {
        $results[$path] = ['closest'=>'','score'=>0,'pairs'=>[],'incoming'=>count(array_unique($inbound[$path]??[])),
            'broken'=>array_values(array_unique($broken[$path]??[])),'sitemap'=>isset($index[$path])];
    }
    $paths = array_keys($docs);
    foreach ($paths as $i=>$a) {
        if (in_array($docs[$a]['status'],['archived','demo'],true)) continue;
        for ($j=$i+1,$count=count($paths);$j<$count;$j++) {
            $b = $paths[$j];
            if (in_array($docs[$b]['status'],['archived','demo'],true)) continue;
            $match = seoQualityIssues($docs[$a],$docs[$b],$thresholds);
            $reverse = array_replace($match,['fragment'=>$match['otherFragment'],'otherFragment'=>$match['fragment']]);
            foreach ([[$a,$b,$match],[$b,$a,$reverse]] as [$path,$peer,$comparison]) {
                if ($match['score'] > $results[$path]['score']) {
                    $results[$path]['closest'] = $peer;
                    $results[$path]['score'] = $match['score'];
                }
                if ($comparison['flags']) $results[$path]['pairs'][$peer] = $comparison;
            }
        }
    }
    foreach ($results as $path=>&$item) {
        uasort($item['pairs'],static fn(array $a,array $b): int => [$b['block'],$b['score']] <=> [$a['block'],$a['score']]);
        $doc = $docs[$path];
        $base = match ($doc['status']) {
            'draft','demo'=>'draft','review','scheduled'=>'review','archived'=>'archived',
            default=>!$doc['sections'] && $doc['type'] !== 'informacyjna' ? 'incomplete'
                : ($item['pairs'] ? 'similar' : ($item['sitemap']?'published':'ready')),
        };
        $item['state'] = $review[$path]['status'] ?? $base;
        $item['note'] = $review[$path]['note'] ?? '';
        $item['orphan'] = $path !== '/' && !$item['incoming'] && $doc['status'] === 'published';
    }
    unset($item);
    return $results;
}

function seoQualityEditLink(string $path,array $entry): string
{
    return match ($entry['type']) {
        'produkt'=>salesUrl('produkty',['edytuj'=>$entry['id']]).'#edytor',
        'kategoria'=>salesUrl('kategorie',['edytuj'=>$entry['id']]).'#edytor-kategorii',
        'realizacja'=>salesUrl('realizacje',['edytuj'=>$entry['id']]),
        'poradnik'=>salesUrl('seo-centrum',['sekcja'=>'redakcja','tekst'=>basename($path)]).'#edytor-poradnika',
        'miejscowość'=>salesUrl('seo-centrum',['sekcja'=>'miejscowosci','miasto'=>$entry['town']]).'#edycja-miasta',
        'miasto + usługa'=>salesUrl('seo-centrum',['sekcja'=>'uslugi-lokalne','para'=>$entry['town'].'/'.$entry['service']]).'#edycja-uslugi-lokalnej',
        default=>salesUrl('seo-centrum',['sekcja'=>'strony','adres'=>$path]),
    };
}

function seoQualityScreen(array $groups,array $corpus,array $review,array $thresholds): array
{
    $accepted = [];
    foreach ($groups as $group=>&$paths) {
        foreach ($paths as $path=>$date) {
            if (seoQualityHold($review[$path] ?? [])) { unset($paths[$path]); continue; }
            if (!isset($corpus[$path])) continue;
            $doc = seoQualityDocument($corpus[$path]);
            foreach ($accepted as $previous) {
                if (seoQualityIssues($doc,$previous,$thresholds)['block']) {
                    unset($paths[$path]);
                    continue 2;
                }
            }
            $accepted[$path] = $doc;
        }
    }
    unset($paths);
    return array_filter($groups);
}

function seoQualityReviewSave(PDO $db,array $config,array $post,int $actor): void
{
    $path = seoPath($post['path'] ?? null);
    $status = salesChoice($post,'status',SEO_QUALITY_STATES);
    $note = catalogText($post,'note',1000);
    $corpus = ($config['seo_quality_corpus'])();
    if ($path === null || !isset($corpus[$path])) throw new DomainException('Wybierz adres z audytu treści.');
    if (in_array($status,['approved','published'],true) && $corpus[$path]['type'] !== 'informacyjna') {
        seoQualityAssert($config,$path,$corpus[$path],false);
    }
    catalogSaveOption($db,'seo:quality:'.hash('sha256',$path),compact('path','status','note')+['by'=>$actor,'at'=>gmdate('Y-m-d H:i:s')],'Przegląd jakości SEO');
}
