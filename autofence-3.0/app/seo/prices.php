<?php
declare(strict_types=1);

function seoPriceRows(): array
{
    return [
        ['Ogrodzenie panelowe 3D, baza 1,50 m','types.panelowe-3d.1','mounting.panelowe-3d','m','m','/ogrodzenia-panelowe'],
        ['Palisada pozioma, baza 1,50 m','types.palisadowe-poziome.1','mounting.palisadowe-poziome','m','m','/ogrodzenia-palisadowe'],
        ['Profil grzebieniowy 40 × 60 mm','comb.rates.profile_40x60','mounting.grzebieniowe','m profilu','m ogrodzenia','/ogrodzenia-grzebieniowe'],
        ['Żaluzja, baza 1,50 m','types.zaluzjowe.1','mounting.zaluzjowe','m','m','/ogrodzenia-zaluzjowe'],
        ['Bloczek JONIEC BH28','joniec.blocks.BH28.4','joniec.rates.masonry_labor','szt.','moduł','/ogrodzenia-joniec'],
        ['Wypełnienie betonowe, baza 1,50 m','types.betonowe.1','mounting.betonowe','m','m','/ogrodzenia-betonowe'],
        ['Brama przesuwna, światło 4 m','gates.sliding.1.400','gates.sliding.2','szt.','szt.','/bramy-przesuwne'],
        ['Brama dwuskrzydłowa, światło 3,50 m','gates.swing.1.350','gates.swing.2','szt.','szt.','/bramy-dwuskrzydlowe'],
        ['Furtka, światło 1 m','wicket.rate','wicket.mounting','szt.','szt.','/furtki-na-wymiar'],
        ['Napęd domowy do bramy przesuwnej','motors.standard.1.sliding','motors.standard.2.sliding','kpl.','kpl.','/automatyka-bramowa'],
        ['Montaż palisady pionowej',null,'mounting.palisadowe-pionowe',null,'m','/montaz-ogrodzen'],
        ['Dojazd lub transport','design_rates.transport',null,'km w jedną stronę',null,'/montaz-ogrodzen'],
        ['Fundament pod ogrodzenie murowane','design_rates.concrete','joniec.rates.footing_labor','m³ betonu','m fundamentu','/fundamenty-pod-ogrodzenia'],
    ];
}

function seoApprovedRates(?CatalogStore $catalog): array
{
    if (!$catalog) return [];
    try {
        $rows = $catalog->db->query('SELECT a.rate_key,a.amount FROM af_seo_public_rates a
            JOIN af_catalog_rates r ON r.rate_key=a.rate_key AND r.amount=a.amount')->fetchAll(PDO::FETCH_KEY_PAIR);
        return array_map('intval', $rows);
    } catch (PDOException $error) {
        if ($error->getCode() !== '42S02') throw $error;
        return [];
    }
}

function seoRateLabel(array $approved, ?string $key, ?string $unit): string
{
    if ($key === null) return '—';
    if (!isset($approved[$key])) return 'Indywidualna wycena';
    return money($approved[$key] * (catalogRateUnit($key) === 'cents' ? 1 : 100)).' / '.$unit;
}

function seoPriceExamples(array $pricing, array $approved, array $calculator): array
{
    $examples = [];
    foreach ([12, 24, 36] as $length) {
        $type = $length === 36 ? 'panelowe-2d' : 'panelowe-3d';
        $query = ['length'=>(string)$length, 'type'=>$type, 'height'=>'150', 'labor'=>'1'];
        $configuration = fenceConfiguration($query, $pricing);
        [, $quantities] = calculateTool('panele-i-slupki', $calculator, $pricing, $query);
        $materialKey = 'types.'.$type.'.1';
        $laborKey = 'mounting.'.$type;
        $modifierKeys = ['models.'.$type.'.standard.1','colors.7016.2'];
        $modifiersApproved = !array_filter($modifierKeys, static fn(string $key): bool => !isset($approved[$key]) && catalogPriceValue($pricing, $key) !== 0);
        $values = $configuration && $modifiersApproved && isset($approved[$materialKey],$approved[$laborKey])
            ? estimateFence($configuration, $pricing)
            : null;
        $examples[] = ['length'=>$length, 'type'=>$pricing['types'][$type][0], 'quantities'=>$quantities['lines'] ?? [], 'price'=>$values,
            'configure'=>'/konfigurator/panelowe?'.http_build_query($query + ['basis'=>'total'])];
    }
    return $examples;
}

function seoChangeRate(PDO $db, array $pricing, array $post, int $actor): void
{
    $key = $post['rate_key'] ?? '';
    if (!is_string($key) || !isset(catalogRatePaths($pricing)[$key]) || $key === 'design_rates.vat') {
        throw new DomainException('Wybierz stawkę z publicznego cennika katalogu.');
    }
    if (($post['approval'] ?? '') === 'withdraw') {
        salesQuery($db, 'DELETE FROM af_seo_public_rates WHERE rate_key=?', [$key]);
        return;
    }
    if (($post['approval'] ?? '') !== 'confirm') throw new DomainException('Wybierz operację zatwierdzenia stawki.');
    $amount = $post['amount'] ?? '';
    if (!is_string($amount) || !preg_match('/\A[0-9]{1,10}\z/D', $amount)) throw new DomainException('Wybierz zapisaną stawkę.');
    $saved = salesQuery($db, 'INSERT INTO af_seo_public_rates (rate_key,amount,approved_by)
        SELECT rate_key,amount,? FROM af_catalog_rates WHERE rate_key=? AND amount=?
        ON DUPLICATE KEY UPDATE amount=VALUES(amount), approved_by=VALUES(approved_by), approved_at=CURRENT_TIMESTAMP',
        [$actor,$key,(int)$amount]);
    if ($saved->rowCount() === 0 && !salesOne($db, 'SELECT a.rate_key FROM af_seo_public_rates a JOIN af_catalog_rates r ON r.rate_key=a.rate_key AND r.amount=a.amount
        WHERE a.rate_key=? AND a.amount=?', [$key,(int)$amount])) {
        throw new DomainException('Zapisana stawka została zmieniona. Odśwież formularz i sprawdź kwotę.');
    }
}

function seoJoniecForClient(array $catalog): array
{
    unset($catalog['rates']);
    $catalog['blocks'] = array_map(static fn(array $block): array => array_slice($block, 0, 4), $catalog['blocks']);
    $catalog['caps'] = array_map(static fn(array $cap): array => array_slice($cap, 0, 3), $catalog['caps']);
    return $catalog;
}
