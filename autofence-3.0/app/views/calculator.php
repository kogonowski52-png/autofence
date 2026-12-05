<main id="tresc">
    <?php pageHeading($page); ?>
    <div class="wrap workspace-section">
        <div class="calculator-layout">
            <section class="tool-card calc-controls" aria-labelledby="calculator-parameters">
                <h2 id="calculator-parameters">Parametry obliczeń</h2>
                <?php if ($toolError): ?><p class="notice notice-error" role="alert"><?= e($toolError) ?></p><?php endif; ?>
                <form action="<?= e($page['path']) ?>#wynik" method="get" id="calculator-form">
                    <div class="field-grid">
                        <?php foreach ($toolFields as $name => [$label, $control, $default, $options]):
                            $selected = $toolInput[$name] ?? $default;
                            $controlId = 'calc-' . $name;
                            $foundationChoice=$name==='foundation' && in_array('joniec',$calculator['types']??[],true);
                            $masonryOptions=['none'=>'Bez podmurówki','prefab'=>'JONIEC · jedna warstwa bloczków','stone'=>'JONIEC · dwie warstwy bloczków'];
                        ?>
                        <label for="<?= e($controlId) ?>"><?= e($label) ?>
                            <?php if ($control === 'number'): ?>
                                <input id="<?= e($controlId) ?>" name="<?= e($name) ?>" type="number" min="<?= e($options) ?>" max="<?= e($toolFields[$name][4]) ?>" step="<?= e($toolFields[$name][5]) ?>" value="<?= e(str_replace(',', '.', (string)$selected)) ?>" required>
                            <?php elseif ($control === 'gate-width'):
                                $widthLists = [];
                                foreach ($pricing['gates'] as $kind => [, $widths]) {
                                    $widthLists[$kind] = array_combine(array_keys($widths), array_map('meters', array_keys($widths)));
                                }
                                $allWidths = $widthLists['sliding'] + $widthLists['swing'];
                            ?>
                                <select id="<?= e($controlId) ?>" name="<?= e($name) ?>" data-gate-widths="<?= e(json_encode($widthLists, JSON_THROW_ON_ERROR)) ?>"><?php optionList($allWidths, $selected); ?></select>
                            <?php else: ?>
                                <select id="<?= e($controlId) ?>" name="<?= e($name) ?>" <?php if ($foundationChoice): ?>
                                    data-foundation-standard="<?= e(json_encode($options,JSON_THROW_ON_ERROR)) ?>"
                                    data-foundation-joniec="<?= e(json_encode($masonryOptions,JSON_THROW_ON_ERROR)) ?>"<?php endif; ?>><?php
                                    optionList($foundationChoice && ($toolInput['type']??'')==='joniec'?$masonryOptions:$options, $selected); ?></select>
                            <?php endif; ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <button class="button" type="submit"><?= icon('calc') ?> Oblicz <?= icon('arrow') ?></button>
                </form>
            </section>
            <section class="cost-card calc-result" id="wynik" aria-labelledby="result-title">
                <div class="cost-head"><h2 id="result-title">Wynik obliczeń</h2><?php if ($pricing['demo'] && $slug !== 'panele-i-slupki'): ?><span>Ceny demonstracyjne</span><?php endif; ?></div>
                <?php if ($toolResult): ?>
                    <dl class="cost-lines">
                        <?php foreach ($toolResult['lines'] as $label => $line): ?><div><dt><?= e($label) ?></dt><dd><?= e($line) ?></dd></div><?php endforeach; ?>
                    </dl>
                    <div class="cost-total"><span><?= e($toolResult['label']) ?></span><strong id="calculated-value"><?= e($toolResult['value']) ?></strong></div>
                    <p class="field-hint"><?= $slug === 'panele-i-slupki' ? 'Sprawdź rozstaw i słupki narożne w specyfikacji wybranego systemu.' : 'Szacunek ma charakter poglądowy. Końcowy zakres ustalamy po pomiarze.' ?></p>
                    <a class="button" href="<?= e($toolResult['configure'] ?? '/wycena') ?>"><?= $toolResult['configure'] ? 'Przenieś do konfiguratora' : 'Zamów indywidualną wycenę' ?> <?= icon('arrow') ?></a>
                <?php else: ?>
                    <p class="field-hint">Uzupełnij poprawnie parametry, aby obliczyć wynik.</p>
                <?php endif; ?>
            </section>
        </div>
        <div class="guidance-grid">
            <section class="tool-card prose" aria-labelledby="instructions-title">
                <h2 id="instructions-title">Jak korzystać z kalkulatora?</h2>
                <ol><?php foreach ($calculator['steps'] as $step): ?><li><?= e($step) ?></li><?php endforeach; ?></ol>
                <p><?= e($calculator['advice']) ?></p>
            </section>
            <section class="tool-card related-list" aria-labelledby="related-title">
                <h2 id="related-title">Powiązane usługi i narzędzia</h2>
                <?php foreach ($calculator['related'] as $address => $label): ?><a href="<?= e($address) ?>"><?= e($label) ?> <?= icon('arrow') ?></a><?php endforeach; ?>
                <a href="/kalkulatory">Wszystkie kalkulatory <?= icon('arrow') ?></a>
            </section>
        </div>
    </div>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
