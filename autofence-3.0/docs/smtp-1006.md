# Konfiguracja SMTP w panelu AutoFence

1. Przygotuj skrzynkę nadawczą. Z panelu poczty odczytaj nazwę serwera i port SMTP oraz rodzaj połączenia. Użyj nazwy zgodnej z certyfikatem usługi. Login dla skrzynki zwykle ma postać pełnego adresu e-mail.
2. Zaloguj się do **Ustawienia → Wysyłka SMTP**. Wpisz host, port, login, hasło, adres nadawcy i nazwę wyświetlaną. Wybierz **STARTTLS** lub **TLS od początku** zgodnie z ustawieniami poczty. Po zapisaniu hasło jest w pliku `config/smtp.local.php` z prawami 0600. Puste pole przy edycji zachowuje hasło. Opcja usunięcia hasła jest osobnym polem.
3. Kliknij **Testuj połączenie**. Po powodzeniu wyślij test wyłącznie do kontrolowanej skrzynki. Sprawdź odbiór, nadawcę i wpis w historii wysyłek. Reguła WWW dla katalogu `config` ma blokować bezpośredni dostęp do pliku.
4. Włącz powiadomienia i wpisz wewnętrzny adres odbiorcy, jeśli mają być wysyłane. Nowe zapytanie i odpowiedź klienta trafiają do bazy przed wysyłką powiadomienia. Jeśli wysyłka się nie uda, w historii pojawi się opis. Powiadomienia i wiadomości bez linku można ponowić. Ponowną ofertę z linkiem przygotuj z karty oferty.
5. W edycji szablonów możesz używać `{NUMER}`, `{TYTUL}` i `{LINK}` dla wiadomości ofertowych oraz `{NUMER}` i `{PANEL}` dla powiadomień. `{LINK}` jest wypełniany podczas wysyłki, a w bazie przechowywany jest skrót tokenu. Panel pozwala wybrać PDF dla klienta, link lub oba elementy.

Na podglądzie Build 1006 nadawca i powiadomienia korzystają wyłącznie z lokalnego serwera SMTP. Możesz sprawdzić wynik w historii. Docelową skrzynkę i szyfrowanie trzeba sprawdzić po podaniu rzeczywistych danych konta na hostingu.

[Oficjalne instrukcje konfiguracji poczty home.pl](https://pomoc.home.pl/section/poczta/konfiguracja-programow-pocztowych)
