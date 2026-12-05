<?php
$access=$salesAdmin['access'];
$pending=$_SESSION['af_totp_pending']??[];
$secret=isset($pending['secret'])&&$pending['at']>=time()-600?erpBase32(hex2bin($pending['secret'])):null;
$url=salesUrl('konto');
?>
<div class="af-dashboard-grid">
    <section class="af-panel"><h2>Zmiana hasła</h2><p><?= e(ERP_ROLES[$access['role']]) ?></p>
        <form method="post" class="af-form-grid" action="<?= e($url) ?>">
            <?php adminToken('erp-self-password'); ?>
            <label>Obecne hasło<input type="password" name="current_password" autocomplete="current-password" required></label>
            <label>Nowe hasło<input type="password" name="new_password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
            <?php if ($access['secret']): ?><label>Kod 2FA<input type="text" name="current_code" inputmode="numeric" maxlength="6" required></label><?php endif; ?>
            <div class="af-wide"><button type="submit" class="button">Zmień hasło</button></div>
        </form>
    </section>
    <section class="af-panel"><h2>Uwierzytelnianie dwuskładnikowe</h2>
        <?php if ($access['secret']): ?>
            <p>Kod z aplikacji jest wymagany przy logowaniu.</p>
            <form method="post" class="af-form-grid" action="<?= e($url) ?>"><?php adminToken('erp-totp-disable'); ?>
                <label>Obecne hasło<input type="password" name="current_password" autocomplete="current-password" required></label>
                <label>Kod 2FA<input type="text" name="current_code" inputmode="numeric" maxlength="6" required></label>
                <div class="af-wide"><button class="af-quiet" type="submit">Wyłącz 2FA</button></div>
            </form>
        <?php elseif ($secret): ?>
            <p>Dodaj poniższy klucz do aplikacji TOTP. Użyj sześciu cyfr, okresu 30 sekund i SHA-1.</p>
            <p><code><?= e($secret) ?></code></p>
            <form method="post" class="af-form-grid" action="<?= e($url) ?>"><?php adminToken('erp-totp-enable'); ?>
                <label>Obecne hasło<input type="password" name="current_password" autocomplete="current-password" required></label>
                <label>Kod z aplikacji<input type="text" name="new_code" inputmode="numeric" maxlength="6" required></label>
                <div class="af-wide"><button class="button" type="submit">Włącz 2FA</button></div>
            </form>
        <?php else: ?>
            <form method="post" action="<?= e($url) ?>"><?php adminToken('erp-totp-start'); ?><button class="af-quiet" type="submit">Wygeneruj klucz 2FA</button></form>
        <?php endif; ?>
    </section>
</div>
