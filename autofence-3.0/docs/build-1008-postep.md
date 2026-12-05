# Postęp Build 1008

| Etap | Zakres | Weryfikacja |
| --- | --- | --- |
| 1008.1 | Audyt bazowy, mapa fraz, canonical, metadane, sitemap, robots, przekierowania i tryby indeksowania | Test reguł SEO, składni PHP, odczyt nagłówków i statusów w podglądzie oraz w lokalnym PHP CGI z trybem produkcyjnym oraz testy regresji PHP |
| 1008.2 | Strona główna, 17 stron usług, 5 konfiguratorów z treścią HTML, karty produktów i cennik zatwierdzonych stawek | Chromium bez JavaScript i WebGL, 7 zestawów testów PHP oraz zatwierdzenie i wycofanie stawki w osobnym środowisku CGI |
| 1008.3 | Obszar działania, rejestr 28 miejscowości, 21 szkiców i rozwinięcie 18 kart realizacji | Test wyszukiwania i formularza, blokada niezatwierdzonej miejscowości, unikatowe opisy realizacji i produkcyjne mapy XML w lokalnym CGI |
| 1008.4 | Centrum SEO z wersjonowaniem treści, przekierowaniami, audytem i opcjonalnym importem Search Console | Chromium w oddzielnej bazie, test zapisu i przywracania treści, canonical, 301, rejestracji 404 bez parametrów oraz importu testowego CSV |
| 1008.5 | Formularze pomiaru, kontaktu, firm i wykonawców, atrybucja CRM, zgody oraz tagi Google | Chromium w oddzielnej bazie, transport Google przechwycony na potrzeby testu, brak żądań przed zgodą, jedno zdarzenie po zapisie, odrzucenie ponowienia i odczyt UTM w CRM |
| 1008.6 | Optymalizacja zdjęć, statyczny cache, uprawnienia do zdjęć, dostępność i regresje | Crawl podglądu i CGI, pomiary mobilne, PHP 8.2 i 8.4, instalacja oraz migracja z Build 1007 |
| 1008.7 | Instrukcje SEO i wdrożenia, plan 90 poradników, raporty i zrzuty | 30 zrzutów z działającej aplikacji, wykaz 60 adresów z lokalnego trybu produkcyjnego i kontrola plików wydania |
