<?php

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Common\Utils\UrlUtils;

debug_backtrace() || die ("Direct access not permitted");

$siteContext = DevCarl\Services\SiteContext::get();
$myPage = $siteContext->currentPage;

// The view of an article lists the other articles of its page itself (Discover also): placed in a slot of the
// page, this widget would show them a second time under it, the article included.
if (!isset($myArticle) && $siteContext->currentArticle !== null) {
    return;
}

$grid = (!isset($grid) || !is_numeric($grid)) ? 4 : max(1, min(12, (int) ceil(12 / max(1, (int) $grid))));
$limit = (!isset($limit) || !is_numeric($limit)) ? 9 : max(1, min(50, (int) $limit));
$isotope = !isset($isotope) ? true : $isotope;

$excludedArticleIds = $myPage ? array_map('intval', $myPage->articles_disp_ids) : [];
$currentArticleId = (int) ($myArticle->id ?? 0);
if ($currentArticleId > 0) {
    $excludedArticleIds[] = $currentArticleId;
}
$excludedArticleIds = array_values(array_unique(array_filter($excludedArticleIds)));

$articles = $myPage ? $siteContext->getArticles([
    'id_page' => $myPage->id,
    'excluded_ids' => $excludedArticleIds
]) : [];

// Under an article, the grid sits in the column of the article: a container of its own indented it.
$containerClass = isset($myArticle) ? '' : 'container';

if (!empty($articles)) { ?>

    <section class="articles-grid-widget">
    <?php
    
    if(!empty($myPage->tags)){ ?>

        <div class="<?php echo $containerClass; ?>">
            <div class="col-12 col-lg-12 text-center mb30 isotope-filter" role="group" aria-label="<?php echo HtmlUtils::escape($siteContext->texts['TAGS'] ?? 'Tags'); ?>">
                <button type="button" data-filter="*" class="active" aria-pressed="true"><?php echo HtmlUtils::escape($siteContext->texts['ALL'] ?? ''); ?></button>
                <?php
                foreach($myPage->tags as $tag){ ?>
                    <button type="button" data-filter=".tag<?php echo (int) $tag['id']; ?>" aria-pressed="false"><?php echo HtmlUtils::escape($tag['value']); ?></button>
                    <?php
                } ?>
            </div>
        </div>

        <?php
    } ?>

    <div class="<?php echo $containerClass; ?>">
        <?php
    
        if (isset($myArticle)) echo '<h2>' . HtmlUtils::escape($siteContext->texts['DISCOVER_ALSO'] ?? '') . '</h2>'; ?>

        <div class="lazy-wrapper row grid <?php if($isotope) echo 'isotope'; ?>"
            data-cols="3"
            data-loader="xhr/views/get_articles"
            data-mode="click"
            data-limit="<?php echo $limit; ?>"
            data-total="<?php echo count($articles); ?>"
            data-start-page="2"
            data-has-initial-content="true"
            data-more_caption="<?php echo HtmlUtils::escape($siteContext->texts['LOAD_MORE'] ?? ''); ?>"
            data-error_caption="<?php echo HtmlUtils::escape($siteContext->text('LOAD_ERROR', ['fr' => 'Le chargement a échoué.', 'en' => 'Loading failed.', 'ar' => 'تعذّر التحميل.'])); ?>"
            data-retry_caption="<?php echo HtmlUtils::escape($siteContext->text('RETRY', ['fr' => 'Réessayer', 'en' => 'Try again', 'ar' => 'إعادة المحاولة'])); ?>"
            data-finished_caption="<?php echo HtmlUtils::escape($siteContext->text('ALL_LOADED', ['fr' => 'Tous les articles sont affichés.', 'en' => 'All articles have been loaded.', 'ar' => 'تم عرض جميع المقالات.'])); ?>"
            data-is_isotope="<?php echo $isotope ? 'true' : 'false'; ?>"
            data-variables="<?php echo HtmlUtils::escape(http_build_query([
                'grid' => $grid,
                'page' => (int) $myPage->id,
                'article' => $currentArticleId,
                'excluded_ids' => implode(',', $excludedArticleIds)
            ])); ?>">
            <?php
            $allArticles = $articles;
            $articles = array_slice($articles, 0, $limit, true);
            require UrlUtils::getFromTemplate('views/partials/get_articles.php', false);
            $articles = $allArticles;
            unset($allArticles); ?>
        </div>

    </div>
    </section>
    <?php
}
