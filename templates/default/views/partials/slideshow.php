<?php

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Core\Services\AssetsManager;

debug_backtrace() || die ("Direct access not permitted");

$slides = $slides ?? [];

$youtubeIdFromUrl = function (?string $url): ?string {
    if (empty($url)) return null;
    // youtu.be/ID, youtube.com/watch?v=ID, /embed/ID, /shorts/ID
    $patterns = [
        '#youtu\.be/([A-Za-z0-9_-]{11})#',
        '#youtube\.com/(?:watch\?v=|embed/|shorts/)([A-Za-z0-9_-]{11})#',
        '#youtube\.com/.*[?&]v=([A-Za-z0-9_-]{11})#',
    ];
    foreach ($patterns as $p) {
        if (preg_match($p, $url, $m)) return $m[1];
    }
    return null;
};

$vimeoIdFromUrl = function (?string $url): ?string {
    if (empty($url)) return null;
    if (preg_match('#vimeo\.com/(?:video/)?([0-9]{6,12})#', $url, $m)) {
        return $m[1];
    }
    return null;
};

$directVideoInfo = function (?string $url): ?array {
    $url = trim((string) $url);
    if ($url === '') return null;
    $path = parse_url($url, PHP_URL_PATH);
    if (!is_string($path) || $path === '') return null;
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $mimes = [
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
        'mov' => 'video/quicktime',
    ];
    if (!isset($mimes[$ext])) return null;
    return [
        'url' => $url,
        'type' => $mimes[$ext],
        'ext' => $ext,
    ];
};

// main.js sets the first slide background with these breakpoints, falling
// back to the big image when a size is missing; preloading the same file lets
// the browser fetch the LCP image before the scripts run.
$firstSlide = reset($slides);
if ($firstSlide && !empty($firstSlide['path']) && !$youtubeIdFromUrl($firstSlide['video'] ?? null) && !$vimeoIdFromUrl($firstSlide['video'] ?? null)) {
    AssetsManager::preloadImage(($firstSlide['path_small'] ?? '') ?: $firstSlide['path'], '(max-width: 768px)');
    AssetsManager::preloadImage(($firstSlide['path_medium'] ?? '') ?: $firstSlide['path'], '(min-width: 769px) and (max-width: 1600px)');
    AssetsManager::preloadImage($firstSlide['path'], '(min-width: 1601px)');
}

if (!empty($slides)) { ?>
	
    <section class="hero-wrapper hero-1 band">
        <?php $slideshowTexts = DevCarl\Services\SiteContext::get()->texts; ?>
        <div class="hero-slider-active owl-carousel" data-prev="<?php echo HtmlUtils::escape($slideshowTexts['PREV'] ?? 'Prev'); ?>" data-next="<?php echo HtmlUtils::escape($slideshowTexts['NEXT'] ?? 'Next'); ?>">

            <?php
            foreach ($slides as $i => $slide) {
                $videoUrl = (string) ($slide['video'] ?? '');
                $ytId = $youtubeIdFromUrl($videoUrl);
                $vimeoId = !$ytId ? $vimeoIdFromUrl($videoUrl) : null;
                $directVideo = (!$ytId && !$vimeoId) ? $directVideoInfo($videoUrl) : null;
                $hasVideo = $ytId || $vimeoId || $directVideo;
                $posterUrl = !empty($slide['path']) ? $slide['path'] : ''; ?>
                
                <div class="single-slide bg-cover<?php echo $hasVideo ? ' has-video' : ''; ?>"
                    <?php if ($ytId): ?>
                        data-yt="<?php echo htmlspecialchars($ytId, ENT_QUOTES, 'UTF-8'); ?>"
                    <?php elseif (!$hasVideo && !empty($slide['path'])): ?>
                        data-bg="<?php echo HtmlUtils::url($slide['path']); ?>"
                        <?php if (!empty($slide['path_medium'])): ?>data-bg-medium="<?php echo HtmlUtils::url($slide['path_medium']); ?>"<?php endif; ?>
                        <?php if (!empty($slide['path_small'])): ?>data-bg-small="<?php echo HtmlUtils::url($slide['path_small']); ?>"<?php endif; ?>
                    <?php endif; ?>>
                    
                    <?php if ($directVideo): ?>

                        <div class="hero-video hero-video--direct" aria-hidden="true">
                            <video
                                class="hero-video__el"
                                src="<?php echo HtmlUtils::url($directVideo['url']); ?>"
                                autoplay
                                muted
                                loop
                                playsinline
                                preload="<?php echo $i === 0 ? 'auto' : 'metadata'; ?>"
                                <?php if ($posterUrl !== ''): ?>poster="<?php echo HtmlUtils::url($posterUrl); ?>"<?php endif; ?>
                                tabindex="-1"
                            >
                                <source src="<?php echo HtmlUtils::url($directVideo['url']); ?>" type="<?php echo HtmlUtils::escape($directVideo['type']); ?>">
                            </video>
                        </div>

                    <?php elseif ($ytId): ?>

                        <div class="hero-video" aria-hidden="true">
                            <iframe 
                                src="https://www.youtube-nocookie.com/embed/<?php echo $ytId; ?>?autoplay=1&mute=1&loop=1&playlist=<?php echo $ytId; ?>&controls=0&rel=0&modestbranding=1&playsinline=1"
                                frameborder="0" 
                                allow="autoplay; fullscreen; picture-in-picture" 
                                allowfullscreen 
                                title="<?php echo HtmlUtils::escape(DevCarl\Services\SiteContext::get()->text('BACKGROUND_VIDEO', ['fr' => 'Vidéo d\'arrière-plan', 'en' => 'Background video', 'ar' => 'فيديو الخلفية'])); ?>">
                            </iframe>
                        </div>

                    <?php elseif ($vimeoId): ?>

                        <div class="hero-video" aria-hidden="true">
                            <iframe
                                src="https://player.vimeo.com/video/<?php echo $vimeoId; ?>?background=1&autoplay=1&muted=1&loop=1&byline=0&title=0"
                                frameborder="0"
                                allow="autoplay; fullscreen; picture-in-picture"
                                allowfullscreen
                                title="<?php echo HtmlUtils::escape(DevCarl\Services\SiteContext::get()->text('BACKGROUND_VIDEO', ['fr' => 'Vidéo d\'arrière-plan', 'en' => 'Background video', 'ar' => 'فيديو الخلفية'])); ?>">
                            </iframe>
                        </div>

                    <?php endif; ?>

                    <?php
                    if (!empty($slide['legend'])) { ?>

                        <div class="container">
                            <div class="row">
                                <div class="col-12 col-lg-8">
                                    <div class="hero-contents pe-lg-3">
                                        <?php echo HtmlUtils::sanitizeRichText($slide['legend']); ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php
                    } ?>
                </div>

                <?php
            } ?>
            
        </div>
        <div class="slider-nav"></div>
    </section>
    <script>
        (function () {
            function startHeroVideos() {
                document.querySelectorAll('.hero-video__el').forEach(function (v) {
                    v.muted = true;
                    v.defaultMuted = true;
                    v.playsInline = true;
                    var p = v.play && v.play();
                    if (p && typeof p.catch === 'function') {
                        p.catch(function () {});
                    }
                });
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', startHeroVideos);
            } else {
                startHeroVideos();
            }
            if (window.jQuery) {
                window.jQuery(document).on('initialized.owl.carousel translated.owl.carousel', startHeroVideos);
            }
        })();
    </script>

    <?php
} ?>
