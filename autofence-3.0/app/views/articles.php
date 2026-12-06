<main id="tresc">
    <?php pageHeading($page); ?>
    <?php
    $topic = catalogKey($_GET['kat'] ?? '');
    $tag = is_string($_GET['tag'] ?? null) && strlen($_GET['tag']) <= 70 ? trim($_GET['tag']) : '';
    $articlesQuery = catalogFilters(['q'=>$_GET['q']??''])['q'];
    $listedArticles = array_filter($articles,static fn(array $guide): bool =>
        (!isset(SEO_ARTICLE_TOPICS[$topic]) || $guide['category'] === $topic) &&
        ($tag === '' || in_array($tag,$guide['tags']??[],true)) &&
        ($articlesQuery === '' || preg_match('/'.preg_quote($articlesQuery,'/').'/iu',$guide['title'].' '.$guide['description'])));
    ?>
    <section class="wrap workspace-section" aria-label="Dostępne poradniki">
        <form class="project-filters" method="get" action="/poradniki">
            <label>Kategoria <select name="kat"><?php optionList([''=>'Wszystkie']+SEO_ARTICLE_TOPICS,$topic); ?></select></label>
            <label>Temat <input type="search" name="q" value="<?= e($articlesQuery) ?>" maxlength="80"></label>
            <button type="submit" class="button">Szukaj poradników <?= icon('arrow') ?></button>
            <?php if ($topic || $tag || $articlesQuery): ?><a href="/poradniki" class="text-link">Wyczyść filtry</a><?php endif; ?>
        </form>
        <?php if ($listedArticles): require __DIR__ . '/article-cards.php'; else: ?><p>Brak poradników pasujących do wybranych filtrów.</p><?php endif; ?>
    </section>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
