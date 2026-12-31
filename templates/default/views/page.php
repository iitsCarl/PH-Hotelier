<?php
//-----------------------------------
// CSS / JS used in this model

use DevCarl\Common\Utils\FileUtils;
use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Common\Utils\UrlUtils;

// Detect standalone legal/policy pages so they share the exact same layout as Privacy Policy.
$isLegalPage = in_array(
    strtolower((string) ($myPage->alias ?? '')),
    ['terms-and-conditions', 'terms-conditions', 'terms', 'legal-notice', 'legal', 'mentions-legales', 'booking-conditions', 'privacy-policy'],
    true
) || in_array(
    strtolower((string) ($myPage->page_model ?? '')),
    ['legal', 'legal_notice', 'multiresorts_terms', 'privacy'],
    true
);
//-----------------------------------
// Page model ?>

<section id="page"<?php if ($isLegalPage) echo ' class="privacy-policy"'; ?>>
    
    <?php
    require_once UrlUtils::getFromTemplate('views/partials/page_header.php', false);
    
    //-----------------------------------
    // Widgets before the main content
    $myPage->renderWidgets('main_before'); ?>

    <div class="content section-padding" itemprop="text">
        <div class="alert alert-success" style="display:none;"></div>
        <div class="alert alert-danger" style="display:none;"></div>

        <?php
        //-----------------------------------
        // Main content
        if ($isLegalPage && trim((string) $myPage->text) !== '') { ?>
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-12 col-lg-10 col-xl-9 privacy-policy__text">
                        <?php echo $myPage->text; ?>
                    </div>
                </div>
            </div>
            <?php
        } else {
            echo $myPage->text;
        } ?>

        <section class="container">
            <div class="row">

                <?php
                $hasLeftWidgets = !empty($myPage->widgets['left']);
                $hasRightWidgets = !empty($myPage->widgets['right']);
                $mainColumnWidth = 12 - ($hasLeftWidgets ? 3 : 0) - ($hasRightWidgets ? 3 : 0);

                if ($hasLeftWidgets) { ?>
                    <aside class="col-12 col-lg-3 mb-4 mb-lg-0">
                        <?php $myPage->renderWidgets('left'); ?>
                    </aside>
                    <?php
                } ?>

                <div class="col-12 col-lg-<?php echo (int) $mainColumnWidth; ?>">
                    <?php
                    //-----------------------------------
                    // Custom fields shown on the page
                    $customFieldsItem = $myPage;
                    require UrlUtils::getFromTemplate('views/partials/custom_fields.php', false);

                    //-----------------------------------
                    // Page images gallery -> Number min. images = 2
                    if(!empty($myPage->images) && count($myPage->images) >= 2){
                        $gallery = $myPage->getGallery();
                        $galleryTitle = $myPage->title;
                        require UrlUtils::getFromTemplate('views/partials/photo_grid.php', false);
                    }
                    
                    //-----------------------------------
                    // Page documents
                    if(!empty($myPage->files)){ ?>
                        <div class="row grid mb40">
                            <?php
                            foreach($myPage->files as $i => $row){
                                $documentPath = SYSBASE . 'public/medias/page/other/'.(int) $row['id'] . '/' . basename((string) $row['file']);
                                if(is_file($documentPath)){ ?>
                                    <div class="col-md-6 grid-item">
                                        <a href="<?php echo HtmlUtils::url(FileUtils::publicFileUrl($documentPath)); ?>" class="btn btn-primary d-block mb-3" target="_blank" rel="noopener">
                                            <i class="fa-light fa-file-pdf"></i> <?php echo HtmlUtils::escape(trim((string) ($row['label'] ?? '')) !== '' ? $row['label'] : $row['file']); ?> <i class="fa-light fa-plus"></i>
                                        </a>
                                    </div>
                                    <?php
                                }
                            } ?>
                        </div>
                        <?php
                    } ?>
                </div>
                
                <?php
                if($hasRightWidgets){ ?>
                    <aside class="col-12 col-lg-3 mt-4 mt-lg-0">
                        <?php $myPage->renderWidgets('right'); ?>
                    </aside>
                    <?php
                } ?>
            </div>
            
            <?php
            //-----------------------------------
            // Comments if enabled
            include UrlUtils::getFromTemplate('views/partials/comments.php', false); ?>

        </section>
    </div>

    <?php
    //-----------------------------------
    // Widgets after the main content
    $myPage->renderWidgets('main_after'); ?>

</section>
