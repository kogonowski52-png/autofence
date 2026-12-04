# Raport testów · AutoFence 3.0 Build 1006

5 grudnia 2026 r. Weryfikacja obejmowała PHP 8.2.36, MariaDB, Apache 2.4 i Chromium z Playwright. [Kod źródłowy build-1006](https://github.com/kogonowski52-png/autofence/tree/build-1006) · [Podgląd HTTP na porcie 3000](https://e45f320123f08191984d3a5945d02a10--3000--preview.chatgpt.site/)

| Obszar | Wynik |
| --- | --- |
| Zapis klienta i zapytania z serwisu | Przesłano konfigurację palisady z bramą i furtką oraz załącznik. Panel pokazał źródło, dane, opis i koszty. Utworzono kartę klienta i powiązano ją ze zgłoszeniem. |
| Pozostałe źródła | Potwierdzono klasyfikację formularza kontaktowego, produktu, realizacji i koszyka. Dodano zapytanie ręczne. Projekt planera przeszedł zapis w regresji przeglądarkowej. |
| Oferty i cenniki | Utworzono wersję z dwoma wariantami, rabatem i warunkiem płatności. Przeliczono ceny oraz koszty i zapisano drugą wersję. Zmiana stawki katalogowej była widoczna przy nowym imporcie, a wartości pierwszej wersji zostały zachowane. Osiem równoległych zapisów otrzymało osiem unikatowych numerów. |
| Dokumenty i prywatność | Pobrania klienta objęły sześć szablonów ofert i porównań PDF. Sprawdzono polskie znaki, obrazy, łamanie stron, numerację oraz brak pól kosztów i niezatwierdzonej gwarancji w dokumentach klienta. Pobranie dokumentu wewnętrznego i pliku spoza wersji zwracało 404. |
| Warianty online | Otworzono link w oddzielnej sesji, porównano warianty, złożono prośbę o zmianę i odczytano odpowiedź w panelu. POST z błędnym tokenem CSRF zwrócił 403. Unieważniony link zwrócił 404. Sprawdzono nagłówki `noindex`, `no-store` i `no-referrer`. |
| Kosztorysy i rozkrój | Weryfikacja groszowa objęła VAT, trzy rodzaje kosztów RMS, rabaty naliczane kolejno, narzut, marżę, zysk i sprzedaż poniżej kosztów. Pobrano szczegółowe, uproszczone i zbiorcze RMS oraz kosztorysy bramy przesuwnej i palisady. Zmieniono długość handlową profilu i przeliczono masę, resztki i rzaz. |
| Eksport | Wygenerowano PDF, JSON i CSV. Potwierdzono wymóg sesji administratora przy eksporcie oraz neutralizację pola CSV zaczynającego się od znaku `=`. |
| SMTP | Wysłano wiadomość próbną, ofertę z PDF i linkiem oraz powiadomienia o zapytaniu i odpowiedzi. Wszystkie wiadomości trafiły do lokalnego serwera testowego. Do zatwierdzenia po konfiguracji pozostaje SMTP na docelowej skrzynce home.pl. |
| Migracja i czysta instalacja | Zaktualizowano bazę Build 1005, zachowując starsze zapytanie, konto i katalog. Powtórzenie migracji niczego nie dopisało. Pełny ZIP przeszedł czystą instalację w Apache z limitem 128 MB i 30 s. Sprawdzono instalator, blokadę prywatnych katalogów i dostęp do 12 modułów. |
| Regresja | Przeszły testy katalogu, koszyka, importu CSV, konfiguratora i rodziny grzebieniowej. Przeszło 11 scenariuszy modelu JONIEC, 26 scenariuszy planera i 17 scenariuszy planera w przeglądarce. Sprawdzono widok oferty i katalog na szerokości 390 px. |
| Podgląd 3000 | Przed migracją zachowano kopię bazy demonstracyjnej. Migracja zachowała 86 produktów, 121 wariantów, 3 wcześniejsze zapytania, konto i 1 zapisany projekt. Po restarcie sprawdzono trasy publiczne i przepływ konfigurator → zapytanie → oferta → PDF → odpowiedź. |

## Zrzuty

Dziesięć pełnych zrzutów pokazuje dashboard, centrum zapytań, kreator oferty, rentowność i wersje, ofertę online na komputerze i telefonie, RMS, oba kosztorysy produkcji i historię SMTP. Dane klientów i adresy w przykładach są testowe.

## Przykładowe dokumenty

W katalogu `Dokumenty` znajdują się oferty standardowa, premium z wizualizacją, uproszczona, dla firmy, dla generalnego wykonawcy i porównanie wariantów. Dołączono kosztorysy wewnętrzne, zestawienie materiałów, trzy dokumenty RMS, kosztorys bramy przesuwnej i kosztorys przęsła palisadowego. Stawki w przykładach mają charakter demonstracyjny.

## Zakres weryfikacji hostingu

Zachowano zgodność środowiska PHP 8.2–8.4 bez usług dodatkowych. Uruchomione testy serwerowe wykonano na PHP 8.2 i Apache z lokalną bazą, a test SMTP na lokalnej skrzynce. Weryfikacja ustawień wybranego konta Hosting WWW Start i dostarczania wiadomości do jego skrzynki nastąpi po podaniu danych od właściciela.
