<?php $shownDiagram = false; ?>
<?php foreach ($examplesForContent ?? [] as $exampleKey):
    if (in_array($exampleKey,['camera-plan','conduit'],true)) {
        require __DIR__.'/example-site-svg.php';
        continue;
    }
    $example = seoBuildExample($exampleKey,$pricing,$approvedRates,!$shownDiagram);
    if (!$example) continue;
    $shownDiagram = $shownDiagram || $example['svg'] !== '';
    ?>
    <section class="tool-card technical-example" data-content-example="<?= e($exampleKey) ?>">
        <h2><?= e($example['title']) ?></h2>
        <p>Orientacyjny przedmiar. Długość trasy transportu w przykładzie wynosi <?= $example['distance'] ?> km w jedną stronę.</p>
        <div class="offer-two">
            <dl class="cost-lines">
                <?php foreach ($example['costs'] as $label=>$value): ?><div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach; ?>
            </dl>
            <div>
                <h3>Wybrane pozycje przedmiaru</h3>
                <ul><?php foreach (array_slice($example['materials'],0,5) as $item): ?>
                    <li><?= e($item['label']) ?> · <?= e(rtrim(rtrim(number_format($item['quantity'],2,',',' '),'0'),',')) ?> <?= e($item['unit']) ?></li>
                <?php endforeach; ?></ul>
            </div>
        </div>
        <?php if ($example['svg']): ?>
            <figure class="technical-example-figure">
                <?= $example['svg'] ?>
                <figcaption>Rysunek poglądowy do przedmiaru. Wymiary montażowe potwierdź po pomiarze i doborze elementów.</figcaption>
            </figure>
        <?php endif; ?>
        <a class="text-link" href="<?= e($example['editor']) ?>">Zmień parametry w narzędziu <?= icon('arrow') ?></a>
    </section>
<?php endforeach; ?>
