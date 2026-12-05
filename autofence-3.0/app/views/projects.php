<main id="tresc">
    <?php pageHeading($page); ?>
    <div class="wrap workspace-section">
        <?php if ($page['view'] === 'project'): ?>
            <article class="project-detail tool-card">
                <?= realPhoto($project, '(max-width: 760px) 92vw, 1000px') ?>
                <h2>Opis realizacji</h2>
                <?php if (!empty($project['description'])): ?><p class="catalog-copy"><?= e($project['description']) ?></p><?php else: ?>
                    <p>Na zdjęciu <?= e(lcfirst($project['title'])) ?>. Przygotuj własny wariant tego typu ogrodzenia, dobierając wymiary, kolor i elementy wjazdu.</p>
                <?php endif; ?>
                <dl class="offer-definitions">
                    <div><dt>Rodzaj ogrodzenia</dt><dd><?= e($project['kind'] === 'joniec' ? 'Modułowe z bloczków' : ($pricing['types'][$project['kind']][0] ?? $projectCategories[$project['category']])) ?></dd></div>
                    <?php foreach (['materials'=>'Materiały','color'=>'Kolor','gate'=>'Rodzaj bramy','automation'=>'Automatyka'] as $key=>$label): if (empty($project[$key])) continue; ?>
                        <div><dt><?= e($label) ?></dt><dd><?= e($project[$key]) ?></dd></div>
                    <?php endforeach; ?>
                    <?php if ($projectTown): ?><div><dt>Miejscowość</dt><dd><a class="text-link" href="/miejscowosci/<?= e($projectTown['slug']) ?>"><?= e($projectTown['name']) ?></a></dd></div><?php endif; ?>
                </dl>
                <?php if (!empty($project['photos'])): ?><div class="product-detail-thumbs"><?php foreach ($project['photos'] as $photo): if (!catalogImage($photo)) continue; ?>
                    <a href="<?= e($photo) ?>"><img src="<?= e($photo) ?>" alt="<?= e(catalogMediaAlt($catalog,$photo,$project['title'])) ?>" width="120" height="80" loading="lazy"></a>
                <?php endforeach; ?></div><?php endif; ?>
                <?php
                    $category = match($project['service']) {
                        'furtka'=>'furtki','wideodomofon'=>'wideodomofony','brama'=>($project['gate']??'')==='Przesuwna'?'bramy-przesuwne':'frontowe',
                        default=>$project['kind'],
                    };
                    if (!isset($catalogSettings['categories'][$category])) $category = 'przesla';
                    $relatedProducts = $catalog ? $catalog->listing(catalogFilters([],$category),3)['rows'] : [];
                ?>
                <section class="offer-project-products"><h2>Produkty do podobnego projektu</h2>
                    <?php if ($relatedProducts): ?><ul class="offer-links"><?php foreach ($relatedProducts as $item): ?><li><a href="<?= e(catalogUrl($item)) ?>"><?= e($item['name']) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
                    <a class="text-link" href="/katalog/<?= e($category) ?>">Sprawdź warianty w katalogu <?= icon('arrow') ?></a>
                </section>
                <div class="studio-toolbar">
                    <a class="button" href="/konfigurator?type=<?= e($project['kind']) ?>">Zaprojektuj podobne ogrodzenie <?= icon('arrow') ?></a>
                    <a class="button outline" href="/wycena?realizacja=<?= e($project['slug']) ?>">Zapytaj o podobną realizację</a>
                    <a class="studio-button" href="/realizacje?usluga=<?= e($project['service']) ?>">Powiązane realizacje</a>
                </div>
            </article>
        <?php else: ?>
            <form method="get" action="/realizacje" class="project-filters" aria-label="Filtrowanie realizacji">
                <label>Typ ogrodzenia <select name="typ"><?php optionList([''=>'Wszystkie']+$projectCategories,$projectType); ?></select></label>
                <label>Usługa <select name="usluga"><?php optionList([''=>'Wszystkie']+$projectServices,$projectService); ?></select></label>
                <button class="button" type="submit">Filtruj <?= icon('arrow') ?></button>
                <?php if ($projectType || $projectService): ?><a href="/realizacje" class="text-link">Wyczyść filtry</a><?php endif; ?>
            </form>
            <?php if (!$visibleProjects): ?><p>Brak zdjęć dla tego zestawu filtrów.</p><?php endif; ?>
            <div class="project-grid">
                <?php foreach ($visibleProjects as $item): ?>
                    <article class="tool-card">
                        <a href="<?= e(catalogImage($item['photos'][0]??null)?:'/assets/real-'.$item['slug'].'-1200.webp') ?>" data-project-image data-caption="<?= e($item['title']) ?>"><?= realPhoto($item) ?></a>
                        <h2><?= e($item['title']) ?></h2>
                        <?php if (!empty($item['locality_ok']) && isset($towns[$item['town'] ?? ''])): ?><p><?= e($towns[$item['town']]['name']) ?></p><?php endif; ?>
                        <a class="text-link" href="/realizacje/<?= e($item['slug']) ?>">Zobacz realizację <?= icon('arrow') ?></a>
                    </article>
                <?php endforeach; ?>
            </div>
            <dialog class="photo-dialog" id="project-viewer" aria-label="Powiększenie realizacji">
                <img id="project-photo" alt="" width="640" height="420" decoding="async">
                <div class="studio-toolbar">
                    <button class="studio-button" id="project-prev" type="button">Poprzednie</button>
                    <button class="studio-button" id="project-next" type="button">Następne</button>
                    <button class="studio-button" id="project-fullscreen" type="button" hidden>Pełny ekran</button>
                    <button class="studio-button" id="project-close" type="button">Zamknij</button>
                </div>
                <p id="project-caption" class="field-hint" aria-live="polite"></p>
            </dialog>
        <?php endif; ?>
        <p class="section-note">Wybrane zdjęcia udostępnione przez właściciela galerii <a class="text-link" href="https://bramtex.pl/naszerealizacje">Bramtex</a>.</p>
    </div>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
