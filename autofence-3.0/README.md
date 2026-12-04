# AutoFence 3.0 – Build 1003 – Premium 3D Configurator & Real Projects

Konfigurator Three.js/WebGL z zapasowym widokiem SVG, kalkulatory PHP, galeria realizacji Bramtex, formularz wyceny MariaDB i instalator przeglądarkowy. Lokalny zestaw bibliotek zawiera licencje w `docs/`. Cena i VAT w kosztorysie mają charakter demonstracyjny.

## Wdrożenie na home.pl

Docelowy plan to [Hosting WWW Start](https://home.pl/hosting/). Potrzebujesz PHP 8.2–8.4, PDO MySQL, sesji, zapisywalnego katalogu `config/` oraz działającego przepisywania adresów w `.htaccess`. Przypisz domenę z HTTPS do katalogu projektu. Wgraj przez menedżer plików lub FTP cały katalog `autofence-3.0` wraz z plikami ukrytymi. [Przypisywanie domeny](https://pomoc.home.pl/baza-wiedzy/jak-przypisac-domene-do-hostingu-w-panelu-klienta) · [Preferencje PHP](https://pomoc.home.pl/baza-wiedzy/jak-zmienic-wersje-php-preferencje-hostingu)

Ustaw wersję PHP w panelu. Jeśli potrzebujesz ustawienia dla osobnego katalogu, wybierz instrukcję dla silnika przypisanego do usługi. Home.pl dokumentuje osobny handler Apache i składnię LiteSpeed, np. `SetHandler application/x-lsphp84` we właściwym bloku plików. Pakiet nie wymusza żadnego z tych handlerów. Reguły projektu używają `mod_rewrite` i chronią katalogi prywatne. [Apache](https://pomoc.home.pl/baza-wiedzy/jak-zmienic-wersje-php-na-hostingu-apache-za-pomoca-htacces/) · [LiteSpeed](https://pomoc.home.pl/baza-wiedzy/zmiana-wersji-php-na-hostingu-litespeed-web-server)

1. Utwórz bazę MySQL w panelu home.pl. Użyj nazwy bazy i hosta podanych dla tej usługi. phpMyAdmin pozwala wykonać kopię, import i kontrolę tabel. [Bazy danych](https://pomoc.home.pl/section/hosting/bazy-danych) · [Logowanie do phpMyAdmin](https://pomoc.home.pl/baza-wiedzy/jak-zalogowac-sie-do-bazy-danych-mysql-za-pomoca-phpmyadmin-home)
2. Przed otwarciem instalatora sprawdź, czy żądanie `/config/example.php` zwraca odmowę dostępu. Przez FTP dodaj `config/setup-key.php` z zawartością `<?php return 'TWÓJ_PRYWATNY_LOSOWY_KLUCZ';`. Wstaw unikatowy sekret o co najmniej 24 znakach. Do wygenerowania użyj menedżera haseł.
3. Na stronie `/instalator` sprawdź środowisko, wpisz ustawienia bazy i użyj przycisku testu połączenia. Wprowadź adres HTTPS i dane administratora, a następnie zatwierdź instalację. Instalator tworzy tabele, zapisuje lokalną konfigurację, usuwa klucz i blokuje kolejne uruchomienia.
4. Przed włączeniem produkcyjnego formularza uzupełnij `quote_operator` oraz `quote_contact` w `config/local.php`. Tryb `quote_demo` służy wyłącznie do oddzielnej bazy z próbnymi danymi. Indeksowanie jest domyślnie wyłączone.

Instalator pokazuje efektywne `memory_limit` i `max_execution_time` z bieżącego procesu. Limity planu i silnika należy potwierdzić na konkretnej usłudze. Migracje wykonują krótkie zapytania. Rysowanie 3D, generowanie PDF i eksport obrazu wykonuje przeglądarka, więc na hostingu wystarczą pliki PHP i MySQL. Przy braku WebGL działa widok SVG.

## Aktualizacje

Przed aktualizacją wykonaj eksport bazy w phpMyAdmin i zachowaj kopię `config/local.php`. Wgraj nowe pliki aplikacji z zachowaniem lokalnej konfiguracji. Zaloguj się do `/administracja` i zastosuj oczekujące migracje. Pierwsze przejście z Build 1002 wymaga uzbrojenia instalatora prywatnym kluczem. Wtedy instalator używa zachowanego połączenia. Identyfikatory wykonanych migracji znajdują się w `af_migrations`. Migracje tego wydania dodają tabele i nie modyfikują zapisanych wycen. Kolejne zmiany schematu należy składać jako nowe migracje, sprawdzone na kopii bazy. Zmiany SQL powinny być powtarzalne, ponieważ MySQL może zatwierdzić DDL poza transakcją.

Zapisane projekty przenosi się w plikach JSON. Link udostępnia wyłącznie parametry techniczne. Dane klientów i utrwalona wycena trafiają do bazy wyłącznie przez istniejący formularz. Katalog produktów jest w `app/content.php`.

## Test lokalny i kolejne buildy

```sh
php -S 127.0.0.1:3000 -t public router.php
php tests/estimates.php
```

W Cloud zachowuj adres podglądu HTTP na porcie 3000 i osobną bazę demonstracyjną. Po każdym etapie wykonaj testy poprzednich funkcji, sprawdź port, zapisz kod na GitHubie i utwórz tag. Wdrożenie produkcyjne następuje po akceptacji właściciela.
