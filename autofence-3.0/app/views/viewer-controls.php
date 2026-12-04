<div class="studio-toolbar" aria-label="Tryb podglądu">
    <button class="studio-button" type="button" id="show-3d" aria-pressed="false" aria-controls="fence-webgl">Uruchom 3D</button>
    <button class="studio-button" type="button" id="show-2d" aria-pressed="true" aria-controls="fence-drawing-panel">Schemat 2D</button>
    <button class="studio-button" type="button" id="studio-full" hidden>Pełny ekran</button>
</div>
<div id="fence-webgl" hidden></div>
<div id="fence-drawing-panel">
    <p class="fence-drawing-scroll-hint">Przewiń rysunek w poziomie, aby zobaczyć cały odcinek.</p>
    <div id="fence-preview" role="region" aria-label="Rysunek techniczny ogrodzenia" tabindex="0"><?= fenceElevation($drawingScene, $configuration['type']) ?></div>
    <?php require __DIR__ . '/fence-drawing-summary.php'; ?>
</div>
<div class="studio-toolbar" id="camera-tools" hidden>
    <label>Widok <select id="camera-view"><option value="street">Od ulicy</option><option value="perspective">Perspektywa</option><option value="front">Od frontu</option><option value="yard">Od posesji</option><option value="top">Z góry</option><option value="detail">Detal</option></select></label>
    <button class="studio-button" type="button" id="camera-reset">Dopasuj projekt</button>
    <label>Jakość <select id="studio-quality"><option value="auto">Automatyczna</option><option value="low">Niska</option><option value="medium">Średnia</option><option value="high">Wysoka</option></select></label>
    <label><input id="studio-dimensions" type="checkbox"> Wymiary</label>
    <label><input id="show-environment" type="checkbox" checked> Otoczenie</label>
    <label id="studio-opening-label" hidden>Otwór <select id="studio-opening"><option value="">Wszystkie</option></select></label>
    <button class="studio-button" type="button" id="gate-motion" hidden>Otwórz / zamknij</button>
</div>
<p class="notice notice-error studio-notice" id="studio-status" role="status" hidden></p>
<ul class="planner-warnings studio-notice" id="studio-warnings" hidden></ul>
