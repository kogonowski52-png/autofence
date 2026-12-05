<?php
$values = fenceFields($configuration);
$modelOptions = array_map(static fn(array $models) => array_map(static fn(array $model) => $model[0], $models), $pricing['models']);
$drawingScene = fenceScene($configuration, $pricing);
$drawing = fenceDrawingSummary($drawingScene);
$joniecStudio=true;
$joniecActive=$configuration['type']==='joniec';
$joniecSettings=$configuration['joniec']??joniecDefaults($pricing['joniec']);
?>
<main id="tresc">
    <?php pageHeading($page); ?>
    <div class="wrap workspace-section">
        <?php if ($configurationError): ?><p class="notice notice-error">Parametry z adresu są nieprawidłowe. Możesz skonfigurować ogrodzenie od początku.</p><?php endif; ?>
        <?php require __DIR__ . '/design-presets.php'; ?>
        <form id="fence-configurator"  action="<?= e($page['path']) ?>" method="get" class="config-layout" <?= $joniecActive?'data-joniec-active':'' ?> data-model-options="<?= e(json_encode($modelOptions, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>">
            <input type="hidden" name="advanced" value="1">
            <?php if ($selectedCatalogProduct): ?>
                <input type="hidden" name="produkt" value="<?= e($selectedCatalogProduct['sku']) ?>"><input type="hidden" name="wariant" value="<?= e($selectedCatalogProduct['variant']) ?>">
            <?php endif; ?>
            <div class="config-controls" id="parametry">
                <?php if ($selectedCatalogProduct): ?><div class="tool-card" id="catalog-bound"><strong><?= e($selectedCatalogProduct['name']) ?></strong>
                    <p class="field-hint">Wymiary i kolor pochodzą z wariantu katalogowego. Długość, przebieg i wyposażenie możesz zmienić.</p>
                    <button class="studio-button" id="catalog-detach" type="button">Edytuj parametry produktu</button></div><?php endif; ?>
                <fieldset class="tool-card">
                    <legend><?= icon('panel') ?> Przęsła ogrodzenia</legend>
                    <div class="family-picker" aria-label="Wybór typu ogrodzenia" hidden>
                        <?php foreach ($pricing['types'] as $family=>[$name,,$style]): ?>
                            <button type="button" class="studio-button" data-family="<?= e($family) ?>" aria-pressed="<?= $family===$values['type']?'true':'false' ?>"><?= icon(match($style){'mesh2d','mesh3d'=>'panel','concrete','joniec'=>'wall',default=>'slat'}) ?> <?= e($name) ?></button>
                        <?php endforeach; ?>
                    </div>
                    <div class="field-grid">
                        <label for="fence-type">Rodzaj ogrodzenia<select id="fence-type" name="type"><?php optionList(array_map(static fn(array $type) => $type[0], $pricing['types']), $values['type']); ?></select></label>
                        <label for="fence-model">Model przęsła<select id="fence-model" name="model"><?php optionList($modelOptions[$values['type']], $values['model']); ?></select></label>
                        <label for="fence-length">Długość (m)<input id="fence-length" type="number" name="length" min="1" max="5000" step="0.01" value="<?= e($values['length']) ?>" required></label>
                        <label for="fence-height">Wysokość wypełnienia<select id="fence-height" name="height"><?php optionList(array_combine(array_keys($pricing['heights']), array_map('meters', array_keys($pricing['heights']))), $values['height']); ?></select></label>
                    </div>
                    <p class="field-hint">W ustawieniach przebiegu wybierz, czy długość obejmuje otwory na bramy i furtkę.</p>
                </fieldset>
                <fieldset class="tool-card">
                    <legend><?= icon('wall') ?> Kolor i podmurówka</legend>
                    <div class="swatches" role="group" aria-label="Kolor RAL">
                        <?php foreach ($pricing['colors'] as $code => [$name, $hex]): ?>
                            <label class="swatch">
                                <input type="radio" name="color" value="<?= e($code) ?>" <?= (string)$code === $values['color'] ? 'checked' : '' ?>>
                                <span><svg width="26" height="22" viewBox="0 0 26 22" aria-hidden="true"><rect width="26" height="22" rx="3" fill="<?= e($hex) ?>"/></svg><strong>RAL <?= e($code) ?></strong><small><?= e($name) ?></small></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <label class="wide-field joniec-generic" for="fence-foundation">Podmurówka<select id="fence-foundation" name="foundation"><?php optionList(array_map(static fn(array $foundation) => $foundation[0], $pricing['foundations']), $values['foundation']); ?></select></label>
                </fieldset>
                <fieldset class="tool-card">
                    <legend><?= icon('gate') ?> Wjazd i montaż</legend>
                    <div class="field-grid">
                        <?php foreach ($pricing['gates'] as $gate => [$label, $widths]): ?>
                            <label for="fence-<?= e($gate) ?>">Brama <?= e(strtolower($label)) ?><select id="fence-<?= e($gate) ?>" name="<?= e($gate) ?>"><?php optionList([0 => 'Bez bramy'] + array_combine(array_keys($widths), array_map('meters', array_keys($widths))), $values[$gate]); ?></select></label>
                        <?php endforeach; ?>
                        <label for="fence-wicket">Furtka<select id="fence-wicket" name="wicket"><?php optionList([0 => 'Bez furtki', 1 => 'Furtka · ' . meters($pricing['wicket']['width'])], $values['wicket']); ?></select></label>
                        <label for="fence-motor">Automatyka<select id="fence-motor" name="motor" aria-describedby="motor-hint"><?php optionList(['none' => 'Bez automatyki'] + array_map(static fn(array $motor) => $motor[0], $pricing['motors']), $values['motor']); ?></select></label>
                        <label for="fence-labor">Montaż<select id="fence-labor" name="labor"><?php optionList([0 => 'Same materiały', 1 => 'Dolicz robociznę'], $values['labor']); ?></select></label>
                    </div>
                    <p class="field-hint" id="motor-hint">Napęd jest naliczany osobno dla każdej dodanej bramy. Ostateczny dobór zależy od parametrów wjazdu.</p>
                </fieldset>
                <?php require __DIR__ . '/joniec-controls.php'; ?>
                <?php $combStudio=true; $combActive=hasComb($configuration); $combSettings=$configuration['comb']??combDefaults($pricing,$values['model']);
                require __DIR__.'/comb-controls.php'; ?>
                <?php require __DIR__ . '/design-controls.php'; ?>
                <a class="text-link mobile-config-link" href="#podglad-konfiguratora">Sprawdź podgląd i koszt <?= icon('arrow') ?></a>
                <noscript><button class="button" type="submit">Przelicz i odśwież podgląd <?= icon('arrow') ?></button></noscript>
            </div>
            <div class="config-output" data-view="2d">
                <section class="scene-card" id="podglad-konfiguratora" aria-labelledby="preview-title">
                    <div class="scene-head"><div><h2 id="preview-title">Podgląd ogrodzenia</h2><p id="studio-view-description">Elewacja i szczegóły otworów</p></div><span class="scene-view" id="scene-mode">2D</span></div>
                    <?php require __DIR__ . '/viewer-controls.php'; ?>
                    <div class="scene-note"><a class="text-link mobile-config-link" href="#parametry">Edytuj parametry <?= icon('arrow') ?></a></div>
                </section>
                <section class="cost-card" aria-labelledby="config-price">
                    <div class="cost-head"><h2 id="config-price">Szacunkowa wycena</h2><?php if ($pricing['demo']): ?><span>Ceny demonstracyjne</span><?php endif; ?></div>
                    <dl class="cost-lines">
                        <?php foreach (['fence' => 'Przęsła i słupki', 'foundation' => 'Podmurówka', 'access' => 'Bramy i furtka', 'motor' => 'Automatyka', 'materials' => 'Materiały razem', 'labor' => 'Robocizna i transport'] as $key => $label): ?>
                            <div class="<?= $key === 'materials' ? 'cost-subtotal' : '' ?>" <?= in_array($key, ['foundation', 'access', 'motor'], true) && !$estimate[$key] ? 'hidden' : '' ?>><dt><?= e($label) ?></dt><dd data-cost="<?= e($key) ?>"><?= e($estimate['pending'] && !$estimate[$key] ? 'Do wyceny' : money($estimate[$key])) ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                    <div class="cost-total"><span id="studio-total-label"><?= $estimate['pending'] ? 'Suma wycenionych pozycji brutto' : 'Razem brutto (orientacyjnie)' ?></span><strong data-cost="total" aria-live="polite"><?= e($estimate['pending'] && !$estimate['total'] ? 'Indywidualna wycena' : money($estimate['total'])) ?></strong></div>
                    <p class="field-hint" id="studio-price-pending" <?= empty($estimate['pending'])?'hidden':'' ?>>Suma obejmuje wycenione pozycje. Pozostałe wymagają indywidualnej oferty.</p>
                    <p class="notice notice-error" id="configuration-status" role="status" hidden></p>
                    <button class="button outline" id="configuration-retry" type="submit" hidden>Przelicz ponownie <?= icon('arrow') ?></button>
                    <button class="button" id="configuration-transfer" type="submit" formaction="/wycena" name="config" value="1">Przekaż konfigurację do wyceny <?= icon('arrow') ?></button>
                </section>
                <section class="tool-card summary-card" aria-labelledby="summary-title">
                    <h2 id="summary-title">Podsumowanie konfiguracji</h2>
                    <dl class="cost-lines" id="fence-summary">
                        <?php foreach (fenceSummary($configuration, $pricing) as $label => $value): ?>
                            <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                </section>
            </div>
        </form>
        <?php require __DIR__ . '/estimate-document.php'; ?>
        <div class="mobile-design-price">
            <span>Szacunek brutto <strong id="mobile-design-total"><?= e($estimate['pending'] && !$estimate['total'] ? 'Indywidualna wycena' : money($estimate['total'])) ?></strong></span>
            <a href="#podglad-konfiguratora" class="studio-button">Podgląd <?= icon('arrow') ?></a>
        </div>
        <script type="application/json" id="initial-design"><?= json_encode(['costs'=>$estimate,'fields'=>$values,'summary'=>fenceSummary($configuration,$pricing),'model3d'=>$drawingScene], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
        <script type="application/json" id="comb-models"><?= json_encode($pricing['comb']['models'],JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR) ?></script>
        <script type="application/json" id="joniec-catalog"><?= json_encode(['catalog'=>seoJoniecForClient($pricing['joniec']),'initial'=>$joniecSettings,
            'defaults'=>array_map(static fn($id)=>joniecDefaults($pricing['joniec'],$id),array_combine(array_keys($pricing['joniec']['systems']),array_keys($pricing['joniec']['systems'])))],
            JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
    </div>
    <section class="wrap workspace-section config-guide" aria-labelledby="config-guide-title">
        <h2 id="config-guide-title"><?= isset($page['guide']) ? 'Jak ustawić ten projekt?' : 'Zaprojektuj ogrodzenie krok po kroku' ?></h2>
        <p><?= e($page['guide'] ?? 'Wybierz system, ustaw długość odcinka i wysokość, a następnie dodaj bramę oraz furtkę. Podgląd 2D pokazuje położenie otworów i podział przęseł. Z modelu możesz też przejść do zestawienia materiałów i zapytania o wycenę.') ?></p>
        <div class="offer-actions">
            <?php if (isset($page['service_link'])): ?><a class="text-link" href="<?= e($page['service_link']) ?>">Warianty i montaż</a><a class="text-link" href="<?= e($page['calculator_link']) ?>">Powiązany kalkulator</a><?php endif; ?>
            <a class="text-link" href="/planer-ogrodzenia">Zaplanuj cały obwód działki</a>
            <a class="text-link" href="/cennik-ogrodzen">Zasady wyceny i stawki</a>
        </div>
        <p class="offer-scope-links">Narzędzia dla wybranych systemów</p>
        <ul class="offer-link-list"><?php foreach (seoToolPages() as $slug=>$tool): if ($page['path']==='/konfigurator/'.$slug) continue; ?>
            <li><a class="text-link" href="/konfigurator/<?= e($slug) ?>"><?= e($tool[0]) ?></a></li>
        <?php endforeach; ?></ul>
    </section>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
