<div class="article-grid">
    <?php foreach ($articles as $key => $guide): ?>
        <article class="article-card">
            <a href="/poradniki/<?= e($key) ?>" tabindex="-1" aria-hidden="true"><?= photo($guide['image'], '', '(max-width: 700px) 92vw, 29vw') ?></a>
            <div>
                <p class="category-type"><?= e($guide['topic']) ?></p>
                <h3><a href="/poradniki/<?= e($key) ?>"><?= e($guide['title']) ?></a></h3>
                <p><?= e($guide['description']) ?></p>
                <a class="text-link" href="/poradniki/<?= e($key) ?>" aria-label="<?= e('Przeczytaj poradnik: ' . $guide['title']) ?>">Przeczytaj poradnik <?= icon('arrow') ?></a>
            </div>
        </article>
    <?php endforeach; ?>
</div>
