# Postęp Build 1010

## 1010.1 · Kontakt i zapis zgłoszeń

Punktem wyjścia jest zweryfikowany commit `a4f426d` z gałęzi `development/build-1009`. Publiczne strony, sitemap i robots.txt produkcyjnej domeny odpowiadały HTTP 200 w audycie odczytowym. Testy zmian działają na odrębnej instancji PHP 8.4 i MariaDB na porcie 3000.

Ustawienia firmy są wspólne dla witryny, widgetu, danych strukturalnych i domyślnych danych nowych dokumentów handlowych. Dane zapisane w panelu zachowują pierwszeństwo. Widok `/kontakt` korzysta z istniejącego zapisu do CRM, obsługi PDF i zdjęć oraz jednorazowego potwierdzenia. Na ekranach narzędzi widget znajduje się w układzie strony, poza sterowaniem. Pływająca wersja ustępuje komunikatowi cookies, aktywnej nawigacji i dialogom.

Chromium potwierdził odsyłacze tel i mailto, rozwijanie widgetu, brak widgetu w panelu oraz zapis wiadomości i zamówienia pomiaru z testowym PDF, usługą, miejscowością i źródłem do CRM. Przeszły też testy SEO, sprzedaży i ERP oraz przegląd 36 usług i 5 konfiguratorów. Zmiana korzysta z dotychczasowych tabel.

## 1010.2 · Panel i katalog

CRM, ERP i katalog korzystają ze wspólnej nawigacji z ikonami, ścieżką, wyszukiwarką i zapisanym wyborem widoczności menu oraz motywu. Panel ma osobny ekran logowania. Katalog obsługuje filtrowanie i sortowanie produktów, zaznaczenie partii do publikacji, wyszukiwanie i paginację mediów oraz tabelę kategorii. Moduł producentów ma własne filtrowanie i sortowanie, licznik produktów, edycję, potwierdzaną archiwizację, przywracanie i opcjonalne legalnie pozyskane logo z biblioteki mediów. Przypisania zapisanych produktów zachowano.

Kontrola Chromium obejmowała 41 modułów oraz 35 kombinacji widoków i szerokości od 320 do 1920 px, w tym ekran tworzenia produktu. Sprawdzono dodanie, odmowę potwierdzenia, archiwizację i przywrócenie testowego producenta, a także trwałość motywu po przeładowaniu.

## 1010.3 · Witryna, nawigacja i pozyskiwanie klientów

Porównano publiczny Build 1008 na stronie głównej i w pięciu sekcjach ofertowych oraz w kopii Build 1009. Witryna otrzymała nową hierarchię nagłówka i bezpośrednie przejścia z mega menu do usług, katalogu, realizacji i narzędzi. Poprawiono typografię strony głównej, czytelność fotografii, proporcje kart i układ formularzy oraz usunięto numer buildu z publicznej stopki. Zgłoszenie może przenieść z usługi, produktu lub miejscowości zweryfikowaną ścieżkę formularza. Zgody nadal decydują o zapisie atrybucji kampanii i wysyłaniu zdarzeń do Google.

Chromium sprawdził osiem widoków w siedmiu szerokościach, 36 usług i pięć konfiguratorów. Powtórzono zapis obu formularzy kontaktowych do CRM. Crawl kopii zwrócił 203 adresy HTTP 200, bez uszkodzonych linków, wielokrotnych H1 ani zduplikowanych metadanych. Publiczna domena była źródłem audytu odczytowego.

## 1010.4 · Obszar obsługi i usługi lokalne

W rejestrze PRNG GUGiK zweryfikowano współrzędne i powiaty 31 miejscowości. Dla Piątnicy punktem odniesienia jest Piątnica Poduchowna. Wszystkie zweryfikowane punkty mieszczą się w zgłoszonym promieniu 100 km po linii prostej. Odległość drogowa poza punktem odniesienia pozostaje pusta do odrębnej weryfikacji. Wstępnie przeanalizowano też Mały Płock, Radziłów, Turośl, Zbójną i miejscowości Grabowo. Każdy punkt Grabowo wymaga rozróżnienia powiatu przed rozważeniem publikacji. [Rejestr PRNG](https://www.geoportal.gov.pl/pl/dane/panstwowy-rejestr-nazw-geograficznych-prng/) · [Dane weryfikacji](build-1010-miejscowosci.csv)

Gotowych jest osiem stron miasto + usługa z indywidualnymi przykładami i FAQ. Każda łączy miejscowość, ofertę i formularz z uzupełnionym miejscem inwestycji. Dalsze 97 kombinacji to tematy redakcyjne bez publicznych URL-i. W panelu można wybrać parę, zapisać szkic, przeglądać wpisy i opublikować kompletną stronę. Mapa `sitemap-uslugi-lokalne.xml` pojawia się w indeksie po publikacji kwalifikującego się wpisu w trybie produkcyjnym. [Plan lokalny](build-1010-plan-lokalny.csv)

Test sprawdził 31 punktów mapy, osiem stron, canonical, automatyczny wybór miasta i usługi w wycenie oraz odrzucenie niekompletnej publikacji w panelu. Dotychczasowy test kwalifikacji sitemap przeszedł bez zmian konfiguracji indeksowania.

## 1010.5 · Oferta, katalog i centrum wiedzy

Oferta ma 43 strony, w tym odrębne układy palisady poziomej i pionowej, dobór napędu oraz strony Vidos, BCS, Hikvision i Dahua. Materiały CAME, NICE, FAAC, BFT, Vidos, BCS i Dahua sprawdzono w serwisach producentów. Dla Hikvision udostępniony był serwis Hik-Connect, a katalog kamer zwrócił HTTP 403. Serwis Elektrobim również zwrócił HTTP 403, więc zachowano jego dotychczasową stronę doboru bez dodawania specyfikacji modelowych. Żaden opis nie deklaruje dostępności magazynowej, autoryzacji ani gwarancji. Dziewięć źródeł JONIEC odpowiedziało HTTP 200, w tym instrukcja ROMA w PDF. Tabele bloczków, daszków i odcieni pochodzą ze wspólnego modelu parametrów. Classic jest oznaczony jako archiwalny.

Centrum wiedzy zawiera 26 poradników w 15 kategoriach. Dodano 20 opracowań z przykładami i linkami do źródeł. Dotychczasowy plik 90 tematów pozostaje katalogiem redakcyjnym. Kalkulacje 25/50/100 m, frontu JONIEC, palisady, grzebienia, wjazdu i działki 20 × 30 m uruchamiają istniejący silnik. Brak zatwierdzonej ceny wyklucza pokazanie pozornej sumy. Wygenerowane rysunki 2D i schematy wejścia są oznaczone jako poglądowe.

Migracja `1010.5` dodaje tabele artykułów i historii. Redakcja obsługuje kategorie, tagi, autorów, lokalne fotografie, odsyłacze do PDF i źródeł, porównania, FAQ, szablony, prywatny podgląd tekstu, harmonogram, terminy przeglądu i przywracanie treści jako szkicu. Dotychczasowe URL-e poradników działają. Edytor produktu przyjmuje indywidualne wskazówki montażowe i FAQ.

Chromium sprawdził 43 strony usług, pięć konfiguratorów oraz zapis szkicu, podgląd, przyszłą publikację, jawne opublikowanie i przywrócenie treści w CMS-ie. Przeszło 11 scenariuszy JONIEC oraz testy katalogu i technicznego SEO. Crawl wydał 268 odpowiedzi HTTP 200 i nie wykazał uszkodzonych linków.

## 1010.6 · Kontrola jakości, sitemap i przekierowania

Centrum SEO pokazuje pary podobnych adresów, powtarzalne fragmenty, kolizje metadanych i fraz, stan linkowania oraz kwalifikację sitemap. Zapisany przegląd może wstrzymać indeksowanie adresu. Publikacja produktów, miejscowości i treści redakcyjnych sprawdza duplikaty. Kontrola uwzględnia zaplanowane publikacje i działa także podczas zbiorczego zapisu. Rozbudowano import Search Console o dwa okresy, wspólny wymiar zapytania i strony, pozycję ważoną, filtr CTR i liczbę zgłoszeń według strony wejścia. Statystyki używają zaimportowanych danych właściciela.

W trakcie audytu znaleziono wspólne akapity w grupach JONIEC i napędów. Wprowadzono wskazówki i pytania właściwe dla każdej serii lub zakresu prac. Końcowy crawl na Apache TLS w czystej bazie potwierdził 176 publicznych adresów i 148 adresów w sitemap. Cloud zwrócił 272 odpowiedzi HTTP 200 z uwzględnieniem demonstracji, paginacji i ścieżek pomocniczych. W sitemap nie wystąpiły błędne canonical, noindex ani brakujące strony. Odrębny test potwierdził pojawienie się produktu z zatwierdzoną kategorią i lastmod oraz usunięcie z mapy po archiwizacji. Osiemnaście wariantów przekierowań zakończyło się po jednym przejściu HTTP 301. Bezpośrednio na działającej domenie sprawdzono odczyt wybranych stron i map.

Testy PHP wykryły podmianę miejscowości i konflikt z zaplanowaną treścią. Chromium sprawdził edycję i historię metadanych, zapis wstrzymania, import dwóch okresów z danymi testowymi, filtr CTR 0%, redakcję CMS i lokalne formularze. [Audyt SEO](build-1010-seo.md) · [Podobieństwo](build-1010-podobienstwo.md) · [Kanibalizacja](build-1010-kanibalizacja.md)

## 1010.7 · Zgodność z hostingiem i regresja

Sesje wymagają odczytu, zapisu, wykonania i trybu `0700` dla katalogu, z kontrolą właściciela tam, gdzie PHP udostępnia POSIX. W pierwszej instalacji na wbudowanym, lokalnym serwerze PHP instalator obsługuje dokumentowany adres HTTP na pętli zwrotnej. Kopia Apache TLS odtworzyła niedostępną systemową ścieżkę sesji oraz odmowę przy błędnych uprawnieniach bez ujawnienia ścieżki w przeglądarce.

Przeszły pełne scenariusze przeglądarkowe sprzedaży, CRM–ERP, katalogu, planera, instalatora, SEO, zgód i konwersji. Dwie migracje z rzeczywistych poprzednich wersji zachowały wiersze 76 istniejących tabel danych. Zapisano 48 zrzutów. W laboratoryjnym pomiarze czterech tras LCP Build 1010 wyniósł od 0,96 do 2,00 s. [Testy](build-1010-testy.md) · [Bezpieczeństwo](build-1010-bezpieczenstwo.md) · [Wydajność](build-1010-wydajnosc.md)

## 1010.8 · Wydanie

Instrukcja wydania obejmuje osobne paczki aktualizacji dla Build 1008 i Build 1009, pełną instalację, migrację z zachowaniem bazy i lokalnych plików, kontrolę sesji i przywracanie poprzedniego kodu. Wydanie obejmuje również Bundle, sumy SHA-256, 48 zrzutów i raporty testów. Konfigurację Google opisano dla właściwości domeny, jednego indeksu map i rzeczywistego obszaru obsługi firmy. [Wydanie i FTP](build-1010.md) · [Instrukcja SEO i Google](build-1010-google.md)
