<?php if (in_array('1008.3',$versions,true)): ?>
<nav class="af-actions" aria-label="Centrum SEO">
    <a class="af-quiet" href="<?= e(salesUrl('seo-centrum')) ?>">Indeksowanie</a>
    <a class="af-quiet" href="<?= e(salesUrl('seo-centrum',['sekcja'=>'cennik'])) ?>#cennik-publiczny">Stawki publiczne</a>
    <a class="af-quiet" href="<?= e(salesUrl('seo-centrum',['sekcja'=>'miejscowosci'])) ?>#miejscowosci">Miejscowości</a>
    <a class="af-quiet" href="<?= e(salesUrl('realizacje')) ?>">Realizacje</a>
</nav>
<?php if (($_GET['sekcja'] ?? '') === 'miejscowosci'): require __DIR__.'/seo-locations.php'; return; endif; ?>
<?php endif; ?>
<?php $seoState = $config['seo_state']; ?>
<section class="af-panel">
    <h2>Indeksowanie</h2>
    <dl class="af-summary">
        <dt>Aktualny tryb</dt><dd><?= e(SEO_MODES[$seoState['mode']]) ?></dd>
        <dt>Publiczne adresy</dt><dd><?= $seoState['index'] ? 'Indeksowalne po spełnieniu kryteriów strony' : 'Nagłówek noindex aktywny' ?></dd>
        <dt>Robots.txt</dt><dd><?= $seoState['index'] ? 'Otwarte strony publiczne' : 'Blokada całej witryny' ?></dd>
        <dt>Sitemap</dt><dd><?= $seoState['index'] ? 'Dostępny' : 'Wyłączony' ?></dd>
        <dt>Canonical</dt><dd><?= e(SEO_ORIGIN) ?></dd>
    </dl>
    <?php foreach ($seoState['conflicts'] as $conflict): ?><p class="af-warning"><?= e($conflict) ?></p><?php endforeach; ?>
    <nav class="af-actions" aria-label="Pliki SEO"><a class="af-quiet" href="/robots.txt">Robots.txt</a>
        <?php if ($seoState['index']): ?><a class="af-quiet" href="/sitemap.xml">Sitemap XML</a><?php endif; ?>
    </nav>
    <form method="post" action="<?= e(salesUrl('seo-centrum')) ?>">
        <?php adminToken('erp-seo-mode'); ?>
        <div class="af-form-grid">
            <label>Tryb witryny<select name="mode">
                <?php foreach (SEO_MODES as $mode=>$label): ?>
                <option value="<?= e($mode) ?>" <?= $mode === $seoState['mode'] ? 'selected' : '' ?>
                    <?= $mode === 'production' && !$seoState['can_index'] && $mode !== $seoState['mode'] ? 'disabled' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select></label>
            <?php if ($seoState['can_index']): ?><label class="af-check"><input type="checkbox" name="confirm" value="1">Potwierdzam udostępnienie publicznych stron robotom</label><?php endif; ?>
        </div>
        <button class="button" type="submit">Zapisz tryb</button>
    </form>
</section>

<?php if (in_array('1008.2',$versions,true)): ?>
<section class="af-panel" id="cennik-publiczny">
    <h2>Publiczne stawki katalogu</h2>
    <p>Zatwierdź kwotę zapisaną w centralnym cenniku katalogu. Zmiana kwoty cofnie zgodność z zatwierdzoną stawką do czasu ponownej publikacji.</p>
    <p><a class="af-quiet" href="<?= e(salesUrl('ceny')) ?>">Centralne stawki katalogu</a> <a class="af-quiet" href="/cennik-ogrodzen">Podgląd cennika</a></p>
    <?php
        $publicApproved = seoApprovedRates($catalog);
        $centralRates = array_intersect_key($catalog?->rates() ?? [], catalogRatePaths($pricing));
        unset($centralRates['design_rates.vat']);
    ?>
    <?php if (!$centralRates): ?><p>Brak stawek zapisanych w centralnym cenniku katalogu.</p><?php endif; ?>
    <div class="table-scroll">
        <table class="af-table">
            <thead><tr><th scope="col">Stawka</th><th scope="col">Kwota netto</th><th scope="col">Publikacja</th></tr></thead>
            <tbody><?php foreach ($centralRates as $key=>$amount): ?>
                <tr><th scope="row"><?= e(catalogRateName($key,$pricing)) ?></th><td><?= e(money((int)$amount * (catalogRateUnit($key) === 'cents' ? 1 : 100))) ?></td>
                    <td><form method="post" action="<?= e(salesUrl('seo-centrum')) ?>">
                        <?php adminToken('erp-seo-rate'); ?>
                        <input type="hidden" name="rate_key" value="<?= e($key) ?>"><input type="hidden" name="amount" value="<?= e($amount) ?>">
                        <?php if (isset($publicApproved[$key])): ?><button name="approval" value="withdraw" class="af-quiet" type="submit">Wycofaj publikację</button>
                        <?php else: ?><button name="approval" value="confirm" class="af-quiet" type="submit">Zatwierdź kwotę publiczną</button><?php endif; ?>
                    </form></td></tr>
            <?php endforeach; ?></tbody>
        </table>
    </div>
</section>
<?php endif; ?>
