# AutoFence 3.0 Build 1007 na home.pl

## Nowa instalacja

1. Przypisz domenę z HTTPS do katalogu aplikacji. Wybierz PHP 8.2–8.4 z PDO MySQL i sesjami. OpenSSL jest potrzebny do TLS i opcjonalnego TOTP. GD przydaje się przy osadzaniu WebP w PDF. Skonfiguruj logowanie błędów PHP i wyłącz ich wyświetlanie.
2. Utwórz pustą bazę MySQL lub zgodną MariaDB. Konto stosujące migrację potrzebuje prawa tworzenia tabel i indeksów. Zachowaj dane połączenia w menedżerze haseł.
3. Rozpakuj `AutoFence-Build-1007-instalacja.zip`. Wgraj zawartość do głównego katalogu witryny przez FTP lub menedżer plików wraz z ukrytymi plikami `.htaccess`. Zapewnij PHP możliwość zapisu w `config/` i `storage/`. Sprawdź odmowę dostępu do plików w `config/`, `database/`, `storage/`, `app/` i `tests/` przez HTTP.
4. Utwórz lokalnie `config/setup-key.php` zawierający `<?php return 'LOSOWY_KLUCZ_Z_MENEDZERA_HASEL';` i wgraj go przez FTP. Wygeneruj co najmniej 24 losowe znaki. Otwórz `/instalator`, sprawdź bazę, wpisz adres HTTPS i dane administratora. Instalacja usuwa klucz i zamyka instalator.
5. Zaloguj się do `/administracja`. Pierwszy administrator pełni rolę właściciela. Uzupełnij rzeczywiste dane firmy, cenniki i SMTP. Ustaw `quote_operator` oraz `quote_contact` w `config/local.php` przed włączeniem formularza produkcyjnego. Indeksowanie po instalacji jest wyłączone.

## Aktualizacja FTP z Build 1006

1. Zaplanuj przerwę w zapisie danych. Zrób kopię katalogu domeny i eksport bazy w phpMyAdmin. Sprawdź, czy archiwum zawiera `config/local.php`, ewentualny `config/smtp.local.php` oraz pliki z `storage/`. Zachowaj je w miejscu prywatnym.
2. Rozpakuj `AutoFence-Build-1007-aktualizacja.zip`. Wgraj pliki do głównego katalogu domeny, łącząc katalogi. Paczka zawiera nowe i zmienione pliki projektu. Zachowaj własną konfigurację, zdjęcia, dokumenty i reguły hostingu.
3. Zaloguj się dotychczasowym kontem. W **Ustawienia sprzedaży → Migracje bazy** lub bezpośrednio w `/administracja?modul=migracje` wybierz **Zastosuj oczekujące migracje**.
4. Sprawdź wersje `1007` oraz `1007.2` do `1007.7`. Migracje dodają tabele i indeksy z zachowaniem dotychczasowych danych. Po przerwaniu można je ponowić w tym samym panelu. Pierwsze istniejące konto administracyjne otrzymuje rolę właściciela. Pozostałe pozostają kontami administracyjnymi.
5. Sprawdź tę samą ofertę i jej wersję, zapisany prywatny link, produkt z galerią, dane klientów i planer. Skontroluj konto montera oraz prywatny link klienta na próbnym zleceniu przed udostępnieniem panelu zespołowi.

## Powiadomienia i zadanie CRON

Powiadomienia są uzupełniane po zalogowaniu i po wybraniu **Odśwież** w centrum powiadomień. Przycisk **Wyślij podsumowanie na mój e-mail** korzysta z SMTP ustawionego w panelu. Możesz używać tych funkcji także na planie bez CRON.

Jeżeli hosting udostępnia zadania okresowe, skonfiguruj wywołanie PHP CLI. Zastąp ścieżki wartościami z panelu hostingu. Dla automatycznej wysyłki do aktywnych kont dodaj `--mail` dopiero po sprawdzeniu SMTP na skrzynce testowej.

```sh
/sciezka/do/php /sciezka/do/domeny/app/erp/cron.php
/sciezka/do/php /sciezka/do/domeny/app/erp/cron.php --mail
```

Skrypt drukuje liczbę obsłużonych wpisów lub błędów. Wyjście zapisz poza katalogiem publicznym. Plik CLI znajduje się pod chronioną ścieżką `app/`.

## Ustawienia i dostęp

Właściciel nadaje role i ewentualne uprawnienia indywidualne. Konta monterów tworzy w kartach pracowników. Monter widzi przydzielone realizacje, a serwisant zgłoszenia przypisane do jego konta. Ustawienia własnego konta obejmują zmianę hasła i dobrowolny TOTP. Jednorazowy link resetowania przekaż użytkownikowi prywatnym kanałem.

Klient otrzymuje link do własnej realizacji. Udostępnij wyłącznie zatwierdzone zdjęcia i dokumenty. Warunki gwarancji zapisuj na podstawie faktycznego dokumentu. Stan magazynowy i koszt ewidencyjny służą do kontroli operacyjnej. Finanse ewidencjonują realizacje, bez faktur VAT i KSeF.

## Powrót do Build 1006

1. Wstrzymaj zapisy. Zrób dodatkową kopię aktualnej bazy i plików Build 1007. Zachowaj je do uzgodnienia operacji wykonanych od aktualizacji.
2. Przywróć komplet plików z kopii Build 1006 albo z tagu `build-1006`. Zachowaj zgodną konfigurację produkcyjną. Nowych adresów aplikacji nie udostępniaj użytkownikom po przywróceniu plików.
3. Jeżeli przywracasz bazę, zaimportuj eksport sprzed aktualizacji do oddzielnej bazy. Sprawdź ją i przełącz połączenie po uzgodnieniu zapisów dokonanych po kopii. Migracje 1007 są addytywne. Przywrócenie kopii bazy cofa dane do momentu wykonania kopii.
4. Sprawdź formularz publiczny, katalog, wersje ofert i konto administratora. Zweryfikuj produkcyjny SMTP przy użyciu próbnej skrzynki.

## Testy deweloperskie

Pakiety PHP `tests/estimates.php`, `tests/joniec.php`, `tests/planner.php`, `tests/catalog.php` i `tests/sales.php` można uruchomić bez danych produkcyjnych. `tests/erp.php config/local.php` i `tests/sales-concurrency.php config/local.php` wymagają odrębnej bazy demonstracyjnej. Test ERP tworzy losowy schemat roboczy wewnątrz demonstracyjnej instancji MariaDB i usuwa go po zakończeniu.

Testy przeglądarkowe uruchamia się z katalogu projektu. Wymagają Chromium i Playwright Core. Ustaw `AF_URL`, `AF_ADMIN_JSON` oraz `AF_PLAYWRIGHT` stosownie do testu. `tests/install-browser.cjs` używa `AF_INSTALL_JSON` z danymi specjalnie przygotowanej pustej bazy. Testy SMTP mogą korzystać z lokalnego `tests/smtp-capture.py`. Dane testowe i konfiguracja lokalna pozostają poza repozytorium i paczkami.
