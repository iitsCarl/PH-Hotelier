<?php
define('PMS_SITE_TITLE', 'PH Hotelier');
define('PMS_TIME_ZONE', 'Asia/Manila');
define('PMS_DATE_FORMAT', '%B %e, %Y');
define('PMS_TIME_FORMAT', '%I:%M%P');
define('PMS_CURRENCY_ENABLED', 0);
define('PMS_CURRENCY_POS', 'before'); // "before" or "after"
define('PMS_LANG_ENABLED', 0);
define('PMS_ADMIN_LANG_FILE', 'en.ini');
define('PMS_ENABLE_COOKIES_NOTICE', 1);
define('PMS_MAINTENANCE_MODE', 0);
define('PMS_MAINTENANCE_MSG', '<h1><i class="fa-light fa-rocket-launch fa-fw"></i> Coming soon...</h1><p>We are sorry, our website is down for maintenance.</p>');
define('PMS_TEMPLATE', 'default');
define('PMS_MAIN_COLOR', '#f7a02b');
define('PMS_HIGHLIGHT_COLOR', '#454545');
define('PMS_CANONICAL_URL', 'http://127.0.0.1:8080'); // Required public origin, e.g. https://www.example.com
define('PMS_TRUST_PROXY_HEADERS', '0');
define('PMS_TRUSTED_PROXIES', ''); // Comma-separated proxy IP addresses
define('PMS_OWNER', 'PH Hotelier');
define('PMS_EMAIL', 'carloziled@gmail.com');
define('PMS_ADDRESS', 'Mabuhay Rd, General Santos City (Dadiangas), South Cotabato');
define('PMS_PHONE', '(083) 553 9988');
define('PMS_MOBILE', '+63 9940284057');
define('PMS_CALL_BAR', 0); // 1: on phones, buttons to call and to write fixed at the bottom of the screen
define('PMS_FAX', '');
define('PMS_DB_NAME', 'hoteldatafiles');
define('PMS_DB_HOST', 'localhost');
define('PMS_DB_PORT', '3306');
define('PMS_DB_USER', 'root');
define('PMS_DB_PASS', '');
define('PMS_SENDER_EMAIL', '');
define('PMS_SENDER_NAME', '');
define('PMS_USE_SMTP', 0);
define('PMS_SMTP_SECURITY', '');
define('PMS_SMTP_AUTH', 0);
define('PMS_SMTP_HOST', '');
define('PMS_SMTP_USER', '');
define('PMS_SMTP_PASS', '');
define('PMS_SMTP_PORT', '25');
define('PMS_SMTP_OAUTH', 0);
define('PMS_OAUTH_CLIENT_ID', '');
define('PMS_OAUTH_TENANT_ID', '');
define('PMS_OAUTH_CLIENT_SECRET', '');
define('PMS_OAUTH_REFRESH_TOKEN', '');
define('PMS_OAUTH_REDIRECT_URI', 'https://www.your-domain.tld/oauth/office365-callback');
define('PMS_GMAPS_API_KEY', '');
define('PMS_ANALYTICS_TOOL', ''); // Audience measurement: "", "google", "matomo" or "both"
define('PMS_GA_MEASUREMENT_ID', ''); // G-XXXXXXXXXX
define('PMS_MATOMO_URL', ''); // https://stats.example.com/
define('PMS_MATOMO_SITE_ID', '');
define('PMS_MATOMO_EXEMPT', 0); // 1: Matomo runs without waiting for consent (anonymous measurement)
define('PMS_ANALYTICS_CODE', ''); // Other tracking codes, held by the cookie banner
define('PMS_ADMIN_FOLDER', 'admin'); // Fixed: the .htaccess files are the same on every site.
define('PMS_BASE_PATH', '/'); // Base path of the site, written by the setup, for the command line.
define('PMS_CAPTCHA_PKEY', ''); // ReCAPTCHA public key
define('PMS_CAPTCHA_SKEY', ''); // ReCAPTCHA secret key
define('PMS_CAPTCHA_SCORE', '0.5'); // reCAPTCHA v3: a form scored below it is refused (0.1 to 0.9)
define('PMS_CAPTCHA_POW', 0); // 1: the forms ask the browser for a proof of work, without a third party (ProofOfWork)
define('PMS_SEARCH_ENABLED', 0);