# Audyt po zmianach w Build 1008

Porównanie dotyczy podglądu Cloud z katalogiem demonstracyjnym i osobnej lokalnej instancji PHP CGI z kanoniczną domeną oraz czystymi danymi w trybie produkcyjnym. Serwis publiczny autofence.pl i dane Search Console były niedostępne z tego środowiska.

| Obszar | Wynik |
| --- | --- |
| Podgląd Cloud | 182 odpowiedzi 200 dla adresów odkrytych z nawigacji i paginacji. 172 adresy HTML bez parametrów miały noindex. Mapa zwracała 404, a robots.txt blokował całą witrynę. |
| Tryb produkcyjny w lokalnym CGI | 84 adresy HTML, 60 kwalifikujących się do sitemap i 24 z noindex, w tym pusty katalog i kategorie. Każdy z 60 adresów mapy był osiągalny od strony głównej, zwracał 200 i wskazywał właściwy canonical. |
| Nagłówki i metadane | Jeden H1 na sprawdzonych publicznych stronach. Brak duplikatów title i meta description w trybie produkcyjnym na badanej bazie. 18 realizacji ma odrębne opisy. |
| Linki i obrazy | Crawl nie znalazł błędnych publicznych odsyłaczy. Sprawdzone znaczniki img miały ALT oraz szerokość i wysokość. Pusty ALT pozostał przy obrazach dekoracyjnych. |
| HTTP | Potwierdzono poprawne przekierowanie końcowego ukośnika i /index.php, obsługę skonfigurowanego 301, odpowiedź 404, odpowiedź 410 oraz odrzucenie pętli w oddzielnej konfiguracji testowej. |
| Sitemap | Indeks grupuje usługi, produkty, realizacje i miejscowości. Grupa produktów pojawiła się w teście z zatwierdzonym kompletnym produktem. Demonstracje, niezatwierdzone produkty i szkice pozostały poza mapą. Daty lastmod wynikają z rzeczywistych zapisów. |
| Dane strukturalne | Rozpoznano Organization, WebSite, WebPage, ImageObject, BreadcrumbList, Service, FAQPage i Article. Product i Offer mają osobne warunki kwalifikacji. Stabilne ID firmy jest wspólne dla wszystkich stron. |
| Prywatność | Blokady indeksowania, brak canonical i no-store dla prywatnych ofert, strefy klienta, resetu hasła i planów. Dostęp do nieopublikowanych zdjęć zależy od autoryzacji katalogu. |
| Pozyskiwanie klientów | Test potwierdził zapis formularza w CRM, zapis UTM po zgodzie na statystykę i jednorazową emisję konwersji po sukcesie w przechwyconym transporcie Google. |
| Dostępność | Sprawdzono klawiaturę, fokus menu, zamknięcie dialogu zgód, przypisanie etykiet i brak poziomego przewijania w 12 widokach mobilnych. Planer i konfigurator zachowały widok 2D bez WebGL. |
| Instalacja i aktualizacja | Czysta instalacja HTTP, zamknięcie instalatora, dostęp właściciela oraz migracja z zapytaniem, ofertą, plikiem, kontem i katalogiem z Build 1007. |
| Regresja | Zestawy PHP 8.2 i 8.4 obejmują konfiguratory, JONIEC, planer, katalog, sprzedaż i ERP. Test współbieżności tworzy osiem unikatowych numerów ofert. Przeglądarki sprawdziły eksporty, oferty, CRM, role, SMTP, strefę klienta i pozostałe moduły ERP. |

Porównanie mobilne oraz metoda pomiaru znajdują się w raporcie wydajności. Lista adresów indeksowalnych pochodzi z lokalnej konfiguracji produkcyjnej. Zatwierdzenia produktów, miejscowości i dodatkowe przekierowania w bazie właściciela mogą zmienić wykaz.
