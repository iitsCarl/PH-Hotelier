<?php

use DevCarl\Common\Services\Csrf;
use DevCarl\Common\Utils\HtmlUtils;

debug_backtrace() || die ("Direct access not permitted");

$siteContext = DevCarl\Services\SiteContext::get();
$languages = $siteContext->languages;
$currencies = $siteContext->currencies;
$returnPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? DOCBASE, PHP_URL_PATH);
?>

<ul>
    <?php
    foreach($siteContext->footerMenu as $nav_id => $nav){ ?>
        <li class="mb5"><a href="<?php echo HtmlUtils::url($nav->href); ?>" title="<?php echo HtmlUtils::escape($nav->title); ?>"<?php if ($nav->target === '_blank') echo ' target="_blank" rel="noopener noreferrer"'; ?>><?php echo HtmlUtils::escape($nav->name); ?></a></li>
		<?php
    } ?>
</ul>
<?php
if(PMS_LANG_ENABLED){
    if(!empty($languages)){ ?>
        <div class="dropdown mt20 float-start">
            <button class="dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?php echo HtmlUtils::url($languages[PMS_LANG_TAG]['image'] ?? ''); ?>" alt="<?php echo HtmlUtils::escape($languages[PMS_LANG_TAG]['title'] ?? ''); ?>" class="me-1"><span class="d-none d-md-inline"> <?php echo HtmlUtils::escape($languages[PMS_LANG_TAG]['title'] ?? ''); ?></span>
            </button>
            <ul class="dropdown-menu">
                <?php
                $alternatePaths = $siteContext->getAlternatePaths();
                foreach($languages as $tag => $row){
                    $title_lang = $row['title'];
                    $languageUrl = $alternatePaths[$tag] ?? rtrim(DOCBASE, '/') . '/' . rawurlencode((string) $tag); ?>
                    <li><a class="dropdown-item" href="<?php echo HtmlUtils::url($languageUrl); ?>" hreflang="<?php echo HtmlUtils::escape($tag); ?>"><img src="<?php echo HtmlUtils::url($row['image']); ?>" alt="<?php echo HtmlUtils::escape($title_lang); ?>"> <?php echo HtmlUtils::escape($title_lang); ?></a></li>
                    <?php
                } ?>
            </ul>
        </div>
        <?php
    }
} ?>
