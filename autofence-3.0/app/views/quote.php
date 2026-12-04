<?php
$quoteFields = $quote['fields'];
$quoteErrors = $quote['errors'];
?>
<main id="tresc">
    <?php pageHeading($page); ?>
    <div class="wrap workspace-section">
        <?php if ($quote['reference']): ?>
            <section class="tool-card confirmation" aria-labelledby="quote-confirmation">
                <?= icon('shield') ?>
                <h2 id="quote-confirmation">Zapytanie zostało zapisane</h2>
                <p>Numer zgłoszenia <strong><?= e($quote['reference']) ?></strong></p>
                <?php if ($config['quote_demo']): ?><p>Zgłoszenie jest w bazie testowej.</p><?php endif; ?>
                <a class="button" href="/">Wróć na stronę główną <?= icon('arrow') ?></a>
            </section>
        <?php else: ?>
            <div class="quote-layout">
                <section class="tool-card quote-form" aria-labelledby="quote-fields-title">
                    <h2 id="quote-fields-title">Dane i szczegóły zamówienia</h2>
                    <?php if ($config['quote_demo']): ?><p class="notice">Tryb testowy. Wpisz fikcyjne dane kontaktowe. Zgłoszenie zostanie zapisane w osobnej bazie demonstracyjnej.</p><?php endif; ?>
                    <?php if (!$quote['enabled'] && !$quote['notice']): ?><p class="notice notice-error">Wysyłka będzie możliwa po skonfigurowaniu bazy i informacji o administratorze danych.</p><?php endif; ?>
                    <?php if ($quote['notice']): ?><p class="notice notice-error" role="alert"><?= e($quote['notice']) ?></p><?php endif; ?>
                    <?php if (isset($quoteErrors['configuration'])): ?><p class="notice notice-error"><?= e($quoteErrors['configuration']) ?></p><?php endif; ?>
                    <form id="quote-form" method="post" action="/wycena" enctype="multipart/form-data">
                        <input type="hidden" name="csrf" value="<?= e($quote['token']) ?>">
                        <input type="hidden" name="quote_source" value="<?= e($quote['channel']) ?>">
                        <?php if ($quote['realization']): ?><input type="hidden" name="realization" value="<?= e($quote['realization']) ?>"><?php endif; ?>
                        <?php if ($quote['fence']): ?>
                            <input type="hidden" name="config" value="1">
                            <?php foreach (fenceFields($quote['fence']) as $field => $value): ?><input type="hidden" name="<?= e($field) ?>" value="<?= e($value) ?>"><?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($quote['basket']): ?><input type="hidden" name="basket_json" value="<?= e(json_encode($quote['basket']['snapshot'],JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>"><?php endif; ?>
                        <?php if ($quote['planner']): ?>
                            <input type="hidden" name="planner_project" value="<?= e(json_encode($quote['planner']['project'],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)) ?>">
                        <?php endif; ?>
                        <div class="trap-field"  aria-hidden="true"><label>Witryna<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                        <fieldset <?= $quote['enabled'] ? '' : 'disabled' ?>>
                            <div class="field-grid">
                                <?php foreach ([
                                    'full_name' => ['Imię i nazwisko', 'text', 'name', 100, true],
                                    'email' => ['Adres e-mail', 'email', 'email', 254, true],
                                    'phone' => ['Telefon (opcjonalnie)', 'tel', 'tel', 32, false],
                                    'locality' => ['Miejscowość lub kod pocztowy', 'text', 'address-level2', 100, true],
                                ] as $field => [$label, $type, $autocomplete, $max, $required]): ?>
                                    <div class="form-field">
                                        <label for="quote-<?= e($field) ?>"><?= e($label) ?></label>
                                        <input id="quote-<?= e($field) ?>" type="<?= e($type) ?>" name="<?= e($field) ?>" value="<?= e($quoteFields[$field] ?? '') ?>" maxlength="<?= e($max) ?>" autocomplete="<?= e($autocomplete) ?>"
                                            <?= $required ? 'required' : '' ?> <?= isset($quoteErrors[$field]) ? 'aria-invalid="true" aria-describedby="error-' . e($field) . '"' : '' ?>>
                                        <?php if (isset($quoteErrors[$field])): ?><p class="field-error" id="error-<?= e($field) ?>"><?= e($quoteErrors[$field]) ?></p><?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                                <div class="form-field">
                                    <label for="quote-project">Rodzaj inwestycji</label>
                                    <select id="quote-project" name="project_type" required <?= isset($quoteErrors['project_type']) ? 'aria-invalid="true" aria-describedby="error-project"' : '' ?>>
                                        <?php optionList(PROJECT_TYPES, $quoteFields['project_type']); ?>
                                    </select>
                                    <?php if (isset($quoteErrors['project_type'])): ?><p class="field-error" id="error-project"><?= e($quoteErrors['project_type']) ?></p><?php endif; ?>
                                </div>
                                <div class="form-field full-field">
                                    <label for="quote-message">Opis projektu<?= ($quote['fence']||$quote['planner']||$quote['basket']) ? ' (opcjonalnie)' : '' ?></label>
                                    <textarea id="quote-message" name="message" rows="5" maxlength="2000" <?= ($quote['fence']||$quote['planner']||$quote['basket']) ? '' : 'required minlength="10"' ?>
                                        placeholder="Podaj wymiary, termin lub informacje o terenie." <?= isset($quoteErrors['message']) ? 'aria-invalid="true" aria-describedby="error-message"' : '' ?>><?= e($quoteFields['message'] ?? '') ?></textarea>
                                    <?php if (isset($quoteErrors['message'])): ?><p class="field-error" id="error-message"><?= e($quoteErrors['message']) ?></p><?php endif; ?>
                                </div>
                            </div>
                            <?php if (!empty($salesEnabled)): ?>
                                <label class="form-field">Załączniki (opcjonalnie)<input name="attachments[]" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple><small>Zdjęcia lub PDF. Do 4 plików po 2 MB i 7 MB łącznie.</small></label>
                            <?php endif; ?>
                            <label class="check-line"><input name="privacy" type="checkbox" value="1" <?= $quote['privacy'] ? 'checked' : '' ?> required <?= isset($quoteErrors['privacy']) ? 'aria-invalid="true" aria-describedby="error-privacy"' : '' ?>><span>Potwierdzam, że zapoznałem się z <a href="/prywatnosc" target="_blank" rel="noopener">informacją o przetwarzaniu danych</a>.</span></label>
                            <?php if (isset($quoteErrors['privacy'])): ?><p class="field-error" id="error-privacy"><?= e($quoteErrors['privacy']) ?></p><?php endif; ?>
                            <button class="button" type="submit">Wyślij zapytanie <?= icon('arrow') ?></button>
                        </fieldset>
                    </form>
                </section>
                <aside class="tool-card summary-card" aria-labelledby="quote-summary-title">
                    <h2 id="quote-summary-title"><?= $quote['basket']?'Dołączony koszyk wyceny':($quote['planner']?'Dołączony projekt działki':($quote['fence']?'Dołączona konfiguracja':'Przygotuj dobre zapytanie')) ?></h2>
                    <?php if ($quote['basket']): $basket=$quote['basket']; ?>
                        <ul><?php foreach ($basket['items'] as $entry): ?><li><?= e($entry['label'].' · '.$entry['qty'].' '.$entry['unit']) ?></li><?php endforeach; ?></ul>
                        <div class="cost-total"><span><?= $basket['pending']?'Suma pozycji wycenionych':'Suma brutto' ?></span><strong><?= e(money($basket['total'])) ?></strong></div>
                        <?php if ($basket['pending']): ?><p>Pozycje wymagające indywidualnej wyceny: <?= $basket['pending'] ?>.</p><?php endif; ?>
                        <a class="text-link" href="/koszyk-wyceny">Wróć do koszyka <?= icon('arrow') ?></a>
                    <?php elseif ($quote['planner']): $plan=$quote['planner']; ?>
                        <p><?= e($plan['project']['name']) ?></p>
                        <dl class="cost-lines">
                            <div><dt>Długość ogrodzenia</dt><dd><?= e(meters($plan['fence_cm'])) ?></dd></div>
                            <div><dt>Długość przęseł</dt><dd><?= e(meters($plan['layout']['span_cm'])) ?></dd></div>
                            <div><dt>Netto</dt><dd><?= e(money($plan['net'])) ?></dd></div>
                            <div><dt>VAT</dt><dd><?= e(money($plan['vat'])) ?></dd></div>
                        </dl>
                        <div class="cost-total"><span>Suma brutto</span><strong id="planner-quote-total"><?= e(money($plan['total'])) ?></strong></div>
                        <?php if ($pricing['demo']): ?><p class="field-hint">Ceny demonstracyjne</p><?php endif; ?>
                        <a class="text-link" href="/planer-ogrodzenia">Wróć do planera <?= icon('arrow') ?></a>
                    <?php elseif ($quote['fence']): ?>
                        <dl class="cost-lines">
                            <?php foreach (fenceSummary($quote['fence'], $pricing) as $label => $value): ?><div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach; ?>
                        </dl>
                        <div class="cost-total"><span><?= isset($quote['estimate']['vat']) ? 'Suma brutto (orientacyjnie)' : 'Szacunek orientacyjny' ?></span><strong><?= e(money($quote['estimate']['total'])) ?></strong></div>
                        <?php if ($pricing['demo']): ?><p class="field-hint">Ceny demonstracyjne</p><?php endif; ?>
                        <a class="text-link" href="/konfigurator?<?= e(http_build_query(fenceFields($quote['fence']))) ?>">Edytuj konfigurację <?= icon('arrow') ?></a>
                        <a class="text-link" href="/wycena">Wycena bez konfiguracji <?= icon('arrow') ?></a>
                    <?php else: ?>
                        <ul class="quote-tips">
                            <li><?= icon('pin') ?> Podaj miejscowość i miejsce montażu.</li>
                            <li><?= icon('panel') ?> Oszacuj długość i wysokość przęseł.</li>
                            <li><?= icon('gate') ?> Wskaż planowane bramy i furtki.</li>
                        </ul>
                        <a class="button outline" href="/konfigurator">Dołącz projekt z konfiguratora <?= icon('arrow') ?></a>
                    <?php endif; ?>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</main>
