# AutoFence 3.0 – Build 1002 – Premium Visual Expansion

## Zmiany

- Zachowano logo, font Manrope, pomarańczowe akcenty i istniejące elementy Build 1001. Hero ma 510 px wysokości na komputerze. Powiększono zdjęcia, odstępy, nagłówki i karty. Dodano animacje przewijania z obsługą ograniczenia ruchu.
- Strona główna obejmuje polecane produkty, porównanie systemów, galerię, konfigurator, kalkulatory, proces realizacji, ofertę dla inwestycji, trzy poradniki, 12 pytań FAQ i linkowanie w stopce. Zdjęcia produktowe i inwestycyjne to oznaczone wizualizacje.
- Konfigurator ma widok SVG aktualizowany przez API PHP. Uwzględnia model przęsła, długość, wysokość, kolor RAL, podmurówkę, obie bramy, furtkę, automatykę i montaż. Model sceny jest niezależny od renderowania SVG.
- Siedem kalkulatorów ma własne adresy, tytuły, opisy i instrukcje. Wszystkie stawki są w jednym pliku `config/pricing.php`.
- Formularz przekazuje wybrany model ogrodzenia, przelicza kwotę po stronie serwera i zapisuje zgłoszenie w transakcji MySQL/MariaDB. Zapis chronią walidacja, sesja z tokenem CSRF, niewidoczne pole antyspamowe i limit częstotliwości. Udany zapis zwraca referencję zgłoszenia.

## Wyniki kontroli

| Sprawdzenie | Wynik |
| --- | --- |
| Menu desktopowe i mobilne, sześć kategorii, galeria z filtrem i pełnym podglądem, szybki kalkulator i FAQ | Przeszło w Chromium |
| Układ od 360 do 2560 px | 10 szerokości bez poziomego przewijania strony głównej |
| Konfigurator | Zmiana rodzaju, modelu, długości, wysokości, RAL, podmurówki, dwóch bram, furtki i napędu zmienia SVG. Montaż zmienia kwotę robocizny. |
| Wszystkie kalkulatory | Przeliczono wyniki siedmiu formularzy i potwierdzono indywidualne metadane. |
| Formularz ze skonfigurowanym ogrodzeniem | Zapis MariaDB zawiera przęsła 26,4 m, dwie bramy, furtkę i automatykę. Materiały 25 361,84 zł, robocizna 5 838,00 zł, razem 31 199,84 zł. |
| Formularz bez konfiguracji | Zapis zweryfikowany w lokalnym Apache z PHP 8.2 i osobną bazą testową. |
| Walidacja i antyspam | Potwierdzono odrzucenie brakującego tokenu, zapełnionego pola antyspamowego i błędnego e-maila. Zapis dziewiątej próby dla tego samego klucza w godzinie został odrzucony. |
| SEO i odnośniki | Sprawdzono 14 adresów w sitemapie, odpowiedzi 301/404/410 i 68 odnośników wewnętrznych z kotwicami. |
| Apache 2.4 | Sprawdzono przekierowania wewnętrzne, MIME zasobów, API i blokadę plików konfiguracji, testów i bazy. Reguła kompresji obsługuje przypadek bez opcjonalnego `mod_filter`. |

### Lighthouse

Pomiar laboratoryjny mobilny w Chromium, Lighthouse 13.7.0. Użyto lokalnej kopii z włączonym indeksowaniem, żeby sprawdzić metadane i sitemapę bez zmiany ustawień podglądu.

| Metryka | Wynik |
| --- | ---: |
| Performance | 97/100 |
| Accessibility | 100/100 |
| Best Practices | 100/100 |
| SEO | 100/100 |
| LCP | 2,3 s |
| CLS | 0,001 |
| Total Blocking Time | 110 ms |

### Środowiska

Testy wykonano na PHP 8.2.36, MariaDB 10.11.18 i lokalnym Apache 2.4.68. W konkretnym planie AZ.pl trzeba potwierdzić dostępność modułów i ustawienia bazy przed wdrożeniem.

Podgląd Cloud na porcie 3000 korzysta z osobnej bazy demonstracyjnej. Do weryfikacji formularza wpisuj fikcyjne dane. Wyceny są orientacyjne i korzystają z demonstracyjnego cennika. W podglądzie indeksowanie jest wyłączone.
