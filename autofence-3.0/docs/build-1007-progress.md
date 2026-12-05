# AutoFence Build 1007 — postęp

## Audyt Build 1006

- Punktem wyjścia jest commit `6d0cfb9bd8282414069de5dccf66f5f6aca739aa`. Wskazują na niego zdalna gałąź `main` i tag `build-1006`.
- Utworzono i zweryfikowano na GitHubie gałąź `development/build-1007`.
- Aplikacja działa wewnątrz instancji na porcie 3000 z PHP 8.4 i osobną bazą demonstracyjną MariaDB 11.8. Właściciel skonfigurował portal HTTP 3000. Proces PHP nasłuchuje na tym porcie, a ponowne żądanie do strony planera zwróciło oczekiwaną treść.
- Konfiguracja instalacji i uruchamiania została zapisana jako szkic środowiska Codex Cloud.

### Istniejące punkty integracji

- `index.php` obsługuje trasy publiczne i kieruje uwierzytelnione żądania administracyjne do paneli sprzedaży i katalogu. Logowanie, sesje i migracje są w `app/install.php`.
- `af_sales_clients` pozostaje źródłem danych klientów. Zapytania w `quote_requests` łączy z kartą klienta `af_sales_requests`. Oferty w `af_sales_offers` mają osobne migawki w `af_sales_versions` i osobne prywatne linki.
- Panel, zdarzenia, eksport, kalkulacje, dokumenty i wysyłka są w `app/sales/` i `app/views/sales/`. Planer i katalog mają własne endpointy. Nowe operacje muszą respektować ich dotychczasowe formaty i powiązania.
- Instalator wykonuje migracje 1002–1006 pod blokadą bazy. Migracja 1007 ma rozszerzyć schemat bez kasowania danych i działać po ponowieniu także wtedy, gdy poprzednia próba wykonała część DDL.

### Wyniki bazowe

- Przeszły wszystkie pakiety PHP `estimates`, `joniec`, `planner`, `catalog` i `sales`. PHP sprawdził składnię 104 plików.
- Przeszedł test ośmiu równoległych zapisów ofert z unikatowymi numerami.
- Przeszło 17 z 17 scenariuszy przeglądarkowych planera, w tym zapis zapytania, prywatny link, eksport i telefon.
- Przeszedł test przeglądarkowy katalogu, koszyka, konfiguratora i panelu katalogu. Na czas kontroli sitemap włączono indeksowanie wyłącznie na lokalnej instancji testowej.
- Przeszedł test przeglądarkowy sprzedaży w trybie demonstracyjnym obejmującym konfigurator, MariaDB, ofertę z wariantami, PDF i odpowiedź klienta. Pełny tryb SMTP pozostaje do sprawdzenia.

## 1007.1 — CRM, dashboard, lejek i zadania

- Migracja 1007 dodaje tabele pomocnicze do istniejących klientów i zapytań. Panel Build 1006 działa podczas oczekiwania na migrację.
- Karta CRM obsługuje adresy inwestycji, historię kontaktów, tagi, filtrowanie, archiwum i scalenie duplikatów. Scalenie zachowuje kartę źródłową i nie modyfikuje zapisanych wersji ofert.
- Lejek ma 16 etapów, historię, przypisanie osoby, priorytet, termin, zmianę etapu przez przeciąganie i zwykły formularz.
- Zadania obsługują listy kontrolne, terminy, przypomnienia w panelu, powiązania i cykle dzienne, tygodniowe oraz miesięczne.
- Dashboard liczy zapytania, kontakt, pomiary, zdarzenia ofertowe i zaległe zadania. Pokazuje wartości netto ofert oddzielnie od planowanego zysku. Wpłaty, koszty, realizacje i magazyn dochodzą z własnymi modułami.
- Weryfikacja obejmuje pięć pakietów PHP z Build 1006, próbę aktualizacji bazy i powtórzenie migracji, współbieżną numerację oraz Playwright. Sprawdzono scalenie z zachowaniem historii, konflikt edycji lejka, cykle z końcem miesiąca, obsługę mobilną i wymaganie CSRF.
- Podgląd na porcie 3000 odpowiada po migracji.

## 1007.2 — kalendarz, pomiary, realizacje i ekipy

- Migracja 1007.2 dodaje ekipę, pracowników, harmonogram, pomiary, realizacje, dziennik robót i załączniki. Kalendarz ma widok dzienny, tygodniowy i miesięczny oraz eksport ICS.
- Terminy wykrywają nakładanie się rezerwacji ekipy i wspólnych pracowników. Czas operacyjny jest w strefie Europe/Warsaw, rejestr zapisuje UTC.
- Formularz pomiarowy zapisuje odcinki, spadki, poziomy, otwory, warunki techniczne, zdjęcia i szkice. Protokół PDF i przejście do planera używają tego zapisu.
- Zatwierdzona oferta tworzy jedno zlecenie z utrwaloną wersją i przyjętym wariantem. Karta realizacji obejmuje ekipę, terminy, zadania, odbiór i dziennik z rozliczeniem czasu pracy.
- Monter loguje się na własne konto i widzi wyłącznie powierzone, otwarte realizacje. Sprawdzono odmowę dostępu do CRM, nieprzydzielonego rekordu i danych finansowych.
- Testy PHP i Chromium przeszły. Test bazy obejmuje kolizje między ekipami, ponowienie konwersji oferty, trwałość migawki, koszt pracy i zakres dostępu montera. W Chromium zweryfikowano zdjęcie, PDF, wczytanie pomiaru, realizację, ICS i wpis mobilny. Podgląd na porcie 3000 odpowiada.

## 1007.3 — produkcja, stany magazynowe, dostawcy i zamówienia

- Migracja 1007.3 dodaje zlecenia produkcyjne, osiem etapów, materiały i ruchy, rezerwacje przypisane do realizacji, dostawców, cenniki oraz zamówienia.
- Zlecenie produkcyjne zapisuje kopię wybranego rozkroju i kalkulacji z Build 1006. Karta PDF zawiera rysunki rozkroju, profile, długości, masę stali i okucia. Kontrola jakości jest warunkiem potwierdzenia gotowości do transportu.
- Stany i rezerwacje są aktualizowane transakcyjnie. Ponowienie tego samego formularza nie tworzy drugiego ruchu, a wynik inwentaryzacji respektuje rezerwacje.
- Potrzeby materiałowe można pobrać z przyjętej oferty, RMS lub rozkroju po wskazaniu pozycji i zgodnego indeksu. Zamówienia obliczają niedobór po uwzględnieniu wydania, rezerwacji i otwartych dostaw. Odbiór całości księguje wszystkie przyjęcia w jednej transakcji.
- Przeszły testy PHP i Chromium. Dwa równoczesne żądania wydania ostatniej sztuki dały jedno wydanie. Testy objęły blokady rezerwacji, podwójny odbiór i niezmienny rozkrój. Lokalny SMTP przyjął zatwierdzone zamówienie z załączonym PDF. Podgląd na porcie 3000 odpowiada.

## 1007.4 — finanse, rentowność i protokoły

- Migracja 1007.4 dodaje ewidencję należności, wpłat netto i brutto, kosztów oraz zatwierdzonych prac dodatkowych. Zapis, ponowienie i korekta mają audyt. Historia rozchodu oraz dziennik pracy wchodzą do kosztów realizacji.
- Karta finansowa rozróżnia wartość umowy, pozostałą należność, rzeczywiste środki, koszty, wynik, marżę i narzut. Dashboard pokazuje okresowe wpłaty i koszty. Terminy otwartych płatności są widoczne w kalendarzu.
- Panel dokumentów generuje 15 typów PDF i pozwala zmieniać ich tytuł, wprowadzenie, sekcję ustaleń oraz zakończenie. Ustalenia są zapisywane przy konkretnym dokumencie, a dane techniczne i finansowe pochodzą z rzeczywistych rekordów.
- Przeszły testy PHP i Chromium. Sprawdzono wiązanie wpłat z należnością, duplikaty, korektę, wartości netto i brutto oraz wszystkie 15 typów PDF. Sprawdzono też zmieniony szablon i treść protokołu w pobranym pliku. Podgląd na porcie 3000 odpowiada.

## 1007.5 — strefa klienta, serwis i przetargi

- Migracja 1007.5 dodaje czasowe, unieważnialne linki przypisane do pojedynczej realizacji, jawne uprawnienia do jej załączników, korespondencję, zgłoszenia i przetargi.
- Portal pokazuje przyjętą ofertę, projekt, udostępnione pliki, stan prac, terminy i potwierdzone kwoty brutto. Pytanie i zgłoszenie trafiają do właściwej inwestycji. Koszty, marża, nieudostępnione dokumenty i dziennik wewnętrzny pozostają w panelu.
- Serwis zapisuje model, numer seryjny, terminy, źródło warunków gwarancji, materiały i koszty napraw. Karta i protokół PDF korzystają z zapisanych danych. Terminy wizyt i przeglądów są widoczne w kalendarzu.
- Rejestr postępowań obsługuje dokumenty, checklistę, konkurencyjne oferty wprowadzone ręcznie i RMS. Konwersja wygranej utrwala dane w jednej realizacji. Termin postępowania jest widoczny w kalendarzu.
- Przeszły testy PHP i Chromium. Sprawdzono izolację plików między realizacjami, wygaśnięcie przez unieważnienie, zapis zgłoszenia z telefonu, naprawę i konwersję przetargu. Podgląd na porcie 3000 odpowiada.

## 1007.6 — role, bezpieczeństwo i powiadomienia

- Migracja 1007.6 zachowuje konta administratorów i przypisuje właściciela. Panel pozwala zarządzać kontami, blokadą i uprawnieniami modułowymi. Monter i serwisant mają dodatkowe ograniczenia do przypisanych rekordów. Klient korzysta z osobnego czasowego dostępu do inwestycji.
- Kontrole w PHP obejmują trasy, operacje formularzy, API i pobieranie plików. Ustawienia konta oferują zmianę hasła, opcjonalne TOTP i jednorazowy reset. Dziennik logowań rejestruje powodzenia, odmowy i ograniczenia prób.
- Powiadomienia są obliczane po logowaniu i ręcznie. Zadanie `app/erp/cron.php` może je odświeżać. Wysyłka podsumowania przez SMTP jest dostępna ręcznie lub z flagą `--mail` w CRON.
- Panel ma zwijane grupy nawigacji, wyszukiwanie uwzględniające uprawnienia, sortowanie tabel i jasny oraz ciemny motyw.
- Testy PHP i Chromium przeszły. Sprawdzono role, odmowę dostępu do finansów, plików i API z konta magazyniera, reset jednokrotnego użytku, odrzucenie ponownego użycia TOTP, wyszukiwanie i powiadomienia. Skrypt CRON uruchomił się lokalnie bez błędów. Podgląd na porcie 3000 odpowiada.

## 1007.7 — regresja, optymalizacja i wydanie

- Migracja 1007.7 dodaje trzy indeksy do zapytań i raportów sprzedażowych. Sprawdzono ponowienie po przerwaniu po wykonaniu DDL.
- Zweryfikowano instalator HTTP, migrację z Build 1006, pakiety PHP 8.2 i 8.4 oraz pełne scenariusze przeglądarkowe. Szczegóły są w [raporcie testów](build-1007-tests.md).
- [Instrukcja home.pl](build-1007.md) opisuje instalację, aktualizację FTP, migrację, CRON i powrót do Build 1006.
- Kod wydania, archiwa FTP, materiały z testów oraz kopia Git Bundle należą do [wydania build-1007](https://github.com/kogonowski52-png/autofence/releases/tag/build-1007).
