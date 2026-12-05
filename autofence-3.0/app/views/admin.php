<main id="tresc">
    <?php if (isset($salesAdmin)): require __DIR__.'/sales/frame.php'; else: ?>
    <?php pageHeading($page); ?>
    <?php if (isset($catalogAdmin)): require __DIR__.'/catalog-admin-dashboard.php'; else: ?>
    <section class="wrap workspace-section tool-card install-form">
        <?php if ($admin['message']): ?><p class="notice" role="status"><?= e($admin['message']) ?></p><?php endif; ?>
        <?php if (empty($admin['enabled'])): ?><a class="button" href="/instalator">Przejdź do instalatora</a>
        <?php elseif ($admin['authorized']): ?>
            <h2>Migracje bazy</h2>
            <p>Wykonane wersje <?= e(implode(', ',$admin['versions'])) ?>. Przed aktualizacją zrób kopię w phpMyAdmin.</p>
            <form method="post" action="/administracja" class="studio-toolbar">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['setup_token']) ?>">
                <button class="button" name="action" value="migrate">Zastosuj oczekujące migracje</button>
                <button class="button outline" name="action" value="logout">Wyloguj</button>
            </form>
        <?php else: ?>
            <form method="post" action="/administracja">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['setup_token']) ?>"><input type="hidden" name="action" value="login">
                <div class="field-grid"><label>E-mail<input type="email" name="email" autocomplete="username" required></label><label>Hasło<input type="password" name="password" autocomplete="current-password" required></label>
                <label>Kod 2FA (jeśli włączony)<input type="text" name="totp" inputmode="numeric" autocomplete="one-time-code" maxlength="6"></label></div>
                <button class="button" type="submit">Zaloguj</button>
            </form>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    <?php endif; ?>
</main>
