<!doctype html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
<title><?= $portal?e($portal['number'].' | Twoja inwestycja'):'Prywatna inwestycja | AutoFence' ?></title>
<link rel="icon" href="/assets/mark.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/site.css?v=1004">
<link rel="stylesheet" href="/assets/build-1006.css?v=1006">
<link rel="stylesheet" href="/assets/erp.css?v=1007.5">
</head>
<body class="af-online">
<main class="af-online-wrap">
    <header class="af-online-bar"><?= logo() ?><span>Strefa klienta</span></header>
    <?php if (!$portal): ?>
        <section class="af-panel"><h1>Inwestycja jest niedostępna</h1><p>Poproś AutoFence o aktualny link do inwestycji.</p></section>
    <?php else: ?>
        <section class="af-hero af-online-hero">
            <div><p class="af-kicker"><?= e($portal['number']) ?></p><h1><?= e($portal['title']) ?></h1><p><?= e($portal['address']) ?></p></div>
            <a class="button" href="#kontakt">Napisz do AutoFence</a>
        </section>
        <div class="af-online-content">
            <div class="af-online-details">
                <section class="af-panel"><h2>Postęp inwestycji</h2><p><?= e(ERP_JOB_STAGES[$portal['status']]) ?></p>
                    <label>Wykonano <?= (int)$portal['progress'] ?>% <progress max="100" value="<?= (int)$portal['progress'] ?>"></progress></label>
                    <?php if ($portal['dates']): ?><h3>Zaplanowane montaże</h3><ul class="erp-list">
                        <?php foreach ($portal['dates'] as $date): ?><li><?= e(erpLocalDate($date['starts_at'],'d.m.Y H:i').' – '.erpLocalDate($date['ends_at'],'d.m.Y H:i')) ?></li><?php endforeach; ?>
                    </ul><?php endif; ?>
                </section>
                <section class="af-panel"><h2>Projekt i dokumenty</h2>
                    <?php if ($portal['hasProject']): ?><a href="<?= e($url.'/projekt') ?>" class="af-quiet">Pobierz projekt JSON</a><?php endif; ?>
                    <?php if (!$portal['files']&&!$portal['hasProject']): ?><p>Brak udostępnionych dokumentów.</p><?php endif; ?>
                    <div class="af-gallery"><?php foreach ($portal['files'] as $file): if (!str_starts_with($file['mime'],'image/')) continue; ?>
                        <figure><a href="<?= e($url.'/plik/'.$file['id']) ?>"><img loading="lazy" src="<?= e($url.'/plik/'.$file['id']) ?>" alt="<?= e($file['label']) ?>"></a>
                            <figcaption><?= e($file['label']) ?></figcaption></figure>
                    <?php endforeach; ?></div>
                    <ul class="erp-list"><?php foreach ($portal['files'] as $file): if ($file['mime']!=='application/pdf') continue; ?>
                        <li><a href="<?= e($url.'/plik/'.$file['id']) ?>"><?= e($file['label']) ?></a></li>
                    <?php endforeach; ?></ul>
                </section>
            </div>
            <?php if ($portal['publicOffer']): $offer=$portal['publicOffer']; ?>
            <section class="af-panel"><h2>Przyjęta oferta</h2>
                <p><?= e($offer['number'].' · wersja '.$offer['revision'].' · '.$offer['variant']['name']) ?></p>
                <strong class="af-big-price"><?= e(money($offer['variant']['gross'])) ?> <small>brutto</small></strong>
                <p class="af-pre"><?= e($offer['scope']) ?></p>
                <ul class="erp-list"><?php foreach ($offer['variant']['lines'] as $line): ?>
                    <li><strong><?= e($line['name']) ?></strong><span><?= e(salesQuantity($line['quantity']).' '.$line['unit']) ?></span></li>
                <?php endforeach; ?></ul>
            </section>
            <?php endif; ?>
            <div class="af-online-details">
                <section class="af-panel"><h2>Harmonogram i wpłaty</h2>
                    <?php if (!$portal['payments']): ?><p>Brak płatności do wyświetlenia.</p><?php endif; ?>
                    <ul class="erp-list"><?php foreach ($portal['payments'] as $payment): ?>
                        <li><div><?= e(ERP_MONEY_KINDS[$payment['kind']].' · '.ERP_MONEY_CATEGORIES[$payment['category']]) ?><br>
                            <small><?= e($payment['entry_date']) ?></small></div><div><?= e(money((int)$payment['gross_cents'])) ?>
                            <?php if ($payment['kind']==='due'): ?><small> · pozostało <?= e(money((int)$payment['gross_cents']-(int)$payment['paid'])) ?></small><?php endif; ?></div></li>
                    <?php endforeach; ?></ul>
                </section>
                <section class="af-panel"><h2>Zgłoszenia serwisowe</h2>
                    <?php if (!$portal['tickets']): ?><p>Brak zgłoszeń przesłanych przez portal.</p><?php endif; ?>
                    <ul class="erp-list"><?php foreach ($portal['tickets'] as $ticket): ?>
                        <li><strong><?= e('#'.$ticket['id'].' · '.$ticket['title']) ?></strong><span><?= e(ERP_SERVICE_STATES[$ticket['status']].($ticket['next_visit']?' · '.erpLocalDate($ticket['next_visit'],'d.m.Y H:i'):'')) ?></span></li>
                    <?php endforeach; ?></ul>
                </section>
            </div>
            <section class="af-panel" id="kontakt"><h2>Kontakt i zgłoszenie</h2>
                <p><?= e(implode(' · ',array_filter([$config['phone'],$config['email']]))) ?></p>
                <?php if ($message): ?><p class="af-success" role="status"><?= e($message) ?></p><?php endif; ?>
                <?php if ($error): ?><p class="af-warning" role="alert"><?= e($error) ?></p><?php endif; ?>
                <form method="post" class="af-form-grid" action="<?= e($url.'#kontakt') ?>">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <label>Rodzaj<select name="category"><option value="question">Pytanie</option><option value="service">Zgłoszenie serwisowe</option></select></label>
                    <label>Urządzenie przy zgłoszeniu<select name="device"><?php optionList(ERP_SERVICE_KINDS,'fence'); ?></select></label>
                    <label class="af-wide">Temat<input type="text" name="subject" maxlength="180" required></label>
                    <label class="af-wide">Treść<textarea name="body" maxlength="3500" rows="5" required></textarea></label>
                    <div class="af-wide"><button class="button" type="submit">Przekaż wiadomość</button></div>
                </form>
                <?php if ($portal['messages']): ?><h3>Wiadomości</h3><ol class="af-activity">
                    <?php foreach ($portal['messages'] as $entry): ?>
                        <li><div><strong><?= e($entry['subject']) ?></strong><span><?= $entry['staff']?'AutoFence':'Klient' ?></span>
                            <p class="af-pre"><?= e($entry['body']) ?></p></div><time><?= e(erpLocalDate($entry['created_at'],'d.m.Y H:i')) ?></time></li>
                    <?php endforeach; ?>
                </ol><?php endif; ?>
            </section>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
