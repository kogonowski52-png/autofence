# AutoFence 3.0 – Build 1006 – Professional Sales & Quotation System

## Co zawiera wersja

Panel `/administracja` łączy zapytania z serwisu z kartami klientów, wersjami ofert i odpowiedziami z prywatnych linków. Zapis wersji utrwala pozycje, stawki, dane stron, warunki i wizualizacje. Zmiany w katalogu, karcie klienta i ustawieniach firmy wpływają na kolejne wersje.

- **Zapytania** przyjmują formularz wyceny i kontaktowy, projekty, koszyki oraz zgłoszenia o produktach i realizacjach. Panel odczytuje również starsze rekordy, umożliwia dodanie zapytania ręcznie, przypisanie klienta, statusu i notatek. Załączniki są dostępne po zalogowaniu.
- **Oferty** mają maksymalnie osiem wariantów. Źródłem pozycji może być zapytanie, JSON z narzędzi, katalog, szablon albo zapisany kosztorys. Każdy zapis tworzy odrębną wersję. Nowa oferta i kopia otrzymują własny numer.
- **Cenniki** rozszerzają katalog o stawki zakupu i produkcji, ceny detaliczne, hurtowe, wykonawców i indywidualne oraz montaż. W ustawieniach można dodać grupy cenowe i jednostki.
- **RMS** liczy normy własne na jednostkę robót i generuje kosztorys szczegółowy, uproszczony oraz zbiorcze zestawienie zasobów. Można wyeksportować materiały, robociznę, sprzęt i koszty.
- **Kalkulator produkcji** wylicza ilości profili, długości, masę stali, koszt odcinków handlowych, operacji i montażu. Grupuje jednakowe profile i dobiera kolejność cięcia od najdłuższych detali. Rzaz, resztki i zakupiona długość są pokazane oddzielnie. Przekroje, połączenia i nośność należy ustalić w projekcie konstrukcyjnym.
- **Dokumenty** korzystają z lokalnego FPDF i osadzonej czcionki z polskimi znakami. Publiczny PDF i e-mail z załącznikiem korzystają z tego samego zestawu danych klienta i cen sprzedaży. Obrazy 3D pochodzą z przeglądarki i można je dołączyć jako plik. Rzut planera oraz rysunek techniczny zapisują się w galerii po imporcie projektu.
- **Prywatne linki** otwierają konkretną wersję. Ważność i unieważnienie obejmują stronę, PDF i obrazy. Klient może wskazać wariant, poprosić o zmianę, odrzucić propozycję lub zadać pytanie. Akceptacja w panelu klienta zapisuje odpowiedź do potwierdzenia przez zespół AutoFence. Zawarcie umowy odbywa się w odrębnym kroku.

## Rozpocznij pracę w panelu

1. Otwórz **Ustawienia**. Wprowadź zatwierdzone dane firmy, numerację, jednostki i domyślne progi rentowności. Wzorzec numeru używa `{prefix}`, `{year}` i `{serial}`. W trybie rocznym ma zawierać rok. Podczas tworzenia oferty system blokuje licznik w MySQL i sprawdza unikatowość numeru.
2. Otwórz **Zapytania**. Wybierz zgłoszenie, przejrzyj kosztorys, załączniki i projekt. Dodaj lub przypisz kartę klienta. Możesz wyszukać podobne karty po e-mailu, telefonie lub NIP.
3. Kliknij **Utwórz ofertę na podstawie zapytania**. Zaimportuj zapisane pozycje, uzupełnij koszty, przygotuj warianty i przelicz ceny. Dla kosztu importowanego ze studia lub planera system sygnalizuje potrzebę sprawdzenia. Ceny z kalkulatorów klienta to szacunki sprzedażowe.
4. Uzupełnij terminy, płatności, uwagi i zatwierdzone warunki gwarancji. Kwoty i procenty opisują uzgodniony harmonogram płatności. Przelewy i wpłaty rozlicza się osobno.
5. Zapisz wersję i pobierz dokument z sekcji **Dla klienta**. Wybierz szablon premium, jeśli oferta ma zawierać zdjęcia lub rysunki. Utwórz link z terminem ważności i skopiuj go. Kolejny zapis tworzy nową wersję, którą udostępnisz nowym linkiem. Historię i odpowiedzi sprawdzisz na karcie oferty.

## Obliczenia

Ilość przyjmujemy do trzech miejsc po przecinku, ceny i VAT do dwóch. Koszty jednostkowe obejmują zakup, produkcję, robociznę, sprzęt, transport, koszty dodatkowe, własne nakłady RMS i koszty pośrednie. Jeżeli pole ceny sprzedaży jest puste, system wykorzystuje narzuty oraz docelową marżę. Rabaty nalicza kolejno od podstawy po poprzednim rabacie. Netto, VAT, brutto i sumy pozycji zapisują się w groszach. Przy imporcie porównaj pozycje z oszacowaniem klienta. Zaokrąglenie VAT od poszczególnych pozycji może różnić się o grosze od zaokrąglenia sumy całego wcześniejszego szacunku.

Przewidywany zysk to przychód netto pomniejszony o koszt realizacji przed podatkiem dochodowym. Marżę obliczamy od przychodu, a narzut od kosztu. Rentowność zależy od kompletności wprowadzonych kosztów. Przy rozkroju podaj rzeczywistą długość handlową każdej grupy, rzaz i cenę kilograma. Kalkulator zakłada prosty rozkrój z odcinków o podanej długości. Jeśli koniec fabryczny wymaga wyrównania albo detale mają naddatek albo cięcie ukośne, skoryguj dostępny odcinek lub długości detali.

## Aktualizacja Build 1005 przez FTP

1. Zapisz pliki dotychczasowej aplikacji i wykonaj pełny eksport MySQL przez phpMyAdmin. Zachowaj osobno `config/local.php`, plik SMTP, jeśli istnieje, oraz cały katalog `storage`. Zanotuj listę migracji i liczbę rekordów w `quote_requests`, `af_admins`, `af_catalog_products` i tabeli udostępnionych projektów. Zapisz kopie poza katalogiem obsługiwanym przez WWW.
2. Rozpakuj ZIP aktualizacyjny lokalnie. Wgraj zawartość katalogu `autofence-3.0` do katalogu domeny przez menedżer plików lub FTP z szyfrowaniem. Zachowaj reguły `.htaccess`, pliki ukryte i lokalne dane z kroku 1. Biblioteki PDF i SMTP są w pakiecie.
3. Zaloguj się do `/administracja?modul=migracje` i kliknij **Zastosuj oczekujące migracje**. Migracja `database/migrations/1006.sql` dodaje tabele `af_sales_*`. Dotychczasowe tabele i wiersze pozostają na miejscu. W razie przerwania można ponowić migrację. Wykonuje ona instrukcje `CREATE TABLE IF NOT EXISTS`, a wersję rejestruje po zakończeniu.
4. Potwierdź wersję `1006` w panelu migracji. Sprawdź logowanie, przykładowe istniejące zapytanie i produkt, zapis nowego zapytania, PDF ręcznej oferty, link z terminem i odpowiedź klienta. Poczekaj z aktywacją SMTP na poprawny test połączenia i wysłanie wiadomości do własnej skrzynki kontrolnej.

Konto stosujące migrację potrzebuje prawa tworzenia tabel. Aplikacja używa standardowych uprawnień odczytu oraz zapisu na tabelach projektu. Przed aktualizacją sprawdź ustawienia PHP 8.2–8.4, PDO MySQL, sesji oraz dostępne limity. Formularz dopuszcza do 2 MB na plik i 7 MB wszystkich załączników. Efektywny limit może zależeć od `upload_max_filesize` i `post_max_size`; instalator pokazuje wartości z hostingu. GD ułatwia dołączanie obrazów WebP do PDF i przekodowanie zdjęć bez metadanych. Do szyfrowanego SMTP potrzebne jest OpenSSL. Wystarczy PHP i MySQL na Hosting WWW Start. Wykonanie rozkroju i PDF odbywa się w ramach pojedynczego żądania PHP. WebGL 3D uruchamia się w przeglądarce.

[Wybór wersji PHP](https://pomoc.home.pl/baza-wiedzy/jak-zmienic-wersje-php-preferencje-hostingu) · [Apache i .htaccess](https://pomoc.home.pl/baza-wiedzy/jak-zmienic-wersje-php-na-hostingu-apache-za-pomoca-htacces/) · [LiteSpeed](https://pomoc.home.pl/baza-wiedzy/zmiana-wersji-php-na-hostingu-litespeed-web-server) · [Bazy danych home.pl](https://pomoc.home.pl/section/hosting/bazy-danych)

## Czysta instalacja

Użyj pełnego ZIP i pustej bazy MySQL. Skonfiguruj HTTPS w panelu home.pl. Wgraj wszystkie pliki wraz z `.htaccess`, sprawdź odpowiedź 403 dla `/config/example.php` i dodaj własny prywatny klucz w `config/setup-key.php`. Otwórz `/instalator`, przetestuj połączenie z bazą, wpisz właściwy adres HTTPS i utwórz konto administratora. Instalator zapisze konfigurację, usunie tymczasowy klucz i zamknie dostęp do ponownej instalacji. Szczegóły pierwszej konfiguracji i formularza znajdują się w [README](https://github.com/kogonowski52-png/autofence/blob/build-1006/autofence-3.0/README.md).

## Przywrócenie Build 1005

1. Najpierw wykonaj osobną aktualną kopię bazy i plików Build 1006, łącznie z `storage/` i lokalnymi ustawieniami. Zachowasz w ten sposób nowsze oferty, odpowiedzi i załączniki.
2. Zastąp pliki aplikacji kompletem Build 1005 z tagu `build-1005`. Zachowaj lokalny `config/local.php` i katalog `storage`. Ponieważ migracja 1006 jest addytywna, aplikacja Build 1005 może korzystać z obecnej bazy i zachowanych rekordów `quote_requests`. W czasie pracy Build 1005 prywatne linki do ofert i panel sprzedaży pozostaną niedostępne.
3. Sprawdź stronę, logowanie i odbiór zapytania. Po powrocie do Build 1006 nowe tabele pozostaną dostępne. Pełne odtworzenie starego stanu bazy jest potrzebne wyłącznie wtedy, gdy chcesz cofnąć również dane. Wykonaj je do osobnej bazy i przełącz po sprawdzeniu kopii. Rekordy zapisane po dacie kopii pozostają w archiwum Build 1006.

[Kod Build 1005](https://github.com/kogonowski52-png/autofence/tree/build-1005) · [Archiwum źródeł Build 1005](https://github.com/kogonowski52-png/autofence/archive/refs/tags/build-1005.zip)

## Biblioteki

FPDF 1.86, PHPMailer 7.4.1 i podzbiory czcionki DejaVu Sans znajdują się lokalnie w `app/vendor/`. Licencje znajdują się przy bibliotekach i w katalogu `docs/`. Konfigurator i planer wciąż korzystają z dotychczasowych lokalnych modułów Three.js i jsPDF.
