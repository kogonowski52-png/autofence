<!doctype html>
<html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Ustawienie hasła | AutoFence</title>
<link rel="stylesheet" href="/assets/site.css?v=1004"><link rel="stylesheet" href="/assets/build-1006.css?v=1006"></head>
<body class="af-online"><main class="af-online-wrap">
    <section class="af-panel"><h1>Ustawienie hasła</h1>
    <?php if ($done): ?><p>Hasło zostało zmienione.</p><a class="button" href="/administracja">Zaloguj się</a>
    <?php elseif (!$ready): ?><p>Poproś właściciela o aktualny link do ustawienia hasła.</p>
    <?php else: ?>
        <?php if ($message): ?><p class="af-warning" role="alert"><?= e($message) ?></p><?php endif; ?>
        <form method="post" class="af-form-grid">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['setup_token']) ?>">
            <label>Nowe hasło<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
            <label>Powtórz hasło<input type="password" name="confirmation" autocomplete="new-password" minlength="12" maxlength="72" required></label>
            <div class="af-wide"><button class="button" type="submit">Zapisz nowe hasło</button></div>
        </form>
    <?php endif; ?></section>
</main></body></html>
