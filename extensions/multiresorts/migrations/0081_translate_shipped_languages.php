<?php

use DevCarl\Extensions\Multiresorts\Setup\Translations;

/**
 * The languages the earlier migrations and the demo content wrote in English, in their own words when
 * translations/<tag>.json has them: the Arabic that DevCarl CMS ships (src/Setup/Translations.php). On a new site,
 * after every other migration, the demo content included; on a site updating the extension, only the values still
 * copied from English change: a text the site wrote stays, and nothing is added or removed. A later migration that
 * adds texts or content ends with the same call.
 */
return static function (\PDO $db): void {
    Translations::apply($db);
};
