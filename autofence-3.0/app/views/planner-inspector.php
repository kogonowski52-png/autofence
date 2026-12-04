<fieldset id="planner-edge-fields" class="planner-control-group" hidden>
    <legend>Parametry odcinka</legend>
    <div class="planner-pair">
        <label>Długość (m)<input id="planner-edge-length" type="number" min=".5" max="5000" step=".01"></label>
        <label>Kąt (°)<input id="planner-edge-angle" type="number" min="-360" max="360" step=".1"></label>
    </div>
    <label>Rodzaj<select data-side="type"><?php optionList($plannerConfig['types'],'panelowe-3d'); ?></select></label>
    <label>Model<select data-side="model"></select></label>
    <div class="planner-pair">
        <label>Wysokość<select data-side="height"><?php optionList(array_combine(array_keys($pricing['heights']),array_map('meters',array_keys($pricing['heights']))),150); ?></select></label>
        <label>Przęsło<select data-side="module"><?php optionList(designOptions($pricing)['module'],250); ?></select></label>
    </div>
    <div class="planner-colors" aria-label="Kolor z palety RAL">
        <?php foreach ($pricing['colors'] as $code=>[$label,$hex]): ?><button class="studio-button" data-ral="<?= e($code) ?>" type="button" aria-label="RAL <?= e($code.' '.$label) ?>" title="RAL <?= e($code.' '.$label) ?>"><svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"><rect width="20" height="20" rx="3" fill="<?= e($hex) ?>"/></svg></button><?php endforeach; ?>
    </div>
    <label>Słupek<select data-side="post"><?php optionList(designOptions($pricing)['post'],60); ?></select></label>
    <label class="joniec-generic">Podmurówka<select data-side="foundation"><?php optionList(array_map(static fn($v)=>$v[0],$pricing['foundations']),'none'); ?></select></label>
    <div class="planner-pair">
        <label class="joniec-generic">Wys. podmurówki<select data-side="base_height"><?php optionList(designOptions($pricing)['base_height'],20); ?></select></label>
        <label>Warunki<select data-side="ground"><?php optionList(designOptions($pricing)['ground'],'level'); ?></select></label>
    </div>
    <label class="planner-check"><input type="checkbox" data-side="labor"> Z montażem</label>
    <label class="planner-check"><input type="checkbox" data-side="enabled"> Ogrodzenie na tym boku</label>
    <div class="joniec-pair joniec-optional">
        <label>Profil<select data-side="profile"><?php optionList(designOptions($pricing)['profile'],40); ?></select></label>
        <label>Prześwit<select data-side="spacing"><?php optionList(designOptions($pricing)['spacing'],40); ?></select></label>
    </div>
    <?php $joniecStudio=false; $joniecActive=false; $joniecSettings=joniecDefaults($pricing['joniec']);
    require __DIR__.'/joniec-controls.php';
    $combStudio=false; $combActive=false; $combSettings=combDefaults($pricing,'standard');
    require __DIR__.'/comb-controls.php'; ?>
    <div id="planner-catalog-extras" class="planner-control-group" hidden></div>
    <div class="planner-file-actions">
        <button class="studio-button" id="planner-apply-all" type="button">Zastosuj na wszystkich</button>
        <button class="studio-button" id="planner-copy-side" type="button">Skopiuj parametry</button>
        <button class="studio-button" id="planner-paste-side" type="button">Wklej parametry</button>
    </div>
</fieldset>
<fieldset id="planner-point-fields" class="planner-control-group" hidden>
    <legend>Współrzędne punktu</legend>
    <div class="planner-pair"><label>X (m)<input id="planner-point-x" type="number" step=".01"></label><label>Y (m)<input id="planner-point-y" type="number" step=".01"></label></div>
</fieldset>
<fieldset id="planner-opening-fields" class="planner-control-group" hidden>
    <legend>Położenie otworu</legend>
    <label>Od początku odcinka (m)<input id="planner-opening-offset" type="number" min="0" step=".01"></label>
    <p id="planner-joniec-offset" class="field-hint" hidden></p>
    <label>Szerokość <select id="planner-opening-width"></select></label>
    <label id="planner-gap-width-label" hidden>Szerokość przerwy (m)<input id="planner-gap-width" type="number" min=".5" max="15" step=".01"></label>
    <label id="planner-opening-direction-label">Kierunek <select id="planner-opening-direction"></select></label>
    <label id="planner-opening-motor-label">Napęd <select id="planner-opening-motor"><?php optionList(['none'=>'Bez napędu']+array_combine(array_keys($pricing['motors']),array_column($pricing['motors'],0)),'none'); ?></select></label>
</fieldset>
<fieldset id="planner-equipment-fields" class="planner-control-group" hidden>
    <legend>Położenie wyposażenia</legend>
    <label>Od początku odcinka (m)<input id="planner-equipment-offset" type="number" min="0" step=".01"></label>
</fieldset>
<fieldset id="planner-object-fields" class="planner-control-group" hidden>
    <legend>Położenie i wymiary obiektu</legend>
    <div class="planner-pair">
        <?php foreach (['x'=>'X (m)','y'=>'Y (m)','width'=>'Szerokość (m)','depth'=>'Głębokość (m)','rotation'=>'Obrót (°)'] as $key=>$label): ?>
        <label><?= e($label) ?><input type="number" step="<?= $key==='rotation'?'1':'.01' ?>" data-object="<?= e($key) ?>"></label>
        <?php endforeach; ?>
    </div>
</fieldset>
