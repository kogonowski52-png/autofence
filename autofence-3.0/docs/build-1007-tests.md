# Raport testów AutoFence Build 1007

Data kontroli 5 grudnia 2026 r. Testy wykonano na odrębnych bazach demonstracyjnych z fikcyjnymi rekordami.

| Kontrola | Wynik |
| --- | --- |
| Czysta instalacja przez HTTP | Test połączenia, instalacja, zamknięcie instalatora, niedostępna konfiguracja pod adresem HTTP i logowanie właściciela przeszły. |
| Aktualizacja bazy Build 1006 | Zachowane konto, zapytanie, klient, katalog, wersja oferty, prywatny link i załącznik. Ponowienie migracji z zapisanymi indeksami przeszło. |
| PHP 8.2.36 i PHP 8.4.28 | Przeszły zestawy `estimates`, `joniec`, `planner`, `catalog`, `sales` i `erp` z MariaDB 11.8. |
| Planer i konfiguratory | 17/17 scenariuszy w Chromium. Przeszły zapis pełnego projektu, podgląd 2D i 3D, prywatny link, PDF, tryb mobilny i praca bez WebGL. |
| Katalog | Przeszły listy, filtry, koszyk, porównywarka, warianty, biblioteka mediów, sitemap, CSV, import i edycja ceny. |
| Sprzedaż Build 1006 | Pełny scenariusz obejmujący zapytanie ze zdjęciem, zapis klienta, warianty, dziewięć PDF, odpowiedź, cofnięcie linku, ceny historyczne, RMS i rozkrój. |
| CRM i ERP w Chromium | Lejek myszą i na telefonie, zadania cykliczne, zapis pomiaru, PDF, planer, realizacja, ICS, panel montera, produkcja, dostawca, zamówienie, przyjęcie, rozliczenie, prywatny portal, serwis i przetarg. |
| Finanse i protokoły | 15 typów PDF wygenerowało pliki. Wyrywkowo sprawdzono przy użyciu `pdftotext` polskie znaki, pomiar, treść po edycji szablonu i protokoły. Sprawdzono duplikat wpłaty, przypisanie należności, zatwierdzone prace dodatkowe i rozdzielenie netto oraz brutto. |
| Równoczesne operacje | Osiem zapisów ofert z unikatowymi numerami. Dwie równoczesne próby wydania jednej sztuki dały jedno wydanie. Testy objęły rezerwację, zwrot, odrzucenie ponownego odbioru i spójność stanów. |
| Dostęp i prywatność | Testy domyślnych uprawnień, ustawień indywidualnych, odmowy dostępu do plików i API, ochrony CSRF, izolacji montera i inwestycji klienta, unieważnienia, resetu jednokrotnego użytku i ponownego użycia TOTP. |
| SMTP i powiadomienia | Lokalna skrzynka przyjęła dokument zamówienia z PDF oraz wiadomości ze scenariusza sprzedaży. Przeszło ręczne odświeżanie bez CRON i wykonanie zadania CLI. |
| Podgląd | Serwer na porcie 3000 zwrócił stronę planera i katalog. Przygotowano 26 rzeczywistych zrzutów i sześć przykładowych PDF. |

Przeglądarki uruchamiano z PHP 8.4.28. PHP 8.3, odrębny silnik MySQL i produkcyjny hosting home.pl pozostają poza wykonanymi próbami. Reguły FTP, HTTPS i CRON są w [instrukcji instalacji](build-1007.md).
