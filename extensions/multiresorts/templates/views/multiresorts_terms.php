<?php

use DevCarl\Common\Utils\UrlUtils;

debug_backtrace() || die('Direct access not permitted');

/*
 * Booking conditions page (page model multiresorts_terms): the text of the
 * page, edited in the Pages module, linked from the booking form.
 */
?>
<section id="page" class="mr-terms privacy-policy">
    <?php
    require_once UrlUtils::getFromTemplate('views/partials/page_header.php', false);
    $myPage->renderWidgets('main_before');
    ?>
    <div class="content section-padding" itemprop="text">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-10 col-xl-9 privacy-policy__text">
                    <?php echo $myPage->text; ?>
                </div>
            </div>
        </div>
    </div>
    <?php $myPage->renderWidgets('main_after'); ?>
</section>
