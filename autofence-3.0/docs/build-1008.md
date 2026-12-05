# AutoFence 3.0 Build 1008

Build 1008 rozwija publiczną ofertę, katalog, cennik, narzędzia projektowe i formularze. Zapytania trafiają do tych samych kart CRM i ERP, które obsługiwał Build 1007.

## Instalacja i aktualizacja na home.pl

Pakiety zawierają kod przeznaczony do katalogu głównego domeny. Wymagania obejmują PHP 8.2–8.4, PDO MySQL, sesje oraz działające reguły .htaccess. Node.js i Chromium są potrzebne wyłącznie do lokalnych testów. [Hosting Start](https://home.pl/hosting/)

Przy świeżej instalacji wgraj zawartość pełnej paczki razem z plikami ukrytymi. Przygotuj bazę, zapisywalny katalog config oraz storage i postępuj według instalatora z README. W konfiguracji produkcyjnej uzupełnij prawdziwe dane administratora zapytań i e-mail kontaktowy. [README](../README.md)

### Aktualizacja FTP z Build 1007

1. Zachowaj eksport całej bazy w phpMyAdmin oraz kopię katalogu domeny z plikami ukrytymi, config/local.php, ustawieniami SMTP i storage. Przed aktualizacją sprawdź, czy kopie można otworzyć. Zapisz bieżącą wersję ustawień indeksowania.
2. Przećwicz aktualizację na kopii bazy i plików. Wgraj zawartość ZIP aktualizacyjnego do katalogu aplikacji. Do dokumentowania usuniętych plików użyj pliku build-1008-usuniete-pliki.txt w paczce. Lista zawiera wyłącznie wycofane pliki kodu. [Usunięte pliki](build-1008-usuniete-pliki.txt)
3. W /administracja wejdź w migracje i zastosuj oczekujące wersje 1008, 1008.2, 1008.3, 1008.4, 1008.5 i 1008.6. Konto wykonujące migrację potrzebuje uprawnień do tworzenia tabel i indeksów. Ponowienie jest możliwe po rozwiązaniu przyczyny przerwania.
4. Sprawdź logowanie, przykładową ofertę sprzed aktualizacji, zdjęcie, stan magazynowy, katalog i wycenę. Zatwierdź tryb produkcyjny w centrum SEO dopiero po przejściu kontroli. Test formularza produkcyjnego wykonaj na uzgodnionych danych i sprawdź jego kartę w CRM.

Paczka aktualizacyjna zawiera pliki kodu. Użyj dotychczasowych plików config/local.php, config/smtp.local.php i storage.

### Przywrócenie Build 1007

1. Przełącz publiczny ruch na okno serwisowe hostingu. Zapisz aktualny eksport bazy i kopię storage przed jakąkolwiek operacją na danych.
2. Przywróć kod z zachowanej kopii Build 1007 lub pakietu oznaczonego tagiem build-1007. Zachowaj bieżące pliki konfiguracyjne i storage. Migracje Build 1008 są dodatkami do wcześniejszych tabel, więc najpierw sprawdź powrót kodu na kopii aktualnej bazy.
3. Jeżeli potrzebne jest odtworzenie bazy, zaimportuj kopię sprzed migracji do oddzielnej bazy i porównaj zapytania, oferty, magazyn, dokumenty i użytkowników. Import starszej migawki może pominąć operacje zapisane po jej wykonaniu. Przełączenie produkcji na tę bazę wymaga uzgodnienia przeniesienia późniejszych danych.
4. Sprawdź logowanie, zapytanie, otwarcie starszej oferty i dostęp do dokumentów. Ustaw stan indeksowania Build 1007 zgodnie z zachowaną konfiguracją i decyzją właściciela. [Wydanie bazowe Build 1007](https://github.com/kogonowski52-png/autofence/releases/tag/build-1007)

## Konfiguracja SEO po aktualizacji

1. W /administracja?modul=seo-centrum sprawdź canonical, noindex i stan sitemap. Tryb testowy blokuje indeksowanie, a przerwa techniczna zwraca 503 dla publicznych podstron. Na domenie https://autofence.pl wybierz Produkcja i zaznacz potwierdzenie administratora.
2. W sekcji Podstrony wpisz tytuł, opis, H1, wprowadzenie lub dodatkową treść. Zapis tworzy wersję. Poprzednią wersję można przywrócić z historii. Edytor zapisuje zwykły tekst. Treści równoważne można wskazać w polu canonical.
3. W sekcji Przekierowania podaj stary adres względny i działającą ścieżkę docelową. Raport pokazuje docelowe 301 i konflikty. Przy zmianie adresu popraw też odsyłacze wewnętrzne.
4. W sekcji Miejscowości podaj nazwę, region, dane użyteczne przy wycenie oraz źródło sprawdzonej odległości drogowej. Publikuj po zatwierdzeniu przez właściciela. Miejsce realizacji wpisz w galerii wyłącznie po potwierdzeniu uprawnienia do jego podania. [Stan rejestru](build-1008-obszar.md)
5. W edycji produktu uzupełnij status, zatwierdzenie, specyfikację, opisy i zdjęcie. Dla cennika zapisz aktualną stawkę w katalogu, a później zatwierdź konkretną kwotę w centrum SEO. Po zmianie kwoty przeprowadź ponowne zatwierdzenie. Przy braku stawki klient widzi indywidualną wycenę.
6. Sprawdź robots.txt, indeks sitemap, statusy i podgląd danych strukturalnych. Otwórz widok linkowania i ostatnich 404. Instrukcje usług Google opisują kolejne kroki. [Search Console](build-1008-search-console.md) · [Google Ads i zgody](build-1008-google-ads.md)

## Materiały kontrolne

- [Audyt przed zmianami](build-1008-audyt-przed.md) · [Audyt po zmianach](build-1008-audyt-po.md) · [Wydajność](build-1008-wydajnosc.md)
- [Przypisanie fraz](build-1008-keywords.csv) · [Wykaz adresów kwalifikujących się do indeksu](build-1008-indeksowalne.txt) · [Mapa przekierowań](build-1008-przekierowania.csv)
- [Postęp i regresje](build-1008-postep.md) · [Stan analizy konkurencji](build-1008-konkurencja.md) · [Plan poradników Build 1009](build-1009-plan.md)

Podgląd Cloud używa portu 3000 i osobnej bazy demonstracyjnej. Zmiany produkcyjne właściciel wprowadza na hostingu po sprawdzeniu kopii.
