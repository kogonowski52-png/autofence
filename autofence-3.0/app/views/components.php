<?php
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function icon(string $name, string $class = ''): string
{
    $paths = [
        'arrow' => '<path d="M4 12h15m-6-6 6 6-6 6"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'play' => '<path d="m7 4 14 8-14 8Z"/>',
        'calc' => '<rect x="4" y="2" width="16" height="20" rx="3"/><path d="M8 7h8m-8 5h1m6 0h1m-8 5h1m6 0h1"/>',
        'shield' => '<path d="m12 2 9 4v5c0 6-5 9-9 11-4-2-9-5-9-11V6Z"/><path d="m8 12 3 3 5-6"/>',
        'tools' => '<path d="m3 3 4 1 4 4-2 2-4-4-2-3Zm11 10 7 7-2 2-7-7m8-12-5 5m5-5 2 2-1 5-4 2-3-1L5 21a2 2 0 0 1-3-3l9-9-1-3 2-4 5-1"/>',
        'pin' => '<path d="M20 9c0 6-8 13-8 13S4 15 4 9a8 8 0 0 1 16 0Z"/><circle cx="12" cy="9" r="2.5"/>',
        'panel' => '<path d="M2 5h20M2 19h20M4 3v18m4-18v18m4-18v18m4-18v18m4-18v18"/>',
        'slat' => '<path d="M3 21V4m18 17V4M6 4l12-2v19l-12-2V4Zm0 4 12-1M6 12h12m-12 4 12 1"/>',
        'wall' => '<path d="M2 20V8l10-4 10 4v12H2Zm0-8h20M2 16h20M8 8v4m8 0v4m-8 0v4"/>',
        'gate' => '<path d="M2 21V3m20 18V3M2 6h20M2 18h20m-16-12v12m4-12v12m4-12v12m4-12v12"/>',
        'intercom' => '<rect x="6" y="2" width="12" height="20" rx="2"/><circle cx="12" cy="8" r="2"/><path d="M10 15h4m-3 3h2"/>',
        'camera' => '<path d="m3 3 17 4-3 8-16-4 2-8Zm14 12 4 1m0-4v8h-4"/><path d="m6 12-2 7h5"/>',
        'factory' => '<path d="M2 21V10l7-4v5l6-4v4l3-1V3h4v18H2Zm4-4h2m4 0h2m4 0h2"/>',
        'bolt' => '<path fill="currentColor" d="m14 2-11 12h7l-1 8 12-13h-8l1-7Z"/>',
        'car' => '<path d="m3 10 3-6h12l3 6m-20 1 2-1h18l2 1v7H1v-7Zm2 7v3h3v-3m12 0v3h3v-3M5 14h2m10 0h2"/>',
        'help' => '<circle cx="12" cy="12" r="10"/><path d="M9 8a3 3 0 1 1 4 3c-1 .4-1 1.5-1 2m0 4h.01"/>',
        'phone' => '<path d="m5 3 4-1 3 5-3 3a14 14 0 0 0 5 5l3-3 5 3-1 4c-2 6-11 1-15-3S-1 4 5 3Z"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'close' => '<path d="m5 5 14 14m0-14L5 19"/>',
        'image' => '<rect x="2" y="3" width="20" height="18" rx="2"/><path d="m3 17 7-7 5 5 3-3 4 4"/><circle cx="16" cy="8" r="1"/>',
    ];
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}

function logo(): string
{
    return '<span class="logo"><svg viewBox="0 0 40 40" aria-hidden="true"><path fill="currentColor" d="M1 14 8 12v24l-7 2zm10-5 7-2v26l-7 2z"/><path fill="#ff6900" d="m21 2 7-1v32l-7-2zm10 3 7 3v29l-7-2z"/></svg>Auto<span>Fence</span></span>';
}

function photoDimensions(string $name): array
{
    static $dimensions=[];
    return $dimensions[$name] ??= (getimagesize(__DIR__ . '/../../public/assets/' . $name . '-640.webp') ?: [640,360]);
}

function photo(string $name, string $alt, string $sizes = '(max-width: 650px) 48vw, 25vw'): string
{
    $path = '/assets/' . e($name);
    [$width,$height]=photoDimensions($name);
    return '<img src="' . $path . '-640.webp" srcset="' . $path . '-320.webp 320w, ' . $path . '-640.webp 640w" sizes="' . e($sizes) . '" width="' . e($width) . '" height="' . e($height) . '" alt="' . e($alt) . '" loading="lazy" decoding="async">';
}

function breadcrumbs(array $items): string
{
    $parts = ['<a href="/">Strona główna</a>'];
    $last = array_key_last($items);
    foreach ($items as $index => [$label, $url]) {
        $parts[] = $index === $last
            ? '<span aria-current="page">' . e($label) . '</span>'
            : '<a href="' . e($url) . '">' . e($label) . '</a>';
    }
    return '<nav class="breadcrumbs" aria-label="Ścieżka nawigacji">' . implode('<span aria-hidden="true">/</span>', $parts) . '</nav>';
}

function pageHeading(array $page): void
{
    ?>
    <div class="tool-hero">
        <div class="wrap">
            <?= breadcrumbs($page['crumbs']) ?>
            <h1><?= e($page['heading'] ?? $page['title']) ?></h1>
            <p><?= e($page['lead'] ?? $page['description']) ?></p>
        </div>
    </div>
    <?php
}

function optionList(array $options, mixed $selected): void
{
    foreach ($options as $value => $label) {
        ?>
        <option value="<?= e($value) ?>" <?= (string)$value === (string)$selected ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php
    }
}

function realPhoto(array $item, string $sizes='(max-width: 700px) 45vw, 30vw'): string
{
    if ($photo=catalogImage($item['photos'][0]??null)) {
        return '<img src="'.e($photo).'" alt="'.e($item['title']).'" width="640" height="420" loading="lazy" decoding="async">';
    }
    $file='/assets/real-' . $item['slug'];
    [$width,$height]=photoDimensions('real-'.$item['slug']);
    return '<img src="'.e($file).'-640.webp" srcset="'.e($file).'-320.webp 320w, '.e($file).'-640.webp 640w, '.e($file).'-1200.webp 1200w" sizes="'.e($sizes).'" alt="'.e($item['title']).'" loading="lazy" decoding="async" width="'.e($width).'" height="'.e($height).'">';
}
