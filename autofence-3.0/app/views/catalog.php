<?php
$filters=$page['filters']; $activeCategory=$page['category']; $categories=$page['categories']; $results=$page['results'];
$filterRoute=$activeCategory?'/katalog/'.$activeCategory['slug']:'/katalog';
$priceSort=[''=>'Polecane','price-asc'=>'Cena rosnąco','price-desc'=>'Cena malejąco','name'=>'Nazwa A–Z','latest'=>'Ostatnio aktualizowane'];
$filterQuery=['q'=>$filters['q'],'kategoria'=>$activeCategory?'':$filters['category'],'marka'=>$filters['brand'],'ral'=>$filters['color'],
    'wysokosc'=>$filters['height_mm'],'prywatnosc'=>$filters['privacy'],'sort'=>$filters['sort'],'widok'=>$filters['view']==='lista'?'lista':''];
$link=static function(array $more=[]) use ($filterRoute,$filterQuery): string {
    $args=http_build_query(array_filter(array_replace($filterQuery,$more),static fn($value)=>$value!==''));
    return $filterRoute.($args?'?'.$args:'');
};
?>
<main id="tresc" class="catalog-page">
    <section class="catalog-hero" aria-labelledby="catalog-title">
        <?php $banner = $activeCategory && is_file(__DIR__.'/../../public/assets/'.$activeCategory['image'].'-640.webp')
            ? $activeCategory['image'] : 'real-palisada-murek-jasny';
            $large = is_file(__DIR__.'/../../public/assets/'.$banner.'-1200.webp') ? $banner.'-1200' : $banner.'-640';
            [$width,$height] = photoDimensions($banner); ?>
        <picture>
            <source media="(max-width: 700px)" srcset="/assets/<?= e($banner) ?>-640.webp">
            <img src="/assets/<?= e($large) ?>.webp" alt="" width="<?= e($width) ?>" height="<?= e($height) ?>" fetchpriority="high">
        </picture>
        <div class="wrap catalog-hero-body">
            <nav aria-label="Ścieżka"><a href="/">Strona główna</a> <span>›</span> <a href="/katalog">Katalog</a><?php if ($activeCategory): ?> <span>›</span> <?= e($activeCategory['label']) ?><?php endif; ?></nav>
            <h1 class="ruled" id="catalog-title"><?= e($page['heading']) ?></h1>
            <p><?= e($page['lead'] ?? ($activeCategory?$activeCategory['description']:'Znajdź ogrodzenie, dobierz wjazd i przygotuj własne zestawienie do wyceny.')) ?></p>
            <?php if ($activeCategory): [$toolLabel,$toolUrl]=catalogCategoryTool($activeCategory); ?><a class="button" href="<?= e($toolUrl) ?>"><?= e($toolLabel) ?> <?= icon('arrow') ?></a><?php endif; ?>
        </div>
    </section>
    <div class="wrap catalog-container">
        <nav class="catalog-categories" aria-label="Popularne kategorie">
            <?php foreach (['panelowe-3d','grzebieniowe','palisadowe-poziome','joniec','bramy-przesuwne','zestawy'] as $slug): if (!isset($categories[$slug])) continue; ?>
                <a class="<?= ($activeCategory['slug']??'')===$slug?'current':'' ?>" href="/katalog/<?= e($slug) ?>"><?= e($categories[$slug]['label']) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if (!$catalog): ?><section class="tool-card"><h2>Katalog jest w przygotowaniu</h2><p>Dobierz ogrodzenie i oszacuj koszt w konfiguratorze.</p><a class="button" href="/konfigurator">Konfigurator 3D</a></section>
        <?php else: ?>
        <div class="catalog-layout">
            <aside class="catalog-filters">
                <details open><summary><?= icon('calc') ?> Filtry produktów</summary>
                    <form id="catalog-filters" action="<?= e($filterRoute) ?>" method="get">
                        <?php if ($filters['view']==='lista'): ?><input type="hidden" name="widok" value="lista"><?php endif; ?>
                        <?php if (!$activeCategory): ?>
                            <label>Kategoria<select name="kategoria"><option value="">Wszystkie kategorie</option>
                                <?php $groups=[]; foreach ($categories as $cat) $groups[$cat['section']][]=$cat;
                                    foreach ($groups as $section=>$items): ?><optgroup label="<?= e($section) ?>"><?php foreach ($items as $cat): ?>
                                    <option value="<?= e($cat['slug']) ?>" <?= $filters['category']===$cat['slug']?'selected':'' ?>><?= e($cat['label']) ?> (<?= $page['availability'][$cat['slug']]??0 ?>)</option>
                                <?php endforeach; ?></optgroup><?php endforeach; ?></select></label>
                        <?php endif; ?>
                        <label>Producent<select name="marka"><?php optionList([''=>'Wszyscy producenci']+array_column($catalog->brands(),'name','slug'),$filters['brand']); ?></select></label>
                        <label>Kolor RAL<select name="ral"><?php optionList([''=>'Wszystkie kolory']+array_map(static fn($k)=>'RAL '.$k,array_combine(array_keys($pricing['colors']),array_keys($pricing['colors']))),$filters['color']); ?></select></label>
                        <label>Wysokość<select name="wysokosc"><?php optionList([''=>'Dowolna wysokość']+array_combine(array_map(static fn($i)=>$i*10,array_keys($pricing['heights'])),array_map('meters',array_keys($pricing['heights']))),$filters['height_mm']); ?></select></label>
                        <label>Prywatność<select name="prywatnosc"><?php optionList([''=>'Dowolna']+CATALOG_PRIVACY,$filters['privacy']); ?></select></label>
                        <button class="button" type="submit">Pokaż wyniki <?= icon('arrow') ?></button>
                        <a class="text-link" href="<?= e($filterRoute) ?>">Wyczyść filtry</a>
                    </form>
                </details>
                <details class="catalog-category-index"><summary>Wszystkie kategorie</summary>
                    <?php foreach ($categories as $cat): ?><a href="/katalog/<?= e($cat['slug']) ?>"><?= e($cat['label']) ?></a><?php endforeach; ?>
                </details>
            </aside>
            <section aria-label="Produkty">
                <div class="catalog-tools">
                    <div class="catalog-search"><label for="catalog-query" class="visually-hidden">Szukaj produktów</label>
                        <input id="catalog-query" name="q" form="catalog-filters" value="<?= e($filters['q']) ?>" type="search" maxlength="80" autocomplete="off" placeholder="Szukaj nazwy, typu lub kodu produktu" aria-controls="catalog-suggestions">
                        <button type="submit" form="catalog-filters" class="studio-button">Szukaj</button>
                        <ul id="catalog-suggestions" hidden></ul>
                    </div>
                    <div class="catalog-tool-links"><a href="/porownywarka">Porównywarka <span data-sales-count="compare"></span></a><a href="/koszyk-wyceny">Koszyk wyceny <span data-sales-count="cart"></span></a><button type="button" data-show-favorites>Ulubione <span data-sales-count="favorites"></span></button></div>
                </div>
                <div class="catalog-result-bar">
                    <h2>Produkty <span><?= $results['total'] ?></span></h2>
                    <label class="catalog-sort">Sortuj <select name="sort" form="catalog-filters" data-catalog-sort><?php optionList($priceSort,$filters['sort']); ?></select></label>
                    <div class="catalog-view" aria-label="Układ wyników"><a class="studio-button" aria-current="<?= $filters['view']==='siatka'?'true':'false' ?>" href="<?= e($link(['widok'=>''])) ?>">Siatka</a><a class="studio-button" aria-current="<?= $filters['view']==='lista'?'true':'false' ?>" href="<?= e($link(['widok'=>'lista'])) ?>">Lista</a></div>
                </div>
                <?php if ($catalog->showDemo): ?><p class="catalog-demo-note">Pozycje demonstracyjne służą do porównania wariantów. Ceny przy tych pozycjach są orientacyjne.</p><?php endif; ?>
                <div class="catalog-grid <?= $filters['view']==='lista'?'catalog-list':'' ?>">
                    <?php foreach ($results['rows'] as $productCard) require __DIR__.'/catalog-card.php'; ?>
                </div>
                <?php if (!$results['rows']): ?><div class="tool-card catalog-empty"><h3>Brak produktów dla tych filtrów</h3><a class="text-link" href="<?= e($filterRoute) ?>">Zobacz pozostałe produkty</a></div><?php endif; ?>
                <?php if ($results['pages']>1): ?><nav class="catalog-pages" aria-label="Strony katalogu">
                    <?php if ($results['page']>1): ?><a href="<?= e($link(['strona'=>$results['page']-1])) ?>">‹ Wstecz</a><?php endif; ?>
                    <?php for ($i=max(1,$results['page']-2);$i<=min($results['pages'],$results['page']+2);$i++): ?><a href="<?= e($link(['strona'=>$i])) ?>" <?= $results['page']===$i?'aria-current="page"':'' ?>><?= $i ?></a><?php endfor; ?>
                    <?php if ($results['page']<$results['pages']): ?><a href="<?= e($link(['strona'=>$results['page']+1])) ?>">Dalej ›</a><?php endif; ?>
                </nav><?php endif; ?>
            </section>
        </div>
        <?php if ($activeCategory): ?><section class="catalog-faq tool-card"><h2>Najczęściej zadawane pytania</h2><details open><summary><?= e($activeCategory['question']) ?></summary><p><?= e($activeCategory['answer']) ?></p></details>
            <?php if ($activeCategory['family']): ?><a class="text-link" href="/konfigurator?type=<?= e($activeCategory['family']) ?>">Dopasuj parametry w konfiguratorze <?= icon('arrow') ?></a><?php endif; ?></section><?php endif; ?>
        <?php endif; ?>
    </div>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
