<?php
$imageAlt = $shownArticle['image_alt'] ?? '';
if (str_starts_with($shownArticle['image'],'/')):
    [$assetWidth,$assetHeight] = catalogImageSize($catalog,$shownArticle['image']); ?>
    <img src="<?= e($shownArticle['image']) ?>" alt="<?= e($imageAlt) ?>" width="<?= $assetWidth ?>" height="<?= $assetHeight ?>" loading="lazy" decoding="async">
<?php else:
    echo photo($shownArticle['image'],$imageAlt,$guideImageSizes);
endif;
