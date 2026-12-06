<?php
$categories = [
    'panelowe-2d' => ['Ogrodzenia panelowe 2D', 'Sztywne panele z podwójnym drutem poziomym.'],
    'panelowe-3d' => ['Ogrodzenia panelowe 3D', 'Lekkie panele z przetłoczeniami usztywniającymi.'],
    'palisadowe-poziome' => ['Palisady poziome', 'Szerokie profile i spokojna, pozioma linia.'],
    'palisadowe-pionowe' => ['Palisady pionowe', 'Rytm pionowych profili dopasowany do budynku.'],
    'zaluzjowe' => ['Ogrodzenia żaluzjowe', 'Ukośne lamele ograniczające widok z ulicy.'],
    'betonowe' => ['Ogrodzenia betonowe', 'Pełne przegrody i wyraźna faktura betonu.'],
    'joniec' => ['Ogrodzenia Joniec', 'Modułowe bloczki do słupków, murków i podmurówek.'],
    'frontowe' => ['Ogrodzenia frontowe', 'Spójna kompozycja od strony ulicy.'],
    'bramy-przesuwne' => ['Bramy przesuwne', 'Wygodny wjazd, gdy jest miejsce wzdłuż ogrodzenia.'],
    'bramy-dwuskrzydlowe' => ['Bramy dwuskrzydłowe', 'Dwa skrzydła dopasowane do szerokości wjazdu.'],
    'furtki' => ['Furtki', 'Wejścia piesze dopasowane do bramy i przęseł.'],
    'przesla' => ['Przęsła ogrodzeniowe', 'Wypełnienia pomiędzy słupkami na wymiar.'],
    'napedy' => ['Napędy do bram', 'Dobór napędu do skrzydła i intensywności pracy.'],
    'szlabany' => ['Szlabany', 'Kontrola wjazdu na parkingi i tereny firmowe.'],
    'wideodomofony' => ['Wideodomofony', 'Rozmowa z gościem i zdalne otwieranie furtki.'],
    'monitoring' => ['Monitoring', 'Kamery dobrane do wjazdu i otoczenia posesji.'],
];
$faqs = [
    'Od czego zależy cena ogrodzenia?' => 'Od typu wypełnienia, długości, wysokości i osprzętu. Podmurówka, narożniki, brama, furtka oraz przygotowanie gruntu warto wycenić osobno.',
    'Które ogrodzenie daje więcej prywatności?' => 'Zacznij od żaluzji, gęstej palisady lub pełnego wypełnienia. Porównaj prześwity pod kątem widzenia z ulicy i sprawdź wpływ osłony na obciążenie wiatrem.',
    'Czy można zamówić ogrodzenie z montażem?' => 'Tak. Zakres prac zależy od dostępu do działki, podłoża, spadku terenu i wybranego systemu.',
    'Jak przygotować się do pomiaru?' => 'Zaznacz przebieg ogrodzenia, granice działki, planowany wjazd i docelowy poziom terenu. Przygotuj informacje o podziemnych instalacjach.',
    'Czy automatykę można dodać później?' => 'Zwykle można ją przewidzieć wcześniej. Przygotuj trasy przewodów, miejsce dla napędu i odpowiednie mocowania zgodnie z wymaganiami urządzenia.',
    'Czy transport jest wliczony w cenę?' => 'Koszt dostawy zależy od miejsca i zakresu zamówienia. Można go uwzględnić w indywidualnej wycenie.',
    'Co podać w zapytaniu o wycenę?' => 'Podaj miejscowość, długości odcinków, preferowaną wysokość i typ ogrodzenia. Szkic z wjazdem i zdjęcia terenu ułatwią oszacowanie zakresu.',
    'Czy trzeba przygotować teren przed montażem?' => 'Zapewnij dostęp wzdłuż linii ogrodzenia i wskaż instalacje. Zakres rozbiórki, usunięcia przeszkód i niwelacji uzgodnij przed rozpoczęciem montażu.',
];

$faqs += [
    'Jak działają ceny w konfiguratorze?' => 'Konfigurator przelicza długość i wysokość przęseł, wybrany model, kolor, podmurówkę, elementy wjazdu i robociznę. Kwota jest orientacyjna, a w podglądzie obowiązuje cennik demonstracyjny.',
    'Czy pomiar długości ma obejmować bramę i furtkę?' => 'W konfiguratorze wpisz samą długość odcinków z przęsłami. Szerokości bram i furtki wprowadź osobno. Dzięki temu otwory nie zawyżą ceny przęseł.',
    'Czy konfigurator nadaje się do inwestycji etapowej?' => 'Możesz oszacować pojedynczy etap, a pozostałe odcinki opisać w zapytaniu. Jeśli projekt składa się z różnych typów ogrodzenia, prześlij opis długości i wysokości dla każdego z nich.',
    'Czym różni się wycena orientacyjna od oferty?' => 'Kalkulator porównuje warianty na podstawie podanych wymiarów i stawek. Indywidualna oferta uwzględnia pomiar, docelowy system, transport, fundamentowanie i stan działki.',
];

$products = [
    ['name' => 'Panel ogrodzeniowy Forma 3D', 'series' => 'System panelowy', 'image' => 'product-panel', 'type' => 'panelowe-3d', 'model' => 'standard', 'spec' => ['Siatka z przetłoczeniami', 'Przejrzyste wypełnienie'], 'copy' => 'Modułowy panel na boczne i tylne odcinki posesji.'],
    ['name' => 'Palisada pozioma Linia 80', 'series' => 'System palisadowy', 'image' => 'real-palisada-mur-grafitowy', 'type' => 'palisadowe-poziome', 'model' => 'standard', 'spec' => ['Profile poziome', 'Spójny front z bramą'], 'copy' => 'Szerokie poziome profile do nowoczesnego frontu posesji.'],
    ['name' => 'Beton Kamień Warstwowy', 'series' => 'System betonowy', 'image' => 'product-concrete', 'type' => 'betonowe', 'model' => 'standard', 'spec' => ['Pełne wypełnienie', 'Faktura kamienia'], 'copy' => 'Pełna osłona ogrodu i tarasu o wyrazistej fakturze.'],
];

$articles = [
    'panele-i-slupki' => [
        'title' => 'Ile paneli i słupków zamówić?', 'image' => 'gallery-mesh', 'topic' => 'Planowanie',
        'description' => 'Policz odcinki, pozostaw miejsce na bramę i furtkę oraz uwzględnij wspólne słupki na narożnikach.',
        'sections' => [
            'Zacznij od linii słupków' => 'Na szkicu zaznacz punkty, w których ogrodzenie zmienia kierunek lub typ. Osobno zaznacz bramę i furtkę. Podziel ogrodzenie na proste odcinki i zmierz ich długości po osi słupków. Nie dodawaj światła przejazdu do odcinka z przęsłami.',
            'Zaokrąglaj dla każdego odcinka' => 'Przy rozstawie 2,50 m odcinek 24 m wymaga 10 paneli. Drugi odcinek o długości 11 m wymaga kolejnych 5. Jeden ciąg z łączonym narożnikiem potrzebuje na te dwa odcinki 16 słupków. Gdy odcinki są oddzielone wjazdem i nie współdzielą słupka, policz 17 słupków.',
            'Sprawdź wymiary systemu' => 'Rozstaw osiowy może różnić się od szerokości panelu. Porównaj instrukcję montażu i szerokość obejm. Pozostałości po docinaniu nie zawsze nadają się jako zapas, zwłaszcza przy panelach z przetłoczeniami lub zabezpieczeniu ciętej krawędzi.',
        ],
        'link' => '/kalkulatory/panele-i-slupki', 'action' => 'Policz panele i słupki',
    ],
    'brama-przesuwna-czy-dwuskrzydlowa' => [
        'title' => 'Brama przesuwna czy dwuskrzydłowa?', 'image' => 'gallery-gate', 'topic' => 'Bramy i automatyka',
        'description' => 'Sprawdź, ile miejsca potrzebujesz wzdłuż ogrodzenia i na podjeździe, zanim wybierzesz typ bramy.',
        'sections' => [
            'Zmierz światło przejazdu' => 'Zmierz przestrzeń między słupkami i sprawdź, czy samochód może wygodnie skręcić z ulicy. Jeśli wjazd jest pod kątem lub rozważasz dojazd samochodu dostawczego, przetestuj tor przejazdu na planie.',
            'Przesuwna potrzebuje miejsca obok wjazdu' => 'Skrzydło bramy przesuwnej odjeżdża równolegle do ogrodzenia. Model samonośny potrzebuje dodatkowego miejsca na przeciwwagę. W tej strefie uwzględnij furtkę, rośliny, skrzynki i trasę instalacji napędu.',
            'Dwuskrzydłowa potrzebuje wolnego podjazdu' => 'Sprawdź promień ruchu obu skrzydeł, spadek podjazdu i miejsce do zatrzymania samochodu. Przy automatyce uwzględnij położenie zawiasów, mocowania i wymagane zabezpieczenia. Ostatecznej oceny dokonuje wykonawca po pomiarze.',
        ],
        'link' => '/kalkulatory/brama', 'action' => 'Porównaj koszt bram',
    ],
    'przygotowanie-terenu' => [
        'title' => 'Jak przygotować teren pod ogrodzenie?', 'image' => 'concrete', 'topic' => 'Montaż',
        'description' => 'Zaplanuj linię ogrodzenia, dostęp dla dostawy, docelowy poziom terenu oraz zasilanie bramy.',
        'sections' => [
            'Sprawdź granice i instalacje' => 'Zidentyfikuj punkty graniczne i ustal zakres prac z właścicielem działki. Przed wierceniem lub kopaniem potwierdź przebieg instalacji podziemnych. Przy niepewnej granicy zleć jej ustalenie uprawnionemu geodecie.',
            'Określ docelowy poziom gruntu' => 'Uwzględnij planowane utwardzenie wjazdu oraz spadek wzdłuż przęseł. Na pochyłej działce można rozważyć odcinki schodkowe lub przęsła dopasowane do nachylenia. Wybór wpływa na światło bramy i pracę automatyki.',
            'Zaplanuj dojazd i kolejność prac' => 'Ustal miejsce rozładunku, czas dostawy i dostęp od strony posesji. Przed wykonaniem fundamentów potwierdź trasę zasilania oraz lokalizację fotokomórek i wideodomofonu. Demontaż starego ogrodzenia i przygotowanie podjazdu dopisz do zakresu wyceny.',
        ],
        'link' => '/kalkulatory/montaz', 'action' => 'Oszacuj robociznę',
    ],
] + (require __DIR__.'/seo/guides-1009.php') + (require __DIR__.'/seo/guides-1010.php');

$cards = [
    ['Ogrodzenia<br>panelowe', 'Ogrodzenia panelowe', 'mesh', 'panel', ['panelowe-2d', 'panelowe-3d']],
    ['Ogrodzenia<br>palisadowe', 'Ogrodzenia palisadowe', 'real-palisada-murek-jasny', 'slat', ['palisadowe-poziome', 'palisadowe-pionowe', 'zaluzjowe', 'frontowe', 'przesla']],
    ['Ogrodzenia<br>betonowe / Joniec', 'Ogrodzenia betonowe / Joniec', 'real-mur-kamienny-i-brama', 'wall', ['betonowe', 'joniec']],
    ['Bramy<br>przesuwne', 'Bramy przesuwne', 'real-brama-z-przeciwwaga', 'gate', ['bramy-przesuwne', 'bramy-dwuskrzydlowe', 'furtki', 'szlabany', 'napedy']],
    ['Wideodomofony', 'Wideodomofony', 'real-wideodomofon-w-slupku', 'intercom', ['wideodomofony']],
    ['Monitoring', 'Monitoring', 'camera', 'camera', ['monitoring']],
];
$gallery = [
    ['real-palisada-murek-jasny', 'Palisada pozioma z jasnym murkiem', 'Palisady'],
    ['real-zaluzja-slupki-szare', 'Ogrodzenie żaluzjowe przy podjeździe', 'Żaluzje'],
    ['real-mur-kamienny-i-brama', 'Zabudowa z bloczków z bramą', 'Beton'],
    ['real-brama-z-przeciwwaga', 'Brama przesuwna z przeciwwagą', 'Bramy'],
];
$menus = [
    'Ogrodzenia'=>[
        ['Panele 2D i 3D','/ogrodzenia-panelowe','mesh','panel'],
        ['Palisada','/ogrodzenia-palisadowe','real-palisada-murek-jasny','slat'],
        ['Systemy JONIEC','/ogrodzenia-joniec','real-mur-kamienny-i-brama','wall'],
        ['Żaluzja','/ogrodzenia-zaluzjowe','real-zaluzja-slupki-szare','slat'],
        ['Grzebieniowe','/ogrodzenia-grzebieniowe','real-pionowe-profile-wjazdu','panel'],
        ['Wszystkie usługi','/uslugi','','arrow'],
    ],
    'Bramy i automatyka'=>[
        ['Bramy przesuwne','/bramy-przesuwne','real-brama-z-przeciwwaga','gate'],
        ['Bramy dwuskrzydłowe','/bramy-dwuskrzydlowe','real-brama-jasne-bloczki','gate'],
        ['Napędy do bram','/automatyka-bramowa','real-brama-z-poziomych-profili','bolt'],
        ['Wideodomofony','/wideodomofony','real-wideodomofon-w-slupku','intercom'],
        ['Monitoring','/monitoring','camera','camera'],
        ['Szlabany','/szlabany','','gate'],
    ],
    'Projektowanie'=>[
        ['Konfigurator 3D','/konfigurator','','panel'],
        ['Planer działki','/planer-ogrodzenia','','pin'],
        ['Kalkulatory','/kalkulatory','','calc'],
        ['Poradniki','/poradniki','','help'],
    ],
];

$categoryLinks = [
    '/ogrodzenia-panelowe', '/ogrodzenia-palisadowe', '/ogrodzenia-joniec',
    '/bramy-przesuwne', '/wideodomofony', '/monitoring',
];
