# AutoFence Build 1007 — postęp

## Audyt Build 1006

- Punktem wyjścia jest commit `6d0cfb9bd8282414069de5dccf66f5f6aca739aa`. Wskazują na niego zdalna gałąź `main` i tag `build-1006`.
- Utworzono i zweryfikowano na GitHubie gałąź `development/build-1007`.
- Aplikacja działa wewnątrz instancji na porcie 3000 z PHP 8.4 i osobną bazą demonstracyjną MariaDB 11.8. Instancja udostępnia portal SSH. Podgląd HTTP na porcie 3000 wymaga skonfigurowania portalu przez właściciela środowiska.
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

## Otwarte podetapy

1. **1007.1** — dashboard, CRM, Kanban i zadania.
2. **1007.2** — kalendarz, pomiary, realizacje i ekipy montażowe.
3. **1007.3** — produkcja, magazyn, dostawcy i zamówienia.
4. **1007.4** — finanse, rentowność i dokumenty PDF.
5. **1007.5** — strefa klienta, serwis i przetargi.
6. **1007.6** — użytkownicy, uprawnienia, powiadomienia i bezpieczeństwo.
7. **1007.7** — pełna regresja, weryfikacja migracji i nowej instalacji, optymalizacja, instrukcje home.pl, pakiety instalacyjne i aktualizacyjne, zrzuty, dokumenty, Git Bundle i wydanie GitHub.
