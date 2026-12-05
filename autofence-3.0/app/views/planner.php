<?php
$starter=plannerStarter();
$sample=($_GET['preset']??'')==='joniec-front';
if ($sample) {
    $starter['name']='Front ROMA Horizon i boki panelowe';
    $starter['edges'][0]['type']='joniec';
    $starter['edges'][0]['profile']=80;
    $starter['edges'][0]['spacing']=20;
    $starter['edges'][0]['joniec']=joniecFrontPreset($pricing,'horizon',['intercom'=>1,'letterbox'=>1,'lighting'=>1]);
}
$plannerConfig=[
    'starter'=>$sharedProject??$starter, 'shared'=>$sharedProject!==null, 'preset'=>$sample,
    'types'=>array_map(static fn($v)=>$v[0],$pricing['types']),
    'models'=>array_map(static fn($v)=>array_map(static fn($model)=>$model[0],$v),$pricing['models']),
    'colors'=>array_map(static fn(array $color): array => array_slice($color, 0, 2), $pricing['colors']),'openings'=>PLANNER_APERTURES,'widths'=>plannerOpeningOptions($pricing),
    'equipment'=>PLANNER_EQUIPMENT,'objects'=>PLANNER_OBJECTS,'variants'=>$pricing['planner']['variants'],
    'limits'=>['span'=>$pricing['planner']['minimum_span']],
    'demo'=>$pricing['demo'],'contact'=>array_values(array_filter([$config['phone'],$config['email']])),
    'comb'=>$pricing['comb']['models'], 'catalog_item'=>$planCatalogChoice??null,
    'joniec'=>['catalog'=>seoJoniecForClient($pricing['joniec']),'defaults'=>array_map(static fn($id)=>joniecDefaults($pricing['joniec'],$id),
        array_combine(array_keys($pricing['joniec']['systems']),array_keys($pricing['joniec']['systems'])))],
];
?>
<main id="tresc">
    <?php pageHeading($page); ?>
    <?php if ($sharedError): ?>
        <div class="wrap workspace-section"><p class="notice notice-error">Link jest nieprawidłowy lub wygasł.</p><a class="button" href="/planer-ogrodzenia">Otwórz nowy projekt</a></div>
    <?php else: ?>
    <?php if (!empty($measurementPlan)): ?><p class="notice wrap">Projekt roboczy z pomiaru. Sprawdź przebieg odcinków, wysokości i otwory niestandardowe przed wyceną.</p><?php endif; ?>
    <div class="planner-wrap" id="property-planner">
        <p class="notice notice-error" id="planner-error" role="status" hidden></p>
        <div class="planner-toolbar" aria-label="Narzędzia planera">
            <label class="planner-project-name"><span>Nazwa projektu</span><input id="planner-name" maxlength="60" aria-label="Nazwa projektu" value="<?= e($plannerConfig['starter']['name']) ?>"></label>
            <div class="planner-toolbar-group">
                <button class="studio-button" id="planner-undo" type="button" disabled title="Cofnij (Ctrl+Z)">↶ Cofnij</button>
                <button class="studio-button" id="planner-redo" type="button" disabled title="Ponów (Ctrl+Shift+Z)">↷ Ponów</button>
                <button class="studio-button" id="planner-fit" type="button">Dopasuj</button>
            </div>
            <div class="planner-toolbar-group">
                <button class="studio-button" id="planner-mode-2d" aria-pressed="true" type="button">Rzut 2D</button>
                <button class="studio-button" id="planner-mode-3d" aria-pressed="false" type="button">Widok 3D</button>
                <button class="studio-button" id="planner-fullscreen" type="button">Pełny ekran</button>
            </div>
        </div>
        <div class="planner-grid">
            <details class="planner-pane planner-palette" open>
                <summary>Projekt i elementy</summary>
                <div class="planner-pane-body">
                    <?php if (!empty($planCatalogChoice)): ?><fieldset class="planner-control-group"><legend>Produkt z katalogu</legend>
                        <p><?= e($planCatalogChoice['label']) ?></p><label>Wybierz bok<select id="planner-catalog-edge" aria-label="Bok dla produktu"></select></label>
                        <button class="studio-button" type="button" id="planner-apply-catalog">Zastosuj na wybranym boku</button></fieldset><?php endif; ?>
                    <fieldset class="planner-control-group">
                        <legend>Kształt działki</legend>
                        <label>Szablon<select id="planner-shape">
                            <option value="rectangle">Prostokąt</option><option value="square">Kwadrat</option><option value="l">Kształt L</option>
                            <option value="u">Kształt U</option><option value="trapezoid">Trapez</option><option value="irregular">Nieregularna</option>
                            <option value="line">Pojedyncza linia</option><option value="blank">Narysuj od podstaw</option>
                        </select></label>
                        <div class="planner-pair">
                            <label>Szer. (m)<input id="planner-shape-w" type="number" value="20" min="1" max="1000" step="0.01"></label>
                            <label>Głęb. (m)<input id="planner-shape-d" type="number" value="30" min="1" max="1000" step="0.01"></label>
                        </div>
                        <button class="studio-button planner-wide" id="planner-template" type="button">Utwórz z szablonu</button>
                        <?php if (!$sample): ?><a class="text-link" href="/planer-ogrodzenia?preset=joniec-front">Przykład · front JONIEC</a><?php endif; ?>
                    </fieldset>
                    <details class="planner-control-group" open>
                        <summary>Wjazd i wyposażenie</summary>
                        <div class="planner-tiles">
                            <?php foreach (PLANNER_APERTURES as $key=>$label): ?><button class="studio-button" data-add-opening="<?= e($key) ?>" type="button"><?= icon($key==='wicket'?'panel':'gate') ?><span><?= e($label) ?></span></button><?php endforeach; ?>
                        </div>
                        <div class="planner-inline">
                            <select id="planner-equipment-type" aria-label="Rodzaj wyposażenia"><?php optionList(PLANNER_EQUIPMENT,'lighting'); ?></select>
                            <button class="studio-button" id="planner-add-equipment" type="button">Dodaj</button>
                        </div>
                    </details>
                    <details class="planner-control-group">
                        <summary>Otoczenie działki</summary>
                        <div class="planner-inline">
                            <select id="planner-object-type" aria-label="Typ obiektu otoczenia"><?php optionList(PLANNER_OBJECTS,'house'); ?></select>
                            <button class="studio-button" id="planner-add-object" type="button">Dodaj</button>
                        </div>
                        <p class="field-hint">Dom i otoczenie służą wizualizacji. Kosztorys obejmuje ogrodzenie i osprzęt.</p>
                    </details>
                    <details class="planner-control-group">
                        <summary>Moje projekty</summary>
                        <div class="planner-file-actions">
                            <button class="studio-button" id="planner-save-local" type="button">Zapisz w przeglądarce</button>
                            <button class="studio-button" id="planner-restore" type="button">Wczytaj ostatni</button>
                            <button class="studio-button" id="planner-duplicate" type="button">Duplikuj</button>
                            <label class="studio-button file-button">Importuj JSON<input type="file" id="planner-import" accept=".json,application/json"></label>
                            <select id="planner-library" aria-label="Zapisane projekty"><option value="">Zapisane projekty…</option></select>
                            <button class="studio-button" id="planner-load-local" type="button">Wczytaj wybrany</button>
                            <button class="studio-button" id="planner-delete-local" type="button">Usuń wybrany zapis</button>
                            <button class="studio-button" id="planner-clear" type="button">Nowy pusty projekt</button>
                        </div>
                        <p id="planner-storage-status" class="field-hint" role="status"></p>
                    </details>
                </div>
            </details>
            <section class="planner-workspace" id="planner-viewport" aria-label="Obszar projektowania">
                <div class="planner-canvas-toolbar" id="planner-draw-tools">
                    <button class="studio-button" data-tool="select" type="button" aria-pressed="true">Zaznacz</button>
                    <button class="studio-button" data-tool="draw" type="button" aria-pressed="false">Rysuj punkty</button>
                    <button class="studio-button" data-tool="pan" type="button" aria-pressed="false">Przesuń widok</button>
                    <button class="studio-button" id="planner-close" type="button">Zamknij obwód</button>
                    <label class="planner-snap"><input type="checkbox" id="planner-snap" checked> Przyciąganie 0,5 m</label>
                    <button class="studio-button" id="planner-zoom-in" type="button" aria-label="Powiększ">+</button>
                    <button class="studio-button" id="planner-zoom-out" type="button" aria-label="Oddal">−</button>
                </div>
                <div class="planner-canvas-toolbar" id="planner-3d-tools" hidden>
                    <label>Widok <select id="planner-camera">
                        <option value="perspective">Perspektywa</option><option value="top">Z góry</option><option value="street">Od ulicy</option>
                        <option value="yard">Od posesji</option><option value="side">Wybrany odcinek</option><option value="detail">Detal</option>
                    </select></label>
                    <label>Jakość <select id="planner-quality"><option value="auto">Automatyczna</option><option value="low">Niska</option><option value="medium">Średnia</option><option value="high">Wysoka</option></select></label>
                    <label><input id="planner-dimensions" type="checkbox"> Wymiary</label>
                    <label><input id="planner-environment" type="checkbox" checked> Otoczenie</label>
                    <label id="planner-motion-label">Otwór <select id="planner-motion"><option value="">Wybierz bramę lub furtkę</option></select></label>
                    <button class="studio-button" id="planner-toggle-gate" type="button" disabled>Otwórz / zamknij</button>
                </div>
                <div class="planner-stage">
                    <svg id="planner-canvas" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Rzut techniczny działki" tabindex="0"></svg>
                    <div id="planner-webgl" hidden></div>
                    <p class="planner-stage-message" id="planner-empty" hidden>Wybierz szablon lub zacznij rysować punkty.</p>
                </div>
                <div class="planner-workspace-footer">
                    <span id="planner-hint">Wybierz bok albo przeciągnij jego narożnik.</span>
                    <span id="planner-scale">Rzut działki · wymiary w metrach</span>
                    <button class="studio-button" id="planner-exit-full" type="button" hidden>Opuść pełny ekran</button>
                </div>
            </section>
            <details class="planner-pane planner-inspector" open>
                <summary>Właściwości</summary>
                <div class="planner-pane-body">
                    <label>Odcinek<select id="planner-edge-select" aria-label="Zaznacz odcinek"></select></label>
                    <p id="planner-selection-title" class="planner-selection-label"></p>
                    <?php require __DIR__ . '/planner-inspector.php'; ?>
                    <p id="planner-inspector-empty" hidden>Wybierz punkt, bok lub element na rzucie.</p>
                    <div class="planner-file-actions" id="planner-selection-actions">
                        <button class="studio-button" id="planner-delete-selection" type="button">Usuń zaznaczenie</button>
                    </div>
                </div>
            </details>
        </div>
        <?php require __DIR__ . '/planner-results.php'; ?>
    </div>
    <script type="application/json" id="planner-data"><?= json_encode($plannerConfig,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR) ?></script>
    <noscript><div class="wrap"><p class="notice">Edytor działki wymaga JavaScript. Wyceny serwerowe są dostępne w <a class="text-link" href="/kalkulatory">kalkulatorach</a>.</p></div></noscript>
    <?php endif; ?>
    <section class="wrap workspace-section planner-guide" aria-labelledby="planner-guide-heading">
        <div class="section-heading"><div><h2 class="ruled" id="planner-guide-heading">Jak zaprojektować ogrodzenie działki online?</h2><p>Od wymiarów granicy do zestawienia materiałów i kosztu montażu.</p></div></div>
        <div class="planner-guide-grid">
            <article class="tool-card"><h3>Odtwórz granice działki</h3><p>Wpisz szerokość i głębokość albo narysuj narożniki według pomiarów. Zamknięty obwód pokazuje powierzchnię działki. Przy ogrodzeniu jednej strony użyj otwartej linii.</p></article>
            <article class="tool-card"><h3>Zaplanuj wjazd i dobierz systemy</h3><p>Umieść otwory na wybranym boku. Położenie podaj od początku odcinka. Brama przesuwna potrzebuje także miejsca na przeciwwagę. Panele, palisadę i beton można łączyć na jednej działce.</p></article>
            <article class="tool-card"><h3>Przelicz materiały i pracę</h3><p>Wycena oddziela otwory od długości przęseł. Kosztorys pokazuje docinki, słupki, mocowania i montaż. Zapisz plan i prześlij go do indywidualnej wyceny po sprawdzeniu pomiarów.</p></article>
        </div>
        <p class="planner-related"><a class="text-link" href="/konfigurator">Konfigurator pojedynczego ogrodzenia 3D <?= icon('arrow') ?></a><a class="text-link" href="/kalkulatory">Kalkulatory materiałów i montażu <?= icon('arrow') ?></a><a class="text-link" href="/poradniki/brama-przesuwna-czy-dwuskrzydlowa">Jak rozplanować bramę <?= icon('arrow') ?></a><a class="text-link" href="/realizacje">Realizacje ogrodzeń <?= icon('arrow') ?></a><a class="text-link" href="/wycena">Indywidualna wycena <?= icon('arrow') ?></a></p>
    </section>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
