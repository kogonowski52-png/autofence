<?php
declare(strict_types=1);

$systems = require __DIR__.'/../../config/joniec.php';
$series = [
    'horizon'=>['Gładki front z trzema wymiarami podpór', 'Porównaj podłużne BH20 i BH28 z kwadratowym BH36. Przy bramie rozrysuj szerokość każdego słupka i przelicz światło pola przy obu końcach.'],
    'horizon-eco'=>['Gładkie bloczki RHE do słupków i cokołu', 'Sprawdź, czy podmurówka ma mieć 198 czy 280 mm głębokości. Oznacz na rysunku przejście między różnymi głębokościami i dobierz odpowiadające im daszki.'],
    'mega'=>['Długie moduły ROMA o wysokości 288 mm', 'Rozpisz całe warstwy przed ustaleniem wysokości przęseł. Zaznacz miejsca cięć przy narożnikach i otworach, bo zmieniają przedmiar długich bloczków.'],
    'classic'=>['Elementy archiwalne przy renowacji ogrodzenia', 'Spisz oznaczenia zachowanych bloczków i zdejmij wymiary uszkodzonego odcinka. Przed zamówieniem sprawdź dostępność i porównaj próbkę wykończenia z istniejącym ogrodzeniem.'],
    'nova'=>['Szczotkowane bloczki RN19 o wysokości 144 mm', 'Rozrysuj podmurówkę i słupki z osobną liczbą warstw. Przed ustaleniem górnej krawędzi przęsła dolicz wysokość zakończenia CRN19.'],
    'perfect'=>['Szczotkowane moduły RP20 ze zgodnym daszkiem CRP20', 'Przy dopasowaniu stalowych przęseł odejmij rzeczywistą szerokość podpór od długości całego odcinka. Ustal sposób wyjścia przewodów do wyposażenia furtki przed zamknięciem słupka.'],
    'lite'=>['Gładkie niskie moduły RL19', 'Przelicz liczbę warstw do docelowego poziomu podmurówki. Rozdziel wysokość użytkową przęsła i jego położenie względem daszka CRL19.'],
    'gorc-deluxe'=>['Łupane elementy słupkowe i murkowe', 'Policz osobno zestawy słupkowe GU+GA lub GUD+GAD oraz elementy murkowe GM lub GMD. Przy narożniku sprawdź wysięg daszka względem płaszczyzny skrzydła.'],
    'gorc-peak'=>['Łupane elementy Peak z oddzielną płytą murkową', 'Dobierz GPSM albo GPSD do słupka, a GPMM do murku. Sprawdź ustawienie płyt i odległość od toru otwierającej się bramy.'],
];

$pages = [];
foreach ($series as $key=>[$focus,$example]) {
    $system = $systems['systems'][$key];
    $name = $system['name'];
    $variants = [];
    foreach (array_unique([...$system['posts'], ...$system['base']]) as $sku) {
        [$length,$depth,$height,$cap] = $systems['blocks'][$sku];
        $use = array_filter([
            in_array($sku,$system['posts'],true) ? 'słupek' : null,
            in_array($sku,$system['base'],true) ? 'murek lub podmurówka' : null,
        ]);
        $variants[$sku] = "$length × $depth × $height mm · ".implode(', ', $use)." · daszek $cap";
    }
    $pages['joniec-'.$key] = [
        $name.' JONIEC',
        $focus.'. Porównaj elementy, rozrysuj pola i przygotuj przedmiar.',
        $example,
        'real-palisada-murek-jasny', 'Przykład zestawienia murowanych podpór i stalowych przęseł',
        $variants,
        'Sprawdź docelowe poziomy, warunki gruntowe i obciążenia. Przewody, mocowania wjazdu oraz dylatacje uzgodnij przed rozpoczęciem fundamentowania.',
        'Przedmiar rozdziela bloczki słupkowe, murkowe i zakończenia. Do wyceny dodaj wypełnienie, fundament i warunki rozładunku.',
        'Jak czytać podane wymiary?', 'Podano nominalny obrys w kolejności długość, głębokość i wysokość. Przy elementach składanych wymiary odnoszą się do złożonego modułu.',
        ['joniec'], [], '/konfigurator/joniec?j_system='.$key, '/kalkulatory/ogrodzenia-betonowe',
    ];
}
return $pages;
