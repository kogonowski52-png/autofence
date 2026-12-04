# AutoFence 3.0 – Build 1004

## Audyt konfiguratora 3D

| Obszar | Stan w Build 1003 | Zmiana w Build 1004 |
| --- | --- | --- |
| Geometria | Widok 3D układał kolejne boki przez stałe obroty. Długości wynikały z sumy przęseł i dodanych otworów. | Otwarty przebieg oraz prostokąt mają jawne współrzędne. W prostokącie otwory są odliczane od długości wskazanego boku. Planer obsługuje kąty dowolnego poprawnego obrysu. |
| Słupki | Renderer wyznaczał słupki podczas iteracji po przęsłach. Pierwszy i ostatni mogły wypaść w jednym punkcie. | PHP wyznacza pozycje, typ i rolę słupków. Zgodne boki współdzielą słupek, a różne systemy otrzymują oddzielne słupki z odsunięciem i informacją w projekcie. |
| Otwory i docinki | Podział przęseł i położenie otworów wynikały z odrębnych etapów. | Model najpierw rezerwuje otwory i słupki specjalne. Wolne pola dzieli na moduły. Krótką docinkę wydłuża kosztem poprzedniego przęsła. Minimum wynosi 50 cm w osi pola. |
| Bramy i furtki | Wszystkie ruchome elementy używały wspólnego przełącznika i kierunku. | Każdy otwór ma własny kierunek, identyfikator i animację. Przesuw wymaga wolnego toru na szerokość otworu i demonstracyjną przeciwwagę 33%. Skrzydła sprawdzają obrys toru w stosunku do pozostałych boków i obiektów. |
| Kamera | Kolejne widoki były przełączane skokowo. | Płynne widoki, dopasowanie całej działki, obrót i zbliżenie dotykiem, wymiary, tryb pełnoekranowy. Większa zmiana obrysu powoduje ponowne dopasowanie. Zmiany wypełnienia zachowują kamerę. |
| Obraz | Modele miały podstawowe materiały i uproszczone otoczenie. | Dodano fakturę powłoki proszkowej, betonu, kostki i trawy, profile, daszki, mocowania, klamki, zawiasy, napęd i osprzęt. Panel gięty ma przetłoczenia w widoku średnim i wysokim na krótszych projektach. |
| Wydajność | Geometria części stałych była grupowana według materiału. | Współdzielone materiały, małe tekstury, instancjonowane profile, ograniczenie liczby detali przy długich przebiegach, cztery tryby jakości i render po zmianie. Biblioteki 3D i PDF ładują się na żądanie. |
| Ceny | Wyliczenie szczegółowe i geometria miały własne ścieżki podziału. | Wspólna lista pól, otworów i słupków zasila kosztorys. Każda pozycja jest liczona w groszach z centralnego cennika. VAT jest zaokrąglany raz od sumy netto. Szybki kalkulator opisano jako szacunek netto według długości. |

## Kontrolny przypadek 10 × 10 m

| Wartość | Bez bramy | Z jedną bramą 4 m |
| --- | ---: | ---: |
| Bok | 10 m | 10 m |
| Obwód | 40 m | 40 m |
| Przęsła | 40 m | 36 m |
| Powierzchnia | 100 m² | 100 m² |
| Narożniki | 4 | 4 |

Bramę umieszczono 3 m od początku pierwszego boku. Do przesuwu potrzeba 5,32 m wolnej linii, a za otworem mieści się 3 m. Planer i konfigurator pokazują ostrzeżenie o kolizji oraz zachowują cenę bramy w kalkulacji. W wydłużonym boku z wolnym torem otwieranie działa.

## Założenia modelu

Wycena używa nominalnych wymiarów w osi pól. Profil, miejsce na przeciwwagę, osprzęt i rozmieszczenie słupków należy zweryfikować dla konkretnego modelu i pomiaru na posesji. Kontrola kolizji wykorzystuje obrysy w rzucie i przybliżony ruch skrzydeł. Teren jest płaski w 3D, a jego wybrane warunki wpływają na koszt przygotowania. Materiały, oświetlenie i typowe obiekty ilustrują projekt. Stawki i VAT są demonstracyjne.
