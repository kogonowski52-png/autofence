<div class="tool-link-grid">
    <?php foreach ($calculators as $key => $item): ?>
        <a class="tool-link" href="/kalkulatory/<?= e($key) ?>">
            <?= icon($item['icon']) ?>
            <span><strong><?= e($item['name']) ?></strong><small><?= e($item['description']) ?></small></span>
            <?= icon('arrow', 'tool-link-arrow') ?>
        </a>
    <?php endforeach; ?>
</div>
