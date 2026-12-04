<details class="tool-card materials-document" open>
    <summary>Zestawienie i pliki projektu</summary>
    <div class="document-totals" id="document-totals"></div>
    <div class="table-scroll"><table><thead><tr><th>Pozycja</th><th>Ilość</th><th>Jedn.</th><th>Cena netto</th><th>Wartość netto</th></tr></thead><tbody id="material-rows"></tbody></table></div>
    <div class="studio-toolbar">
        <button class="studio-button" id="studio-add-basket" type="button">Zapisz w koszyku wyceny</button>
        <button class="studio-button" id="download-pdf" type="button">Pobierz PDF</button>
        <button class="studio-button" id="download-materials" type="button">Pobierz CSV</button>
        <button class="studio-button" id="download-image" type="button">Pobierz obraz</button>
        <button class="studio-button" id="save-design" type="button">Zapisz projekt JSON</button>
        <label class="studio-button file-button">Wczytaj JSON<input type="file" id="load-design" accept=".json,application/json"></label>
        <button class="studio-button" id="share-design" type="button">Udostępnij link</button>
        <button class="studio-button" id="compare-design" type="button">Dodaj do porównania</button>
        <a class="studio-button" href="/konfigurator">Nowy projekt</a>
    </div>
    <p id="document-status" class="field-hint" role="status"></p>
    <div id="variants" class="comparison-variants"></div>
</details>
