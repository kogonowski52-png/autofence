# AutoFence 3.0 – Build 1001 – Premium Foundation

Wersja strony głównej do akceptacji wizualnej. Oparta na makiecie strony głównej dostarczonej przez właściciela. Zdjęcia to własne wizualizacje demonstracyjne.

## Uruchomienie lokalne

W katalogu `autofence-3.0` uruchom PHP 8.2:

```sh
php -S 127.0.0.1:3000 -t public router.php
```

Otwórz `http://127.0.0.1:3000/`. Na tym etapie wystarcza sam PHP. Narzędzia użyte do automatyzacji przeglądarki nie są zależnościami projektu.

## Wersja testowa na hostingu z Apache

1. Przygotuj osobny, zabezpieczony katalog główny domeny testowej. Wybierz PHP 8.2 lub zgodne nowsze PHP.
2. Prześlij przez FTP zawartość `autofence-3.0` razem z plikami `.htaccess`. Katalog główny domeny ma zawierać `index.php`, `public/` i `.htaccess`. Reguły wymagają Apache 2.4 z `mod_rewrite` i obsługą dyrektyw `.htaccess`.
3. Skopiuj `config/example.php` do `config/local.php` i wpisz adres domeny testowej w `url`. Możesz podać zatwierdzony telefon i adres e-mail. Zachowaj `index => false` na domenie testowej.
4. Sprawdź stronę główną, zasoby pod `/assets/`, odpowiedź 404 dla nieznanego adresu i odmowę dostępu do plików pod `/config/`. Ta instrukcja wymaga potwierdzenia na konkretnym planie AZ.pl.

## Architektura

- `index.php` rozpoznaje adres i status HTTP, ładuje konfigurację oraz uruchamia renderowanie HTML.
- `app/views/` zawiera stronę i wielokrotnego użytku funkcje ikon, logo i obrazów. `app/content.php` zawiera treść katalogu, obszaru obsługi i FAQ.
- `config/pricing.php` jest źródłem stawek demonstracyjnych. Kalkulator wylicza materiał jako długość × (stawka × mnożnik wysokości + ewentualna podmurówka) i opcjonalnie dolicza oddzielny koszt montażu. Pozycje są zaokrąglane do groszy przed zsumowaniem.
- `public/assets/` zawiera CSS, JavaScript, WebP, SVG i lokalny font Manrope. Licencja fontu jest w `docs/manrope-OFL.txt`.

## Dalsze etapy

Po akceptacji wyglądu można uzupełnić zatwierdzone zdjęcia, dane firmy, cennik i opinie. Konfigurator 2D, formularz zapytań z bazą danych, pełny katalog, poradniki i migracja SEO pozostają do kolejnych etapów. Analiza istniejącej domeny i test na AZ.pl wymagają osobnego sprawdzenia przed wdrożeniem.
