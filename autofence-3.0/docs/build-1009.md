# AutoFence 3.0 Build 1009

## Aktualizacja Build 1008 na home.pl

1. Wykonaj kopię katalogu domeny wraz z plikami ukrytymi i pełny eksport MySQL. Zapisz bieżący stan indeksowania z centrum SEO.
2. Rozpakuj paczkę aktualizacyjną i wgraj jej zawartość do głównego katalogu aplikacji w trybie nadpisywania plików z paczki. Zachowaj `config/local.php`, `config/smtp.local.php`, katalog `storage` i istniejącą konfigurację domeny. W kliencie FTP wyłącz usuwanie plików z serwera w ramach synchronizacji. Paczka nie wymaga usuwania plików Build 1008.
3. PHP utworzy `storage/sessions` przy pierwszym żądaniu korzystającym z sesji. Jeśli konto PHP nie może tworzyć katalogów w `storage`, zapewnij zapis dla PHP i ustaw uprawnienia `0700` dla `storage/sessions`. Właścicielem katalogu musi być konto, które uruchamia PHP. Reguły w głównym `.htaccess` i w `storage/.htaccess` blokują dostęp HTTP do plików prywatnych. Sprawdź odmowę dostępu do `/storage/sessions/` i `/config/local.php` przed otwarciem panelu.
4. Zaloguj się istniejącym kontem. Sprawdź ponowne otwarcie panelu w tej samej przeglądarce, formularz wyceny, próbkę opublikowanych treści i zgodność trybu indeksowania z kopią. Sesje z dotychczasowego katalogu wygasną podczas zmiany ścieżki. Niezapisywalny lub dostępny dla innych kont katalog sesji spowoduje komunikat HTTP 503 na trasach korzystających z sesji. Dziennik PHP poda przyczynę.
5. Build 1009 korzysta z istniejących tabel Build 1008 i nie wymaga migracji przy aktualizacji z pełnego Build 1008. Konto, hasło, 2FA, opublikowane ceny i tryb indeksowania pozostają w tej samej bazie lub lokalnych ustawieniach.

Przy nowej instalacji użyj pełnego ZIP-a i procedury instalatora z README. Wgraj również oba pliki ochronne `.htaccess`. Cofnięcie samego kodu do Build 1008 przywróci jego sposób obsługi sesji. Zrzut bazy służy do odtworzenia danych tylko w uzgodnionym oknie i z uwzględnieniem zmian wykonanych od czasu kopii. [Wymagania i instalator](../README.md)

## Publikacja i rozwój serwisu

Moduł **Produkty** pokazuje podgląd pozycji kwalifikujących się do zatwierdzenia, w tym zdjęcie, treść, cenę i koszt robocizny. W **Centrum SEO → Miejscowości** podgląd pokazuje dane trasy i treść. Miejscowość najpierw zapisz jako szkic lub do weryfikacji. Można zatwierdzić do 20 zaznaczonych rekordów. Zmiana któregokolwiek rekordu od otwarcia podglądu powoduje odrzucenie całej partii. Poszczególne pozycje można nadal edytować i publikować dotychczasowym sposobem.

Indeks `/sitemap.xml` wskazuje mapy usług, poradników, katalogu, realizacji i miejscowości. Kategorie z kwalifikującymi się produktami są w mapie katalogu. Produkty wymagają opublikowania, zatwierdzenia oraz kompletu treści i zdjęcia. Miejscowości wymagają opublikowania, potwierdzenia obsługi i danych trasy zgodnych z regułami centrum SEO. Przekierowania, alternatywne adresy kanoniczne i strony oznaczone `noindex` są wyłączane z map. Przy wyłączonym indeksowaniu mapa pozostaje niedostępna.

Rozbudowa do 300–400 adresów korzysta z obecnych modeli usług, przewodników, kategorii i produktów, lokalizacji oraz realizacji. Każda strona powinna odpowiadać na odrębną potrzebę i zawierać dowody użyteczne dla klienta, np. warunki doboru, szczegóły pomiaru, udokumentowany parametr, zdjęcie albo konkretny przykład. Rozbudowę prowadź od pytań o pomiar, bramy i koszty, a kolejne tematy dobieraj z zachowanej mapy tematycznej. Łącz poradniki z ofertą, narzędziami i realizacjami. Przed każdą partią sprawdź adresy i dostępność treści, a po publikacji porównaj stan sitemap z raportem w centrum SEO. [Mapa 90 tematów](build-1009-plan.md)

Podstrony JONIEC korzystają z tych samych wymiarów i mapy daszków co konfigurator. Karty wskazują dokumentację konkretnej serii. ROMA Classic jest opisana jako seria archiwalna. Zdjęcie przedstawia przykład konstrukcji murowanej z przęsłami. [Dokumentacja wymiarów JONIEC i źródła](joniec.md)
