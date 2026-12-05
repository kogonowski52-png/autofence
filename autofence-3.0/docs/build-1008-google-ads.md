# Google Analytics, Google Ads i zgody

W Centrum SEO → Analityka i źródła zapisz identyfikator strumienia GA4 albo wybierz kontener Google Tag Manager. W trybie bezpośrednim dodaj ID konwersji Ads z prefiksem AW- wraz z etykietą działania konwersji w kategorii formularza kontaktowego. Puste ustawienia zostawiają pomiar Google wyłączony. [Konfiguracja tagu konwersji](https://support.google.com/google-ads/answer/1722054?hl=pl)

AutoFence używa podstawowego trybu Consent Mode. Stan początkowy odmawia analytics_storage, ad_storage, ad_user_data i ad_personalization. Zgoda na statystykę odblokowuje GA4, a zgoda marketingowa odblokowuje pomiar Ads. Personalizacja reklam pozostaje wyłączona. Kontener GTM uruchamia się po obu zgodach. Przechowywany w przeglądarce wybór wygasa po 180 dniach. [Consent Mode w dokumentacji Google](https://developers.google.com/tag-platform/security/guides/consent)

W kontenerze GTM włącz kontrolę zgód dla tagów. Ustaw wyzwalacze na zdarzenia AutoFence i wyłącz dodatkowe automatyczne zdarzenia formularza oraz powtórne page_view. W GA4 wyłącz rozszerzone pomiary formularzy, pobierania i kliknięć, jeśli korzystasz z odpowiadających im zdarzeń AutoFence. Rejestruj jedną konwersję kontaktową w Ads dla tego samego źródła danych. [Zarządzanie zgodą w GTM](https://support.google.com/tagmanager/answer/10718549?hl=pl)

| Zdarzenie | Moment |
| --- | --- |
| page_view i view_item | Widoczna publiczna strona i karta zatwierdzonego produktu po zgodzie |
| click_phone i click_email | Kliknięcie danych kontaktowych |
| click_contact | Przejście do formularza z publicznej części witryny |
| configurator_start i planner_start | Pierwsza interakcja z narzędziem po uzyskaniu zgody |
| configuration_complete | Przekazanie konfiguracji do formularza |
| add_to_quote_cart | Zapis nowej pozycji w koszyku |
| download_pdf | Utworzenie pliku PDF do pobrania |
| generate_lead i conversion | Jednorazowe potwierdzenie po zatwierdzonym zapisie zapytania w bazie |

Sprawdź w Tag Assistant zachowanie przed wyborem zgody, po wybraniu tylko niezbędnych plików, po włączeniu statystyki i po włączeniu pomiaru reklam. Do testu konwersji wyślij zapytanie testowe w przeznaczonej do tego konfiguracji. Zweryfikuj pojedyncze zdarzenie po sukcesie oraz brak ponownego zliczenia po odświeżeniu potwierdzenia. Akceptacja oferty jest raportowana w CRM. Prywatne strony ofert, strefy klienta i udostępnione projekty nie uruchamiają tagów.

Kody UTM są odczytywane po zgodzie na statystykę. Zaplanuj je jako identyfikatory z liter bez znaków diakrytycznych, cyfr, kropek, myślników lub podkreśleń. Kod kampanii, typ formularza, produkt i usługa trafiają do CRM razem z faktycznym zgłoszeniem. Odsłona lub nieudane wysłanie formularza nie tworzy zapytania.
