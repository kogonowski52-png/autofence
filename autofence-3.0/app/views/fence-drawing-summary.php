<div class="fence-drawing-data">
    <ul class="fence-drawing-legend" aria-label="Legenda schematu">
        <li><span class="legend-span"></span>Przęsło</li>
        <li><span class="legend-cut"></span>D · Docinka</li>
        <li class="joniec-generic"><span class="legend-post"></span>Słupek (P · początek, K · koniec, N · narożnik)</li>
        <li class="joniec-optional"><span class="legend-post"></span>Słupek murowany</li>
        <li><span class="legend-base"></span>Podmurówka</li>
        <li class="joniec-optional"><span class="legend-base"></span>Fundament pod gruntem</li>
        <li><span class="legend-leaf"></span>Skrzydło ruchome</li>
        <li><span class="legend-travel"></span>Tor ruchu</li>
    </ul>
    <h3>Wymiary i podział</h3>
    <dl id="fence-drawing-metrics" class="fence-drawing-metrics">
        <?php foreach ($drawing['metrics'] as $label => $value): ?>
            <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
        <?php endforeach; ?>
    </dl>
    <dl class="fence-drawing-list">
        <div><dt><span class="joniec-generic">Układ przęseł</span><span class="joniec-optional">Podział osiowy</span></dt><dd id="fence-drawing-layout"><?= e($drawing['layout']) ?></dd></div>
        <div><dt>Docinki</dt><dd id="fence-drawing-cuts"><?= e($drawing['cuts']) ?></dd></div>
        <div><dt>Słupki</dt><dd id="fence-drawing-posts"><?= e($drawing['posts']) ?></dd></div>
    </dl>
    <ul id="fence-drawing-sides" class="fence-drawing-sides" <?= $drawing['sides'] ? '' : 'hidden' ?>>
        <?php foreach ($drawing['sides'] as $side): ?><li><?= e($side) ?></li><?php endforeach; ?>
    </ul>
    <p class="fence-drawing-note">Wymiary nominalne z kosztorysu. Poziome odległości w obrębie odcinka zachowują proporcje poza oznaczonym skrótem osi. Wysokość jest pokazana schematycznie.</p>
</div>
