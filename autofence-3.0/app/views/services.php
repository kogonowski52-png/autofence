<main id="tresc">
    <?php pageHeading($page); ?>
    <div class="wrap workspace-section offer-directory">
        <?php foreach (seoServices() as $slug=>$service): ?>
            <article class="tool-card">
                <h2><a href="/<?= e($slug) ?>"><?= e($service[0]) ?></a></h2>
                <p><?= e($service[1]) ?></p>
                <a class="text-link" href="/<?= e($slug) ?>" aria-label="<?= e('Sprawdź ofertę · '.$service[0]) ?>">Sprawdź ofertę <?= icon('arrow') ?></a>
            </article>
        <?php endforeach; ?>
    </div>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
