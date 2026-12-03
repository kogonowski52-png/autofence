# AutoFence 3.0 – Build 1001 – weryfikacja strony głównej

## Kontrola wizualna

Porównano zrzut z Chromium ze wzorcem strony głównej. Skorygowano kadr domu i bramy, utrzymano nakładkę kalkulatora na fotografię oraz układ sześciu kategorii w jednym rzędzie na desktopie. Na telefonie karty mają dwie kolumny, a szybkie działania pozostają pod ręką. Zdjęcia zastępcze są oznaczone jako wizualizacje. Dane kontaktowe trafiają z konfiguracji. W miejscu treści opinii makiety jest szersza informacja o obszarze obsługi.

## Testy funkcjonalne

- PHP 8.2.36 i sprawdzanie składni wszystkich plików PHP. Sprawdzono także składnię JavaScript.
- Chromium na szerokościach 360, 390, 768, 1024, 1920 i 2560 px bez poziomego przewijania.
- Sprawdzono menu na komputerze i telefonie, rozwijane kategorie, zamykanie klawiszem Esc, galerię z filtrem i podglądem oraz FAQ.
- Kalkulator dla 50 m paneli 3D na wysokości 1,50 m zwrócił 4 250 zł. Po wybraniu podmurówki i montażu wynik to 6 550 zł materiałów, 4 250 zł montażu i 10 800 zł łącznie. Ujemna długość została odrzucona.
- W sprawdzonym scenariuszu nie było błędów JavaScript ani błędów ładowania zasobów.
- Sprawdzono odpowiedzi 200, 301, 404 i 410, XML mapy witryny oraz działanie robots.txt w osobnej lokalnej kopii z włączonym indeksowaniem.

## SEO i wydajność

Lighthouse 13.7.0, pojedynczy pomiar mobilny w Chromium dla lokalnej kopii z włączonym indeksowaniem:

| Metryka | Wynik |
| --- | ---: |
| Performance | 99/100 |
| Accessibility | 100/100 |
| Best Practices | 100/100 |
| SEO | 100/100 |
| LCP | 2,3 s |
| CLS | 0,001 |
| Total Blocking Time | 60 ms |

To wyniki laboratoryjne. INP wymaga danych z rzeczywistego użytkowania. Główna kopia ma domyślną blokadę indeksowania. HTML strony, tytuł, opis, canonical, Open Graph i JSON-LD są renderowane po stronie serwera. Audyt obecnych adresów domeny i pomiary na AZ.pl pozostają do wykonania przed migracją.

## Bezpieczeństwo i zakres

Zastosowano kodowanie tekstu w szablonach, zasoby lokalne, Content Security Policy, blokadę osadzania, ochronę katalogów prywatnych w regułach Apache i lokalny plik konfiguracji pomijany przez Git. Na serwerze deweloperskim sprawdzono brak publicznego dostępu do pliku konfiguracji. Integrację Apache trzeba zweryfikować na docelowym planie hostingowym. Baza, formularz zapytań i przesyłanie plików nie należą do wersji wizualnej, więc ich testy nie były uruchamiane.
