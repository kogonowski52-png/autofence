<main id="tresc">
    <?php pageHeading($page); ?>
    <article class="wrap workspace-section article-content">
        <?php $shownArticle = $article; $guideImageSizes = '(max-width: 700px) 92vw, 760px'; require __DIR__.'/article-image.php'; ?>
        <div class="prose tool-card">
            <?php if (!empty($article['author']) || !empty($article['updated_at'])): ?><p class="article-byline">
                <?= e($article['author'] ?? '') ?><?php if (!empty($article['updated_at'])): ?>
                    <time datetime="<?= e(substr($article['updated_at'],0,10)) ?>">Aktualizacja <?= e(substr($article['updated_at'],0,10)) ?></time>
                <?php endif; ?></p><?php endif; ?>
            <?php if (!empty($article['tags'])): ?><ul class="offer-link-list" aria-label="Tagi">
                <?php foreach ($article['tags'] as $tag): ?><li><a href="<?= e('/poradniki?'.http_build_query(['tag'=>$tag])) ?>"><?= e($tag) ?></a></li><?php endforeach; ?>
            </ul><?php endif; ?>
            <?php foreach ($article['sections'] as $title => $paragraph): ?>
                <h2><?= e($title) ?></h2>
                <p><?= e($paragraph) ?></p>
            <?php endforeach; ?>
            <?php if (!empty($article['comparison'])): ?><section><h2>Porównanie wariantów</h2>
                <dl class="offer-definitions"><?php foreach ($article['comparison'] as $label=>$detail): ?>
                    <div><dt><?= e($label) ?></dt><dd><?= e($detail) ?></dd></div>
                <?php endforeach; ?></dl>
            </section><?php endif; ?>
            <?php if (!empty($article['faqs'])): ?><section><h2>Pytania i odpowiedzi</h2>
                <?php foreach ($article['faqs'] as $question=>$answer): ?><details><summary><?= e($question) ?></summary><p><?= e($answer) ?></p></details><?php endforeach; ?>
            </section><?php endif; ?>
            <?php foreach (['sources'=>'Źródła i dokumentacja','pdf'=>'Materiały PDF'] as $field=>$label): if (empty($article[$field])) continue; ?>
                <section><h2><?= e($label) ?></h2><ul class="offer-link-list">
                    <?php foreach ($article[$field] as $url=>$name): ?><li><a href="<?= e($url) ?>"><?= e($name) ?></a></li><?php endforeach; ?>
                </ul></section>
            <?php endforeach; ?>
            <?php if (!empty($article['related'])): ?><ul class="offer-link-list">
                <?php foreach ($article['related'] as $url=>$label): ?><li><a href="<?= e($url) ?>"><?= e($label) ?></a></li><?php endforeach; ?>
            </ul><?php endif; ?>
            <a class="button" <?= isset(seoServices()[ltrim($article['link'],'/')]) ? 'data-guide-service' : '' ?> href="<?= e($article['link']) ?>"><?= e($article['action']) ?> <?= icon('arrow') ?></a>
        </div>
        <?php $examplesForContent = $article['examples'] ?? []; require __DIR__.'/content-examples.php'; ?>
    </article>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
