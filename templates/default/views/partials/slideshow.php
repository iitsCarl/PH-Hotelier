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

$hasManySlides = count($slides) > 1;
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
                
                <div class="single-slide bg-cover<?php echo $hasVideo ? ' has-video' : (!empty($slide['path']) ? ' has-kb' : ''); ?>"
                    <?php if ($ytId): ?>
                        data-yt="<?php echo htmlspecialchars($ytId, ENT_QUOTES, 'UTF-8'); ?>"
                    <?php endif; ?>>
                    
                    <?php if ($directVideo): ?>

                        <div class="hero-video hero-video--direct" aria-hidden="true">
                            <video
                                class="hero-video__el"
                                src="<?php echo HtmlUtils::url($directVideo['url']); ?>"
                                autoplay
                                muted
                                <?php if (!$hasManySlides): ?>loop<?php endif; ?>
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

                    <?php elseif (!empty($slide['path'])): ?>

                        <div class="hero-kb-bg<?php echo ($i % 2 === 1) ? ' is-kb-alt' : ''; ?>" aria-hidden="true">
                            <picture>
                                <?php if (!empty($slide['path_small'])): ?>
                                    <source media="(max-width: 768px)" srcset="<?php echo HtmlUtils::url($slide['path_small']); ?>">
                                <?php endif; ?>
                                <?php if (!empty($slide['path_medium'])): ?>
                                    <source media="(min-width: 769px) and (max-width: 1600px)" srcset="<?php echo HtmlUtils::url($slide['path_medium']); ?>">
                                <?php endif; ?>
                                <img
                                    class="hero-kb-bg__img"
                                    src="<?php echo HtmlUtils::url($slide['path']); ?>"
                                    alt=""
                                    decoding="async"
                                    <?php if ($i === 0): ?>fetchpriority="high"<?php endif; ?>
                                >
                            </picture>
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
            var activeCleanup = null;
            var fallbackTimer = null;
            var DEFAULT_DELAY = 8000;

            function clearPending() {
                if (fallbackTimer) {
                    clearTimeout(fallbackTimer);
                    fallbackTimer = null;
                }
                if (typeof activeCleanup === 'function') {
                    activeCleanup();
                    activeCleanup = null;
                }
            }

            function prepVideo(v, shouldLoop) {
                v.muted = true;
                v.defaultMuted = true;
                v.playsInline = true;
                if (shouldLoop) {
                    v.loop = true;
                    v.setAttribute('loop', '');
                } else {
                    v.loop = false;
                    v.removeAttribute('loop');
                }
            }

            function safePlay(v) {
                var p = v.play && v.play();
                if (p && typeof p.catch === 'function') {
                    p.catch(function () {});
                }
            }

            function syncHeroSlider() {
                var sliderEl = document.querySelector('.hero-1 .hero-slider-active');
                if (!sliderEl) return;

                var $ = window.jQuery;
                var $slider = $ ? $(sliderEl) : null;
                var allItems = sliderEl.querySelectorAll('.owl-item');
                var isCarousel = allItems.length > 0;
                var realSlideCount = 0;

                if (isCarousel) {
                    realSlideCount = sliderEl.querySelectorAll('.owl-item:not(.cloned)').length;
                } else {
                    realSlideCount = sliderEl.querySelectorAll('.single-slide').length;
                }

                var hasMany = realSlideCount > 1;
                clearPending();

                // Pause any inactive videos so they never compete or fire ended off-screen
                var activeItem = isCarousel ? sliderEl.querySelector('.owl-item.active') : sliderEl;
                var activeVideo = activeItem ? activeItem.querySelector('.hero-video__el') : null;
                var activeKb = activeItem ? activeItem.querySelector('.hero-kb-bg') : null;

                // Pause inactive videos and restart Ken Burns cleanly on the active image slide
                sliderEl.querySelectorAll('.hero-video__el').forEach(function (v) {
                    if (v !== activeVideo) {
                        prepVideo(v, false);
                        try { v.pause(); } catch (e) {}
                    }
                });

                sliderEl.querySelectorAll('.hero-kb-bg').forEach(function (kb) {
                    if (kb !== activeKb) {
                        var parentItem = kb.closest('.owl-item');
                        if (!parentItem || !parentItem.classList.contains('owl-animated-out')) {
                            kb.classList.remove('is-kb-active');
                        }
                    }
                });

                if (activeKb) {
                    // Restart GPU animation cleanly every time this slide becomes active
                    activeKb.classList.remove('is-kb-active');
                    void activeKb.offsetWidth;
                    activeKb.classList.add('is-kb-active');
                }

                if (activeVideo) {
                    prepVideo(activeVideo, !hasMany);

                    if ($slider && hasMany) {
                        // Hold Owl Carousel autoplay until this video finishes playing
                        $slider.trigger('stop.owl.autoplay');

                        var advanceOnce = (function () {
                            var done = false;
                            return function () {
                                if (done) return;
                                done = true;
                                clearPending();
                                $slider.trigger('next.owl.carousel');
                            };
                        })();

                        var onEnded = function () { advanceOnce(); };
                        var onError = function () {
                            clearPending();
                            fallbackTimer = setTimeout(advanceOnce, 4000);
                        };

                        activeVideo.addEventListener('ended', onEnded, { once: true });
                        activeVideo.addEventListener('error', onError, { once: true });
                        activeCleanup = function () {
                            activeVideo.removeEventListener('ended', onEnded);
                            activeVideo.removeEventListener('error', onError);
                        };
                    }

                    // Always restart from beginning when arriving on the slide
                    try {
                        if (hasMany && activeVideo.currentTime > 0.25 && activeVideo.readyState >= 1) {
                            activeVideo.currentTime = 0;
                        }
                    } catch (e) {}
                    safePlay(activeVideo);
                } else if ($slider && hasMany) {
                    // Non-video slide: resume standard timed autoplay
                    $slider.trigger('stop.owl.autoplay');
                    $slider.trigger('play.owl.autoplay', [DEFAULT_DELAY]);
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () {
                    setTimeout(syncHeroSlider, 90);
                });
            } else {
                setTimeout(syncHeroSlider, 90);
            }

            if (window.jQuery) {
                window.jQuery(document).on(
                    'initialized.owl.carousel changed.owl.carousel translated.owl.carousel',
                    '.hero-1 .hero-slider-active',
                    function () {
                        setTimeout(syncHeroSlider, 90);
                    }
                );
            }
        })();
    </script>

    <?php
} ?>
