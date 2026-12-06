# AutoFence 3.0 Build 1010

## Wybór paczki

| Instalacja | Plik |
| --- | --- |
| Nowa instalacja na oddzielnej bazie | `AutoFence-Build-1010-instalacja.zip` |
| Aktualizacja działającego Build 1008 | `AutoFence-Build-1010-aktualizacja-z-1008.zip` |
| Aktualizacja działającego Build 1009 | `AutoFence-Build-1010-aktualizacja-z-1009.zip` |

Paczki zaczynają się od katalogu głównego aplikacji. Przed rozpakowaniem porównaj SHA-256 pobranego pliku z `SHA256SUMS`. Do odtworzenia repozytorium i jego historii służy `AutoFence-Build-1010.bundle`. [Wydanie GitHub](https://github.com/kogonowski52-png/autofence/releases/tag/build-1010)

## Aktualizacja FTP i migracja

1. Sprawdź bieżący build w panelu. Zapisz aktualne ustawienia PHP, domeny i trybu indeksowania w Centrum SEO. Wykonaj kopię katalogu aplikacji wraz z plikami ukrytymi i pełny eksport dotychczasowej bazy przez phpMyAdmin. Przechowuj kopie poza katalogiem publicznym.
2. Rozpakuj paczkę dla bieżącego buildu. Przez FTPS lub menedżer plików wgraj zawartość do katalogu z bieżącym `index.php`. Użyj nadpisywania plików z paczki i wyłącz usuwanie plików podczas synchronizacji. Zachowaj `config/local.php`, `config/smtp.local.php`, katalog `storage` z mediami, sesjami i uprawnieniami oraz bazę MySQL. Z paczki wgraj również ukryte pliki `.htaccess`.
3. Jeśli główny `.htaccess` na hostingu zawiera lokalny wybór wersji PHP lub inne dyrektywy konta, przenieś uzgodnione dyrektywy z kopii do nowej wersji. Zachowaj blokady dostępu do plików prywatnych oraz reguły HTTPS dla głównej domeny. Sprawdź działanie certyfikatu, a następnie kod 301 z HTTP do HTTPS.
4. Zaloguj się do `/administracja` dotychczasowym kontem. Uruchom oczekujące migracje operacją panelu. Konto MySQL musi mieć uprawnienia do tworzenia tabel. W `af_migrations` pojawi się `1010.5`. Ta migracja tworzy tabele poradników i historii zmian. Dotychczasowy instalator pozostaje zamknięty dla zainstalowanej witryny.
5. Sprawdź logowanie, kategorię katalogu, przykładową ofertę, konfigurator, planer, formularz kontaktowy i panel CRM. Sprawdź również zapisaną konfigurację SMTP, produkcyjny tryb SEO, `robots.txt`, `sitemap.xml` oraz docelowe canonical.
6. Sprawdź odmowę dostępu do `/storage/sessions/` i `/config/local.php`. PHP przy pierwszej sesji tworzy `storage/sessions` z prawami `0700`. Jeśli katalog istnieje, zapewnij odczyt, zapis i dostęp do katalogu dla użytkownika PHP. Przy odmowie sesji klienci panelu otrzymają HTTP 503, a komunikat diagnostyczny będzie w logu PHP.

W próbach aktualizacji z Build 1008 i 1009 porównano wiersze 76 istniejących tabel danych po migracji. Sprawdzono dotychczasowe konto, ustawienia indeksowania, wpisy CRM, oferty, pliki, katalog, magazyn, produkcję i finanse. Produkcyjna baza pozostaje pod kontrolą właściciela. [Raport testów](build-1010-testy.md) · [Raport bezpieczeństwa](build-1010-bezpieczenstwo.md)

## Czysta instalacja

Użyj pełnego ZIP-a i czystej bazy. Przypisz HTTPS do katalogu aplikacji. Sprawdź PHP 8.2–8.4, PDO MySQL oraz zapis do `config` i `storage`. Instrukcja README opisuje jednorazowy klucz `config/setup-key.php`, test połączenia, dane administratora i uruchomienie instalatora. Po instalacji skonfiguruj administratora danych formularza, zatwierdzone ceny, SMTP i indeksowanie. [Instrukcja instalatora](../README.md#wdrożenie-na-homepl)

## Przywrócenie poprzedniego buildu

1. Przed cofnięciem zachowaj dodatkową kopię bieżących plików i bazy. Ustal, czy od aktualizacji zapisano nowe oferty, zgłoszenia, media lub wpisy CMS.
2. Przywróć kod poprzedniego buildu i właściwe reguły `.htaccess` z kopii. Zachowaj działające ustawienia lokalne, kopię mediów i sesji oraz dane MySQL. Modyfikacje `1010.5` są addytywne. Przy prostym cofnięciu kodu dodatkowe tabele mogą pozostać w bazie.
3. Jeżeli konieczne jest odtworzenie całej bazy, zaimportuj zweryfikowaną kopię najpierw do oddzielnej bazy i odtwórz transakcje zapisane po jej wykonaniu. Przełącz konfigurację dopiero po weryfikacji. Kopia bez późniejszych dopisów może utracić te dane.
4. Sprawdź logowanie, publikacje, kontakt i indeksowanie. Build 1008 ma pierwotną obsługę sesji, więc zweryfikuj realny katalog sesji na hostingu. Jeśli kopia robocza Build 1009 jest dostępna, zawiera już poprawkę `storage/sessions`.

## Dokumentacja i pliki

- Raporty [SEO](build-1010-seo.md), [podobieństwa](build-1010-podobienstwo.md), [kanibalizacji](build-1010-kanibalizacja.md) i [wydajności](build-1010-wydajnosc.md).
- Dane [pełny CSV](build-1010-seo.csv), [frazy](build-1010-frazy.csv), [przekierowania](build-1010-przekierowania.csv), [strony publiczne](build-1010-opublikowane.txt), [adresy sitemap](build-1010-sitemap.txt) i [szkice](build-1010-szkice.csv).
- Instrukcja [Centrum SEO, Google Search Console i Google Business Profile](build-1010-google.md).
- Pakiety [48 zrzutów i raporty](https://github.com/kogonowski52-png/autofence/releases/tag/build-1010).
