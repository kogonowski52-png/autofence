<?php
$product=$page['product'];$item=$page['values'];$variants=$catalog->variants($product['sku']);$category=$page['category'];
$images = array_values(array_filter(array_map(static fn($image)=>seoPublicImage($image, $catalog), $product['gallery'])));
if (!$images) $images[]=catalogPhotoUrl($product);
$studio=catalogToolUrl($product);
$planner=catalogToolUrl($product,true);
$serviceUrl = seoServiceForCategory($product['category']);
[$mainWidth,$mainHeight] = catalogImageSize($catalog, $images[0]);
$mainSources = catalogResponsiveSet($images[0],true);
?><main id="tresc" class="catalog-product">
    <?php pageHeading($page); ?>
    <div class="wrap catalog-container">
        <div class="product-detail-grid">
            <section class="product-detail-gallery" aria-label="Zdjęcia produktu">
                <a class="product-main-image" href="<?= e($images[0]) ?>" data-catalog-photo="<?= e($images[0]) ?>"><img src="<?= e($images[0]) ?>" alt="<?= e(catalogMediaAlt($catalog,$images[0],$product['name'])) ?>" width="<?= e($mainWidth) ?>" height="<?= e($mainHeight) ?>" fetchpriority="high"
                    <?php if ($mainSources): ?>srcset="<?= e($mainSources) ?>" sizes="(max-width: 740px) 92vw, 48vw"<?php endif; ?>></a>
                <div class="product-detail-thumbs"><?php foreach ($images as $image): ?><a href="<?= e($image) ?>" data-catalog-photo="<?= e($image) ?>"><img src="<?= e($image) ?>" alt="<?= e(catalogMediaAlt($catalog,$image,'Przykład · '.$product['name'])) ?>" width="120" height="80" loading="lazy"></a><?php endforeach; ?></div>
                <?php if ($item['demo']): ?><p class="field-hint">Zdjęcie poglądowe dla tego typu produktu.</p><?php endif; ?>
            </section>
            <section class="tool-card product-sales">
                <div class="catalog-result-bar"><span><?= e($item['brand']) ?> · <?= e($item['sku']) ?></span><?php if ($item['demo']): ?><span class="catalog-status">Demonstracyjny</span><?php endif; ?></div>
                <h2 class="visually-hidden">Warianty i wycena</h2>
                <p><?= e($item['intro']) ?></p>
                <?php if ($variants): ?><div class="variant-picker"><strong>Warianty</strong><a class="studio-button" href="<?= e($item['url']) ?>" aria-current="<?= $item['variant']===''?'true':'false' ?>">Podstawowy</a>
                    <?php foreach ($variants as $variant): ?><a href="<?= e($item['url'].'?wariant='.rawurlencode($variant['sku'])) ?>" class="studio-button" aria-current="<?= $item['variant']===$variant['sku']?'true':'false' ?>"><?= e($variant['label']) ?></a><?php endforeach; ?></div><?php endif; ?>
                <div class="product-detail-price"><?php if ($item['gross']!==null): ?>
                    <strong><?= e(money($item['gross'])) ?></strong> brutto / <?= e($item['unit']) ?><small><?= e(money($item['net'])) ?> netto</small>
                <?php else: ?><strong>Wycena indywidualna</strong><?php endif; ?>
                <p>Montaż <?= $item['labor']!==null?e(money($item['labor']).' netto / '.$item['unit']):'do ustalenia' ?></p></div>
                <div class="product-detail-actions">
                    <button class="button" data-add-product="<?= e($item['sku']) ?>" data-product-variant="<?= e($item['variant']) ?>" data-product-tool="<?= e($studio??'') ?>" data-product-kind="<?= e($item['kind']) ?>" type="button"><?= icon('calc') ?> Dodaj do koszyka wyceny</button>
                    <?php if ($studio): ?><a class="button outline" href="<?= e($studio) ?>"><?= $item['kind']==='kit'?'Edytuj zestaw':'Otwórz konfigurację 3D' ?> <?= icon('arrow') ?></a><?php endif; ?>
                    <?php if ($planner): ?><a class="studio-button" href="<?= e($planner) ?>">Dodaj do boku działki</a><?php endif; ?>
                    <?php if ($serviceUrl): ?><a class="text-link" href="<?= e($serviceUrl) ?>">Oferta i montaż</a><?php endif; ?>
                    <a class="text-link" href="<?= e('/wycena?'.http_build_query(['produkt'=>$item['sku'],'wariant'=>$item['variant'],'usluga'=>ltrim($serviceUrl ?? '','/'),'z'=>$page['path']])) ?>">Zamów wycenę tego produktu</a>
                </div>
                <label class="catalog-compare"><input type="checkbox" data-compare="<?= e($item['sku']) ?>"> Porównaj produkt</label>
            </section>
        </div>
        <div class="product-detail-grid product-technical">
            <section class="tool-card"><h2>Opis i zastosowanie</h2><p class="catalog-copy"><?= e($product['description']) ?></p><dl>
                <?php foreach ($item['features'] as $key=>$value): ?><div><dt><?= e($key) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach; ?>
            </dl><?php if ($product['document_url']): ?><a class="text-link" href="<?= e($product['document_url']) ?>" rel="noopener noreferrer" target="_blank">Dokumentacja producenta <?= icon('arrow') ?></a><?php endif; ?></section>
            <section class="tool-card"><h2>Wymiary i montaż</h2>
                <?php if (isset($page['technical_svg'])): ?><div class="product-technical-drawing"><?= $page['technical_svg'] ?></div><?php endif; ?>
                <?php if (!empty($product['spec']['installation'])): ?><p><?= nl2br(e($product['spec']['installation'])) ?></p><?php endif; ?>
                <?php foreach (($product['spec']['faqs'] ?? []) + [$category['question']=>$category['answer']] as $question=>$answer): ?>
                    <?php if ($question !== '' && $answer !== ''): ?><details><summary><?= e($question) ?></summary><p><?= e($answer) ?></p></details><?php endif; ?>
                <?php endforeach; ?>
                <?php if ($studio): ?><a class="text-link" href="<?= e($studio) ?>">Zmień parametry w narzędziu <?= icon('arrow') ?></a><?php endif; ?>
            </section>
        </div>
        <?php $related=array_filter($page['related'],static fn($p)=>$p['sku']!==$product['sku']); if ($related): ?><section class="catalog-related"><h2>Powiązane produkty</h2><div class="catalog-grid"><?php foreach ($related as $productCard) require __DIR__.'/catalog-card.php'; ?></div></section><?php endif; ?>
        <?php if ($page['access']): ?><section class="tool-card catalog-related"><h2>Akcesoria do sprawdzenia przy doborze</h2><ul><?php foreach ($page['access'] as $access): ?><li><a href="<?= e(catalogUrl($access)) ?>"><?= e($access['name']) ?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
        <?php $examples=array_slice(array_filter($projects,static fn($p)=>$p['kind']===($product['spec']['params']['type']??'')||$p['kind']===($category['family']?:'none')||($category['family']==='grzebieniowe'&&$p['slug']==='pionowe-profile-wjazdu')),0,3);
        if ($examples): ?><section class="tool-card catalog-related"><h2>Powiązane realizacje Bramtex</h2><ul><?php foreach ($examples as $example): ?><li><a href="/realizacje/<?= e($example['slug']) ?>"><?= e($example['title']) ?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
    </div>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
