<?php
declare(strict_types=1);

$calculators = [
    'ogrodzenia-panelowe' => [
        'name' => 'Ogrodzenia panelowe', 'title' => 'Kalkulator ogrodzeń panelowych',
        'description' => 'Porównaj koszt paneli 2D i 3D. Policz cenę materiałów, podmurówki i montażu dla wybranej długości i wysokości ogrodzenia.',
        'intro' => 'Wyceń lekkie panele 3D albo sztywniejsze panele 2D z podwójnym drutem poziomym. Szacunek materiałów obejmuje panele i słupki, a montaż możesz dodać osobno.',
        'steps' => ['Zmierz odcinki ogrodzenia bez szerokości otworów na bramę i furtkę.', 'Wybierz panel 2D albo 3D i planowaną wysokość wypełnienia.', 'Dodaj podmurówkę i montaż, jeśli mają wejść do wyceny.'],
        'advice' => 'W narożnikach i przy różnicach poziomu sprawdź rozstaw osobno. Panelami z drugiego prostego odcinka nie zawsze da się wykorzystać odcięty fragment z pierwszego.',
        'types' => ['panelowe-3d', 'panelowe-2d'], 'icon' => 'panel',
        'related' => ['/kalkulatory/panele-i-slupki' => 'Policz panele i słupki', '/#porownanie' => 'Porównaj rodzaje ogrodzeń'],
    ],
    'ogrodzenia-palisadowe' => [
        'name' => 'Ogrodzenia palisadowe', 'title' => 'Kalkulator ogrodzeń palisadowych',
        'description' => 'Oszacuj koszt poziomych, pionowych i żaluzjowych przęseł palisadowych z podmurówką lub bez, z montażem albo jako same materiały.',
        'intro' => 'Dobierz układ profili do domu i pożądanego stopnia prywatności. Kalkulator porównuje palisadę poziomą, pionową i ogrodzenie żaluzjowe przy tych samych wymiarach.',
        'steps' => ['Wybierz układ profili, od lekkiej pionowej palisady po żaluzje.', 'Podaj długość przęseł bez wjazdu oraz wysokość części metalowej.', 'Porównaj koszty, a kolor i elementy wjazdu dobierz w konfiguratorze.'],
        'advice' => 'Gęstość profili ogranicza prześwit, ale zwiększa ciężar i obciążenie wiatrem. Rodzaj mocowań, słupki i fundament dobiera się do konkretnej lokalizacji.',
        'types' => ['palisadowe-poziome', 'palisadowe-pionowe', 'zaluzjowe', 'frontowe'], 'icon' => 'slat',
        'related' => ['/konfigurator?type=palisadowe-poziome' => 'Zaprojektuj palisadę', '/kalkulatory/brama' => 'Policz koszt bramy do palisady'],
    ],
    'ogrodzenia-betonowe' => [
        'name' => 'Ogrodzenia betonowe', 'title' => 'Kalkulator ogrodzeń betonowych',
        'description' => 'Sprawdź orientacyjny koszt ogrodzenia z płyt betonowych lub bloczków modułowych Joniec oraz różnicę po doliczeniu montażu.',
        'intro' => 'Porównaj ciągłe wypełnienie z płyt betonowych i system modułowy Joniec. Wynik pomaga zaplanować budżet przed sprawdzeniem gruntu i możliwości dostawy.',
        'steps' => ['Wybierz płyty betonowe lub bloczki modułowe.', 'Zmierz linię przęseł i określ wysokość nad poziomem terenu.', 'Przy trudnym dojeździe dodaj informację do zapytania o indywidualną wycenę.'],
        'advice' => 'Ciężkie elementy wymagają miejsca na rozładunek. Osobna podmurówka jest opcją rozliczeniową. Jej zasadność i fundament ustala się po wyborze systemu.',
        'types' => ['betonowe', 'joniec'], 'icon' => 'wall',
        'related' => ['/poradniki/przygotowanie-terenu' => 'Jak przygotować teren', '/kalkulatory/montaz' => 'Sprawdź koszt montażu'],
    ],
    'panele-i-slupki' => [
        'name' => 'Panele i słupki', 'title' => 'Kalkulator liczby paneli i słupków',
        'description' => 'Przelicz długość prostych odcinków na liczbę paneli, słupków i zapas materiału według rozstawu montażowego.',
        'intro' => 'Policz elementy dla jednego lub kilku odcinków tej samej długości. Możesz uwzględnić wspólne słupki na połączeniach sąsiednich odcinków.',
        'steps' => ['Wpisz długość jednego prostego odcinka i ich liczbę.', 'Wybierz rozstaw słupków właściwy dla danego systemu.', 'Określ sposób łączenia, a ewentualny zapas dolicz do paneli.'],
        'advice' => 'Wynik zaokrągla liczbę paneli w górę na każdym odcinku. Przy różnych długościach policz odcinki oddzielnie i odejmij słupki współdzielone na połączeniach.',
        'icon' => 'panel',
        'related' => ['/poradniki/panele-i-slupki' => 'Przykład liczenia materiałów', '/kalkulatory/ogrodzenia-panelowe' => 'Oszacuj koszt ogrodzenia panelowego'],
    ],
    'montaz' => [
        'name' => 'Koszt montażu', 'title' => 'Kalkulator kosztów montażu ogrodzenia',
        'description' => 'Oblicz szacunkową robociznę montażu ogrodzenia z uwzględnieniem długości, technologii i trudności terenu.',
        'intro' => 'Policz samą robociznę dla planowanej linii ogrodzenia. Porównaj stawkę dla łatwego dostępu, spadku i trudniejszego podłoża.',
        'steps' => ['Wybierz typ ogrodzenia, żeby określić bazową stawkę montażu.', 'Wpisz łączną długość odcinków do montażu.', 'Określ utrudnienia. Prace ziemne, demontaż i wjazd opisz w zapytaniu.'],
        'advice' => 'Stawka jednostkowa służy do porównania wariantów. Zakres fundamentowania, usunięcie starych słupków i niwelację terenu wycenia się osobno.',
        'icon' => 'tools',
        'related' => ['/poradniki/przygotowanie-terenu' => 'Przygotowanie działki do montażu', '/wycena' => 'Wyceń montaż na działce'],
    ],
    'brama' => [
        'name' => 'Koszt bramy', 'title' => 'Kalkulator kosztów bramy wjazdowej',
        'description' => 'Porównaj orientacyjne ceny bramy przesuwnej i dwuskrzydłowej według szerokości światła wjazdu i opcji montażu.',
        'intro' => 'Sprawdź różnicę kosztów między bramą przesuwną a dwuskrzydłową. Wybierz szerokość światła wjazdu i zobacz, ile zmienia montaż.',
        'steps' => ['Określ sposób otwierania po sprawdzeniu miejsca na posadowienie.', 'Wybierz szerokość przejazdu między słupkami.', 'Dolicz montaż, a napęd sprawdź w kalkulatorze automatyki.'],
        'advice' => 'Brama przesuwna potrzebuje miejsca obok światła wjazdu również na przeciwwagę. Skrzydła otwierane do środka potrzebują wolnego, odpowiednio ukształtowanego podjazdu.',
        'icon' => 'gate',
        'related' => ['/poradniki/brama-przesuwna-czy-dwuskrzydlowa' => 'Porównaj sposoby otwierania', '/kalkulatory/automatyka' => 'Dobierz wariant napędu'],
    ],
    'automatyka' => [
        'name' => 'Koszt automatyki', 'title' => 'Kalkulator kosztów automatyki bramowej',
        'description' => 'Oszacuj cenę napędu do bramy przesuwnej lub dwuskrzydłowej dla posesji lub intensywnego użytkowania.',
        'intro' => 'Porównaj zestaw do przydomowej bramy z wariantem do częstszej pracy. Cena obejmuje napęd, a instalację i regulację możesz doliczyć do wyniku.',
        'steps' => ['Wybierz rodzaj istniejącej lub projektowanej bramy.', 'Określ intensywność pracy i liczbę bram.', 'Przed zamówieniem sprawdź ciężar, długość skrzydeł i trasę zasilania.'],
        'advice' => 'Szerokość to jeden z parametrów doboru. Napęd i zabezpieczenia muszą odpowiadać także masie, sile wiatru, liczbie cykli i sposobowi użytkowania wjazdu.',
        'icon' => 'bolt',
        'related' => ['/kalkulatory/brama' => 'Oszacuj koszt bramy', '/#dla-firm' => 'Sprawdź ofertę dla inwestycji'],
    ],
];

function calculatorFields(string $slug, array $calculator, array $pricing): array
{
    $types = array_map(static fn(array $type) => $type[0], $pricing['types']);
    $length = ['Długość ogrodzenia (m)', 'number', '50', 1, 5000, '0.01'];
    $gates = array_map(static fn(array $gate) => $gate[0], $pricing['gates']);
    $labor = ['Montaż', 'select', '0', [0 => 'Bez montażu', 1 => 'Dolicz montaż']];
    if (isset($calculator['types'])) {
        return [
            'type' => ['Rodzaj i wariant', 'select', $calculator['types'][0], array_intersect_key($types, array_flip($calculator['types']))],
            'length' => $length,
            'height' => ['Wysokość wypełnienia', 'select', '150', array_combine(array_keys($pricing['heights']), array_map('meters', array_keys($pricing['heights'])))],
            'foundation' => ['Podmurówka', 'select', 'none', array_map(static fn(array $foundation) => $foundation[0], $pricing['foundations'])],
            'labor' => $labor,
        ];
    }
    return match ($slug) {
        'panele-i-slupki' => [
            'length' => ['Długość jednego odcinka (m)', 'number', '25', 0.1, 5000, '0.01'],
            'width' => ['Rozstaw słupków', 'select', '250', array_combine($pricing['panel_widths'], array_map('meters', $pricing['panel_widths']))],
            'runs' => ['Liczba równych odcinków', 'number', '1', 1, 40, '1'],
            'joining' => ['Połączenia odcinków', 'select', 'shared', ['shared' => 'Wspólny słupek na łączeniu', 'separate' => 'Każdy odcinek osobno']],
            'reserve' => ['Zapas paneli', 'select', '0', [0 => 'Bez zapasu', 5 => '5%', 10 => '10%']],
        ],
        'montaz' => [
            'type' => ['Rodzaj ogrodzenia', 'select', 'panelowe-3d', $types],
            'length' => $length,
            'ground' => ['Warunki terenowe', 'select', 'level', array_map(static fn(array $ground) => $ground[0], $pricing['ground'])],
        ],
        'brama' => [
            'gate' => ['Typ bramy', 'select', 'sliding', $gates],
            'width' => ['Światło wjazdu', 'gate-width', '400', $pricing['gates']],
            'labor' => $labor,
        ],
        'automatyka' => [
            'gate' => ['Typ bramy', 'select', 'sliding', $gates],
            'motor' => ['Przewidywana eksploatacja', 'select', 'standard', array_map(static fn(array $motor) => $motor[0], $pricing['motors'])],
            'count' => ['Liczba bram', 'number', '1', 1, 12, '1'],
            'labor' => $labor,
        ],
    };
}

function calculateTool(string $slug, array $calculator, array $pricing, array $query): array
{
    $fields = calculatorFields($slug, $calculator, $pricing);
    $input = [];
    foreach ($fields as $key => [, $control, $default, $options]) {
        $value = $query[$key] ?? $default;
        if (!is_string($value) && !is_int($value)) {
            return [[], null, 'Sprawdź podane parametry i spróbuj ponownie.'];
        }
        $input[$key] = (string) $value;
        if ($control === 'select' && !allowedKey($value, $options)) {
            return [$input, null, 'Wybierz wartość z dostępnych opcji.'];
        }
        if ($control === 'number') {
            $cm = decimalCentimeters($value, (int)round($fields[$key][3] * 100), $fields[$key][4] * 100);
            if ($cm === null || ($fields[$key][5] === '1' && $cm % 100 !== 0)) {
                return [$input, null, 'Podana liczba lub długość jest poza dozwolonym zakresem.'];
            }
        }
        if ($control === 'gate-width' && !allowedKey($value, $options[$input['gate']][1])) {
            return [$input, null, 'Wybierz szerokość dostępną dla wybranego typu bramy.'];
        }
    }

    $length = decimalCentimeters($input['length'] ?? '50', 10, 500000);
    $materials = 0;
    $labor = 0;
    $configure = null;
    $vat = null;
    $pending = false;
    $configuration = null;
    if (isset($calculator['types'])) {
        $extra=$input['type']==='joniec'
            ? ['basis'=>'total','j_base_layers'=>['none'=>0,'prefab'=>1,'stone'=>2][$input['foundation']]]
            : [];
        $configuration = fenceConfiguration($input+$extra, $pricing);
        if ($configuration===null) return [$input,null,'Podana długość nie mieści konstrukcji ogrodzenia.'];
        $estimate = estimateFence($configuration, $pricing);
        $materials = $estimate['materials'];
        $labor = $estimate['labor'];
        $vat = $estimate['vat']??null;
        $pending = !empty($estimate['pending']);
        $configure = '/konfigurator?' . http_build_query(fenceFields($configuration));
    } elseif ($slug === 'panele-i-slupki') {
        $perRun = intdiv($length + (int)$input['width'] - 1, (int)$input['width']);
        $runs = (int)$input['runs'];
        $panels = $perRun * $runs;
        $reserve = (int)ceil($panels * (int)$input['reserve'] / 100);
        $posts = $panels + ($input['joining'] === 'shared' ? 1 : $runs);
        return [$input, [
            'value' => ($panels + $reserve) . ' szt.', 'label' => 'Panele do zamówienia',
            'lines' => ['Panele na odcinek' => $perRun . ' szt.', 'Panele bez zapasu' => $panels . ' szt.', 'Zapas paneli' => $reserve . ' szt.', 'Słupki' => $posts . ' szt.'],
            'configure' => null,
        ], null];
    } elseif ($slug === 'montaz') {
        if ($input['type']==='joniec') {
            $configuration=fenceConfiguration($input+['labor'=>'1','basis'=>'total'],$pricing);
            if ($configuration===null) return [$input,null,'Podana długość nie mieści konstrukcji ogrodzenia.'];
            $estimate=estimateFence($configuration,$pricing);
            $labor=$estimate['labor'];
            $pending=!empty($estimate['pending']);
            $configure='/konfigurator?'.http_build_query(fenceFields($configuration));
        } else {
            $rate = estimateRate($pricing,'mounting.'.$input['type'],$pricing['mounting'][$input['type']] * $pricing['ground'][$input['ground']][1]);
            $labor = $rate === null ? null : meterRate($length, $rate);
        }
    } elseif ($slug === 'brama') {
        $gate = $pricing['gates'][$input['gate']];
        $materials = estimateRate($pricing,'gates.'.$input['gate'].'.1.'.$input['width'],$gate[1][$input['width']] * 100);
        $labor = $input['labor'] === '1' ? estimateRate($pricing,'gates.'.$input['gate'].'.2',$gate[2] * 100) : 0;
    } elseif ($slug === 'automatyka') {
        $motor = $pricing['motors'][$input['motor']];
        $key = 'motors.'.$input['motor'];
        $materials = estimateRate($pricing,$key.'.1.'.$input['gate'],$motor[1][$input['gate']] * (int)$input['count'] * 100);
        $labor = $input['labor'] === '1' ? estimateRate($pricing,$key.'.2.'.$input['gate'],$motor[2][$input['gate']] * (int)$input['count'] * 100) : 0;
    }
    $pending = $pending || $materials === null || $labor === null;
    $known = (int)$materials + (int)$labor;
    $format = static fn(?int $amount): string => $amount === null || ($pending && !$amount) ? 'Do wyceny' : money($amount);
    $lines=['Materiały / urządzenia'=>$format($materials),'Robocizna'=>$format($labor)];
    if ($vat!==null && $known) $lines+=['Netto'=>money($known),'VAT'=>money($vat)];
    return [$input, [
        'value'=>$known || !$pending ? money($known + ($vat??0)) : 'Indywidualna wycena',
        'label'=>$pending ? 'Stawki dostępne dla tego wariantu' : ($vat===null?'Koszt orientacyjny':'Orientacyjne brutto'),
        'lines' => $lines,
        'configure' => $configure,
    ], null];
}
