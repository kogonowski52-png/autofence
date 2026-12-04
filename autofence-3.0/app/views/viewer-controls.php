<div class="studio-toolbar" aria-label="Tryb podglądu">
    <button class="studio-button" type="button" id="show-3d" aria-pressed="false">Uruchom 3D</button>
    <button class="studio-button" type="button" id="show-2d" aria-pressed="true">Schemat 2D</button>
    <button class="studio-button" type="button" id="studio-full" hidden>Pełny ekran</button>
</div>
<div id="fence-webgl" hidden></div>
<div id="fence-preview"><?= fenceElevation(fenceScene($configuration, $pricing)) ?></div>
<div class="studio-toolbar" id="camera-tools" hidden>
    <label>Widok <select id="camera-view"><option value="street">Od ulicy</option><option value="front">Od frontu</option><option value="yard">Od posesji</option><option value="top">Z góry</option><option value="detail">Detal</option></select></label>
    <button class="studio-button" type="button" id="camera-reset">Reset</button>
    <button class="studio-button" type="button" id="gate-motion" hidden>Bramy i furtka</button>
    <label><input id="show-environment" type="checkbox" checked> Otoczenie</label>
</div>
<p class="notice notice-error studio-notice" id="studio-status" role="status" hidden></p>
