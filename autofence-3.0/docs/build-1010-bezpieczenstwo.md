# Audyt bezpieczeństwa AutoFence Build 1010

Audyt objął kod i żądania do odizolowanych instancji z danymi testowymi. Kopia Apache 2.4 korzystała z TLS, PHP 8.4 i MariaDB 11.4. PHP 8.2 sprawdzono w instalatorze i testach obliczeń oraz MySQL przez PDO. Działająca domena była źródłem audytu odczytowego treści.

| Obszar | Sprawdzenie |
| --- | --- |
| Sesje PHP | Niedostępna systemowa ścieżka sesji. Apache utworzył `storage/sessions` jako `www-data` z trybem `0700` i pliki sesji z `0600`. Sprawdzono flagi Secure, HttpOnly i SameSite. Adresy URL nie przenoszą identyfikatora sesji. |
| Niedostępność sesji | Tryb `0755` wywołał HTTP 503 z `no-store`, czytelnym komunikatem i zapisem w dzienniku. Publiczna strona główna zwróciła HTTP 200. |
| Konfiguracja i pliki | Apache zwrócił HTTP 403 dla katalogu sesji oraz prywatnych plików konfiguracji, kodu, SQL i dokumentacji. Instalator usuwa jednorazowy klucz po powodzeniu i zwraca HTTP 410 po zamknięciu. |
| Logowanie i role | Testy ERP obejmują reset jednorazowy, TOTP, uprawnienia tras i danych. Logowanie liczy próby według źródła i konta. Sesja admina wymaga dopasowania stanu konta. |
| Formularze i CMS | Żądanie logowania bez CSRF zwróciło HTTP 403. Przetestowano ucieczkę znaczników w CMS, status szkicu i kontrolę publikacji. Renderowanie przechodzi przez mechanizmy kodowania HTML i reguły CSP. |
| Dane MySQL | Zapisy i odczyty wejść użytkownika korzystają z parametrów PDO. Stałe nazwy tabel oraz wybory sortowania mają określone zbiory dopuszczalnych wartości. |
| Załączniki | Sprawdzono zdjęcie i PDF z formularzy, zapis materiału w CRM i pobranie dokumentów z uprawnieniami. Typy i rozmiary plików są walidowane po stronie serwera. Dostęp do plików kontroluje aplikacja. |
| Oferty i strefa klienta | Testy ERP objęły izolację klientów, zatwierdzone udostępnianie dokumentów i uprawnienia montera. Odpowiedzi prywatnych tras używają `no-store` i `noindex`. |
| SMTP | Test użył skrzynki przechwytującej w sieci środowiska testowego, z adresami `example.test`. |
| Importy i analityka | Przegląd CSV ujawnia błędy przed zapisem. Formularze analityczne używają zweryfikowanej zgody, potwierdzenia zapisu i ograniczonych pól bez danych osobowych. |
| Migracja | Kopie stanów utworzone kodem Build 1008 i 1009 zachowały wiersze wszystkich 76 istniejących tabel danych po migracji `1010.5`. Ponowne wywołanie nie wykonało zmian. |

Migracja tworzy tabele artykułów i historii. Testy zachowania danych obejmują administratora, klienta, zapytanie, ofertę, załącznik, magazyn, produkcję, rozliczenie, dokumenty, katalog i konfigurację SEO. Konfiguracje środowisk testowych, skrzynka SMTP, pliki sesji oraz kopie stanów bazy są lokalnymi materiałami testowymi. Paczki tworzy się ze śledzonych plików Git.

Weryfikacja rzeczywistych ustawień współdzielonego hostingu, limitów MySQL i reguł przekierowań konta następuje podczas autoryzowanego wdrożenia przez właściciela. Wydanie zawiera instrukcję sprawdzenia i cofnięcia aktualizacji.
