# Raport regresji AutoFence Build 1010

Testy wykorzystują instancje z danymi demonstracyjnymi lub samodzielnymi danymi kontrolnymi. Przeglądarki i programy testowe działają po stronie Cloud. Aplikacja produkcyjna używa PHP, bazy MySQL lub MariaDB, lokalnych zasobów HTML, CSS i JavaScript.

| Obszar | Wynik |
| --- | --- |
| PHP 8.2.36 i PHP 8.4.28 | Na obu wersjach przeszły testy wyceny, systemów JONIEC (11/11), geometrii i wyceny planera (26/26), katalogu, sprzedaży, technicznego SEO, jakości, migracji z Build 1007 oraz ERP. Przeprowadzono lint 210 plików PHP. |
| Planer w Chromium | 17/17 scenariuszy, w tym 2D i 3D, siedem szablonów, geometria 500 m, animacje bram, PDF/PNG/CSV, udostępnianie, wycena w formularzu, telefon i tryb bez WebGL. |
| Sprzedaż i SMTP | Zapytanie z fotografią, CRM, warianty, dziewięć PDF, odpowiedź klienta, unieważnienie linku, ceny historyczne, trzy tryby RMS, rozkrój, wysyłka do lokalnej skrzynki SMTP i powiadomienia. Osiem równoległych zapisów otrzymało unikatowe numery ofert. |
| ERP i autoryzacja | CRM, pomiar, monter, zlecenia, harmonogram, produkcja, zapotrzebowanie, dostawcy, magazyn, zakup, rozliczenia, szablony dokumentów, serwis, klient i przetargi. Testy PHP sprawdziły uprawnienia właściciela, administratora, handlowca, kosztorysanta, warsztatu, magazynu, serwisu, montera i klienta, reset jednorazowy i TOTP. |
| Katalog i panel | Filtry, wyszukiwanie, ulubione, porównywarka, koszyk z przeliczeniem ceny, media, produkt, wariant, CSV i reguły indeksowania. Wcześniejszy przegląd sprawdził wejście do 41 modułów, motyw, marki i 35 kombinacji panelu i rozmiaru. |
| Publikacja i CMS | Podgląd zbiorczy, odrzucenie nieaktualnego podglądu z wycofaniem całej partii, ponowienie i publikacja dwóch produktów oraz dwóch miejscowości. Sprawdzono szkic CMS, podgląd, harmonogram, publikację, ucieczkę znaczników i powrót do szkicu. |
| Kontakt i konwersje | Formularze kontaktu, zamówienie pomiaru, lokalizacja, usługa, PDF i źródło w CRM. W instancji bez trybu demonstracyjnego przeszły kontrola zgód przed tagami, odrzucenie błędnego formularza i jednokrotna konwersja pomiaru z UTM. Transport Google przechwycono w Chromium. |
| Witryna i SEO | 43 usługi, pięć konfiguratorów, lokalny obszar obsługi, 31 miejscowości, osiem podstron miasto + usługa. Sprawdzono canonical, 18 przekierowań, 404, sitemap z dopuszczeniem produktu i archiwizacją oraz import i porównanie okresów w Search Console. |
| Dostępność i rozmiary | Nawigacja klawiaturą, etykiety, fokus i zgody. Widoki reprezentatywne przeszły sprawdzenie na szerokościach 320, 375, 390, 768, 1024, 1440 i 1920 px. Zapisano 48 rzeczywistych zrzutów. |
| Instalacja | Czysta baza na PHP 8.2, test połączenia, instalacja, zamknięcie instalatora, logowanie i potwierdzony dostęp właściciela. |
| Aktualizacja | Uruchomiono schematy rzeczywistych commitów Build 1008 i Build 1009, zasilono je danymi kontrolnymi, wykonano migrację `1010.5` i powtórzono ją. Porównano wszystkie wiersze z 76 istniejących tabel danych obu baz. |
| Apache i sesje | TLS, niedostępna systemowa ścieżka sesji, utworzenie katalogu sesji, poprawne flagi cookie, 403 dla prywatnych plików, działająca ochrona CSRF i bezpieczne 503 przy błędnych uprawnieniach. |

Crawl na Apache z trybem produkcyjnym podał 176 stron HTTP 200 i 148 adresów w sitemap. Kontrola Cloud obejmowała 272 adresy w tym demonstracje, paginację i funkcje pomocnicze. Testy przeglądarkowe są próbami reprezentatywnymi dla formularzy i rodzajów rekordów, a testy PHP obejmują reguły danych i autoryzacji. Pomiary klientów i dane Google wymagają skonfigurowanej domeny właściciela. [Audyt SEO](build-1010-seo.md) · [Audyt bezpieczeństwa](build-1010-bezpieczenstwo.md) · [Wydajność](build-1010-wydajnosc.md)
