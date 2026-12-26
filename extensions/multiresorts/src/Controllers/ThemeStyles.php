<?php

namespace DevCarl\Extensions\Multiresorts\Controllers;

use DevCarl\Common\Utils\UrlUtils;
use DevCarl\Extensions\Multiresorts\Setup\WaitingContent;
use PDO;

/**
 * The look a hotel site takes on every page (public/css/theme.css): the title of the
 * slideshow in a display serif. On every page, because the slideshow is drawn by the
 * theme, wherever the site places it, and not only beside a block of the extension.
 * Not while the extension waits for its first property on a site that has its own
 * content (Setup\WaitingContent): until then, the site keeps its look.
 */
final class ThemeStyles
{
    /** @var PDO|false */
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * front.head action.
     */
    public function head($siteContext): void
    {
        if (!$this->db instanceof PDO || WaitingContent::waiting($this->db) !== []) {
            return;
        }
        $href = UrlUtils::extensionAsset('multiresorts', 'css/theme.css');
        if ($href !== '') {
            echo '<link rel="stylesheet" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
    }
}
