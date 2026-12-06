<main id="tresc">
    <?php pageHeading($page); ?>
    <?php $service = $page['service']; ?>
    <div class="wrap workspace-section offer-detail">
        <section class="offer-intro" aria-label="Warianty ogrodzenia lub usługi">
            <figure class="offer-picture">
                <?= photo($service['image'], $service['alt'], '(max-width: 760px) 94vw, 50vw') ?>
                <figcaption><?= str_starts_with($service['image'], 'real-') ? 'Zdjęcie z galerii Bramtex' : 'Wizualizacja poglądowa' ?></figcaption>
            </figure>
            <div class="tool-card">
                <h2>Warianty i parametry</h2>
                <dl class="offer-definitions">
                <?php foreach ($service['variants'] as $label=>$detail): $anchor = ['Szlabany'=>'szlabany','Wideodomofony'=>'wideodomofony','Monitoring'=>'monitoring'][$label] ?? ''; ?>
                    <div <?= $anchor ? 'id="'.e($anchor).'"' : '' ?>><dt><?= e($label) ?></dt><dd><?= e($detail) ?></dd></div>
                <?php endforeach; ?>
                </dl>
            </div>
        </section>
        <div class="offer-two">
            <section class="tool-card"><h2>Przygotowanie i montaż</h2><p><?= e($service['installation']) ?></p><a class="text-link" href="/planer-ogrodzenia">Rozrysuj przebieg na działce <?= icon('arrow') ?></a></section>
            <section class="tool-card"><h2>Od czego zależy cena?</h2><p><?= e($service['pricing']) ?></p><a class="text-link" href="/cennik-ogrodzen">Sprawdź zakres i stawki <?= icon('arrow') ?></a></section>
        </div>
        <?php if ($service['system']): require __DIR__.'/joniec-system-detail.php'; endif; ?>
        <?php $examplesForContent = seoServiceExamples($service['slug']); require __DIR__.'/content-examples.php'; ?>
        <section class="tool-card">
            <h2>Dobierz rozwiązanie</h2>
            <?php $localOffers = array_filter($localPages, static fn(array $entry): bool => $entry['service'] === $service['slug']); ?>
            <?php if ($localOffers): ?><ul class="offer-link-list">
                <?php foreach (array_slice($localOffers,0,4,true) as $url=>$offer): ?><li><a href="<?= e($url) ?>"><?= e($offer['title']) ?></a></li><?php endforeach; ?>
            </ul><?php endif; ?>
            <?php $relatedGuides = array_filter($articles, static fn(array $guide): bool => $guide['link'] === '/'.$service['slug']); ?>
            <?php if ($relatedGuides): ?><ul class="offer-link-list">
                <?php foreach ($relatedGuides as $key=>$guide): ?><li><a href="/poradniki/<?= e($key) ?>"><?= e($guide['title']) ?></a></li><?php endforeach; ?>
            </ul><?php endif; ?>
            <?php if ($service['related']): ?><ul class="offer-link-list">
                <?php foreach ($service['related'] as $entry): ?><li><a href="/<?= e($entry) ?>"><?= e(seoServices()[$entry][0]) ?></a></li><?php endforeach; ?>
            </ul><?php endif; ?>
            <?php if ($service['source']): ?><p><a class="text-link" href="<?= e($service['source']) ?>">Dokumentacja producenta <?= icon('arrow') ?></a></p><?php endif; ?>
            <div class="offer-actions">
                <a class="button" href="<?= e($service['studio']) ?>">Otwórz konfigurator <?= icon('arrow') ?></a>
                <a class="button outline" href="<?= e($service['calculator']) ?>">Przelicz koszt lub materiały</a>
                <?php if ($service['slug'] === 'ogrodzenia-grzebieniowe'): ?><a class="text-link" href="/konfigurator/joniec?j_infill=comb">JONIEC z wypełnieniem grzebieniowym</a><?php endif; ?>
            </div>
            <?php if ($service['products']): ?><ul class="offer-links">
                <?php foreach ($service['products'] as $product): ?><li><a href="<?= e(catalogUrl($product)) ?>"><?= e($product['name']) ?></a><small><?= $product['status'] === 'demo' ? 'Model demonstracyjny' : (catalogPrice($product, $pricing) === null ? 'Indywidualna wycena' : 'Zobacz parametry i cenę') ?></small></li><?php endforeach; ?>
            </ul><?php endif; ?>
            <ul class="offer-link-list"><?php foreach ($service['categories'] as $section): ?><li><a class="text-link" href="/katalog/<?= e($section) ?>"><?= e($catalogSettings['categories'][$section][0] ?? $section) ?> w katalogu</a></li><?php endforeach; ?></ul>
        </section>
        <?php if ($service['examples']): ?><section aria-labelledby="offer-projects"><h2 id="offer-projects">Powiązane realizacje</h2>
            <div class="offer-related">
            <?php foreach ($service['examples'] as $entry): ?>
                <a href="/realizacje/<?= e($entry['slug']) ?>" class="offer-example"><?= realPhoto($entry) ?><strong><?= e($entry['title']) ?></strong></a>
            <?php endforeach; ?>
            </div>
        </section><?php else: ?><a class="text-link" href="/realizacje">Przeglądaj galerię ogrodzeń <?= icon('arrow') ?></a><?php endif; ?>
        <section class="tool-card offer-faq"><h2>Pytania przed zamówieniem</h2>
            <?php foreach ($page['faqs'] as $question=>$answer): ?><details><summary><?= e($question) ?></summary><p><?= e($answer) ?></p></details><?php endforeach; ?>
        </section>
        <section class="offer-cta" aria-labelledby="offer-contact"><div><h2 id="offer-contact">Wycena pod Twoje wymiary</h2><p>Podaj miejscowość i zakres. Wymiary, szkic i zdjęcia pomagają ocenić montaż.</p></div>
            <a class="button" href="<?= e('/wycena?'.http_build_query(['typ'=>'inwestycja','usluga'=>$service['slug'],'z'=>$page['path']])) ?>">Otwórz formularz wyceny <?= icon('arrow') ?></a>
            <?php require __DIR__.'/company-links.php'; ?>
        </section>
    </div>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
