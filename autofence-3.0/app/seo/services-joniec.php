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

$preparation = [
    'horizon'=>['Wyznacz lico słupków po obu stronach wjazdu. Zestaw ich rzeczywistą szerokość z miejscem potrzebnym na okucia i wolnym światłem między podporami.', 'W rozpisce oznacz, gdzie używasz BH20, BH28 lub BH36. Zmiana podpory zmienia długość sąsiedniego przęsła i dobór zakończenia.'],
    'horizon-eco'=>['Na rzucie zaznacz wspólną oś podmurówki i płaszczyznę frontu. Gdy przechodzisz między dwiema głębokościami RHE, określ, po której stronie powstanie uskok.', 'Rozdziel ilości według głębokości RHE i odpowiednich daszków. Przy wjeździe dodaj informację o poziomie przyszłego bruku.'],
    'mega'=>['Przed rozłożeniem długich modułów zaznacz krótkie powroty muru przy narożnikach. Sprawdź z wykonawcą plan podziału, aby końcówki nie wypadały przypadkowo.', 'Przekaż długości odcinków pełnych i wymiary pól z wypełnieniem. Dopiero wtedy można policzyć warstwy i zaplanować docinki.'],
    'classic'=>['Przy naprawie sprawdź stan i poziom zachowanego fragmentu przed wyborem uzupełnienia. Jeśli stary element jest niedostępny, rozważ wymianę całego widocznego pola.', 'Do zapytania dołącz zdjęcia lica, zakończenia i spoin oraz wymiary zachowanego bloczka. Wycena zależy od zakresu rozbiórki i dostępności zgodnych elementów.'],
    'nova'=>['Najpierw rozrysuj górne krawędzie podmurówki i przęseł. Jeśli projekt obejmuje kilka poziomów, pokaż oddzielnie układ warstw RN19 pod każdym polem.', 'Podaj liczbę zakończeń CRN19 i długość każdego odcinka podmurówki. Rozdziel materiały wykończeniowe od elementów stalowych.'],
    'perfect'=>['Przy podpórce furtki obejrzyj trasę przewodu razem z punktami mocowania zawiasów i zamka. Sprawdź miejsce na późniejszy dostęp do wyposażenia.', 'Do przedmiaru dopisz liczbę podpór RP20 i daszków CRP20 oraz opis osadzenia stacji wejściowej, jeśli występuje w projekcie.'],
    'lite'=>['Ustal liczbę warstw RL19 osobno dla każdego stopnia. Sprawdź, jak zakończenia CRL19 wpłyną na widoczną wysokość stalowych przęseł.', 'Podaj docelową wysokość podmurówki i długości odcinków między słupkami. Zestaw oddzielnie materiał na proste pola i krótkie zakończenia.'],
    'gorc-deluxe'=>['Ustal plan lica dla podpór i muru, przykładając próbki wykończenia obok siebie. Przy styku ze skrzydłem zostaw miejsce wynikające z rzeczywistej geometrii okuć.', 'Nie licz pojedynczych połówek narożnych jako gotowych słupków. Rozpisz zestawy podpór osobno od bloczków GM lub GMD i wybranego przykrycia.'],
    'gorc-peak'=>['Przy murowaniu części przy wjeździe wyznacz granicę ruchu bramy na rzucie. Zestaw tę granicę z obrysem podpory, zakończenia i płyty murkowej.', 'Na szkicu przypisz GPSM lub GPSD do każdej podpory, a GPMM do odcinka murkowego. Wycenę uzupełnij o długość wypełnienia i organizację dostawy.'],
];
$questions = [
    'horizon'=>['Który bloczek porównać dla słupka przy wjeździe?', 'Producent podaje BH20, BH28 i BH36. Zestaw ich różne rzuty z szerokością wjazdu oraz wymaganiami montażowymi bramy.'],
    'horizon-eco'=>['Jak zaplanować styk dwóch głębokości RHE?', 'Zaznacz na szkicu lico podmurówki po obu stronach przejścia. Dobierz zakończenia do rozrysowanych elementów.'],
    'mega'=>['Co zmienia wysokość modułu ROMA Mega?', 'Wyznacza skok pełnej warstwy w przedmiarze. Różnicę między górą modułu a docelowym poziomem uzgodnij przed doborem przęseł.'],
    'classic'=>['Czy można dobrać pojedynczy element Classic?', 'Classic ma status archiwalny. Przy renowacji najpierw sprawdź oznaczenie, obrys i wykończenie zachowanego bloczka, następnie zapytaj o dostępność.'],
    'nova'=>['Jak uwzględnić daszek CRN19?', 'Dodaj go jako oddzielny element zestawienia i uwzględnij jego rzeczywisty wymiar przy ustalaniu górnej krawędzi podmurówki.'],
    'perfect'=>['Gdzie uwzględnić miejsce dla przewodów przy RP20?', 'Rozplanuj ich wyjście na rzucie słupka furtki i porównaj je z mocowaniami. Dostęp montażowy zależy od wybranej stacji wejściowej.'],
    'lite'=>['Jak zestawić RL19 z podmurówką schodkową?', 'Każdy stopień licz od jego poziomu odniesienia do daszka. Potem sprawdź prześwit pod wypełnieniem w najniższym miejscu pola.'],
    'gorc-deluxe'=>['Czy zestawy słupkowe i części murkowe liczyć wspólnie?', 'Rozpisz je osobno, ponieważ inne symbole producent przypisuje do zestawów podpór, a inne do muru i przykrycia.'],
    'gorc-peak'=>['Czy płyta GPMM zastępuje moduł słupka?', 'GPMM jest elementem murkowym. Podpory producent opisuje osobnymi symbolami GPSM i GPSD.'],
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
        $preparation[$key][0],
        $preparation[$key][1],
        $questions[$key][0], $questions[$key][1],
        ['joniec'], [], '/konfigurator/joniec?j_system='.$key, '/kalkulatory/ogrodzenia-betonowe',
    ];
}
return $pages;
