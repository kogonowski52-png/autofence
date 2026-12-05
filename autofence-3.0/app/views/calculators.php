<main id="tresc">
    <?php pageHeading($page); ?>
    <section class="wrap workspace-section" aria-label="Dostępne kalkulatory">
        <?php require __DIR__ . '/tool-cards.php'; ?>
        <a class="text-link" href="/planer-ogrodzenia">Policz ogrodzenie całej działki w planerze <?= icon('arrow') ?></a>
    </section>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
