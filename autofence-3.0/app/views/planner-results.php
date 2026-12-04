<section class="planner-results" aria-labelledby="planner-cost-title">
    <div class="planner-result-header">
        <div><h2 id="planner-cost-title">Kosztorys ogrodzenia działki</h2><p id="planner-status" aria-live="polite">Obliczam geometrię i koszty…</p></div>
        <div id="planner-total" class="planner-total"><small>Szacunek brutto</small><strong>—</strong></div>
    </div>
    <div id="planner-metrics" class="planner-metrics"></div>
    <ul class="planner-warnings" id="planner-warnings" hidden></ul>
    <div class="planner-result-actions">
        <label>Transport w jedną stronę (km)<input id="planner-distance" type="number" min="0" max="1000" step=".01" value="<?= e($plannerConfig['starter']['distance']/100) ?>"></label>
        <button class="studio-button" id="planner-variants" type="button">Porównaj warianty</button>
        <form method="post" action="/wycena" id="planner-transfer-form">
            <input type="hidden" name="planner_transfer" value="1"><input type="hidden" name="planner_project" id="planner-transfer-data">
            <button type="submit" class="button" id="planner-transfer" disabled>Przekaż projekt do wyceny <?= icon('arrow') ?></button>
        </form>
    </div>
    <div id="planner-variant-results" class="planner-variant-results" hidden></div>
    <details class="planner-document" open>
        <summary>Odcinki i podsumowanie finansowe</summary>
        <div class="planner-breakdown" id="planner-breakdown"></div>
        <div class="table-scroll"><table><caption class="visually-hidden">Koszt netto według odcinka</caption><thead><tr><th>Bok</th><th>System</th><th>Długość</th><th>Przęsła</th><th>Netto</th></tr></thead><tbody id="planner-side-rows"></tbody></table></div>
    </details>
    <details class="planner-document">
        <summary>Zestawienie materiałów i robocizny</summary>
        <div id="planner-counts" class="planner-breakdown"></div>
        <div class="table-scroll"><table><caption class="visually-hidden">Pozycje kosztorysu</caption><thead><tr><th>Bok</th><th>Pozycja</th><th>Ilość</th><th>Jedn.</th><th>Netto / jedn.</th><th>Netto</th></tr></thead><tbody id="planner-material-rows"></tbody></table></div>
    </details>
    <div class="planner-export-bar" aria-label="Pliki i udostępnianie">
        <button class="studio-button" id="planner-add-basket" type="button" disabled>Zapisz w koszyku wyceny</button>
        <button class="studio-button" id="planner-project-pdf" type="button">Projekt PDF</button>
        <button class="studio-button" id="planner-cost-pdf" type="button">Kosztorys PDF</button>
        <button class="studio-button" id="planner-export-csv" type="button">Materiały CSV</button>
        <button class="studio-button" id="planner-export-2d" type="button">Obraz 2D</button>
        <button class="studio-button" id="planner-export-3d" type="button">Obraz 3D</button>
        <button class="studio-button" id="planner-export-json" type="button">Eksport JSON</button>
        <button class="studio-button" id="planner-share" type="button">Udostępnij link</button>
        <p id="planner-action-message" role="status"></p>
        <label id="planner-share-label" hidden>Link do projektu<input type="url" id="planner-share-link" readonly></label>
    </div>
</section>
