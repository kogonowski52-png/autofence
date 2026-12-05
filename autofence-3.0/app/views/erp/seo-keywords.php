<section class="af-panel">
    <h2>Biblioteka słów kluczowych</h2>
    <p>Mapa przypisuje frazy do usług, lokalizacji, kalkulatorów i poradników według intencji. Pozycje i ruch odczytasz z wgranego raportu Search Console.</p>
    <div class="table-scroll"><table class="af-table">
        <thead><tr><th scope="col">Fraza</th><th scope="col">Intencja</th><th scope="col">Adres</th><th scope="col">Cel strony</th></tr></thead>
        <tbody><?php
        $csv = fopen(__DIR__.'/../../../docs/build-1008-keywords.csv','rb');
        if ($csv) {
            fgetcsv($csv,8192,';','"','');
            while (($entry=fgetcsv($csv,8192,';','"',''))!==false) {
                if (count($entry)!==4) continue;
                [$keyword,$intent,$url,$role] = $entry;
                $href = substr($url,strlen(SEO_ORIGIN));
                ?><tr><th scope="row"><?= e($keyword) ?></th><td><?= e($intent) ?></td><td><a href="<?= e($href) ?>"><?= e($href) ?></a></td><td><?= e($role) ?></td></tr><?php
            }
            fclose($csv);
        }
        ?></tbody>
    </table></div>
</section>
