<main id="tresc">
    <?php pageHeading($page); ?>
    <div class="wrap workspace-section">
        <?php if ($page['view'] === 'project'): ?>
            <article class="project-detail tool-card">
                <?= realPhoto($project, '(max-width: 760px) 92vw, 1000px') ?>
                <?php if (!empty($project['description'])): ?><p class="catalog-copy"><?= e($project['description']) ?></p><?php else: ?>
                    <p>Na zdjęciu <?= e(lcfirst($project['title'])) ?>. Przygotuj własny wariant tego typu ogrodzenia, dobierając wymiary, kolor i elementy wjazdu.</p>
                <?php endif; ?>
                <?php if (!empty($project['photos'])): ?><div class="product-detail-thumbs"><?php foreach ($project['photos'] as $photo): if (!catalogImage($photo)) continue; ?>
                    <a href="<?= e($photo) ?>"><img src="<?= e($photo) ?>" alt="<?= e(catalogMediaAlt($catalog,$photo,$project['title'])) ?>" width="120" height="80" loading="lazy"></a>
                <?php endforeach; ?></div><?php endif; ?>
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
                        <a class="text-link" href="/realizacje/<?= e($item['slug']) ?>">Zobacz realizację <?= icon('arrow') ?></a>
                    </article>
                <?php endforeach; ?>
            </div>
            <dialog class="photo-dialog" id="project-viewer" aria-label="Powiększenie realizacji">
                <img id="project-photo" alt="">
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
</main>
