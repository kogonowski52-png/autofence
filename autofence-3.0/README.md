# AutoFence 3.0 – Build 1002 – Premium Visual Expansion

Serwis ogrodzeń dla Łomży i okolic. Zawiera stronę główną, konfigurator SVG, siedem kalkulatorów, poradniki i formularz wyceny z zapisem do MySQL lub MariaDB. Ceny pochodzą z `config/pricing.php`. Domyślny cennik i zdjęcia są demonstracyjne.

## Wymagania

- PHP 8.2 lub zgodna nowsza wersja, włączone sesje oraz PDO i `pdo_mysql`.
- MySQL 8 lub MariaDB z InnoDB i obsługą kolumny JSON.
- Na hostingu Apache 2.4 z `mod_rewrite` i obsługą dostarczonych plików `.htaccess`.

Projekt działa bez kompilacji, Composera, Node.js i usług zewnętrznych. Działanie formularza wymaga bazy z zaimportowanym schematem. Strona, kalkulatory i konfigurator działają niezależnie od bazy.

## Instalacja na testowym hoście

1. Wgraj zawartość katalogu `autofence-3.0` razem z plikami `.htaccess` do osobnego katalogu głównego domeny testowej. Dokument główny to `index.php`. Adresy startują od głównego katalogu domeny.
2. Utwórz bazę MySQL/MariaDB i zaimportuj `database/schema.sql`, na przykład w phpMyAdmin. Baza aplikacji powinna mieć kodowanie `utf8mb4`.
3. Skopiuj `config/example.php` do `config/local.php`. Wpisz właściwy adres HTTPS w `url`, dane dostępowe do bazy i odrębny klucz `quote_rate_key`. Przykładowy DSN ma postać `mysql:host=localhost;dbname=NAZWA_BAZY;charset=utf8mb4`. Losowy klucz wygenerujesz poleceniem `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`.
4. Na testach ustaw `quote_demo` na `true`, `index` na `false` i wpisuj fikcyjne dane. Przed przyjmowaniem prawdziwych zapytań uzupełnij `quote_operator` i `quote_contact`, dostosuj informację o przetwarzaniu i ustal zasady retencji. Konfiguracja demonstracyjna i dane testowe pozostają w oddzielnej bazie.
5. Sprawdź HTTPS, blokadę dostępu do `/config/`, `/database/` i `/tests/`, działanie linków oraz zapis testowego zapytania. Po akceptacji cennika możesz zmienić stawki i status `demo` w jednym pliku.

Konto bazy używane przez formularz potrzebuje `INSERT` na `quote_requests` oraz `SELECT, INSERT, UPDATE` na `quote_rate_limits`. Import schematu i porządki wykonuj z osobnego konta administracyjnego. Formularz nie pobiera listy klientów. Zgłoszenie jest zapisane w bazie z numerem referencyjnym.

## Uruchomienie lokalne i podgląd Cloud

W katalogu `autofence-3.0` uruchom:

```sh
php -S 127.0.0.1:3000 -t public router.php
php tests/estimates.php
```

Dla lokalnego HTTP ustaw adres `http://127.0.0.1:3000` w lokalnej konfiguracji. W Cloud serwer podglądu nasłuchuje na `0.0.0.0:3000` z prywatną bazą, włączonym trybem testowym i bez indeksowania. Po każdym etapie aktualizuj ten sam podgląd, sprawdzaj działanie portu i gotowych funkcji, w razie potrzeby restartuj procesy PHP/MariaDB, a zweryfikowaną wersję zapisuj w repozytorium GitHub. Wdrożenie na domenie produkcyjnej wymaga zgody właściciela.

## Gdzie edytować projekt

- `index.php` obsługuje adresy, metadane, sitemapę i odpowiedzi API.
- `app/content.php` zawiera ofertę, produkty, poradniki i FAQ. `app/views/` odpowiada za widoki i podział na sekcje.
- `config/pricing.php` jest źródłem stawek, wymiarów i wariantów. `app/estimates.php` oraz `app/calculators.php` przeliczają ceny po stronie PHP. Wyceny pieniężne są zapisywane jako całkowita liczba groszy.
- `app/fence-scene.php` buduje model sceny z danych wymiarowych i renderuje elewację SVG. Dane sceny są niezależne od rendereru, więc przyszły widok 3D może wykorzystać tę samą geometrię wejściową.
- `app/quotes.php` waliduje żądanie, sprawdza sesję i zapisuje zgłoszenie oraz limit antyspamowy w transakcji.
- `public/assets/` przechowuje lokalne skrypty, arkusze stylu, obrazy WebP i font Manrope. Licencja fontu jest w `docs/manrope-OFL.txt`.

Testy i zakres pomiarów opisano w `docs/weryfikacja.md`.
