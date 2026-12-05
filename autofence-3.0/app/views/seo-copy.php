<?php if (!empty($page['editor']['body']) || !empty($page['editor']['related'])): ?>
<section class="wrap workspace-section seo-public-copy" aria-label="Dodatkowe informacje">
    <div class="tool-card">
    <?php foreach (preg_split('/\R(?:[ \t]*\R)*/u',$page['editor']['body'] ?? '',-1,PREG_SPLIT_NO_EMPTY) ?: [] as $paragraph): ?>
        <p><?= e($paragraph) ?></p>
    <?php endforeach; ?>
    <?php if (!empty($page['editor']['related'])): ?>
        <a class="text-link" href="<?= e($page['editor']['related']) ?>"><?= e($page['editor']['related_label'] ?? 'Zobacz powiązaną stronę') ?> <?= icon('arrow') ?></a>
    <?php endif; ?>
    </div>
</section>
<?php endif; ?>
