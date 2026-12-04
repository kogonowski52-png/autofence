<!doctype html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
<title><?= $offer ? e($offer['number'].' | Oferta AutoFence') : 'Prywatna oferta | AutoFence' ?></title>
<link rel="icon" href="/assets/mark.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/site.css?v=1004">
<link rel="stylesheet" href="/assets/build-1006.css?v=1006">
</head>
<body class="af-online">
<main class="af-online-wrap">
    <header class="af-online-bar"><?= logo() ?><span>Prywatna oferta handlowa</span></header>
    <?php if (!$offer): ?>
        <section class="af-panel"><h1>Oferta jest niedostępna</h1><p><?= http_response_code()===429?'Spróbuj ponownie za kilka minut.':'Poproś AutoFence o aktualny link do oferty.' ?></p></section>
    <?php else: ?>
        <section class="af-hero af-online-hero">
            <div>
                <span class="af-kicker"><?= e($offer['number']) ?> · Wersja <?= $offer['revision'] ?></span>
                <h1><?= e($offer['title']) ?></h1>
                <?php if ($offer['description']!==''): ?><p class="af-pre"><?= e($offer['description']) ?></p><?php endif; ?>
                <p class="af-meta">Sporządzono <?= e($offer['date']) ?> · Dostęp do linku do <?= e($offer['expires']) ?></p>
            </div>
            <div class="af-actions"><a class="button" href="<?= e($url) ?>/pdf?szablon=premium">Pobierz ofertę PDF</a><a class="button af-ghost" href="#odpowiedz">Odpowiedz</a></div>
        </section>
        <div class="af-online-content">
            <?php if ($files): ?><section class="af-panel"><h2>Zdjęcia i wizualizacje</h2><div class="af-gallery">
                <?php foreach ($files as $i=>$file): ?><figure><a href="<?= e($url) ?>/plik/<?= (int)$file['id'] ?>"><img src="<?= e($url) ?>/plik/<?= (int)$file['id'] ?>" alt="<?= e(SALES_VISUALS[$file['kind']].' – '.$file['label']) ?>" <?= $i>0?'loading="lazy"':'' ?>></a><figcaption><?= e(SALES_VISUALS[$file['kind']].' · '.$file['label']) ?></figcaption></figure><?php endforeach; ?>
            </div></section><?php endif; ?>
            <section id="warianty" class="af-panel">
                <h2><?= count($offer['variants'])>1?'Porównanie wariantów':'Zakres oferty' ?></h2>
                <div class="af-option-grid">
                    <?php foreach ($offer['variants'] as $i=>$variant): ?>
                    <article class="af-option <?= $i===$offer['primary']?'af-option-main':'' ?>">
                        <?php if ($i===$offer['primary']&&count($offer['variants'])>1): ?><small>Wariant główny</small><?php endif; ?>
                        <h3><?= e($variant['name']) ?></h3>
                        <strong class="af-big-price"><?= e(money($variant['gross'])) ?> <small>brutto</small></strong>
                        <p><?= e(money($variant['net'])) ?> netto · VAT <?= e(money($variant['vat'])) ?></p>
                        <?php if ($variant['rebate']): ?><p>Rabat <?= e(money($variant['rebate'])) ?> netto</p><?php endif; ?>
                        <?php if ($variant['demo']): ?><p class="af-warning">Stawki demonstracyjne do potwierdzenia</p><?php endif; ?>
                        <?php if ($variant['pending']): ?><p class="af-warning">Część pozycji wymaga wyceny.</p><?php endif; ?>
                        <?php if ($variant['scope']): ?><p class="af-pre"><?= e($variant['scope']) ?></p><?php endif; ?>
                        <details open><summary>Pozycje oferty</summary>
                            <ul class="af-public-lines"><?php foreach ($variant['lines'] as $line): ?>
                                <li><div><strong><?= e($line['name']) ?></strong>
                                    <small><?= e(salesQuantity($line['quantity']).' '.$line['unit'].($line['sku']?' · '.$line['sku']:'')) ?></small>
                                    <?php if ($line['description']!==''): ?><span class="af-pre"><?= e($line['description']) ?></span><?php endif; ?>
                                </div><span><?= $line['pending']?'Do wyceny':e(money($line['net']).' netto') ?></span></li>
                            <?php endforeach; ?></ul>
                        </details>
                    </article>
                    <?php endforeach; ?>
                </div>
            </section>
            <div class="af-online-details">
                <section class="af-panel"><h2>Płatność i realizacja</h2>
                    <?php $terms=array_filter($offer['schedule']); ?>
                    <?php if (!$offer['payments']&&!$terms): ?><p>Szczegóły realizacji ustalimy wspólnie.</p><?php endif; ?>
                    <dl class="af-data">
                        <?php foreach ($offer['payments'] as $key=>$term): ?><div><dt><?= e(SALES_TERMS[$key]) ?></dt><dd><?= e(salesTermValue($term)) ?></dd></div><?php endforeach; ?>
                        <?php foreach ($terms as $key=>$value): ?><div><dt><?= e(SALES_SCHEDULE[$key]) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach; ?>
                    </dl>
                    <?php if ($offer['warranty']): ?><h3>Gwarancja</h3><p class="af-pre"><?= e($offer['warranty']) ?></p><?php endif; ?>
                    <?php if ($offer['notes']): ?><h3>Uwagi</h3><p class="af-pre"><?= e($offer['notes']) ?></p><?php endif; ?>
                </section>
                <section class="af-panel"><h2>Dane oferty</h2>
                    <?php $customer=$offer['customer'];$company=$offer['company']; ?>
                    <?php if (array_filter($customer)): ?><h3>Klient</h3><p class="af-pre"><?= e(implode("\n",array_filter([$customer['name'],$customer['company'],$customer['nip']?'NIP '.$customer['nip']:'',$customer['email'],$customer['phone'],$customer['address']]))) ?></p><?php endif; ?>
                    <?php if ($customer['site_address']): ?><h3>Adres inwestycji</h3><p class="af-pre"><?= e($customer['site_address']) ?></p><?php endif; ?>
                    <?php if (array_filter($company)): ?><h3>Dane i kontakt AutoFence</h3><p class="af-pre"><?= e(implode("\n",array_filter($company))) ?></p><?php endif; ?>
                    <a class="text-link" href="<?= e($url) ?>/pdf?szablon=compare">Pobierz zestawienie wariantów</a>
                </section>
            </div>
            <section id="odpowiedz" class="af-panel af-response">
                <h2>Odpowiedz na ofertę</h2>
                <p>Wybór wariantu stanowi informację dla AutoFence. Zawarcie umowy odbywa się w odrębnym kroku.</p>
                <?php if ($confirmation): ?><p class="af-success" role="status">Twoja odpowiedź została zapisana.</p><?php endif; ?>
                <?php if ($error): ?><p class="af-warning" role="alert"><?= e($error) ?></p><?php endif; ?>
                <form method="post" action="<?= e($url) ?>#odpowiedz">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <div class="af-form-grid">
                        <label>Wariant<select name="variant"><?php foreach ($offer['variants'] as $i=>$variant): ?><option value="<?= $i ?>" <?= (int)($_POST['variant']??$offer['primary'])===$i?'selected':'' ?>><?= e($variant['name']) ?></option><?php endforeach; ?></select></label>
                        <label>Odpowiedź<select name="reply"><?php optionList(SALES_REPLIES,$_POST['reply']??'interest'); ?></select></label>
                        <label class="af-wide">Wiadomość<textarea name="message" rows="4" maxlength="2000"><?= e(setupText($_POST,'message')) ?></textarea></label>
                    </div>
                    <button class="button" type="submit">Prześlij odpowiedź</button>
                </form>
            </section>
        </div>
    <?php endif; ?>
    <footer class="af-online-footer"><span>AutoFence 3.0</span><span>Dokument prywatny</span></footer>
</main>
</body>
</html>
