<?php

namespace DevCarl\Common\Core;

/**
 * The themes a site can use: the folders of templates/ and the themes that the
 * loaded extensions provide in their themes/ directory.
 *
 * A file of the active theme is looked up in its directories, most specific
 * first: the folder of the site (templates/{name}/), which may override some
 * files of the theme of an extension without touching the extension, the
 * theme of the extension, then the default theme. A theme whose extension is
 * disabled is no longer found: the site falls back on the default theme.
 */
final class Themes
{
    public const NAME_PATTERN = '/^[a-z0-9_-]+$/i';

    /** @var array<string,array{path:string,extension:string}> Theme name => directory and extension, in load order. */
    private static $extensionThemes = [];

    /**
     * Register a theme of a loaded extension. The default theme is never
     * replaced, and between two extensions the first loaded keeps a disputed name.
     */
    public static function addExtensionTheme(string $name, string $directory, string $extension): void
    {
        if (!preg_match(self::NAME_PATTERN, $name) || strtolower($name) === 'default' || isset(self::$extensionThemes[$name])) {
            return;
        }

        $realDirectory = realpath($directory);
        if ($realDirectory === false || !is_dir($realDirectory)) {
            return;
        }

        self::$extensionThemes[$name] = [
            'path' => rtrim(str_replace('\\', '/', $realDirectory), '/') . '/',
            'extension' => $extension
        ];
    }

    /**
     * Register every theme of the themes/ directory of a loaded extension.
     */
    public static function addExtensionThemes(string $themesDirectory, string $extension): void
    {
        if (!is_dir($themesDirectory)) {
            return;
        }

        foreach (scandir($themesDirectory) ?: [] as $entry) {
            if (preg_match(self::NAME_PATTERN, $entry) && is_dir(rtrim($themesDirectory, '/\\') . '/' . $entry)) {
                self::addExtensionTheme($entry, rtrim($themesDirectory, '/\\') . '/' . $entry, $extension);
            }
        }
    }

    /**
     * @return array<string,array{path:string,extension:string}> Themes of the loaded extensions.
     */
    public static function extensionThemes(): array
    {
        return self::$extensionThemes;
    }

    /**
     * Forget the themes of the extensions (tests).
     */
    public static function forgetExtensionThemes(): void
    {
        self::$extensionThemes = [];
    }

    /**
     * Directories of a theme, most specific first, each with a trailing slash:
     * the folder of the site, the theme of an extension, then the default theme.
     *
     * @param string $theme Theme name; an invalid name gives the default theme.
     * @param string|null $root Root of the site (SYSBASE by default).
     * @return string[]
     */
    public static function directories(string $theme, ?string $root = null): array
    {
        $root = self::root($root);
        $theme = preg_match(self::NAME_PATTERN, $theme) ? $theme : 'default';
        $candidates = [
            $root . 'templates/' . $theme . '/',
            self::$extensionThemes[$theme]['path'] ?? null,
            $root . 'templates/default/'
        ];

        $directories = [];
        foreach ($candidates as $directory) {
            if (is_string($directory) && is_dir($directory) && !in_array($directory, $directories, true)) {
                $directories[] = $directory;
            }
        }

        return $directories;
    }

    /**
     * Directories of a theme before the default one: [] for the default theme
     * and for a theme the site does not have.
     *
     * @return string[]
     */
    public static function ownDirectories(string $theme, ?string $root = null): array
    {
        $default = self::root($root) . 'templates/default/';

        return array_values(array_filter(self::directories($theme, $root), static function ($directory) use ($default) {
            return $directory !== $default;
        }));
    }

    /**
     * Whether the site has a theme: a folder of templates/ or a theme of a loaded extension.
     */
    public static function exists(string $theme, ?string $root = null): bool
    {
        return preg_match(self::NAME_PATTERN, $theme) === 1
            && (is_dir(self::root($root) . 'templates/' . $theme) || isset(self::$extensionThemes[$theme]));
    }

    /**
     * The themes the site can use, by name, with their title (theme.json) or their name.
     *
     * @return array<string,string>
     */
    public static function available(?string $root = null): array
    {
        $root = self::root($root);
        $names = [];
        $folder = $root . 'templates/';
        foreach ((is_dir($folder) ? scandir($folder) : []) ?: [] as $entry) {
            if (preg_match(self::NAME_PATTERN, $entry) && is_dir($folder . $entry)) {
                $names[] = $entry;
            }
        }
        foreach (array_keys(self::$extensionThemes) as $name) {
            $names[] = (string) $name;
        }

        $themes = [];
        foreach (array_unique($names) as $name) {
            $title = (string) (self::manifest($name, $root)['title'] ?? '');
            $themes[$name] = $title !== '' ? $title : $name;
        }
        uksort($themes, static function ($a, $b) {
            // The default theme first, then by name.
            return [$a !== 'default', strtolower($a)] <=> [$b !== 'default', strtolower($b)];
        });

        return $themes;
    }

    /**
     * Directory whose assets/ the site publishes at /assets/: the first of the
     * theme that has some, else the default theme ('' when none has).
     */
    public static function assetsDirectory(string $theme, ?string $root = null): string
    {
        foreach (self::directories($theme, $root) as $directory) {
            if (is_dir($directory . 'assets')) {
                return $directory . 'assets/';
            }
        }

        return '';
    }

    /**
     * The optional description of a theme, theme.json in its most specific
     * directory that has one: its title, the stylesheets the page editor
     * loads in its canvas (editor_styles, paths under assets/), and the classes
     * the body of the canvas takes (editor_body_class), for a theme whose rules
     * apply under a class of the body of the site.
     *
     * @return array{title?:string,editor_styles?:string[],editor_body_class?:string}
     */
    public static function manifest(string $theme, ?string $root = null): array
    {
        foreach (self::ownDirectories($theme, $root) as $directory) {
            $file = $directory . 'theme.json';
            if (!is_file($file)) {
                continue;
            }

            $data = json_decode((string) file_get_contents($file, false, null, 0, 65536), true);
            if (!is_array($data)) {
                return [];
            }

            $manifest = [];
            $title = $data['title'] ?? null;
            if (is_string($title) && trim($title) !== '' && mb_strlen($title) <= 100) {
                $manifest['title'] = trim($title);
            }
            $styles = [];
            foreach ((is_array($data['editor_styles'] ?? null) ? $data['editor_styles'] : []) as $style) {
                if (
                    is_string($style)
                    && preg_match('~^assets/[a-z0-9_./-]+\.css$~i', $style)
                    && strpos($style, '..') === false
                    && !in_array($style, $styles, true)
                ) {
                    $styles[] = $style;
                }
            }
            if ($styles !== []) {
                $manifest['editor_styles'] = $styles;
            }
            // Class names only, a few of them; pf- is the prefix of the editor's own classes.
            $classes = [];
            $bodyClass = $data['editor_body_class'] ?? null;
            foreach (is_string($bodyClass) ? (preg_split('/\s+/', $bodyClass, -1, PREG_SPLIT_NO_EMPTY) ?: []) : [] as $class) {
                if (
                    preg_match('/^-?[a-z_][a-z0-9_-]{0,63}$/i', $class)
                    && stripos($class, 'pf-') !== 0
                    && !in_array($class, $classes, true)
                    && count($classes) < 8
                ) {
                    $classes[] = $class;
                }
            }
            if ($classes !== []) {
                $manifest['editor_body_class'] = implode(' ', $classes);
            }

            return $manifest;
        }

        return [];
    }

    private static function root(?string $root): string
    {
        $root = $root ?? (defined('SYSBASE') ? SYSBASE : dirname(__DIR__, 2) . '/');

        return rtrim(str_replace('\\', '/', $root), '/') . '/';
    }
}
