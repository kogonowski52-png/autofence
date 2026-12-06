<section class="home-section steps-section" aria-labelledby="process-title" data-reveal>
    <div class="section-heading"><div><h2 class="ruled" id="process-title">Jak przebiega realizacja zamówienia?</h2><p>Od pierwszego szkicu po gotowe ogrodzenie.</p></div></div>
    <ol class="order-steps">
        <?php foreach ([
            ['Projekt i wycena', 'Podajesz wymiary, wybierasz system i przesyłasz konfigurację lub opis.'],
            ['Pomiar na działce', 'Ustalamy przebieg ogrodzenia, wysokość, położenie wjazdu i zakres przygotowania terenu.'],
            ['Produkcja i dostawa', 'Przygotowujemy elementy dopasowane do uzgodnionego projektu i planujemy dostawę.'],
            ['Montaż i odbiór', 'Montujemy ogrodzenie i osprzęt, sprawdzamy bramy oraz omawiamy obsługę i konserwację.'],
        ] as $i => [$label, $copy]): ?>
            <li><span class="step-bullet"><?= e($i + 1) ?></span><h3><?= e($label) ?></h3><p><?= e($copy) ?></p></li>
        <?php endforeach; ?>
    </ol>
</section>
<section id="narzedzia" class="home-section" aria-labelledby="tools-heading" data-reveal>
    <div class="section-heading"><div><h2 class="ruled" id="tools-heading">Kalkulatory kosztów i materiałów</h2><p>Policz potrzebne elementy i porównaj budżet wariantów przed zamówieniem.</p></div><a class="text-link" href="/kalkulatory">Wszystkie kalkulatory <?= icon('arrow') ?></a></div>
    <?php require __DIR__ . '/tool-cards.php'; ?>
</section>
<section id="dla-firm" class="business-panel home-section" aria-labelledby="business-heading" data-reveal>
    <div class="business-image">
        <img src="/assets/investment-640.webp" srcset="/assets/investment-320.webp 320w, /assets/investment-640.webp 640w, /assets/investment-960.webp 960w" sizes="(max-width: 700px) 92vw, 44vw" width="960" height="540" alt="Wizualizacja ogrodzenia panelowego i bramy przesuwnej przy hali" loading="lazy" decoding="async">
        <span>Wizualizacja demonstracyjna</span>
    </div>
    <div class="business-copy">
        <h2 class="ruled" id="business-heading">Ogrodzenia dla firm, deweloperów i inwestycji</h2>
        <p>Dobierz ogrodzenie do sposobu użytkowania obiektu, logistyki dostaw i pracy bram. Zakres możemy opisać osobno dla każdego etapu.</p>
        <ul>
            <li><?= icon('factory') ?> Hale, magazyny i tereny firmowe</li>
            <li><?= icon('wall') ?> Osiedla i etapy inwestycji deweloperskiej</li>
            <li><?= icon('gate') ?> Bramy, szlabany i kontrola dostępu</li>
        </ul>
        <a href="/wycena?project_type=firma" class="button">Zapytaj o wycenę dla inwestycji <?= icon('arrow') ?></a>
    </div>
</section>
<section id="poradniki" class="home-section" aria-labelledby="articles-heading" data-reveal>
    <div class="section-heading"><div><h2 class="ruled" id="articles-heading">Najnowsze poradniki branżowe</h2><p>Praktyczne wskazówki przed wyborem ogrodzenia, zamówieniem materiałów i montażem.</p></div><a class="text-link" href="/poradniki">Wszystkie poradniki <?= icon('arrow') ?></a></div>
    <?php $listedArticles = array_slice(array_reverse($articles,true),0,3,true); require __DIR__ . '/article-cards.php'; unset($listedArticles); ?>
</section>
