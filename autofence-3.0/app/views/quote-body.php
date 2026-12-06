<?php
$quoteEndpoint = $page['path'];
$fromContact = $quoteEndpoint === '/kontakt';
$quoteFields = $quote['fields'];
$quoteErrors = $quote['errors'];
$shortForm = $quote['form'] === 'contact';
$leadDetails = $quote['lead']['context'];
$extended = in_array($quote['form'],['inwestycja','firma','wykonawca','pomiar'],true) && !$quote['fence'] && !$quote['planner'] && !$quote['basket'];
$chooseService = ($fromContact || $extended) && empty($leadDetails['service']);
$priceText = static fn(array $estimate): string => !empty($estimate['pending']) && !$estimate['total'] ? 'Indywidualna wycena' : money($estimate['total']);
?>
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
                    <h2 id="quote-fields-title"><?= $shortForm ? 'Dane kontaktowe i wiadomość' : 'Dane i szczegóły zamówienia' ?></h2>
                    <?php if (!empty($leadDetails['service']) || !empty($leadDetails['realization'])): ?>
                        <p class="field-hint"><?= e(!empty($leadDetails['service']) ? seoServices()[$leadDetails['service']][0] : ($config['quote_project_title'] ?? 'Wybrana realizacja')) ?></p>
                    <?php endif; ?>
                    <?php if ($config['quote_demo']): ?><p class="notice">Tryb testowy. Wpisz fikcyjne dane kontaktowe. Zgłoszenie zostanie zapisane w osobnej bazie demonstracyjnej.</p><?php endif; ?>
                    <?php if (!$quote['enabled'] && !$quote['notice']): ?><p class="notice notice-error">Wysyłka będzie możliwa po skonfigurowaniu bazy i informacji o administratorze danych.</p><?php endif; ?>
                    <?php if ($quote['notice']): ?><p class="notice notice-error" role="alert"><?= e($quote['notice']) ?></p><?php endif; ?>
                    <?php if (isset($quoteErrors['configuration'])): ?><p class="notice notice-error"><?= e($quoteErrors['configuration']) ?></p><?php endif; ?>
                    <form id="quote-form" method="post" action="<?= e($quoteEndpoint) ?>" enctype="multipart/form-data">
                        <input type="hidden" name="csrf" value="<?= e($quote['token']) ?>">
                        <input type="hidden" name="quote_source" value="<?= e($quote['channel']) ?>">
                        <input type="hidden" name="lead_kind" value="<?= e($quote['form']) ?>">
                        <?php if (!$chooseService): ?><input type="hidden" name="lead_service" value="<?= e($leadDetails['service'] ?? '') ?>"><?php endif; ?>
                        <?php if (!empty($leadDetails['page'])): ?><input type="hidden" name="lead_page" value="<?= e($leadDetails['page']) ?>"><?php endif; ?>
                        <input type="hidden" name="lead_town" value="<?= e($leadDetails['town'] ?? '') ?>">
                        <input type="hidden" name="af_attribution" value="">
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
                                ] as $field => [$label, $type, $autocomplete, $max, $required]): if ($shortForm && !$fromContact && $field === 'locality') continue; if ($shortForm && $field === 'locality') $required = false; ?>
                                    <div class="form-field">
                                        <label for="quote-<?= e($field) ?>"><?= e($label) ?></label>
                                        <input id="quote-<?= e($field) ?>" <?= $field === 'locality' && ($fromContact || $extended) ? 'list="quote-towns"' : '' ?> type="<?= e($type) ?>" name="<?= e($field) ?>" value="<?= e($quoteFields[$field] ?? '') ?>" maxlength="<?= e($max) ?>" autocomplete="<?= e($autocomplete) ?>"
                                            <?= $required ? 'required' : '' ?> <?= isset($quoteErrors[$field]) ? 'aria-invalid="true" aria-describedby="error-' . e($field) . '"' : '' ?>>
                                        <?php if (isset($quoteErrors[$field])): ?><p class="field-error" id="error-<?= e($field) ?>"><?= e($quoteErrors[$field]) ?></p><?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                                <?php if ($fromContact || $extended): ?>
                                    <datalist id="quote-towns"><?php foreach ($towns as $entry): ?><option value="<?= e($entry['name']) ?>"><?php endforeach; ?></datalist>
                                <?php endif; ?>
                                <?php if ($chooseService): ?>
                                    <div class="form-field"><label for="contact-service">Rodzaj usługi</label>
                                        <select id="contact-service" name="lead_service"><?php optionList([''=>'Wybierz usługę']+array_map(static fn(array $item): string => $item[0],seoServices()),$leadDetails['service'] ?? ''); ?></select>
                                    </div>
                                <?php endif; ?>
                                <?php if ($shortForm): ?><input name="project_type" value="inna" type="hidden">
                                <?php else: ?><div class="form-field">
                                    <label for="quote-project">Rodzaj inwestycji</label>
                                    <select id="quote-project" name="project_type" required <?= isset($quoteErrors['project_type']) ? 'aria-invalid="true" aria-describedby="error-project"' : '' ?>>
                                        <?php optionList(PROJECT_TYPES, $quoteFields['project_type']); ?>
                                    </select>
                                    <?php if (isset($quoteErrors['project_type'])): ?><p class="field-error" id="error-project"><?= e($quoteErrors['project_type']) ?></p><?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <?php if ($extended): ?>
                                    <div class="form-field"><label for="lead-length">Orientacyjna długość (m)</label><input id="lead-length" name="lead_length" type="number" step="0.01" min="0.10" max="5000" value="<?= e(str_replace(',','.',$leadDetails['length'])) ?>" <?= isset($quoteErrors['lead_length'])?'aria-invalid="true" aria-describedby="error-lead-length"':'' ?>>
                                        <?php if (isset($quoteErrors['lead_length'])): ?><p class="field-error" id="error-lead-length"><?= e($quoteErrors['lead_length']) ?></p><?php endif; ?></div>
                                    <div class="form-field"><label for="lead-date"><?= $quote['form'] === 'pomiar' ? 'Proponowany dzień pomiaru' : 'Proponowany termin' ?></label><input id="lead-date" name="lead_date" type="date" value="<?= e($leadDetails['date']) ?>" <?= isset($quoteErrors['lead_date'])?'aria-invalid="true" aria-describedby="error-lead-date"':'' ?>>
                                        <?php if (isset($quoteErrors['lead_date'])): ?><p class="field-error" id="error-lead-date"><?= e($quoteErrors['lead_date']) ?></p><?php endif; ?></div>
                                <?php endif; ?>
                                <div class="form-field full-field">
                                    <label for="quote-message"><?= $shortForm ? 'Wiadomość' : 'Opis projektu' ?><?= ($quote['fence']||$quote['planner']||$quote['basket']) ? ' (opcjonalnie)' : '' ?></label>
                                    <textarea id="quote-message" name="message" rows="5" maxlength="2000" <?= ($quote['fence']||$quote['planner']||$quote['basket']) ? '' : 'required minlength="10"' ?>
                                        placeholder="<?= $shortForm ? 'Napisz, w czym możemy pomóc.' : 'Podaj wymiary, termin lub informacje o terenie.' ?>" <?= isset($quoteErrors['message']) ? 'aria-invalid="true" aria-describedby="error-message"' : '' ?>><?= e($quoteFields['message'] ?? '') ?></textarea>
                                    <?php if (isset($quoteErrors['message'])): ?><p class="field-error" id="error-message"><?= e($quoteErrors['message']) ?></p><?php endif; ?>
                                </div>
                            </div>
                            <?php if (!empty($salesEnabled) && (!$shortForm || $fromContact)): ?>
                                <label class="form-field">Załączniki (opcjonalnie)<input name="attachments[]" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple><small>Zdjęcia lub PDF. Do 4 plików po 2 MB i 7 MB łącznie.</small></label>
                            <?php endif; ?>
                            <label class="check-line"><input name="privacy" type="checkbox" value="1" <?= $quote['privacy'] ? 'checked' : '' ?> required <?= isset($quoteErrors['privacy']) ? 'aria-invalid="true" aria-describedby="error-privacy"' : '' ?>><span>Potwierdzam, że zapoznałem się z <a href="/prywatnosc" target="_blank" rel="noopener">informacją o przetwarzaniu danych</a>.</span></label>
                            <?php if (isset($quoteErrors['privacy'])): ?><p class="field-error" id="error-privacy"><?= e($quoteErrors['privacy']) ?></p><?php endif; ?>
                            <button class="button" type="submit"><?= $quote['form'] === 'pomiar' ? 'Zamów pomiar' : 'Wyślij zapytanie' ?> <?= icon('arrow') ?></button>
                        </fieldset>
                    </form>
                </section>
                <aside class="tool-card summary-card" aria-labelledby="quote-summary-title">
                    <h2 id="quote-summary-title"><?= $quote['basket']?'Dołączony koszyk wyceny':($quote['planner']?'Dołączony projekt działki':($quote['fence']?'Dołączona konfiguracja':'Przygotuj dobre zapytanie')) ?></h2>
                    <?php if ($quote['basket']): $basket=$quote['basket']; ?>
                        <ul><?php foreach ($basket['items'] as $entry): ?><li><?= e($entry['label'].' · '.$entry['qty'].' '.$entry['unit']) ?></li><?php endforeach; ?></ul>
                        <div class="cost-total"><span><?= $basket['pending']?'Suma pozycji wycenionych':'Suma brutto' ?></span><strong><?= e($priceText($basket)) ?></strong></div>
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
                        <div class="cost-total"><span><?= $plan['pending'] ? 'Suma wycenionych pozycji' : 'Suma brutto' ?></span><strong id="planner-quote-total"><?= e($priceText($plan)) ?></strong></div>
                        <?php if ($pricing['demo']): ?><p class="field-hint">Ceny demonstracyjne</p><?php endif; ?>
                        <a class="text-link" href="/planer-ogrodzenia">Wróć do planera <?= icon('arrow') ?></a>
                    <?php elseif ($quote['fence']): ?>
                        <dl class="cost-lines">
                            <?php foreach (fenceSummary($quote['fence'], $pricing) as $label => $value): ?><div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach; ?>
                        </dl>
                        <div class="cost-total"><span><?= !empty($quote['estimate']['pending']) ? 'Suma wycenionych pozycji' : (isset($quote['estimate']['vat']) ? 'Suma brutto (orientacyjnie)' : 'Szacunek orientacyjny') ?></span><strong><?= e($priceText($quote['estimate'])) ?></strong></div>
                        <?php if ($pricing['demo']): ?><p class="field-hint">Ceny demonstracyjne</p><?php endif; ?>
                        <a class="text-link" href="/konfigurator?<?= e(http_build_query(fenceFields($quote['fence']))) ?>">Edytuj konfigurację <?= icon('arrow') ?></a>
                        <a class="text-link" href="/wycena">Wycena bez konfiguracji <?= icon('arrow') ?></a>
                    <?php else: ?>
                        <?php require __DIR__.'/company-links.php'; ?>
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
