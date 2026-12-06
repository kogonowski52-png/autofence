<main id="tresc">
    <?php pageHeading($page); ?>
    <div class="wrap workspace-section offer-detail">
        <section class="offer-intro" aria-label="Zakres i przygotowanie inwestycji">
            <div class="tool-card">
                <h2>Wycena i pomiar</h2>
                <div class="offer-actions">
                    <a class="button" href="<?= e('/wycena?'.http_build_query(['miasto'=>$town['slug'],'usluga'=>$local['service'],'z'=>$page['path']])) ?>">Wyceń inwestycję <?= icon('arrow') ?></a>
                    <a class="button outline" href="<?= e('/kontakt?'.http_build_query(['typ'=>'pomiar','miasto'=>$town['slug'],'usluga'=>$local['service'],'z'=>$page['path']])) ?>#quote-form">Zamów pomiar</a>
                </div>
            </div>
            <figure class="offer-picture">
                <?= photo($service['image'],$service['alt'],'(max-width: 760px) 94vw, 47vw') ?>
                <figcaption><?= str_starts_with($service['image'],'real-')?'Zdjęcie z galerii Bramtex':'Wizualizacja poglądowa' ?></figcaption>
            </figure>
        </section>
        <div class="offer-directory">
            <?php foreach ($local['sections'] as $heading=>$text): ?>
                <section class="tool-card"><h2><?= e($heading) ?></h2><p><?= e($text) ?></p></section>
            <?php endforeach; ?>
        </div>
        <?php $examplesForContent = array_slice(seoServiceExamples($local['service']),0,1); require __DIR__.'/content-examples.php'; ?>
        <section class="tool-card">
            <h2>Dobór materiałów i konfiguracja</h2>
            <ul class="offer-link-list">
                <li><a href="/<?= e($local['service']) ?>"><?= e(seoServices()[$local['service']][0]) ?></a></li>
                <li><a href="<?= e($service['studio']) ?>">Otwórz narzędzie projektowe</a></li>
                <?php if ($local['related'] && $local['related'] !== $service['studio'] && $local['related'] !== $service['calculator']): ?>
                    <li><a href="<?= e($local['related']) ?>">Przeczytaj materiał uzupełniający</a></li>
                <?php endif; ?>
                <li><a href="<?= e($service['calculator']) ?>">Przelicz koszt i materiały</a></li>
                <?php foreach ($service['products'] as $entry): if ($entry['status'] !== 'published') continue; ?>
                    <li><a href="<?= e(catalogUrl($entry)) ?>"><?= e($entry['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php if ($localProjects): ?>
            <section><h2>Powiązane realizacje z potwierdzoną miejscowością</h2>
                <div class="offer-related"><?php foreach ($localProjects as $entry): ?>
                    <a class="offer-example" href="/realizacje/<?= e($entry['slug']) ?>"><?= realPhoto($entry) ?><strong><?= e($entry['title']) ?></strong></a>
                <?php endforeach; ?></div>
            </section>
        <?php endif; ?>
        <section class="tool-card offer-faq">
            <h2>Pytanie przed zamówieniem</h2>
            <details><summary><?= e($local['question']) ?></summary><p><?= e($local['answer']) ?></p></details>
        </section>
        <section class="offer-cta"><div><h2>Dojazd, termin i kontakt</h2>
            <p>Potwierdzimy warunki pomiaru i dostawy po otrzymaniu adresu działki.</p></div>
            <?php require __DIR__.'/company-links.php'; ?>
            <a class="button" href="/miejscowosci/<?= e($town['slug']) ?>">Informacje o miejscowości <?= icon('arrow') ?></a>
        </section>
    </div>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
