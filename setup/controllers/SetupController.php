<?php

namespace DevCarl\Setup\Controllers;

use DevCarl\Common\Services\Csrf;
use DevCarl\Admin\Controllers\Controller;
use DevCarl\Common\Core\Extensions\BundledExtensions;
use DevCarl\Common\Core\Database;
use DevCarl\Common\Utils\DbUtils;
use DevCarl\Common\Utils\UrlUtils;

class SetupController extends Controller
{
    private $field_notice = [];
    private $config_tmp = [];
    private $db_success = false;
    private $installed = false;

    /**
     * Paths of the temporary installation files.
     * The directory "/setup/" and its content can be
     * removed or moved or renamed after the successful installation
     */
    private $db_sql_file = __DIR__ . "/../../setup/db.sql";
    private $tmp_config_file = __DIR__ . "/../../setup/config-tmp.php";
    private $tmp_robots_file = __DIR__ . "/../../setup/robots.txt";

    // Paths of the required configuration files.
    private $config_file = __DIR__ . "/../../config/config.php";
    private $robots_file = __DIR__ . "/../../public/robots.txt";
    private $user_data;

    /**
     * Constructor to initialize the database connection.
     *
     * @param Database $db The database connection instance.
     */
    public function __construct($db)
    {
        parent::__construct($db);
        $this->pms_db = $db;
    }

    /**
     * Entry point of the setup process. 
     * Loads default values, checks if the system is already installed, 
     * and handles the installation form submission.
     */
    public function index()
    {
        // The language of the buyer, among those of the administration: the one chosen on the page, else that of the
        // browser, else English.
        $languages = $this->adminContext->languageNames();
        $language = self::language($_GET['lang'] ?? null, (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), array_keys($languages));
        $this->adminContext->useLanguage($language . '.ini');

        // Default values
        $this->config_tmp = [
            'pms_site_title' => "",
            'pms_canonical_url' => $this->installationOrigin(),
            'pms_db_name' => "",
            'pms_db_host' => "localhost",
            'pms_db_port' => "3306",
            'pms_db_user' => "",
            'pms_db_pass' => "",
            'pms_email' => ""
        ];
        // The administration then opens in the language of the installation.
        $this->config_tmp['pms_admin_lang_file'] = $language . '.ini';
        $this->user_data = [
            'login' => "",
            'password' => ""
        ];

        if ($this->pms_db !== false && DbUtils::dbTablePrefixExists($this->pms_db, "pm_")) {
            $this->installed = true;
            $_SESSION['msg_notice'][] = $this->text('SETUP_ALREADY_INSTALLED') . '<br>' . $this->text('SETUP_REMOVE_TABLES');
        }
        if ($this->pms_db === false && file_exists($this->config_file)) {
            $_SESSION['msg_notice'][] = $this->text('SETUP_CONFIG_WITHOUT_DATABASE');
        }

        // Handle installation form
        if (isset($_POST['install']) && !$this->installed) {
            $this->install();
        }

        $displayConfig = $this->config_tmp;
        $displayConfig['pms_db_pass'] = '';
        $displayUser = $this->user_data;
        $displayUser['password'] = '';
        $this->viewData = array_merge($this->viewData, [
            'installed' => $this->installed,
            'field_notice' => $this->field_notice,
            'config_tmp' => $displayConfig,
            'user_data' => $displayUser,
            'csrf_token' => Csrf::generateToken(),
            'languages' => $languages,
            'language' => $language
        ]);

        $this->assets['assets_css'][] = DOCBASE . 'common/js/plugins/validate-password/css/jquery.validate-password.css';
        $this->assets['assets_js'][] = DOCBASE . 'common/js/plugins/validate-password/js/jquery.validate-password.min.js';

        $this->render('setup', 'system', $this->viewData);
    }

    /**
     * Language of the installation.
     *
     * @param mixed $chosen Code chosen on the page (lang=fr in the address).
     * @param string $acceptLanguage Languages of the browser (Accept-Language header).
     * @param string[] $available Codes of the languages of the administration.
     * @return string The code chosen, else the first language of the browser that the administration speaks, else en.
     */
    public static function language($chosen, $acceptLanguage, array $available)
    {
        $available = array_map('strtolower', $available);
        if (is_string($chosen) && in_array(strtolower($chosen), $available, true)) {
            return strtolower($chosen);
        }

        // fr-CH, fr;q=0.9, en;q=0.8: the languages by weight, in their order for the same weight.
        $weights = [];
        foreach (explode(',', substr((string) $acceptLanguage, 0, 1000)) as $range) {
            $parts = array_map('trim', explode(';', $range));
            if (!preg_match('/^([a-z]{2})(?:-[a-z0-9]{1,8})*$/i', (string) array_shift($parts), $match)) {
                continue;
            }
            $weight = 1.0;
            foreach ($parts as $parameter) {
                if (preg_match('/^q\s*=\s*([01](?:\.\d{0,3})?)$/i', $parameter, $quality)) {
                    $weight = (float) $quality[1];
                }
            }
            $code = strtolower($match[1]);
            if ($weight > 0 && $weight > ($weights[$code] ?? 0)) {
                $weights[$code] = $weight;
            }
        }
        $order = array_flip(array_keys($weights));
        uksort($weights, static function ($a, $b) use ($weights, $order) {
            return ($weights[$b] <=> $weights[$a]) ?: ($order[$a] <=> $order[$b]);
        });
        foreach (array_keys($weights) as $code) {
            if (in_array($code, $available, true)) {
                return $code;
            }
        }

        return in_array('en', $available, true) || $available === [] ? 'en' : $available[0];
    }

    /**
     * @return string A text of the administration, in the language of the installation.
     */
    private function text($key)
    {
        return (string) ($this->adminContext->texts[$key] ?? '');
    }

    /**
     * Processes the installation by validating form input, 
     * setting up the database connection, and finalizing the installation.
     */
    private function install()
    {
        if (!Csrf::verifyToken('post')) {
            $_SESSION['msg_error'][] = $this->text('SETUP_BAD_TOKEN');
            return;
        }

        $post = static function ($key, $maxLength = 16384, $trim = true) {
            $value = $_POST[$key] ?? '';
            if (!is_scalar($value)) {
                return '';
            }
            $value = (string) $value;
            if ($trim) {
                $value = trim($value);
            }
            return mb_substr($value, 0, $maxLength, 'UTF-8');
        };

        // Get setup post data from the form
        $this->config_tmp = array_merge($this->config_tmp, [
            'pms_site_title' => $post('site_title', 151),
            'pms_canonical_url' => $post('canonical_url', 2048),
            'pms_db_name' => $post('db_name', 65),
            'pms_db_host' => $post('db_host', 254),
            'pms_db_port' => $post('db_port', 6),
            'pms_db_user' => $post('db_user', 101),
            'pms_db_pass' => $post('db_pass', 16384, false),
            'pms_email' => $post('email', 255)
        ]);

        $this->user_data = array_merge($this->user_data, [
            'login' => $post('user', 51),
            'password' => $post('password', 1025, false)
        ]);
        $passwordConfirmation = $post('password2', 1025, false);

        // Validation of the fields of the form
        $required = $this->text('REQUIRED_FIELD');
        if ($this->config_tmp['pms_db_name'] == "") $this->field_notice['db_name'] = $required;
        if ($this->config_tmp['pms_db_host'] == "") $this->field_notice['db_host'] = $required;
        if ($this->config_tmp['pms_db_port'] == "") $this->field_notice['db_port'] = $required;
        if ($this->config_tmp['pms_db_user'] == "") $this->field_notice['db_user'] = $required;
        $canonicalOrigin = UrlUtils::normalizeOrigin($this->config_tmp['pms_canonical_url']);
        if ($this->config_tmp['pms_canonical_url'] === '') {
            $this->field_notice['canonical_url'] = $required;
        } elseif ($canonicalOrigin === '' || !UrlUtils::isSecureOrigin($canonicalOrigin)) {
            $this->field_notice['canonical_url'] = $this->text('INVALID_SITE_URL');
        } else {
            $this->config_tmp['pms_canonical_url'] = $canonicalOrigin;
        }
        
        if ($this->user_data['login'] == "") $this->field_notice['user'] = $required;
        if ($this->user_data['password'] == "") $this->field_notice['password'] = $required;
        elseif ($this->user_data['password'] !== $passwordConfirmation) $this->field_notice['password'] = $this->text('PASSWORD_DONT_MATCH');
        elseif (mb_strlen($this->user_data['password'], "UTF-8") < 12) $this->field_notice['password'] = $this->text('PASSWORD_TOO_SHORT');
        if ($this->config_tmp['pms_email'] == "" || !filter_var($this->config_tmp['pms_email'], FILTER_VALIDATE_EMAIL)) $this->field_notice['email'] = $this->text('INVALID_EMAIL');

        if ($this->config_tmp['pms_db_name'] !== '' && !Database::isValidName($this->config_tmp['pms_db_name'])) $this->field_notice['db_name'] = $this->text('SETUP_DB_NAME_INVALID');
        if (
            !filter_var($this->config_tmp['pms_db_host'], FILTER_VALIDATE_IP)
            && !preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/i', $this->config_tmp['pms_db_host'])
        ) $this->field_notice['db_host'] = $this->text('SETUP_DB_HOST_INVALID');
        if (!ctype_digit($this->config_tmp['pms_db_port']) || (int) $this->config_tmp['pms_db_port'] < 1 || (int) $this->config_tmp['pms_db_port'] > 65535) $this->field_notice['db_port'] = $this->text('SETUP_DB_PORT_INVALID');
        if (mb_strlen($this->config_tmp['pms_site_title'], 'UTF-8') > 150) $this->field_notice['site_title'] = $this->text('SETUP_SITE_TITLE_TOO_LONG');
        if ($this->user_data['login'] !== '' && !preg_match('/^[a-z0-9_.@-]{3,50}$/i', $this->user_data['login'])) $this->field_notice['user'] = $this->text('SETUP_USERNAME_INVALID');

        if (count($this->field_notice) == 0) {
            if (!$this->installationFilesAreWritable()) {
                $_SESSION['msg_error'][] = $this->text('SETUP_NOT_WRITABLE');
                return;
            }

            try {
                $this->pms_db = new Database($this->config_tmp['pms_db_host'], $this->config_tmp['pms_db_name'], $this->config_tmp['pms_db_port'], $this->config_tmp['pms_db_user'], $this->config_tmp['pms_db_pass']);
                if($this->pms_db->isConnected)
                    $this->pms_db->exec("SET NAMES 'utf8mb4'");
            } catch (\PDOException $e) {
                error_log('Setup database connection failed: ' . $e->getMessage());
                $_SESSION['msg_error'][] = $this->text('DATABASE_ERROR');
            }

            if ($this->pms_db->isConnected) {
                if (!DbUtils::dbTablePrefixExists($this->pms_db, "pm_")) {
                    $this->db_success = $this->executeSqlFile();
                }else
                    $this->db_success = true;

                if ($this->db_success === true) {
                    // A package whose extension writes its content in several languages opens in them.
                    if (BundledExtensions::multilingual(dirname(__DIR__, 2) . '/extensions')) {
                        $this->config_tmp['pms_lang_enabled'] = '1';
                    }
                    if ($this->finalizeInstallation()) {
                        Csrf::rotateToken();
                        $this->installed = true;
                        $_SESSION['msg_success'][] = $this->text('SETUP_SUCCESS');
                        // The extensions shipped with the site are enabled at the first login.
                        $bundled = BundledExtensions::note($this->pms_db, dirname(__DIR__, 2) . '/extensions');
                        if ($bundled !== []) {
                            // One extension (the package of an extension) is named in the singular.
                            $message = count($bundled) === 1 ? $this->text('SETUP_BUNDLED_EXTENSION') : $this->text('SETUP_BUNDLED_EXTENSIONS');
                            $_SESSION['msg_success'][] = str_replace('%s', htmlspecialchars(implode(', ', $bundled), ENT_QUOTES, 'UTF-8'), $message);
                        }
                    } else {
                        $_SESSION['msg_error'][] = $this->text('SETUP_CONFIG_NOT_WRITTEN');
                    }
                } else {
                    $_SESSION['msg_error'][] = $this->text('SETUP_DATABASE_NOT_CREATED');
                }
            }
        } else {
            $_SESSION['msg_error'][] = $this->text('FORM_ERRORS');
        }
    }

    /**
     * Executes the SQL script file to set up the database.
     *
     * @return bool Returns true if the SQL execution is successful, false otherwise.
     */
    private function executeSqlFile()
    {
        $pms_dbsql = file_get_contents($this->db_sql_file);
        if ($pms_dbsql === false) {
            return false;
        }

        $replacements = [
            'MY_DATABASE' => $this->sqlLiteralContent($this->config_tmp['pms_db_name']),
            'MY_DB_USER' => $this->sqlLiteralContent($this->config_tmp['pms_db_user']),
            'MY_DB_PASS' => $this->sqlLiteralContent($this->config_tmp['pms_db_pass']),
            'USER_LOGIN' => $this->sqlLiteralContent($this->user_data['login']),
            'USER_EMAIL' => $this->sqlLiteralContent($this->config_tmp['pms_email']),
            'USER_PASS_HASH' => $this->sqlLiteralContent(password_hash($this->user_data['password'], PASSWORD_DEFAULT)),
            'INSTALL_DATE' => (string) time()
        ];
        $pms_dbsql = strtr($pms_dbsql, $replacements);

        foreach ($this->splitSqlStatements($pms_dbsql) as $statement) {
            $result = $this->pms_db->exec($statement);

            if ($result === false) {
                error_log('Setup schema import failed: ' . implode(' | ', $this->pms_db->errorInfo()));
                $_SESSION['msg_error'][] = $this->text('SETUP_SCHEMA_ERROR');
                return false;
            }
        }

        return true;
    }

    private function splitSqlStatements($sql)
    {
        $statements = [];
        $statement = '';
        $quote = null;
        $length = strlen($sql);

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if ($quote === null && $char === '-' && $next === '-') {
                while ($i < $length && !in_array($sql[$i], ["\n", "\r"], true)) {
                    $i++;
                }
                continue;
            }

            if ($quote === null && $char === '#') {
                while ($i < $length && !in_array($sql[$i], ["\n", "\r"], true)) {
                    $i++;
                }
                continue;
            }

            if ($quote === null && $char === '/' && $next === '*') {
                $i += 2;
                while ($i < $length - 1 && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                    $i++;
                }
                $i++;
                continue;
            }

            if ($quote !== null) {
                $statement .= $char;

                if ($char === '\\' && $next !== '') {
                    $statement .= $next;
                    $i++;
                    continue;
                }

                if ($char === $quote) {
                    if ($next === $quote) {
                        $statement .= $next;
                        $i++;
                    } else {
                        $quote = null;
                    }
                }
                continue;
            }

            if ($char === "'" || $char === '"') {
                $quote = $char;
                $statement .= $char;
                continue;
            }

            if ($char === ';') {
                $statement = trim($statement);
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $statement = '';
                continue;
            }

            $statement .= $char;
        }

        $statement = trim($statement);
        if ($statement !== '') {
            $statements[] = $statement;
        }

        return $statements;
    }

    private function sqlLiteralContent($value)
    {
        $quoted = $this->pms_db->quote((string) $value);
        return substr($quoted, 1, -1);
    }

    /**
     * Finalizes the installation by writing configuration files and 
     * creating necessary system files like .htaccess.
     *
     * @return bool
     */
    private function finalizeInstallation()
    {
        $config_str = file_get_contents($this->tmp_config_file);
        if ($config_str === false) {
            $_SESSION['msg_error'][] = $this->text('SETUP_TEMPLATE_UNREADABLE');
            return false;
        }

        // The base path of this installation, for the command line, which has no request to tell it.
        $this->config_tmp['pms_base_path'] = preg_match('~^/(?:[A-Za-z0-9._\~-]+/)*$~', DOCBASE) ? DOCBASE : '/';
        foreach ($this->config_tmp as $key => $value) {
            $key = mb_strtoupper($key, "UTF-8");
            if ($value != "" || $key === 'PMS_DB_PASS') {
                if (!preg_match('/^PMS_[A-Z0-9_]+$/', $key)) {
                    continue;
                }
                $pattern = '/^(\s*)define\(\s*(["\'])' . preg_quote($key, '/')
                    . '\2\s*,.*\);\s*(\/\/[^\r\n]*)?\s*$/mi';
                $replacement = "define('" . $key . "', " . var_export($value, true) . ');';
                $config_str = preg_replace_callback(
                    $pattern,
                    static function ($matches) use ($replacement) {
                        $indent = (string) ($matches[1] ?? '');
                        $comment = trim((string) ($matches[3] ?? ''));
                        return $indent . $replacement . ($comment !== '' ? ' ' . $comment : '');
                    },
                    $config_str,
                    1,
                    $replacementCount
                );
                if ($config_str === null || $replacementCount !== 1) {
                    error_log('Setup configuration key is missing from the template: ' . $key);
                    return false;
                }
            }
        }

        if (!$this->atomicWrite($this->config_file, $config_str, 0640)) {
            error_log('Setup could not write config/config.php.');
            return false;
        }

        // The .htaccess files are the same on every site and are never rewritten:
        // the base path is computed by Apache, the canonical origin enforced by PHP.

        $robotsContent = file_get_contents($this->tmp_robots_file);
        if ($robotsContent === false) {
            error_log('Setup could not read setup/robots.txt.');
            return false;
        }
        $basePath = '/' . trim((string) DOCBASE, '/');
        $basePath = $basePath === '/' ? '/' : $basePath . '/';
        $adminFolder = defined('PMS_ADMIN_FOLDER') && preg_match('/^[a-z0-9_-]+$/i', (string) PMS_ADMIN_FOLDER)
            ? trim((string) PMS_ADMIN_FOLDER, '/')
            : 'admin';
        $origin = rtrim((string) ($this->config_tmp['pms_canonical_url'] ?? $this->installationOrigin()), '/');
        $robotsContent = strtr($robotsContent, [
            '{ADMIN_PATH}' => $basePath . $adminFolder . '/',
            '{SITEMAP_URL}' => $origin . $basePath . 'sitemap.xml'
        ]);
        if (!$this->atomicWrite($this->robots_file, $robotsContent, 0644)) {
            error_log('Setup could not write public/robots.txt.');
            return false;
        }

        return true;
    }

    private function installationOrigin()
    {
        $origin = rtrim(UrlUtils::getRequestOrigin(), '/');
        if (UrlUtils::isSecureOrigin($origin)) {
            return $origin;
        }
        // Production installations are HTTPS-only; keep generated canonical and
        // robots URLs consistent even if setup was reached through HTTP first.
        return preg_replace('~^http://~i', 'https://', $origin);
    }

    /**
     * Check filesystem requirements before importing any database table. This
     * keeps a permissions error recoverable from the installation form.
     */
    private function installationFilesAreWritable()
    {
        $templates = [$this->tmp_config_file, $this->tmp_robots_file];
        foreach ($templates as $template) {
            if (!is_file($template) || !is_readable($template)) {
                error_log('Setup template is unavailable: ' . basename($template));
                return false;
            }
        }

        foreach (array_unique([
            dirname($this->config_file),
            dirname($this->robots_file)
        ]) as $directory) {
            if (!is_dir($directory) || !is_writable($directory)) {
                error_log('Setup directory is not writable: ' . $directory);
                return false;
            }
        }

        return true;
    }

    private function atomicWrite($path, $content, $permissions)
    {
        $directory = dirname($path);
        if (!is_dir($directory) || !is_writable($directory)) {
            return false;
        }
        $temporary = tempnam($directory, '.pms-');
        if ($temporary === false) {
            return false;
        }

        $success = file_put_contents($temporary, $content, LOCK_EX) !== false;
        if ($success) {
            chmod($temporary, $permissions);
            $success = rename($temporary, $path);
        }
        if (is_file($temporary)) {
            unlink($temporary);
        }
        return $success;
    }
}
