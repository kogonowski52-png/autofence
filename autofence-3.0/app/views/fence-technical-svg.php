<svg xmlns="http://www.w3.org/2000/svg" width="1024" height="<?= $height ?>" viewBox="0 0 1024 <?= $height ?>"
     role="img" aria-labelledby="fence-drawing-title fence-drawing-description" data-fence-drawing="technical"
     font-family="system-ui, sans-serif">
    <title id="fence-drawing-title">Schemat techniczny ogrodzenia</title>
    <desc id="fence-drawing-description">Elewacje kolejnych odcinków pokazują słupki, moduły, docinki i otwory. Przy bramach i furtkach rzut z góry pokazuje ruch skrzydeł. Przęsła: <?= e(meters($scene['length'])) ?>.</desc>
    <defs>
        <pattern id="fence-sheet-grid" width="22" height="22" patternUnits="userSpaceOnUse">
            <path d="M22 0H0V22" stroke="#e1e9ef" fill="none" stroke-width="1"/>
        </pattern>
        <pattern id="fence-foundation-hatch" width="9" height="9" patternUnits="userSpaceOnUse">
            <rect width="9" height="9" fill="#c6ced1"/>
            <path d="m-2 2 4-4M0 9l9-9m-2 11 4-4" stroke="#9eaaae" stroke-width="1"/>
        </pattern>
        <pattern id="fence-travel-hatch" width="8" height="8" patternUnits="userSpaceOnUse">
            <path d="m-2 2 4-4M0 8l8-8m-2 10 4-4" stroke="#c55b22" stroke-opacity=".53" stroke-width="1.25"/>
        </pattern>
        <pattern id="fence-shortage-hatch" width="8" height="8" patternUnits="userSpaceOnUse">
            <rect width="8" height="8" fill="#fbeaea"/>
            <path d="m-2 2 4-4M0 8l8-8m-2 10 4-4" stroke="#ab3533" stroke-opacity=".58" stroke-width="1.25"/>
        </pattern>
        <marker id="fence-motion-arrow" viewBox="0 0 12 12" refX="10" refY="6" markerWidth="7" markerHeight="7" orient="auto" markerUnits="strokeWidth">
            <path d="M2 2l8 4-8 4" fill="none" stroke="#ac4108" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"/>
        </marker>
    </defs>
    <?php foreach ($panels as $panel): ?>
        <g transform="translate(0 <?= $panel['y'] ?>)" data-sheet="<?= $panel['kind'] ?>" data-y="<?= $panel['y'] ?>" data-height="<?= $panel['height'] ?>">
            <rect width="1024" height="<?= $panel['height'] ?>" fill="#f8fafc"/>
            <rect y="49" width="1024" height="<?= $panel['height'] - 49 ?>" fill="url(#fence-sheet-grid)"/>
            <path d="M0 49h1024" stroke="#cfdbe4"/>
            <path d="M0 <?= $panel['height'] - 1 ?>h1024" stroke="#d0dbe4" stroke-width="2"/>
            <?php
            $run = $panel['run'];
            if ($panel['kind'] === 'elevation') {
                require __DIR__ . (isset($run['joniec'])?'/joniec-elevation.php':'/fence-elevation-row.php');
            } else {
                $bay = $panel['bay'];
                require __DIR__ . '/fence-opening-plan.php';
            }
            ?>
        </g>
    <?php endforeach; ?>
</svg>
