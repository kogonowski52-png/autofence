# AutoFence 3.0 – Build 1003 – Premium 3D Configurator & Real Projects

## Dostarczone elementy

- Lokalny Three.js/WebGL i OrbitControls, geometria ośmiu rodzin i dwóch modeli dla każdej, widoki kamery, zoom, obrót, przesuwanie, otoczenie, animowanie otworów, światło i cienie dla odpowiednich ustawień jakości. Tryb SVG korzysta z tego samego projektu i jest dostępny bez WebGL. WebGL ładuje się po wybraniu trybu 3D.
- Centralna wycena w PHP obejmująca pozycje materiałów i montażu, docinki, narożniki, szerokości otworów, przygotowanie terenu, transport, netto, VAT i brutto. Parametr „długość razem z otworami” odejmuje szerokości bram i furtki przed obliczaniem przęseł. Szybka wycena i kalkulatory Build 1002 nadal korzystają z wcześniejszego formatu orientacyjnego.
- PDF z obrazem i pozycjami, CSV, PNG, zapis i odczyt JSON, link z parametrami bez danych osobowych, porównanie maksymalnie trzech wariantów. Formularz ponownie liczy cenę na serwerze i przechowuje konfigurację oraz zestawienie w bazie.
- 18 unikatowych zdjęć z galerii właściciela Bramtex w trzech wersjach WebP. Adres źródłowy każdego zdjęcia znajduje się w `app/projects.json`. Centrum realizacji oferuje filtry, opisy, powiększenie, nawigację i linki do przygotowania podobnego projektu.
- Instalator i panel migracji dla home.pl z weryfikacją środowiska, testem połączenia, schematem, kontem administratora, autoryzacją i jednokrotną instalacją. Instrukcje i źródła dotyczące home.pl są w README.

## Kontrola jakości

| Sprawdzenie | Wynik |
| --- | --- |
| Chromium i WebGL | 16 modeli w 8 rodzinach, zmiana geometrii po modyfikacji, animacja, widok detalu i przejście 2D–3D. Zrzuty wykonano w działającej przeglądarce. |
| Pliki projektu | Pobrano PDF z Unicode i obrazem, zapisano JSON i ponownie wczytano parametry. Sprawdzono dodanie wariantu. |
| PHP | Testy wyceny jednostkowej, otworów, nieregularnych odcinków, sumy netto i VAT, oraz siedem kontrolnych wyników kalkulatorów Build 1002. |
| Panel i migracje | Na osobnej bazie MariaDB sprawdzono instalację, logowanie, blokadę ponownej instalacji i powtórzenie migracji. Dodano schemat do bazy testowego podglądu bez zmiany liczby istniejących wycen. |
| Formularz | Przekazano zmieniony projekt z konfiguratora i zapisano zgłoszenie syntetyczne. Numer zgłoszenia i zawartość bazy zweryfikowano po stronie serwera. |
| Routing | Lokalny Apache 2.4 z PHP 8.2 obsłużył reguły adresów, dokumenty, lokalne biblioteki i blokadę katalogów prywatnych. |
| SEO | 33 adresy w mapie witryny testowej, metadane SSR, canonical i noindex dla parametrów konfiguratora. Strona główna nie pobiera Three.js. |
| Galeria i regresje | Filtrowanie i nawigacja zdjęć, podstrony, szybki kalkulator, menu, galeria na stronie głównej i trasy Build 1002. Konfigurator sprawdzono też przy szerokości 390 px. |
| Lighthouse mobilny na lokalnej kopii z indeksowaniem | Wydajność 94, dostępność 100, dobre praktyki 100, SEO 100. LCP 3,0 s w tym pomiarze, powyżej celu 2,5 s. |

## Ograniczenia

- Kosztorys i 3D są poglądowe. Odcinki łączą się pod kątem prostym, a otwory mają pozycje początek, środek lub koniec. Warunki terenu zmieniają koszt przygotowania. Obliczeniowego modelu topografii i kontroli mechanicznej kolizji skrzydeł jeszcze nie wykonano.
- Zapis projektu działa jako plik JSON i link. Konto projektu synchronizowane między urządzeniami nie jest dostępne. Dołączone dane kontaktowe są zapisywane tylko w formularzu wyceny.
- Ceny, VAT i część zdjęć katalogowych to materiały demonstracyjne. Zdjęcia z galerii nie określają adresu inwestycji ani producenta detali, jeśli źródło ich nie potwierdza.
- Zgodność potwierdzono lokalnie na PHP 8.2, Apache oraz MariaDB. Docelowego konta Hosting WWW Start, LiteSpeed oraz osobnych uruchomień PHP 8.3 i 8.4 nie testowano.
