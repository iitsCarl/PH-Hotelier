<?php
//-----------------------------------
// CSS / JS used in this model

use DevCarl\Core\Services\AssetsManager;
use DevCarl\Common\Utils\FileUtils;
use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Common\Utils\UrlUtils;

AssetsManager::addCss(DOCBASE . 'assets/js/plugins/lazyloader/lazyloader.css');
AssetsManager::addJs(DOCBASE . 'assets/js/plugins/lazyloader/lazyloader.js');

AssetsManager::addJs(DOCBASE . 'assets/vendor/isotope/isotope-3.0.6.pkgd.min.js');

//-----------------------------------
// Article model ?>

<article id="page">

    <?php 
    require_once UrlUtils::getFromTemplate('views/partials/page_header.php', false);
    $myPage->renderWidgets('main_before'); ?>
    
    <div class="content section-padding">
        <div class="container">
            <div class="row">
                <?php
                $hasLeftWidgets = !empty($myPage->widgets['left']);
                $hasRightWidgets = !empty($myPage->widgets['right']);
                $sidebarColumnWidth = $hasLeftWidgets && $hasRightWidgets ? 3 : 4;
                $mainColumnWidth = 12
                    - ($hasLeftWidgets ? $sidebarColumnWidth : 0)
                    - ($hasRightWidgets ? $sidebarColumnWidth : 0);

                if ($hasLeftWidgets) { ?>
                    <aside class="col-12 col-lg-<?php echo (int) $sidebarColumnWidth; ?> mb-4 mb-lg-0">
                        <div class="main-sidebar">
                            <?php $myPage->renderWidgets('left'); ?>
                        </div>
                    </aside>
                    <?php
                } ?>

                <div class="col-12 col-lg-<?php echo (int) $mainColumnWidth; ?>">
                    <div class="row">
                <div class="col-sm-6 mb10">
                    <?php echo $myArticle->text;
                    $customFieldsItem = $myArticle;
                    require UrlUtils::getFromTemplate('views/partials/custom_fields.php', false); ?>
                </div>
                <div class="col-sm-6 mb10">
                    <?php
                    //-----------------------------------
                    // Article main image
                    $img = $myArticle->getMainImage();
                    if(!empty($img)){ ?>

                        <a href="<?php echo HtmlUtils::url($img['path']); ?>" class="image-link">
                            <img alt="<?php echo HtmlUtils::escape($img['label']); ?>" data-src="<?php echo HtmlUtils::url($img['path']); ?>" class="img-fluid lazy" width="<?php echo (int) $img['w']; ?>" height="<?php echo (int) $img['h']; ?>" loading="lazy" decoding="async">
                        </a>

                        <?php
                    } ?>
                </div>

                <?php
                //-----------------------------------
                // Article videos gallery
                $vids = array_values(array_filter(
                    array_slice($myArticle->getVideos(), 1),
                    static function ($video) {
                        $videoPath = parse_url((string) ($video['url'] ?? ''), PHP_URL_PATH);
                        return is_string($videoPath)
                            && strtolower(pathinfo($videoPath, PATHINFO_EXTENSION)) === 'mp4';
                    }
                ));
                if(!empty($vids)){ ?>

                    <div class="col-sm-12">
                        <div class="row grid mb40">
                            <?php
                            foreach($vids as $video){ ?>

                                <div class="col-lg-4 col-md-6 grid-item">
                                    <div class="video-background">
                                        <video autoplay muted playsinline loop preload="none" class="lazy-video" aria-hidden="true" tabindex="-1">
                                            <source data-src="<?php echo HtmlUtils::url($video['url']); ?>" type="video/mp4">
                                        </video>
                                        <div class="video-content text-white col-12 col-xxl-6"><?php echo HtmlUtils::escape($video['label']); ?></div>
                                    </div>
                                </div>

                                <?php
                            } ?>
                        </div>
                    </div>
                    <?php
                } ?>

                <?php
                //-----------------------------------
                // Article images gallery
                // The first photo stands beside the text.
                $gallery = $myArticle->getGallery(1);
                if($gallery !== []){ ?>

                    <div class="col-sm-12">
                        <?php
                        $galleryTitle = $myArticle->title;
                        require UrlUtils::getFromTemplate('views/partials/photo_grid.php', false); ?>
                    </div>
                    <?php
                }

                //-----------------------------------
                // Article documents, as those of a page
                if (!empty($myArticle->files)) { ?>
                    <div class="col-sm-12">
                        <div class="row grid mb40">
                            <?php
                            foreach ($myArticle->files as $row) {
                                $documentPath = SYSBASE . 'public/medias/article/other/' . (int) $row['id'] . '/' . basename((string) $row['file']);
                                if (is_file($documentPath)) { ?>
                                    <div class="col-md-6 grid-item">
                                        <a href="<?php echo HtmlUtils::url(FileUtils::publicFileUrl($documentPath)); ?>" class="btn btn-primary d-block mb-3" target="_blank" rel="noopener">
                                            <i class="fa-light fa-file-pdf"></i> <?php echo HtmlUtils::escape(trim((string) ($row['label'] ?? '')) !== '' ? $row['label'] : $row['file']); ?> <i class="fa-light fa-plus"></i>
                                        </a>
                                    </div>
                                    <?php
                                }
                            } ?>
                        </div>
                    </div>
                    <?php
                } ?>
                    </div>
			
                    <div class="mb40">
                        <?php
                        //-----------------------------------
                        // Related articles
                        require UrlUtils::getFromTemplate('widgets/articles_grid.php', false); ?>
                    </div>

                    <?php
                    //-----------------------------------
                    // Comments if enabled
                    include UrlUtils::getFromTemplate('views/partials/comments.php', false); ?>
                </div>

                <?php
                if ($hasRightWidgets) { ?>
                    <aside class="col-12 col-lg-<?php echo (int) $sidebarColumnWidth; ?> mt-4 mt-lg-0">
                        <div class="main-sidebar">
                            <?php $myPage->renderWidgets('right'); ?>
                        </div>
                    </aside>
                    <?php
                } ?>
            </div>
        </div>
    </div>
    <?php $myPage->renderWidgets('main_after'); ?>
</article>
