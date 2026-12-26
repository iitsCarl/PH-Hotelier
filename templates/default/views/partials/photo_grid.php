<?php

use DevCarl\Common\Utils\HtmlUtils;

debug_backtrace() || die ("Direct access not permitted");

// The photos of a page or an article ($gallery, from Content::getGallery(); $galleryTitle names a photo without
// label). Real pictures rather than backgrounds: the search engines index them with their text, and they load as
// they come into view, in the medium size, the big one opening in the viewer.
$gallery = $gallery ?? [];
$galleryTitle = trim((string) ($galleryTitle ?? ''));
if ($gallery !== []) { ?>
    <div class="row grid mb40">
        <?php
        foreach ($gallery as $photo) {
            $label = $photo['label'] !== '' ? $photo['label'] : $galleryTitle;
            $srcset = $photo['medium'] !== $photo['big']
                ? HtmlUtils::url($photo['medium']) . ' ' . (int) $photo['medium_w'] . 'w, ' . HtmlUtils::url($photo['big']) . ' ' . (int) $photo['big_w'] . 'w'
                : ''; ?>
            <div class="col-lg-4 col-md-6 grid-item">
                <div class="project-item-box">
                    <a href="<?php echo HtmlUtils::url($photo['big']); ?>" class="project-thumb image-link">
                        <img src="<?php echo HtmlUtils::url($photo['medium']); ?>"<?php if ($srcset !== '') { ?> srcset="<?php echo $srcset; ?>" sizes="(min-width: 1192px) 670px, (min-width: 992px) 540px, (min-width: 768px) 50vw, 100vw"<?php } ?> width="<?php echo (int) $photo['w']; ?>" height="<?php echo (int) $photo['h']; ?>" alt="<?php echo HtmlUtils::escape($label); ?>" loading="lazy" decoding="async">
                    </a>
                    <div class="content-wrap">
                        <div class="contents">
                            <span><?php echo HtmlUtils::escape($photo['label']); ?></span>
                        </div>
                    </div>
                    <a href="<?php echo HtmlUtils::url($photo['big']); ?>" class="image-link project-link" aria-label="<?php echo HtmlUtils::escape($label); ?>"><i class="fa-light fa-plus" aria-hidden="true"></i></a>
                </div>
            </div>
            <?php
        } ?>
    </div>
    <?php
}
