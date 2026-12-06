# Wydajność AutoFence Build 1010

Porównanie laboratoryjne obejmowało Build 1009 i Build 1010 w podglądzie PHP z tą samą demonstracyjną bazą katalogu. Trzy uruchomienia każdego widoku w Chromium odbyły się z pustą pamięcią podręczną, szerokością 390 px i wysokością 844 px, DPR 2, ograniczeniem CPU 4×, opóźnieniem sieci 70 ms i pobieraniem 200 kB/s.

| Widok | LCP przed / po | CLS przed / po | Czas interakcji przed / po | Transfer przed / po |
| --- | ---: | ---: | ---: | ---: |
| Strona główna | 1200 / 1164 ms | 0,0048 / 0,0305 | 48 / 40 ms | 409 / 427 KiB |
| Konfigurator | 916 / 972 ms | 0,0005 / 0,0003 | 48 / 48 ms | 297 / 316 KiB |
| Planer | 936 / 960 ms | 0,0005 / 0,0003 | 40 / 40 ms | 303 / 322 KiB |
| Katalog | 1628 / 2004 ms | 0,0000 / 0,0005 | 40 / 48 ms | 399 / 418 KiB |

Wartości w tabeli to mediany. Wzrost transferu wyniósł około 18–19 KiB na widok. W katalogu LCP wzrósł o 376 ms. Każdy zmierzony widok zachował LCP poniżej 2,5 s i CLS poniżej 0,1. Czas interakcji dotyczy otwarcia menu w kontrolowanej próbie. INP rzeczywistych użytkowników wymaga danych terenowych.

Serwer testowy Apache skompresował HTML przez gzip. Wersjonowane pliki CSS otrzymały `Cache-Control: public, max-age=604800`. Widoki prywatne używają `no-store`. Fotografie zachowują WebP, warianty rozmiaru i atrybuty geometrii. Biblioteka 3D jest pobierana przez narzędzie po uruchomieniu widoku 3D. Pakiet wydania zawiera próbki laboratoryjne obu wersji.
