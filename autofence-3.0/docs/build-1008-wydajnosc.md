# Wydajność mobilna Build 1008

Chromium 156.0.8078.79, 390 × 844, DPR 2, CPU 4×, opóźnienie 70 ms. Pobieranie ograniczono do 200 kB/s, a wysyłanie do 93,75 kB/s. Mediany po trzech zimnych nawigacjach na każdą stronę. Przed zmianami użyto kopii Build 1007, po zmianach podglądu Build 1008. Oba serwery działały lokalnie z danymi demonstracyjnymi.

| Adres | LCP przed → po | CLS przed → po | Interakcja przed → po | Transfer przed → po |
| --- | ---: | ---: | ---: | ---: | ---: |
| / | 3 140 ms → 1 128 ms | 0,00472 → 0,00475 | 56 ms → 64 ms | 774 739 B → 414 815 B |
| /konfigurator | 964 ms → 936 ms | 0 → 0,00049 | 48 ms → 48 ms | 283 151 B → 304 456 B |
| /planer-ogrodzenia | 980 ms → 1 000 ms | 0,00008 → 0,00008 | 48 ms → 40 ms | 290 811 B → 310 358 B |
| /katalog | 2 988 ms → 1 788 ms | 0,00074 → 0 | 40 ms → 48 ms | 570 472 B → 408 627 B |

Pierwsze zdjęcie strony głównej ma lżejszą wersję mobilną i priorytet ładowania. Katalog używa wariantu zdjęcia dobranego do szerokości ekranu i odracza karty poza pierwszym ekranem. Usunięto drugi transfer głównego zdjęcia w tle stopki. Czcionki WOFF2 używają font-display swap, a biblioteka Three.js ładuje się po wybraniu widoku 3D. Statyczne zasoby mają nagłówki pamięci podręcznej. Prywatne odpowiedzi używają no-store.

Czas interakcji to laboratoryjny Event Timing po otwarciu mobilnej nawigacji. Wynik nie odpowiada pełnemu pomiarowi INP użytkowników. Dane terenowe CrUX i pomiary produkcji były niedostępne. Cele LCP 2,5 s i CLS 0,1 spełniono w tych pomiarach.
