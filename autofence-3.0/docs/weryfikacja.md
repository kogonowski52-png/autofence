# AutoFence 3.0 – Build 1004 – Smart Property Planner & 3D Professional

## Środowisko testowe

4 grudnia 2026 r. Weryfikacja odbyła się na testowym serwerze PHP 8.2.36 i osobnej bazie MariaDB. Sprawdzono także dostęp z Apache 2.4 z przykładowymi limitami PHP 128 MB i 30 s. Testy przeglądarkowe uruchomiono w Chromium z WebGL 2 oraz w oddzielnej sesji z wyłączonym WebGL. Telefon sprawdzono w trybie dotykowym przy szerokości 390 px.

## Scenariusze PHP

26 scenariuszy modelu i wyceny. Kod i oczekiwane wartości są w `tests/planner.php`.

| Zakres | Sprawdzone scenariusze |
| --- | --- |
| Geometria | Prostokąt 20 × 30 m, kwadrat 10 × 10 m z bramą 4 m, domknięcie prostokąta w starszym konfiguratorze, furtka przy końcu ostatniego boku, kształt L, wielokąt nieregularny, otwarte 100 m i 500 m. |
| Słupki i otwory | Współdzielone narożniki, styk czterech różnych technologii, wiele bram i furtek, przerwa, szlaban, montaż osprzętu i dwa rodzaje słupków specjalnych. |
| Kolizje | Otwór przy narożniku, zmiana kierunku przesuwu, słupek na torze, pokrywające się tory dwóch bram, budynek na torze, uderzenie furtki w obiekt, przecięcie i nakładanie boków. |
| Wymiary | Docinka po redystrybucji, błędna wysokość, bok poniżej minimum, otwór poza bokiem, nakładanie otworów i wyłączony bok zachowujący obwód. |
| Koszty i dane | Materiały, podmurówki, montaż, przygotowanie terenu, transport, kontrola VAT i sumy w groszach, ponowne wczytanie JSON, odrzucenie nieznanej wersji, warianty z montażem i bez. |

Istniejący `tests/estimates.php` sprawdza też wcześniejsze sygnatury i wyniki, w tym 4 250 zł netto szybkiej wyceny za domyślne 50 m.

## Testy funkcjonalne

| Nr | Sprawdzenie |
| ---: | --- |
| 1 | Strona główna, zdjęcie Bramtex, link do planera, metadane SSR i projekt przykładowy. |
| 2 | Rzut 2D i widok 3D w tym samym obszarze roboczym. |
| 3 | Niezależny ruch bramy i furtki, zmiany kamer, wymiary, jakość, otoczenie i pełny ekran. |
| 4 | Siedem szablonów geometrycznych z wymiarami użytkownika. |
| 5 | Projekt od zera, domknięcie po przyciągnięciu narożnika, przeciąganie punktu, obwód otwarty i zamknięty, cofanie i ponawianie. |
| 6 | Zmiana długości i kąta, model 500 m, usuwanie ogrodzenia na boku i przywracanie. |
| 7 | Cztery różne technologie, zmiana RAL, podmurówki, rozstawu i terenu, kopiowanie na wybrany bok i na wszystkie. |
| 8 | Dodanie bramy, napędu, furtki i lampy, przeniesienie otworu myszką, odrzucenie nakładania. |
| 9 | Dodanie garażu, zmiana wymiaru i obrotu z zachowaniem ceny, pięć wariantów serwerowych. |
| 10 | Lokalny zapis, duplikat, pobranie z biblioteki i przywrócenie po odświeżeniu. |
| 11 | Reset, eksport i import JSON oraz zgodność wartości z API. |
| 12 | Pobranie CSV, PNG 2D i 3D, projektu PDF i kosztorysu PDF. Odczyt sum oraz sprawdzenie obecności obu obrazów w projekcie PDF przez Poppler. |
| 13 | Utworzenie linku w MariaDB, odczyt w nowej sesji, usunięcie nazwy, nagłówki prywatności i odrzucenie nieznanego identyfikatora. |
| 14 | Walidacja HTTP metody, formatu i nakładających się otworów. |
| 15 | Przekazanie kompletnego projektu, weryfikacja ceny, POST formularza i potwierdzenie. Osobny odczyt z MariaDB potwierdził identyczny JSON projektu oraz kwoty netto, VAT i brutto. |
| 16 | Telefon 390 px i dotyk, zwijanie paneli, przełączenie 2D i 3D bez poziomego przewijania. |
| 17 | Przeglądarka bez WebGL, dostępny edytor 2D i PDF z rzutem. |

## Regresja i hosting

- Sprawdzono 18 zachowanych zdjęć realizacji, filtry, dialog zdjęć, karty produktów, stronę główną i szybki kalkulator. W konfiguratorze przetestowano osiem rodzin ogrodzeń, oba modele każdej, animowanie otworów, eksport PDF i JSON, porównanie i formularz. Sprawdzono też kalkulatory i treści towarzyszące.
- Stronę główną sprawdzono przy dziesięciu szerokościach od 360 do 2560 px. Siedem kalkulatorów zwróciło oczekiwane wyniki i odrębne metadane. Formularz odrzuca błędny token, wypełnienie pola antyspamowego i błędny e-mail. Mapa witryny testowej zawiera 34 publiczne trasy z planerem.
- W osobnej kopii Apache sprawdzono dostępność nowych tras i lokalnych bibliotek, ochronę katalogów prywatnych, test połączenia MySQL z formularza instalatora, instalację z pustej bazy, utworzenie konta, ponowną blokadę instalatora i idempotencję migracji z panelu. Nowy schemat rejestruje wersje 1002, 1003 i 1004.
- Podgląd na porcie 3000 używa oddzielnej bazy demonstracyjnej. Produkcyjne wdrożenie wymaga osobnego uruchomienia na koncie właściciela.
- Na docelowym koncie home.pl Hosting WWW Start, w LiteSpeed oraz w osobnych uruchomieniach PHP 8.3 i 8.4 nie wykonywano testów. Instrukcja wdrożenia odsyła do oficjalnych artykułów dotyczących MySQL, phpMyAdmin, PHP i konfiguracji .htaccess.

## Ograniczenia użytkowe

Wersja 1 projektu obsługuje do 40 punktów, 45 obiektów otoczenia i 5 000 m przebiegu. Zapis przeglądarki działa w tym urządzeniu i profilu. Link udostępnia dane techniczne przez 30 dni. Rysowanie i wycena działają również bez WebGL, a render 3D wymaga WebGL 2. Wymiary rysunku i ostrzeżenia mają charakter poglądowy. Dobór technologii, miejsca na osprzęt i rzeczywistych prześwitów wymaga pomiaru i dokumentacji producenta. Ceny i VAT są demonstracyjne.
