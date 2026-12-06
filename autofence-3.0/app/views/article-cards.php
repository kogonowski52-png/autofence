<div class="article-grid">
    <?php foreach (($listedArticles ?? $articles) as $key => $guide): ?>
        <article class="article-card">
            <a href="/poradniki/<?= e($key) ?>" tabindex="-1" aria-hidden="true"><?php $shownArticle = $guide; $guideImageSizes = '(max-width: 700px) 92vw, 29vw'; require __DIR__.'/article-image.php'; ?></a>
            <div>
                <p class="category-type"><?= e(SEO_ARTICLE_TOPICS[$guide['category']]) ?></p>
                <h3><a href="/poradniki/<?= e($key) ?>"><?= e($guide['title']) ?></a></h3>
                <p><?= e($guide['description']) ?></p>
                <a class="text-link" href="/poradniki/<?= e($key) ?>" aria-label="<?= e('Przeczytaj poradnik: ' . $guide['title']) ?>">Przeczytaj poradnik <?= icon('arrow') ?></a>
            </div>
        </article>
    <?php endforeach; ?>
</div>
