<?php $seoState = $config['seo_state']; ?>
<section class="af-panel">
    <h2>Indeksowanie</h2>
    <dl class="af-summary">
        <dt>Aktualny tryb</dt><dd><?= e(SEO_MODES[$seoState['mode']]) ?></dd>
        <dt>Publiczne adresy</dt><dd><?= $seoState['index'] ? 'Indeksowalne po spełnieniu kryteriów strony' : 'Nagłówek noindex aktywny' ?></dd>
        <dt>Robots.txt</dt><dd><?= $seoState['index'] ? 'Otwarte strony publiczne' : 'Blokada całej witryny' ?></dd>
        <dt>Sitemap</dt><dd><?= $seoState['index'] ? 'Dostępny' : 'Wyłączony' ?></dd>
        <dt>Canonical</dt><dd><?= e(SEO_ORIGIN) ?></dd>
    </dl>
    <?php foreach ($seoState['conflicts'] as $conflict): ?><p class="af-warning"><?= e($conflict) ?></p><?php endforeach; ?>
    <nav class="af-actions" aria-label="Pliki SEO"><a class="af-quiet" href="/robots.txt">Robots.txt</a>
        <?php if ($seoState['index']): ?><a class="af-quiet" href="/sitemap.xml">Sitemap XML</a><?php endif; ?>
    </nav>
    <form method="post" action="<?= e(salesUrl('seo-centrum')) ?>">
        <?php adminToken('erp-seo-mode'); ?>
        <div class="af-form-grid">
            <label>Tryb witryny<select name="mode">
                <?php foreach (SEO_MODES as $mode=>$label): ?>
                <option value="<?= e($mode) ?>" <?= $mode === $seoState['mode'] ? 'selected' : '' ?>
                    <?= $mode === 'production' && !$seoState['can_index'] && $mode !== $seoState['mode'] ? 'disabled' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select></label>
            <?php if ($seoState['can_index']): ?><label class="af-check"><input type="checkbox" name="confirm" value="1">Potwierdzam udostępnienie publicznych stron robotom</label><?php endif; ?>
        </div>
        <button class="button" type="submit">Zapisz tryb</button>
    </form>
</section>
