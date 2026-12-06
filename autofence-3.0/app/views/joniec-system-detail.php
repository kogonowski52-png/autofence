<?php
$system = $service['system'];
$sourceCatalog = $service['joniec'];
$codes = array_unique([...$system['posts'],...$system['base']]);
$surface = ['smooth'=>'gładka','grain'=>'ziarnista','scratch'=>'szczotkowana','split'=>'łupana'];
?>
<section class="tool-card joniec-series">
    <h2>Moduły, zakończenia i kolory w modelu <?= e($system['name']) ?></h2>
    <p>Powierzchnia <?= e($surface[$system['texture']]) ?>. Wymiary podano w kolejności długość × głębokość × wysokość. Przy elementach składanych wymiary dotyczą kompletnego modułu.</p>
    <div class="table-scroll">
        <table>
            <thead><tr><th scope="col">Bloczek</th><th scope="col">Wymiary (mm)</th><th scope="col">Zakończenie</th><th scope="col">Wymiary daszka (mm)</th><th scope="col">Kolory ujęte w modelu bloczka</th></tr></thead>
            <tbody><?php foreach ($codes as $sku):
                [$long,$deep,$high,$cap] = $sourceCatalog['blocks'][$sku];
                $colors = $sourceCatalog['limited_colors'][$sku] ?? $system['colors'];
                ?><tr><th scope="row"><?= e($sku) ?></th><td><?= e("$long × $deep × $high") ?></td><td><?= e($cap) ?></td>
                    <td><?= e(implode(' × ',array_slice($sourceCatalog['caps'][$cap],0,3))) ?></td>
                    <td><?= e(implode(', ',array_map(static fn(string $key): string => $sourceCatalog['colors'][$key][0],$colors))) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table>
    </div>
    <?php if ($service['series'] === 'classic'): ?><p>Seria archiwalna. Zgodność elementu i rzeczywistą dostępność trzeba potwierdzić przy renowacji.</p><?php endif; ?>
    <p>Ustal model słupka i muru, a następnie porównaj podmurówkę, prześwit i wysokość. Palisada, grzebień i żaluzja mają odmienne mocowania oraz obciążenia. Pozycję podpór bramy i furtki potwierdź przed fundamentowaniem.</p>
    <ul class="offer-link-list">
        <li><a href="<?= e($service['studio']) ?>">Przedmiar i widoki 2D/3D</a></li>
        <li><a href="/planer-ogrodzenia?preset=joniec-front">Przykładowa działka z frontem JONIEC</a></li>
        <?php if (str_starts_with($service['series'],'gorc')): ?>
            <li><a href="<?= e($system['source']) ?>">Dokumentacja systemu GORC producenta</a></li>
        <?php else: ?>
            <li><a href="https://joniec.pl/do-pobrania/instrukcje-budowy-ogrodzenia-roma-2025/1802">Instrukcja budowy ROMA producenta</a></li>
        <?php endif; ?>
    </ul>
</section>
