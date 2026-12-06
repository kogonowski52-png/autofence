<?php $isCamera = $exampleKey === 'camera-plan'; ?>
<figure class="tool-card technical-example-figure">
    <svg class="example-site-svg" viewBox="0 0 640 315" role="img" aria-labelledby="<?= e($exampleKey) ?>-title <?= e($exampleKey) ?>-desc">
        <title id="<?= e($exampleKey) ?>-title"><?= $isCamera ? 'Przykładowe kadry przy wejściu' : 'Punkty prowadzenia przewodów przy wjeździe' ?></title>
        <desc id="<?= e($exampleKey) ?>-desc">Rzut przykładowej strefy 14 na 6 metrów z bramą o świetle 4 m i furtką o świetle 1 m.</desc>
        <rect x="60" y="46" width="520" height="223" rx="8" fill="#eaf0f3"/>
        <rect x="98" y="65" width="130" height="65" rx="4" fill="#cedce4"/>
        <text x="116" y="104">Elewacja</text>
        <path d="M60 245h160m150 0h60m37 0h113" stroke="#304958" stroke-width="5" fill="none"/>
        <path d="M220 254v12m150-12v12m60-12v12m37-12v12M220 260h150m60 0h37" stroke="#394e5a" fill="none"/>
        <text x="222" y="292">Wjazd 4 m</text><text x="410" y="292">Furtka 1 m</text>
        <text x="420" y="35">Głębokość 6 m</text>
        <?php if ($isCamera): ?>
            <path d="M201 122l32 119h160z" fill="#fa9a5c" fill-opacity=".4" stroke="#a64721"/>
            <path d="M428 230l-16 39h73z" fill="#4a8f9b" fill-opacity=".35" stroke="#215f70"/>
            <circle cx="201" cy="122" r="6" fill="#a64721"/>
            <circle cx="428" cy="230" r="6" fill="#215f70"/>
            <text x="247" y="165">Kadr ogólny</text><text x="438" y="209">Kadr wejścia</text>
        <?php else: ?>
            <path d="M201 122h-15v101h265v18m-237-18v19m165-19v19" stroke="#ab4b1f" stroke-width="4" fill="none" stroke-dasharray="7 5"/>
            <circle cx="201" cy="122" r="6" fill="#ab4b1f"/>
            <circle cx="214" cy="240" r="6" fill="#ab4b1f"/>
            <circle cx="379" cy="240" r="6" fill="#ab4b1f"/>
            <circle cx="451" cy="240" r="6" fill="#ab4b1f"/>
            <text x="222" y="157">Dostęp serwisowy</text><text x="242" y="211">Przejście pod wjazdem</text>
        <?php endif; ?>
    </svg>
    <figcaption><?= $isCamera ? 'Położenie urządzeń i pola widzenia do sprawdzenia na miejscu. Rysunek nie przedstawia zasięgu konkretnej kamery.' : 'Trasę, przewody i wymagania ochrony należy ustalić ze specjalistą na podstawie wybranych urządzeń.' ?></figcaption>
</figure>
