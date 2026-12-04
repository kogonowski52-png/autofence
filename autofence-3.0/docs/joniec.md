# AutoFence 3.0 – JONIEC Modular Fence Professional Fix

Konfigurator otwiera domyślnie ROMA Horizon z grafitowymi bloczkami, metalową palisadą poziomą RAL 7016 i jedną warstwą podmurówki z daszkiem. Pełny mur i pola bez wypełnienia to oddzielne opcje. Dziewięć edytowalnych przykładów jest dostępnych w sekcji „Gotowe układy JONIEC”. W planerze można otworzyć przykładową działkę 20 × 30 m z modułowym frontem, panelami po bokach i betonowym tyłem.

## Wymiary wejściowe

| System | Bloczki słupkowe i murkowe w modelu | Daszki w modelu |
| --- | --- | --- |
| ROMA Horizon | BH20 504 × 200 × 200 mm, BH28 504 × 280 × 200 mm, BH36 360 × 360 × 200 mm | CH20, CH28, CH36 |
| ROMA Horizon ECO | RHE20 504 × 198 × 200 mm, RHE28 504 × 280 × 200 mm | CRHE20, CRHE28 |
| ROMA Mega | RM19 756 × 195 × 288 mm, RM28 756 × 280 × 288 mm | CRM19, CRM28 |
| ROMA Classic | BRSM 504 × 200 × 200 mm, BRDM 360 × 360 × 200 mm | CRSM, CRDM |
| ROMA Nova | RN19 756 × 195 × 144 mm | CRN19 |
| ROMA Perfect | RP20 504 × 200 × 200 mm | CRP20 |
| ROMA Lite | RL19 756 × 195 × 144 mm | CRL19 |
| GORC de Luxe | GU+GA oraz GM 380 × 220 × 160 mm, GUD+GAD oraz GMD 380 × 380 × 160 mm | CPGS, CPGM, CPGSD, CPGMD |
| GORC Peak | GPSM oraz GPMM 756 × 195 × 180 mm, GPSD 756 × 280 × 180 mm | CPGPSM, CPGPMM, CPGPSD |

Wymiary, mapę kompatybilnych daszków, odcienie i demonstracyjne stawki zapisano w `config/joniec.php`. Ułożenie bloczka można obrócić o 90°. Wymiary GORC opisują zewnętrzny obrys złożonego modułu. Przy GORC Peak dwie płyty słupkowe obracają się razem z modułem. W modelu 3D faktury gładkie, szczotkowane i łupane przybliżają wykończenie. ROMA Classic jest oznaczony jako archiwalny na podstawie instrukcji budowy ROMA. Odcień referencyjny betonu jest poglądowy. Dostępności Classic ani aktualnej palety kolorów tej serii nie potwierdzono w cenniku 2025–2026. [Katalog systemów](https://joniec.pl/produkty/ogrodzenia-modulowe) · [Katalog Horizon](https://joniec.pl/produkty/ogrodzenia-modulowe/ogrodzenia-modulowe-roma-horizon) · [Daszki Horizon](https://joniec.pl/produkty/daszki-betonowe/daszki-roma-horizon) · [Cennik katalogowy](https://joniec.pl/do-pobrania/cennik-joniec-r-2025-2026/1817) · [Instrukcja ROMA OGR/1/2025](https://joniec.pl/do-pobrania/instrukcje-budowy-ogrodzenia-roma-2025/1802) · [Instrukcja GORC Peak](https://joniec.pl/do-pobrania/2023_instrukcja_joniec_gorc_peak-pdf/16)

## Geometria, mocowanie i kosztorys

Model zapisuje osobno szerokość każdego słupka, światło gotowego pola oraz odległość osi słupków. Podana długość JONIEC domyślnie obejmuje całą konstrukcję. Jeżeli w wybranym miejscu brakuje miejsca na słupki przy otworze, program pozostawia światło wjazdu i zmienia położenie otworu w ramach odcinka. Brak miejsca na całą konstrukcję powoduje odrzucenie wymiarów. Bloczki, daszki i ławy w wariancie paskowym kończą się przed światłem otworów. Na styku technologii stosuje się odrębne podparcie.

Dla bloczków węższych niż 280 mm przy bramie stosowane są niezależne słupki stalowe. Dla szerszych użytkownik może wybrać mocowanie do słupków murowanych lub również niezależne podpory stalowe. Instrukcja ROMA podaje też co najmniej 80 mm od krawędzi bloczka dla mocowania i wymaga uwzględnienia obciążeń. Pokazujemy nominalny obrys skrzydła, ruch i przeciwwagę. Tor bramy uwzględnia głębokość podpór i daszków, a edytor sprawdza jego zajęcie przez inne otwory lub obiekty. Montaż przy rzeczywistych obciążeniach i warunkach gruntowych wymaga indywidualnej weryfikacji. [Instrukcja ROMA, strona 16](https://joniec.pl/do-pobrania/instrukcje-budowy-ogrodzenia-roma-2025/1802) · [Poradnik producenta](https://joniec.pl/poradnik/10-praktycznych-wskazowek-dotyczacych-budowy-ogrodzenia-z-bloczkow-betonowych/109)

Przedmiar nalicza komplet modułów do zakupu. Zużycie betonu w docinanych bloczkach muru i podmurówki jest szacowane proporcjonalnie do użytej długości. Pojemności obliczono przez całkowanie pól przekrojów pustych komór modeli STL producenta. Dla BH20 i BH28 uwzględniono dwie skrajne komory, zgodnie z instrukcją, a dla BH36 pojedynczą komorę. Wartości wynoszą odpowiednio 8,237 l, 13,774 l i 14,420 l. Dla pozostałych SKU kosztorys pokazuje pozycję z ilością do potwierdzenia. Użytkownik może wpisać udokumentowaną pojemność. Ceny są demonstracyjne, a przekrój, głębokość i liczba prętów fundamentu to konfigurowalne dane do przedmiaru. [CAD BH20](https://joniec.pl/do-pobrania/bh20-stl/131) · [CAD BH28](https://joniec.pl/do-pobrania/bh28-stl/132) · [CAD BH36](https://joniec.pl/do-pobrania/bh36-stl/1818)

## Zgodność i sprawdzenie

Konfigurator, planer, kalkulatory betonu i montażu, wydruki oraz formularz korzystają ze wspólnego modelu PHP i cennika. Format JSON pozostaje w wersji 1. Wcześniejszy projekt z typem JONIEC bez szczegółowych ustawień systemu otworzy się z wypełnieniem pełnym. Dane nowej konfiguracji są przekazywane w istniejącym polu JSON zgłoszenia. Zmiana nie wymaga migracji bazy.

Sprawdzenie wykonano na PHP 8.2 i testowej MariaDB oraz w Chromium z WebGL. Obejmuje ono regresje poprzedniego planera i konfiguratora, zmianę systemu, obrót słupków, animacje, materiały i sumy VAT, zapis do bazy testowej, PDF, CSV i mobilny ekran 390 px. Three.js oraz jsPDF są ładowane z lokalnych plików. Nie uruchamiano testu na koncie Hosting WWW Start w home.pl ani na PHP 8.3–8.4. [Dokumentacja wdrożeniowa](../README.md)

Do porównania wizualnego użyto realizacji producenta. Sprawdzono szerokość murowanych słupków, proporcje gładkiej podmurówki Horizon, ciągłość metalowych profili bramy i przęseł oraz łupaną fakturę i wystające daszki GORC. Zdjęcia producenta nie są częścią witryny ani paczki zrzutów. [Realizacje JONIEC](https://joniec.pl/inspiracje/realizacje)
