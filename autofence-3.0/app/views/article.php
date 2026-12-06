<main id="tresc">
    <?php pageHeading($page); ?>
    <article class="wrap workspace-section article-content">
        <?= photo($article['image'], '', '(max-width: 700px) 92vw, 760px') ?>
        <div class="prose tool-card">
            <?php foreach ($article['sections'] as $title => $paragraph): ?>
                <h2><?= e($title) ?></h2>
                <p><?= e($paragraph) ?></p>
            <?php endforeach; ?>
            <?php if (!empty($article['related'])): ?><ul class="offer-link-list">
                <?php foreach ($article['related'] as $url=>$label): ?><li><a href="<?= e($url) ?>"><?= e($label) ?></a></li><?php endforeach; ?>
            </ul><?php endif; ?>
            <a class="button" <?= isset(seoServices()[ltrim($article['link'],'/')]) ? 'data-guide-service' : '' ?> href="<?= e($article['link']) ?>"><?= e($article['action']) ?> <?= icon('arrow') ?></a>
        </div>
    </article>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
