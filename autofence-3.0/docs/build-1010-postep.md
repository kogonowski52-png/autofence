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
