<?php
declare(strict_types=1);

function seoServices(): array
{
    static $services;
    return $services ??= (require __DIR__.'/services-content.php') + (require __DIR__.'/services-1009.php') + (require __DIR__.'/services-joniec.php') + (require __DIR__.'/services-1010.php');
}

function seoServicePaths(): array
{
    return array_map(static fn(string $slug): string => '/'.$slug, array_keys(seoServices()));
}

function seoServiceForCategory(string $category): ?string
{
    $specific = [
        'panelowe-2d'=>'ogrodzenia-panelowe-2d','panelowe-3d'=>'ogrodzenia-panelowe-3d',
        'palisadowe-poziome'=>'ogrodzenia-palisadowe-poziome','palisadowe-pionowe'=>'ogrodzenia-palisadowe-pionowe',
        'napedy'=>'napedy-do-bram','szlabany'=>'szlabany','monitoring'=>'monitoring','wideodomofony'=>'wideodomofony',
    ];
    if (isset($specific[$category])) return '/'.$specific[$category];
    $related = null;
    foreach (seoServices() as $slug=>$service) {
        if (str_starts_with($slug,'automatyka-bramowa-') || str_starts_with($slug,'joniec-')) continue;
        if (($service[10][0] ?? null) === $category) return '/'.$slug;
        if ($related === null && in_array($category, $service[10], true)) $related = '/'.$slug;
    }
    return $related;
}

function seoServicePage(string $slug, array $projects, ?CatalogStore $catalog): array
{
    [$title,$description,$lead,$image,$alt,$variants,$installation,$pricing,$question,$answer,$categories,$examples,$studio,$calculator] = seoServices()[$slug];
    $faqs = [$question=>$answer, 'Jak otrzymać wycenę?'=>'Prześlij planowane wymiary, miejscowość i preferowany zakres montażu. Możesz dołączyć szkic lub zdjęcia.'];
    $deviceBrands = ['wideodomofony-vidos'=>'vidos','monitoring-bcs'=>'bcs','monitoring-hikvision'=>'hikvision','monitoring-dahua'=>'dahua'];
    $brand = $deviceBrands[$slug] ?? (str_starts_with($slug,'automatyka-bramowa-') ? substr($slug,strlen('automatyka-bramowa-')) : '');
    $series = str_starts_with($slug,'joniec-') ? substr($slug,strlen('joniec-')) : '';
    $joniec = $series !== '' ? require __DIR__.'/../../config/joniec.php' : null;
    $system = $joniec['systems'][$series] ?? null;
    $specificSources = [
        'came'=>'https://www.came.com/pl/bxv-plus-landing',
        'nice'=>'https://www.niceforyou.com/pl/bram-przesuwnych/nowy-robus',
        'faac'=>'https://www.faac.pl/produkty/automatyzacja-bram/napedy-do-bram-przesuwnych',
        'bft'=>'https://www.bft-automation.com/pl_PL/produkty/napedy-do-bram-przesuwnych-automatyka-bft/',
        'bcs'=>'https://bcs.pl/pl/290-bcs-line-cms',
        'hikvision'=>'https://www.hik-connect.com/',
    ];
    $source = $system['source'] ?? ($brand !== '' ? ($specificSources[$brand] ?? (require __DIR__.'/../../config/catalog.php')['brands'][$brand][1]) : '');
    $ranges = [
        'came'=>['BXV Plus'=>'Producent opisuje BXV Plus w grupie napędów przesuwnych. Porównaj wymagania listwy, wyposażenia ochronnego i sposobu zapamiętywania użytkowników dla oferowanego zestawu.'],
        'nice'=>['Robus'=>'Seria napędów przesuwnych Nice Robus ma własne karty i instrukcje. Zweryfikuj wymaganą przestrzeń, parametry modelu oraz zgodność ze sterowaniem przewidzianym na obiekcie.'],
        'faac'=>['Oddzielne rodziny urządzeń'=>'Producent grupuje napędy według rodzaju bramy, w tym przesuwnych i przemysłowych. Dobierz rodzinę do funkcji i porównaj cykle konkretnego modelu.'],
        'bft'=>['DEIMOS'=>'Katalog BFT obejmuje warianty DEIMOS dla bram przesuwnych. Przy zastanej instalacji potwierdź dokładny model napędu i centrali oraz wymagania zgodnego osprzętu.'],
    ];
    $variants += $ranges[$brand] ?? [];
    $related = match ($slug) {
        'kontrola-wjazdu'=>['szlabany','wideodomofony','monitoring'],
        'ogrodzenia-panelowe'=>['ogrodzenia-panelowe-2d','ogrodzenia-panelowe-3d'],
        'ogrodzenia-palisadowe'=>['ogrodzenia-palisadowe-poziome','ogrodzenia-palisadowe-pionowe','ogrodzenia-grzebieniowe'],
        'wideodomofony'=>['wideodomofony-vidos'],
        'monitoring'=>['monitoring-bcs','monitoring-hikvision','monitoring-dahua'],
        'automatyka-bramowa','ogrodzenia-joniec'=>array_keys(array_filter(
            seoServices(), static fn(string $key): bool => str_starts_with($key,$slug === 'ogrodzenia-joniec'?'joniec-':'automatyka-bramowa-'),ARRAY_FILTER_USE_KEY
        )),
        default=>[],
    };
    if ($slug === 'automatyka-bramowa') array_unshift($related,'napedy-do-bram');
    $products = [];
    foreach ($categories as $category) {
        if (!$catalog) continue;
        foreach ($catalog->listing(catalogFilters(['marka'=>$brand], $category), 2)['rows'] as $product) {
            if ($series === '' || ($product['spec']['params']['j_system'] ?? '') === $series) $products[] = $product;
        }
    }
    $examples = array_intersect_key($projects, array_fill_keys($examples, true));
    return ['view'=>'service','title'=>$title,'description'=>$description,'lead'=>$lead,'image'=>$image.'-640',
        'image_alt'=>$alt,'faqs'=>$faqs,'service_schema'=>true,'crumbs'=>[['Usługi','/uslugi'],[$title,'/'.$slug]],
        'service'=>compact('slug','image','alt','variants','installation','pricing','categories','examples','studio','calculator','products','brand','source','related','joniec','system','series')];
}

function seoToolPages(): array
{
    return [
        'panelowe'=>['Konfigurator ogrodzeń panelowych 3D','Ustaw panele 2D lub 3D, zmień rozstaw słupków, podmurówkę i wysokość. Sprawdź docinki i wyślij konfigurację do wyceny.',
            'Wprowadź długość przęseł między słupkami granicznymi. Zmień rozstaw i porównaj liczbę pól. W widoku 2D sprawdzisz docinane panele i położenie bramy.',
            ['type'=>'panelowe-3d'],'/ogrodzenia-panelowe','/kalkulatory/panele-i-slupki'],
        'palisadowe'=>['Konfigurator ogrodzeń palisadowych 3D','Porównaj palisadę pionową i poziomą. Dopasuj rozstaw profili, prześwit, kolor RAL, bramę i furtkę.',
            'Ustaw profil i odstęp pomiędzy profilami. Porównaj światło wjazdu z przęsłami i dopasuj kolor RAL. Przy wyższym przęśle sprawdź docelowe podpory z wykonawcą.',
            ['type'=>'palisadowe-poziome'],'/ogrodzenia-palisadowe','/kalkulatory/ogrodzenia-palisadowe'],
        'grzebieniowe'=>['Konfigurator ogrodzeń grzebieniowych','Dobierz przekrój i odstęp profili stalowych, belkę dolną i rodzaj słupków. Zobacz rysunek 2D ogrodzenia bez górnej poprzeczki.',
            'Zmień szerokość i głębokość profilu, a następnie prześwit. Zestawienie techniczne pokazuje liczbę profili i skrajne odstępy. Porównaj mocowanie na belce widocznej i ukrytej.',
            ['type'=>'grzebieniowe','model'=>'premium'],'/ogrodzenia-grzebieniowe','/kalkulatory/montaz'],
        'joniec'=>['Konfigurator ogrodzeń JONIEC','Oblicz warstwy, moduły i światło pól z bloczków JONIEC. Sprawdź mur, palisadę lub wypełnienie grzebieniowe.',
            'Wybierz serię bloczka, daszki i wysokość w warstwach. Długość całkowita może uwzględniać otwory. Sprawdź światło pól po odjęciu słupków i wybranej bramy.',
            ['type'=>'joniec','length'=>'19'],'/ogrodzenia-joniec','/kalkulatory/ogrodzenia-betonowe'],
        'bramy'=>['Konfigurator bram wjazdowych 3D','Rozplanuj bramę przesuwną lub dwuskrzydłową z furtką. Sprawdź światło wjazdu, kierunek otwierania i zasięg skrzydła.',
            'Zaznacz światło między podporami. Dla bramy przesuwnej porównaj miejsce po obu stronach otworu. Dla dwuskrzydłowej sprawdź zasięg łuków i spadek podjazdu.',
            ['type'=>'palisadowe-poziome','sliding'=>'400','wicket'=>'1'],'/bramy-przesuwne','/kalkulatory/brama'],
    ];
}
