# Postęp Build 1010

## 1010.1 · Kontakt i zapis zgłoszeń

Punktem wyjścia jest zweryfikowany commit `a4f426d` z gałęzi `development/build-1009`. Publiczne strony, sitemap i robots.txt produkcyjnej domeny odpowiadały HTTP 200 w audycie odczytowym. Testy zmian działają na odrębnej instancji PHP 8.4 i MariaDB na porcie 3000.

Ustawienia firmy są wspólne dla witryny, widgetu, danych strukturalnych i domyślnych danych nowych dokumentów handlowych. Dane zapisane w panelu zachowują pierwszeństwo. Widok `/kontakt` korzysta z istniejącego zapisu do CRM, obsługi PDF i zdjęć oraz jednorazowego potwierdzenia. Na ekranach narzędzi widget znajduje się w układzie strony, poza sterowaniem. Pływająca wersja ustępuje komunikatowi cookies, aktywnej nawigacji i dialogom.

Chromium potwierdził odsyłacze tel i mailto, rozwijanie widgetu, brak widgetu w panelu oraz zapis wiadomości i zamówienia pomiaru z testowym PDF, usługą, miejscowością i źródłem do CRM. Przeszły też testy SEO, sprzedaży i ERP oraz przegląd 36 usług i 5 konfiguratorów. Zmiana korzysta z dotychczasowych tabel.
