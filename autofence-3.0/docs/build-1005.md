# AutoFence 3.0 – Build 1005 – Premium Product Catalog & Sales

## Aktualizacja przez FTP na home.pl

1. W phpMyAdmin wyeksportuj bieżącą bazę. Zachowaj lokalnie kopię katalogu domeny, pliku `config/local.php`, katalogu `storage/` i reguł `.htaccess`.
2. Rozpakuj ZIP aktualizacyjny i wgraj jego zawartość do głównego katalogu przypisanego do `https://autofence.pl/`. Połącz podkatalogi z istniejącymi. Pakiet aktualizacyjny zawiera tylko zmienione i nowe pliki aplikacji. `config/local.php`, hasła i przesłane zdjęcia pozostają w bieżącej instalacji.
3. Otwórz `https://autofence.pl/administracja`, zaloguj się i wybierz **Zastosuj oczekujące migracje**. Po przejściu sprawdź wersję `1005` w module **Migracje** oraz wpis o zastosowanej wersji w `af_migrations`.
4. W module **Produkty** uzupełnij i opublikuj pozycje, które właściciel zatwierdził. Cenę można zostawić pustą lub zapisać jako roboczą z odznaczonym zatwierdzeniem. Karta i koszyk oznaczą te pozycje jako wymagające indywidualnej wyceny.
5. Zweryfikuj `/katalog`, `/ogrodzenia-grzebieniowe`, `/konfigurator`, plan działki oraz próbne przekazanie koszyka do formularza. Sprawdź również wybraną wcześniejszą realizację i istniejącą konfigurację JONIEC.

Przy czystej instalacji rozpakuj ZIP instalacyjny bezpośrednio do katalogu domeny i użyj dotychczasowego [instalatora przeglądarkowego](../README.md). Pakiet zawiera reguły ochrony katalogów prywatnych. Dla biblioteki mediów i importu PHP potrzebuje zapisu w `storage/`. Duże pliki ogranicza także `upload_max_filesize` i `post_max_size` hostingu. Jeśli panel zgłasza problem z przesłaniem, odczytaj limity w instalatorze i zmniejsz plik do dopuszczalnego rozmiaru.

## Migracja bazy

`database/migrations/1005.sql` dodaje tabele katalogu, wariantów, cennika, mediów, ustawień i rejestrów zmian. Instalator lub panel uzupełnia wersję jednorazowymi danymi początkowymi. Powtórzenie migracji pomija wpisane wersje. Kontrola unikatowych kluczy chroni wcześniej utworzone produkty. Konto wykonujące migrację potrzebuje prawa tworzenia tabel, a konto aplikacji dostępu do nowych tabel. Kopie wcześniejszych wycen pozostają w `quote_requests` z dotychczasowymi kwotami.

Przed wysłaniem formularza koszyk jest ponownie przeliczany na serwerze. Zapisane zgłoszenie obejmuje parametry produktu lub projektu, wynik kosztorysu oraz obowiązujące wtedy stawki. Późniejsze zmiany w katalogu i cenniku działają na nowe obliczenia. Pozycje bez zatwierdzonej ceny są przekazywane w zapytaniu razem z wycenionymi pozycjami.

## Prowadzenie katalogu

- **Produkty, Zestawy i Usługi** pozwalają edytować opisy, warianty, przypisania, parametry narzędzi, ceny, galerię oraz SEO. SKU identyfikuje pozycję w imporcie i historii. Gdy produkt został wycofany, ustaw status **Archiwalny**.
- Pierwsze zdjęcie w kolejności jest zdjęciem głównym. Adresy z **Galerie i media** dodaje się do produktu lub realizacji po jednym na wiersz. Z GD aplikacja konwertuje JPG i PNG do WebP i tworzy miniaturę. Bez odpowiedniej obsługi GD przyjmuje zweryfikowany oryginał. Dopuszczone są JPG, PNG i WebP do 5,5 MB oraz 16 mln pikseli.
- **Ceny i historia** zapisują stawki materiałów, fundamentów, betonu, zbrojenia, montażu, napędów, transportu i VAT. Dla połączonego wariantu produktowego konfigurator i planer wczytują jego dane z katalogu. Zmiana własnej geometrii po odpięciu wariantu przywraca wycenę według stawek danego systemu.
- **Import i eksport** udostępnia pełny CSV produktów i wariantów w UTF-8. Eksport jest zarazem szablonem importu. Najpierw wczytaj podgląd, sprawdź kody, a potem zapisuj partie po maksymalnie 25 rekordów. Rozdzielacz to średnik, a kwoty netto są podawane w PLN. Kolejne rekordy z tym samym SKU w obrębie jednego pliku zostaną odrzucone. Import aktualizuje istniejący SKU, więc zachowaj bieżący eksport jako kopię.
- Katalog startowy ma 86 demonstracyjnych produktów i 121 wariantów, w tym 20 edytowalnych zestawów. Podgląd testowy pozwala je obejrzeć. Instalacja produkcyjna pokazuje pozycje **Opublikowane**. Demo, filtry, prywatne projekty, koszyk i panel mają `noindex`. Marki urządzeń są dostępne do przypisania, a dane konkretnego modelu trzeba wprowadzić wraz ze źródłem producenta.

## Powrót do Build 1004 z poprawką JONIEC

1. Zachowaj świeży eksport bazy Build 1005, plik konfiguracji i katalog z mediami. To jest kopia zapytań zgłoszonych po aktualizacji.
2. Wgraj przez FTP pliki z [commitu f78d243](https://github.com/kogonowski52-png/autofence/tree/f78d2430817400d6fae364d36e8523302f5306c0/autofence-3.0). Zachowaj produkcyjny `config/local.php` oraz dane w `storage/`.
3. Przy powrocie plików pozostaw tabele dodane przez migrację 1005. Build 1004 ich nie odczytuje, a zapisane produkty, zdjęcia i zgłoszenia nadal są dostępne po ponownym wgraniu Build 1005. Zweryfikuj stronę główną, konfigurator i zapis formularza w dotychczasowym środowisku testowym.

Pakiety są przeznaczone do katalogu głównego domeny. PHP 8.2 z MariaDB stanowiło środowisko testowe. Warunki uruchomienia na home.pl, ustawienia PHP i reguły serwera opisano w instrukcji wdrożeniowej. [Wdrożenie i konfiguracja hostingu](../README.md)
