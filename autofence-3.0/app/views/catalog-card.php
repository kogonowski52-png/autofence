<?php
$item = catalogDataForClient($productCard,$pricing);
$sources = catalogResponsiveSet($item['image']);
[$imageWidth,$imageHeight] = catalogImageSize($catalog ?? null,$item['image']);
?>
<article class="catalog-card" data-item="<?= e($item['sku']) ?>">
    <div class="catalog-card-media">
        <a href="<?= e($item['url']) ?>" aria-label="<?= e($item['name']) ?>"><img src="<?= e($item['image']) ?>" alt="<?= e($item['alt']) ?>" width="<?= $imageWidth ?>" height="<?= $imageHeight ?>" loading="lazy" decoding="async"
            <?php if ($sources): ?>srcset="<?= e($sources) ?>" sizes="(max-width: 680px) 90vw, (max-width: 1050px) 42vw, 23vw"<?php endif; ?>></a>
        <button class="catalog-heart" type="button" data-favorite="<?= e($item['sku']) ?>" aria-label="Dodaj do ulubionych" aria-pressed="false">♡</button>
        <?php if ($item['demo']): ?><span class="catalog-status">Demonstracyjny</span><?php endif; ?>
    </div>
    <div class="catalog-card-body">
        <small><?= e($item['brand']) ?></small>
        <h2><a href="<?= e($item['url']) ?>"><?= e($item['name']) ?></a></h2>
        <p><?= e($item['intro']) ?></p>
        <?php if ($item['features']): ?><ul class="catalog-features">
            <?php foreach (array_slice($item['features'],0,3) as $feature=>$value): ?><li><?= e($value) ?></li><?php endforeach; ?>
        </ul><?php endif; ?>
        <div class="catalog-card-price"><?php if ($item['gross']!==null): ?><strong><?= e(money($item['gross'])) ?></strong><small> brutto / <?= e($item['unit']) ?></small><?php else: ?><strong>Wycena indywidualna</strong><?php endif; ?></div>
        <div class="catalog-card-actions">
            <button type="button" class="studio-button" data-quick-view="<?= e($item['sku']) ?>">Szybki podgląd</button>
            <button type="button" class="button" data-add-product="<?= e($item['sku']) ?>" data-product-tool="<?= e($item['tool']??'') ?>" data-product-kind="<?= e($item['kind']) ?>">Do wyceny</button>
        </div>
        <label class="catalog-compare"><input type="checkbox" data-compare="<?= e($item['sku']) ?>"> Porównaj</label>
    </div>
</article>
