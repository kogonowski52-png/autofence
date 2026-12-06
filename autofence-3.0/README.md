# AutoFence 3.0 – Build 1010

Publiczna witryna obejmuje strony usług, cennik zatwierdzonych stawek, centrum obszaru działania, rozbudowany katalog i formularze połączone z CRM. Centrum SEO w panelu administracyjnym obsługuje treści, historię zmian, miejscowości, indeksowanie, przekierowania, Search Console i analitykę. [Dokumentacja Build 1008, aktualizacja FTP i przywracanie Build 1007](docs/build-1008.md)

[Aktualizacja FTP z Build 1008 i 1009, migracja, sesje i przywracanie](docs/build-1010.md) · [Raport regresji](docs/build-1010-testy.md)

## CRM, ERP i narzędzia projektowe

Panel `/administracja` obejmuje CRM, lejek sprzedaży, kalendarz, pomiary, realizacje, produkcję, magazyn, zakupy, rozliczenia, serwis i przetargi. [Instalacja, aktualizacja FTP, migracje, CRON i powrót do Build 1006](docs/build-1007.md)

Panel `/administracja` obsługuje zapytania, klientów, warianty i wersje ofert, kosztorysy RMS, rozkrój profili i prywatne oferty online. [Instrukcja Build 1006 i powrotu do Build 1005](docs/build-1006.md) · [Konfiguracja SMTP](docs/smtp-1006.md)

Planer całej działki jest dostępny pod adresem `/planer-ogrodzenia`. Rzut 2D, podgląd 3D i kosztorys korzystają z jednego modelu odcinków, otworów i słupków. Pakiet zawiera również konfigurator ogrodzeń, kalkulatory PHP, galerię Bramtex, formularz bazodanowy i instalator przeglądarkowy. Licencje lokalnych bibliotek są w `docs/`.

Poprawka JONIEC dodaje front modułowy w konfiguratorze i przykładową działkę pod adresem `/planer-ogrodzenia?preset=joniec-front`. Wymiary katalogowe, obliczanie betonu i format zapisów opisuje [dokumentacja JONIEC](docs/joniec.md).

Katalog jest dostępny pod `/katalog`, porównywarka pod `/porownywarka`, a koszyk zapytań pod `/koszyk-wyceny`. [Instrukcja aktualizacji i powrotu do wcześniejszej wersji](docs/build-1005.md).

## Wdrożenie na home.pl

Docelowy plan to [Hosting WWW Start](https://home.pl/hosting/). Potrzebujesz PHP 8.2–8.4, PDO MySQL, sesji, zapisywalnego katalogu `config/` oraz działającego przepisywania adresów w `.htaccess`. Przypisz domenę z HTTPS do katalogu projektu. Wgraj przez menedżer plików lub FTP cały katalog `autofence-3.0` wraz z plikami ukrytymi. [Przypisywanie domeny](https://pomoc.home.pl/baza-wiedzy/jak-przypisac-domene-do-hostingu-w-panelu-klienta) · [Preferencje PHP](https://pomoc.home.pl/baza-wiedzy/jak-zmienic-wersje-php-preferencje-hostingu)

Ustaw wersję PHP w panelu. Jeśli potrzebujesz ustawienia dla osobnego katalogu, wybierz instrukcję dla silnika przypisanego do usługi. Home.pl dokumentuje osobny handler Apache i składnię LiteSpeed, np. `SetHandler application/x-lsphp84` we właściwym bloku plików. Pakiet nie wymusza żadnego z tych handlerów. Reguły projektu używają `mod_rewrite` i chronią katalogi prywatne. [Apache](https://pomoc.home.pl/baza-wiedzy/jak-zmienic-wersje-php-na-hostingu-apache-za-pomoca-htacces/) · [LiteSpeed](https://pomoc.home.pl/baza-wiedzy/zmiana-wersji-php-na-hostingu-litespeed-web-server)

1. Utwórz bazę MySQL w panelu home.pl. Użyj nazwy bazy i hosta podanych dla tej usługi. phpMyAdmin pozwala wykonać kopię, import i kontrolę tabel. [Bazy danych](https://pomoc.home.pl/section/hosting/bazy-danych) · [Logowanie do phpMyAdmin](https://pomoc.home.pl/baza-wiedzy/jak-zalogowac-sie-do-bazy-danych-mysql-za-pomoca-phpmyadmin-home)
2. Przed otwarciem instalatora sprawdź, czy żądanie `/config/example.php` zwraca odmowę dostępu. Przez FTP dodaj `config/setup-key.php` z zawartością `<?php return 'TWÓJ_PRYWATNY_LOSOWY_KLUCZ';`. Wstaw unikatowy sekret o co najmniej 24 znakach. Do wygenerowania użyj menedżera haseł.
3. Na stronie `/instalator` sprawdź środowisko, wpisz ustawienia bazy i użyj przycisku testu połączenia. Wprowadź adres HTTPS i dane administratora, a następnie zatwierdź instalację. Instalator tworzy tabele, zapisuje lokalną konfigurację, usuwa klucz i blokuje kolejne uruchomienia.
4. Przed włączeniem produkcyjnego formularza uzupełnij `quote_operator` oraz `quote_contact` w `config/local.php`. Tryb `quote_demo` służy wyłącznie do oddzielnej bazy z próbnymi danymi. Indeksowanie jest domyślnie wyłączone.

Instalator pokazuje efektywne `memory_limit` i `max_execution_time`. Limity planu i silnika potwierdź na konkretnej usłudze. Aplikacja ogranicza projekt JSON do 128 KiB i kompiluje go w ramach jednego żądania PHP. Ustawienia `post_max_size` oraz limit treści żądania muszą także pomieścić zakodowany formularz wyceny z załączonym planem. Rysowanie 3D oraz dokumenty konfiguratora i planera powstają w przeglądarce. Panel sprzedaży generuje dokumenty ofertowe lokalnie w PHP. Przy braku WebGL 2 dostępne są plan SVG, kosztorys i PDF z rzutem 2D.

## Aktualizacje

Przed aktualizacją wykonaj eksport bazy w phpMyAdmin i zachowaj kopię `config/local.php`. Wgraj nowe pliki aplikacji z zachowaniem lokalnej konfiguracji. Zaloguj się do `/administracja` i zastosuj oczekujące migracje. Przy przejściu z Build 1002 bez konta administratora użyj instalatora i prywatnego klucza. Instalator użyje zachowanego połączenia. Identyfikatory wykonanych migracji znajdują się w `af_migrations`. Migracja 1004 dodaje tabelę `af_shared_plans`. Migracja 1005 dodaje katalog sprzedażowy, warianty, konfigurację cen, media i historię zmian. Zgłoszenia nadal są przechowywane w dotychczasowej tabeli. Migracja 1006 dodaje tabele zapytań i ofert, cenników, kosztorysów, linków prywatnych i wysyłek. Konto stosujące migrację potrzebuje również uprawnień do tworzenia tabel. Tabele klientów i wycen zachowują dotychczasowe dane. Dodawaj kolejne zmiany jako powtarzalne migracje sprawdzone na kopii bazy, ponieważ MySQL może zatwierdzić DDL poza transakcją.

Projekty planera można przenosić przez plik JSON w formacie `version: 1`. Zapis automatyczny i biblioteka pozostają w tej przeglądarce. Link udostępnia techniczne parametry projektu przez 30 dni. Dostęp do projektu ma osoba z linkiem. Formularz zapisuje pełny projekt i kosztorys w istniejącym polu JSON zgłoszenia. Treści produktowe znajdują się w `app/content.php`, a demonstracyjny cennik i stawka VAT w `config/pricing.php`.

## Test lokalny i kolejne buildy

```sh
php -S 127.0.0.1:3000 -t public router.php
php tests/estimates.php
php tests/joniec.php
php tests/planner.php
```

Test przeglądarkowy `tests/planner-browser.cjs` uruchamia się na osobnej instancji z testową bazą i oprogramowaniem deweloperskim Playwright z Chromium oraz Poppler. `AF_URL` wskazuje testowaną instancję. `AF_SEND_TEST_QUOTE=1` wykonuje próbny zapis w tej bazie.

Podgląd Cloud działa na porcie 3000 z osobną bazą demonstracyjną. [Wydanie Build 1010](https://github.com/kogonowski52-png/autofence/releases/tag/build-1010)
