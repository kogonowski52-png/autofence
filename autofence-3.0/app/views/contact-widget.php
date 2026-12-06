<aside class="contact-float <?= $inlineContact ? 'contact-float-inline wrap' : '' ?>" aria-label="Szybki kontakt z AutoFence">
    <?php if ($config['contact_widget_actions']): ?>
        <details class="contact-float-options">
            <summary aria-label="Opcje szybkiego kontaktu" data-contact-widget><?= icon('chevron') ?></summary>
            <div class="contact-float-panel">
                <strong><?= e($config['contact_widget_label']) ?></strong>
                <?php require __DIR__.'/company-links.php'; ?>
                <a class="button" href="/wycena">Zamów wycenę <?= icon('arrow') ?></a>
            </div>
        </details>
    <?php endif; ?>
    <a class="contact-float-call" href="tel:<?= e($phone) ?>" data-contact-widget aria-label="<?= e($config['contact_widget_label'].' '.$config['phone']) ?>">
        <span class="contact-float-icon"><?= icon('phone') ?></span>
        <span class="contact-float-text"><?= e($config['contact_widget_label']) ?><strong><?= e($config['phone']) ?></strong></span>
    </a>
</aside>
