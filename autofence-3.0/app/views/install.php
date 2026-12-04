<main id="tresc">
    <?php pageHeading($page); ?>
    <div class="wrap workspace-section install-form tool-card">
        <h2>Kompatybilność środowiska</h2>
        <ul><?php foreach ($install['checks'] as $label=>$pass): ?><li><?= $pass?'OK':'Wymaga konfiguracji' ?> · <?= e($label) ?></li><?php endforeach; ?>
            <li>Limit pamięci PHP <?= e((string)ini_get('memory_limit')) ?></li>
            <li>Limit pliku <?= e((string)ini_get('upload_max_filesize')) ?> · limit formularza <?= e((string)ini_get('post_max_size')) ?></li>
            <li>Limit wykonania PHP <?= e((string)ini_get('max_execution_time')) ?> s (0 oznacza brak limitu PHP)</li></ul>
        <?php if ($install['message']): ?><p role="status" class="notice <?= $install['error']?'notice-error':'' ?>"><?= e($install['message']) ?></p><?php endif; ?>
        <?php if ($install['installed']): ?>
            <p>Instalator jest zamknięty. Aktualizacje wykonasz z panelu administratora.</p><a class="button" href="/administracja">Administracja <?= icon('arrow') ?></a>
        <?php elseif (!$install['armed']): ?>
            <p>Aby uruchomić instalację, umieść przez FTP plik <code>config/setup-key.php</code> z prywatnym kluczem (minimum 24 losowe znaki). Zobacz instrukcję home.pl w pakiecie.</p>
        <?php else: ?>
            <form method="post" action="/instalator">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['setup_token']) ?>">
                <div class="field-grid">
                    <label>Klucz instalacyjny<input type="password" name="key" required></label>
                    <?php if ($config['database']['dsn']===''): ?>
                        <label>Adres hosta MySQL<input name="host" placeholder="localhost" required></label>
                        <label>Nazwa bazy<input name="database" required></label>
                        <label>Użytkownik MySQL<input name="db_user" required></label>
                        <label>Hasło MySQL<input type="password" name="db_password" autocomplete="off"></label>
                    <?php endif; ?>
                    <label>Adres witryny<input name="domain" type="url" required placeholder="https://twoja-domena.pl"></label>
                    <label>E-mail administratora<input name="admin_email" type="email" required></label>
                    <label>Hasło administratora<input name="admin_password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
                </div>
                <div class="studio-toolbar">
                    <button class="button outline" name="action" value="test" formnovalidate>Sprawdź połączenie</button>
                    <button class="button" name="action" value="install">Zainstaluj AutoFence</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>
