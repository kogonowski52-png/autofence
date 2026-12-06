<main id="tresc">
    <?php pageHeading($page); ?>
    <div class="wrap workspace-section offer-detail">
        <section class="offer-two">
            <article class="tool-card"><h2>Przygotuj pomiar</h2><p><?= e($town['site']) ?></p>
                <a class="text-link" href="/planer-ogrodzenia">Narysuj przebieg ogrodzenia <?= icon('arrow') ?></a></article>
            <article class="tool-card"><h2>Dojazd i rozładunek</h2><p><?= e($town['transport']) ?></p>
                <?php if ($town['slug'] !== 'lomza' && $town['distance'] !== ''): ?><p>Trasa referencyjna od Łomży do centrum miejscowości <?= e($town['distance']) ?> km. Sprawdzono <time datetime="<?= e($town['verified_on']) ?>"><?= e($town['verified_on']) ?></time>. <a class="text-link" href="<?= e($town['source']) ?>" rel="noreferrer">Źródło trasy</a></p><?php endif; ?>
                <?php if (!empty($town['geo_distance'])): ?><p><?= e(number_format((float)$town['geo_distance'],1,',',' ')) ?> km w linii prostej od Łomży. <a class="text-link" href="<?= e($town['geo_source']) ?>">Położenie w rejestrze GUGiK</a></p><?php endif; ?>
                <a class="text-link" href="/cennik-ogrodzen">Sprawdź stawki i zasady wyceny <?= icon('arrow') ?></a></article>
        </section>
        <?php if ($town['service'] && isset(seoServices()[$town['service']])): ?><p><a class="text-link" href="/<?= e($town['service']) ?>"><?= e(seoServices()[$town['service']][0]) ?> <?= icon('arrow') ?></a></p><?php endif; ?>
        <?php $localOffers = array_filter($localPages, static fn(array $entry): bool => $entry['town'] === $town['slug']); ?>
        <?php if ($localOffers): ?>
            <section class="tool-card"><h2>Usługi i przygotowanie inwestycji</h2>
                <ul class="offer-link-list"><?php foreach ($localOffers as $url=>$offer): ?>
                    <li><a href="<?= e($url) ?>"><?= e($offer['title']) ?></a></li>
                <?php endforeach; ?></ul>
            </section>
        <?php endif; ?>
        <?php if ($localProjects): ?>
            <section><h2>Realizacje w tej miejscowości</h2><div class="offer-related">
            <?php foreach ($localProjects as $entry): ?><a href="/realizacje/<?= e($entry['slug']) ?>" class="offer-example"><?= realPhoto($entry) ?><strong><?= e($entry['title']) ?></strong></a><?php endforeach; ?>
            </div></section>
        <?php endif; ?>
        <section class="offer-cta"><div><h2>Zapytanie o pomiar</h2><p>Podaj wymiary, dogodny termin i zakres prac. Możesz dołączyć szkic i zdjęcia.</p></div>
            <a class="button" href="<?= e('/wycena?'.http_build_query(['typ'=>'pomiar','miasto'=>$town['slug'],'usluga'=>$town['service'],'z'=>$page['path']])) ?>">Zamów pomiar <?= icon('arrow') ?></a>
            <?php require __DIR__.'/company-links.php'; ?>
        </section>
    </div>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
