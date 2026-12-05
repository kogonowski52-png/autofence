# Audyt przed zmianami w Build 1008

Porównanie wykonano na kopii commitu 65d64b4 w środowisku testowym z włączonym indeksowaniem dla lokalnego testu i danymi demonstracyjnymi. Baza odzwierciedlała stan katalogu w teście. Proxy odpowiedziało 403 na połączenie z domeną produkcyjną. Raport nie określa stanu wdrożenia, indeksu, wyników wyszukiwania ani ruchu domeny. Search Console i statystyki rzeczywistych użytkowników były niedostępne.

| Sprawdzenie | Wynik |
| --- | --- |
| Crawl katalogu, narzędzi, galerii, poradników i adresów diagnostycznych | 164 odpowiedzi. 158 miało status 200, pięć 404 i jedna 410. |
| HTML i indeksowanie | 152 strony HTML w badanym zestawie. Stara mapa obejmowała 38 adresów. Wszystkie zwróciły 200 i brak noindex w tej konfiguracji. |
| Title i nagłówki | Każdy zbadany dokument HTML miał jeden H1. Wśród indeksowalnych adresów tytuły były unikatowe. Sekcje audytu zapisano ze ścieżkami i nagłówkami do H6. |
| Meta description | Wszystkie indeksowalne strony miały opis. 19 realizacji używało wspólnego opisu. |
| Linkowanie | Z każdego z 38 adresów mapy można było dotrzeć przez linki od strony głównej. Narzędzia i sekcje oferty dominowały w nawigacji. Brakowało odrębnych ścieżek do cennika i zweryfikowanego obszaru działania. |
| Canonical i zapytania URL | Canonical pochodził z konfiguracji środowiska. Filtrowanie katalogu, parametry konfiguratora i ustawienie planera zwracały noindex. Końcowy ukośnik na publicznej trasie mógł zwrócić tę samą treść. |
| Robots i mapa | Mapa była pojedyncza i nie zawierała lastmod. Tryb indeksowania był flagą w konfiguracji. Zgłoszenie, oferty i strefa klienta miały odrębne reguły. |
| Przekierowania i błędy | Router obsługiwał przekierowania 301 z konfiguracji bez sprawdzenia celu lub pętli. Błędne adresy i wycofana strona zwracały odpowiednio 404 i 410. |
| Produkty | Mapa kwalifikowała produkty według statusu published. Odrębne zatwierdzenie i kompletność nie wpływały na kwalifikację w kodzie. |
| Prywatność | Syntetyczne nieprawidłowe linki oferty i strefy klienta zwracały 404 oraz noindex, nofollow, noarchive, nosnippet. Nieprawidłowy publiczny link do projektu planera zwracał 404. |
| Dane strukturalne | Rozpoznano Organization, WebSite, BreadcrumbList i Product. Brakowało wspólnego identyfikatora danych firmy, a stara lista obszaru w Organization nie rozróżniała zatwierdzeń miejscowości. |
| Zdjęcia i dostępność | Wszystkie sprawdzone znaczniki img miały atrybut alt. 1099 wystąpień miało pustą wartość, w tym dekoracyjne zdjęcia w menu powtarzanym na każdej stronie. Dwa znaczniki nie miały obu wymiarów. Były link pomijania menu, etykiety pól i mobilny przełącznik nawigacji. |
| Formularze | Istniał główny formularz, tryb kontaktu i przekazywanie konfiguracji, koszyka lub realizacji. Brakowało odrębnych formularzy dla pomiarów, firm i generalnych wykonawców oraz raportu źródeł. |
| Intencje | Łomżę wskazywała strona główna, a narzędzia liczyły koszty, produkty i geometrię. Mapa fraz przypisuje osobno dobór usługi, kalkulację, porównanie i dojazd. |

## Pomiary mobilne

Chromium 156.0.8078.79, 390 × 844, DPR 2, CPU 4×, opóźnienie 70 ms, pobieranie 200 kB/s, wysyłanie 93,75 kB/s. Mediany trzech zimnych wejść. Czas interakcji to laboratoryjny Event Timing po otwarciu mobilnej nawigacji. INP użytkowników i dane CrUX były niedostępne.

| Adres | LCP | CLS | Interakcja | Transfer |
| --- | ---: | ---: | ---: | ---: |
| / | 3140 ms | 0,00472 | 56 ms | 774 739 B |
| /konfigurator | 964 ms | 0 | 48 ms | 283 151 B |
| /planer-ogrodzenia | 980 ms | 0,00008 | 48 ms | 290 811 B |
| /katalog | 2988 ms | 0,00074 | 40 ms | 570 472 B |

Kandydatami do dalszej optymalizacji są pierwsze zdjęcie i fonty strony głównej, zasoby pobierane przez kartę katalogu oraz odroczenie 3D na ekranie narzędzi. Próby są odtwarzalne skryptem tests/seo-performance.cjs.
