<?php
declare(strict_types=1);

$services = [
    'monitoring'=>[
        'Monitoring posesji i wjazdu',
        'Zaplanuj kadry kamer, zapis zdarzeń i okablowanie monitoringu posesji przed montażem.',
        'Rozmieść kamery według zadań. Szeroki widok pozwoli sprawdzić, co dzieje się na podjeździe, a osobny kadr przy wejściu pokaże więcej szczegółów.',
        'real-wideodomofon-w-slupku', 'Słupek przy wejściu do posesji',
        ['Kadry w dzień i nocą'=>'Wskaż miejsca obserwacji oraz źródła silnego światła. Test nocny powinien uwzględniać reflektory wjeżdżającego auta.',
         'Zapis lokalny'=>'Określ liczbę kamer, czas przechowywania i sposób odczytu. Zabezpiecz dostęp do rejestratora.',
         'Strefy prywatności'=>'Ustal granice kadru i maskowanie obszarów niepotrzebnych do ochrony posesji.'],
        'Przed brukowaniem przygotuj przepusty między domem, wjazdem i słupkami. Zostaw dostęp do złączy oraz miejsce na urządzenia sieciowe.',
        'Wycena obejmuje kamery, rejestrację, zasilanie, prowadzenie przewodów i test obrazu po zmroku. Podaj długości tras i możliwość wykorzystania istniejących przepustów.',
        'Co podać do projektu monitoringu?', 'Dołącz plan, zdjęcie wejścia od strony posesji oraz listę miejsc, w których zapis ma pomóc w rozpoznaniu zdarzenia.',
        ['monitoring'], [], '/planer-ogrodzenia', '/kalkulatory/automatyka',
    ],
    'wideodomofony'=>[
        'Wideodomofony do furtek i wejść',
        'Dobierz panel zewnętrzny, monitor, sterowanie elektrozaczepem i sposób doprowadzenia przewodów.',
        'Projekt zaczynamy od liczby użytkowników, sposobu odbierania rozmów i położenia urządzenia przy furtce. Sprawdzamy współpracę z zamkiem i napędem bramy.',
        'real-wideodomofon-w-slupku', 'Stacja rozmówna osadzona w płaszczyźnie słupka',
        ['Jedna lub kilka stacji wewnętrznych'=>'Ustal, kto ma odpowiadać na wywołanie i z których pomieszczeń dostęp ma być możliwy.',
         'Montaż natynkowy lub wpuszczany'=>'Zmierz lico i dostępną głębokość słupka, uwzględniając mocowania furtki.',
         'Otwarcie furtki i bramy'=>'Potwierdź zgodność wyjść i wymagania zasilania oraz osobne funkcje dla gości i mieszkańców.'],
        'Zapisz typ i stan istniejącego przewodu. Zanim zamkniesz słupek, sprawdź wysokość przycisku, kadr i miejsce na wymianę urządzenia.',
        'Koszt zależy od liczby lokali, rodzaju panelu, trasy kablowej, zamka i integracji z wjazdem.',
        'Czy da się wykorzystać przewód starego domofonu?', 'Pokaż oznaczenie i przekrój przewodu oraz podaj długość trasy. Możliwość wykorzystania ustalamy według wymagań konkretnego systemu.',
        ['wideodomofony','furtki'], ['wideodomofon-w-slupku'], '/planer-ogrodzenia', '/kalkulatory/automatyka',
    ],
    'szlabany'=>[
        'Szlabany do parkingów i wjazdów firmowych',
        'Dobierz ramię, sterowanie i zabezpieczenia szlabanu z uwzględnieniem ruchu na parkingu.',
        'Najpierw ustalamy szerokość pasa, natężenie ruchu w godzinie szczytu i miejsce oczekiwania pojazdu. Osobno rozpatrujemy przejście dla pieszych.',
        'real-brama-z-przeciwwaga', 'Strefa wjazdu, przykład zagospodarowania przestrzeni',
        ['Przejazd i ramię'=>'Zmierz światło pasa oraz wolną przestrzeń nad i obok urządzenia.',
         'Tryby dostępu'=>'Ustal obsługę stałych użytkowników i gości oraz sposób otwierania awaryjnego.',
         'Wykrywanie pojazdu'=>'Uzgodnij reakcje urządzenia na obecność samochodu i zabezpieczenia strefy ruchu ramienia.'],
        'Zaplanuj podstawę i przepusty przed wykonaniem nawierzchni. Uwzględnij dostęp do serwisu i dojście od strony bezpiecznej.',
        'Wycenę tworzą urządzenie z ramieniem, sterowanie, urządzenia bezpieczeństwa, fundament, trasy przewodów i uruchomienie.',
        'Jak oszacować intensywność pracy?', 'Podaj liczbę przejazdów w godzinie szczytu oraz średnią dobową. Zaznacz, czy ruch jest jedno- czy dwukierunkowy.',
        ['szlabany'], [], '/planer-ogrodzenia', '/kalkulatory/automatyka',
    ],
    'ogrodzenia-panelowe-2d'=>[
        'Ogrodzenia panelowe 2D z podwójnym drutem',
        'Dobierz płaskie panele z podwójnymi drutami poziomymi, wysokość, słupki i mocowania.',
        'W panelu 2D pozioma para drutów usztywnia płaskie wypełnienie. Przy długim odcinku porównaj ciężar całego pola i wymagania systemu względem słupków.',
        'real-przesla-na-fakturowanej-podmurce', 'Przęsła stalowe nad podmurówką',
        ['Dobór drutu'=>'Porównaj specyfikację kompletnych paneli, łącznie z wymiarami oczek i zabezpieczeniem powierzchni.',
         'Podpory'=>'Dobierz słupek i obejmy do panelu. Płaskie pole wymaga uwzględnienia szerokości mocowań.',
         'Granice odcinka'=>'Rozplanuj osobno połączenia przy narożnikach i przy wjeździe.'],
        'Sprawdź odległości między podporami z wybraną obejmą. Przy odcinkach o zmiennej wysokości zaznacz miejsca schodkowania.',
        'Podaj wysokość i długość każdego odcinka. Wycenę zmienią docinki, podmurówka i dodatkowe słupki przy uskokach.',
        'Czy istniejące słupki pasują do panelu 2D?', 'Porównaj ich rozstaw, przekrój i stan z wymaganiami producenta paneli oraz konkretnej obejmy.',
        ['panelowe-2d'], [], '/konfigurator/panelowe?type=panelowe-2d', '/kalkulatory/panele-i-slupki',
    ],
    'ogrodzenia-panelowe-3d'=>[
        'Ogrodzenia panelowe 3D z przetłoczeniami',
        'Zaplanuj przetłoczone panele 3D, obejmy i podmurówkę na równym terenie lub na spadku.',
        'Przetłoczenia usztywniają siatkę. Przy wyznaczaniu linii ogrodzenia uwzględnij ich położenie względem obejm, narożników i elementów wjazdu.',
        'product-panel', 'Poglądowa wizualizacja panelu z przetłoczeniami',
        ['Wysokość panelu'=>'Zestaw wysokość wypełnienia z podmurówką i docelowym poziomem gruntu.',
         'Spadek działki'=>'Rozrysuj uskoki w miejscach słupków i oblicz, gdzie powstaną prześwity przy ziemi.',
         'Strefa docinek'=>'Podziel odcinki osobno, aby uniknąć bardzo krótkiego pola przy furtce albo narożniku.'],
        'Podaj długości boków i różnice poziomów. Po wyznaczeniu osi słupków sprawdź margines na obejmy i zabezpieczenie krawędzi po cięciu.',
        'Koszt określają wysokość i liczba paneli, słupki, obejmy, podmurówka oraz przygotowanie gruntu.',
        'Czy podmurówka jest konieczna?', 'Zależy od terenu i oczekiwanego prześwitu. Na spadku decydują również uskoki i potrzeba dopasowania prefabrykatów.',
        ['panelowe-3d'], [], '/konfigurator/panelowe', '/kalkulatory/panele-i-slupki',
    ],
];

$automation = [
    'came'=>['CAME', 'Automatyka wjazdu z kilkoma sposobami sterowania', 'Zbierz listę pilotów, czytników i urządzeń sterujących. Przy modernizacji zapisz oznaczenie centrali i odbiornika, aby sprawdzić, które elementy można wykorzystać.', 'Czy dotychczasowe piloty będą działały?', 'O zgodności decydują odbiornik i sposób kodowania. Samo logo ani częstotliwość nie potwierdzają zgodności.'],
    'nice'=>['NICE', 'Dobór napędu do różnej geometrii skrzydeł', 'Zaznacz miejsca osi zawiasów i mocowania siłowników. Przy szerokim słupku porównaj geometrię ramienia z zakresem montażowym modelu.', 'Czy da się zwiększyć kąt otwarcia?', 'Pokaż wymiary podpór i dostępną przestrzeń. Kąt trzeba zweryfikować w dokumentacji konkretnego napędu.'],
    'faac'=>['FAAC', 'Dobór napędu z uwzględnieniem częstotliwości pracy', 'Przy wjeździe wspólnym policz skupione cykle otwarcia rano i po południu. Podaj masę skrzydła, długość i rodzaj zasilania.', 'Czy większa moc pozwoli używać bramy częściej?', 'Porównaj udokumentowane warunki dopuszczalnego cyklu pracy oraz wentylację. Sama moc silnika nie określa intensywności użytkowania.'],
    'bft'=>['BFT', 'Modernizacja sterowania istniejącą bramą', 'Przy wymianie przygotuj zdjęcie tabliczki napędu, listę akcesoriów i opis wejść centrali używanych do sterowania. Zmierz wolne miejsce na montaż i serwis.', 'Czy można wymienić samą centralę?', 'Diagnostyka obejmuje silnik, czujniki i zabezpieczenia. Centralę dobiera się według zgodności z konkretnymi elementami i sposobem działania bramy.'],
    'elektrobim'=>['Elektrobim', 'Komplet napędu i akcesoriów do bramy posesyjnej', 'Jeżeli rozważasz gotowy komplet, sprawdź elementy mocujące, zasilanie i możliwość obsługi awaryjnej przy zaniku prądu. Przekaż zdjęcia aktualnego wjazdu.', 'Co sprawdzić przed wyborem zestawu?', 'Porównaj zawartość zestawu z geometrią bramy oraz zaplanowanym sterowaniem i zabezpieczeniami. Osprzęt może wymagać osobnego zamówienia.'],
];
$automationPreparation = [
    'came'=>['Na schemacie wejścia rozdziel nadajniki mieszkańców i sterowanie gościnne. Jeśli instalacja ma kilka odbiorników, ustal, który obsługuje poszczególne polecenia.', 'W wycenie uwzględnij liczbę użytkowników i urządzeń, które mają zostać sparowane. Wymiana niezgodnego odbiornika zmienia zakres modernizacji.'],
    'nice'=>['Przymierz miejsce uchwytów do istniejącej podpory, uwzględniając kierunek otwarcia. Przed zamówieniem sprawdź pozycję mocowań w instrukcji wybranego siłownika.', 'Podaj fotografie obu podpór i wymiary od zawiasów do krawędzi. Dostosowanie uchwytów i doprowadzenie przewodu są odrębnymi pozycjami wyceny.'],
    'faac'=>['Sprawdź, czy skrzydło porusza się powtarzalnie i bez przycięć. Przy wjeździe dla kilku użytkowników uzgodnij sposób sprawdzenia działania w okresie największego ruchu.', 'Rozpiska powinna obejmować natężenie pracy i sposób awaryjnego dostępu. Przy wspólnym wjeździe podaj liczbę pilotów lub innych uprawnień.'],
    'bft'=>['Przed wymianą udokumentuj obecne sterowanie oraz urządzenia zabezpieczające. Ustal, które funkcje muszą wrócić pierwszego dnia po uruchomieniu.', 'W kosztorysie oddziel diagnostykę od wymiany elementów. Przekaż, które wejścia sterujące są zajęte i jak użytkownicy otwierają bramę.'],
    'elektrobim'=>['Przed zamówieniem kompletu porównaj zawartość z listą potrzebnych elementów. Potwierdź dostęp do awaryjnego zwolnienia, zwłaszcza gdy brama jest jedynym wejściem.', 'W wycenie oznacz oddzielnie brakujące zabezpieczenia i uchwyty. Podaj, czy doprowadzono już zasilanie i którędy można poprowadzić przewody sterujące.'],
];
$automationChecks = [
    'came'=>'Po zaprogramowaniu przetestuj osobno każdy uzgodniony sposób otwierania i zachowanie w trybie awaryjnym.',
    'nice'=>'Podczas odbioru porównaj końcowy kąt otwarcia i położenie stref ochronnych z projektem skrzydeł.',
    'faac'=>'Próba odbiorowa powinna odwzorować kolejność przejazdów i sposób korzystania z wjazdu w godzinie szczytu.',
    'bft'=>'Po modernizacji sprawdź osobno funkcje, które miały pozostać, w tym reakcję wjazdu na urządzenia ochronne.',
    'elektrobim'=>'Przy odbiorze kompletnej instalacji zweryfikuj reakcję napędu na elementy ochronne przewidziane dla danego wjazdu.',
];
foreach ($automation as $brand=>[$name,$focus,$preparation,$question,$answer]) {
    $services['automatyka-bramowa-'.$brand] = [
        'Automatyka bramowa '.$name,
        $focus.' '.$name.'. Sprawdź dane potrzebne do montażu i wyceny.',
        $preparation,
        'real-brama-z-poziomych-profili', 'Przykładowy wjazd z bramą stalową',
        [$focus=>$preparation, 'Bezpieczeństwo wjazdu'=>$automationChecks[$brand]],
        $automationPreparation[$brand][0],
        $automationPreparation[$brand][1],
        $question, $answer, ['napedy'], [], '/konfigurator/bramy', '/kalkulatory/automatyka',
    ];
}

return $services;
