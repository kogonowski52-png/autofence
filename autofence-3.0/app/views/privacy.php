<main id="tresc">
    <?php pageHeading($page); ?>
    <article class="wrap workspace-section privacy-page">
        <div class="tool-card prose">
            <?php if ($config['quote_demo']): ?>
                <p class="notice">Wersja demonstracyjna. Używaj wyłącznie danych testowych.</p>
            <?php endif; ?>
            <?php if ($config['quote_operator']): ?>
                <h2>Administrator i kontakt</h2>
                <p><?= e($config['quote_operator']) ?>. Kontakt w sprawie danych <?= e($config['quote_contact']) ?>.</p>
            <?php endif; ?>
            <h2>Cel i zakres zapisu</h2>
            <p>Formularz zapisuje dane kontaktowe, opis inwestycji, dołączone parametry ogrodzenia i opcjonalne załączniki. Służą do obsługi zapytania i przygotowania wyceny na życzenie osoby, która je złożyła. Telefon jest opcjonalny.</p>
            <h2>Statystyka, źródła zapytań i reklamy</h2>
            <p>Jeśli włączysz statystykę, przeglądarka może zapamiętać pierwszą publiczną stronę odwiedzoną po wyrażeniu zgody oraz kody kampanii UTM. Te dane mogą trafić do naszego CRM po wysłaniu zapytania. W ustawieniach plików cookie możesz zmienić wybór w dowolnym momencie.</p>
            <p>Jeśli właściciel włączy odpowiednie znaczniki, Google może otrzymać pomiar publicznych stron, przycisków i zapisu formularza, zależnie od wybranej kategorii. Do zdarzeń nie dołączamy danych kontaktowych, treści zapytania, załączników ani prywatnych adresów klientów.</p>
            <h2>Zapis projektu działki</h2>
            <p>Planer zapisuje projekty w przeglądarce. Przy udostępnieniu zapisujemy parametry techniczne na 30 dni. Dostęp otrzymuje osoba z linkiem. Do zapytania o wycenę dołączamy pełny projekt i obliczone kwoty.</p>
            <h2>Prywatna oferta</h2>
            <p>Oferta dostępna jest przez link do określonej wersji i może zawierać dane kontaktowe adresata, zdjęcia oraz ustalenia inwestycji. Odpowiedź zapisujemy w historii oferty. Dostęp do linku można odwołać.</p>
            <h2>Sesja i ochrona formularza</h2>
            <p>Formularz używa technicznego ciasteczka sesyjnego do ochrony przed nieautoryzowanym wysłaniem. Limit zgłoszeń korzysta z klucza pochodnego adresu IP. Adres IP nie jest wpisywany do rekordu wyceny.</p>
            <?php if ($config['quote_operator']): ?>
                <h2>Twoje prawa</h2>
                <p>W sprawie dostępu do danych, ich poprawienia, usunięcia lub ograniczenia przetwarzania skontaktuj się z administratorem. Możesz też złożyć skargę do Prezesa Urzędu Ochrony Danych Osobowych.</p>
            <?php endif; ?>
            <a class="button outline" href="/wycena">Wróć do formularza <?= icon('arrow') ?></a>
        </div>
    </article>
</main>
