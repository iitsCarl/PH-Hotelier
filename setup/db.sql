-- SQL SCRIPT FOR THE DATABASE OF PH HOTELIER

-- **** Values to replace in the entire document ****
-- Database name:                   MY_DATABASE
-- Database user name:              MY_DB_USER
-- Database user password:          MY_DB_PASS
-- Admin user email:                USER_EMAIL
-- Admin user login:                USER_LOGIN
-- Admin user password:             USER_PASS_HASH
-- Installation date (timestamp):   INSTALL_DATE

-- **** Tables ****
-- pm_user
-- pm_edit_lock
-- pm_autosave
-- pm_activity
-- pm_trash
-- pm_url_history
-- pm_rate_limit
-- pm_extension
-- pm_migration
-- pm_option
-- pm_lang
-- pm_lang_file
-- pm_form
-- pm_form_field
-- pm_form_submission
-- pm_page
-- pm_page_file
-- pm_menu
-- pm_media
-- pm_media_file
-- pm_text
-- pm_widget
-- pm_widget_file
-- pm_article
-- pm_article_file
-- pm_comment
-- pm_tag
-- pm_slide
-- pm_slide_file
-- pm_location
-- pm_message
-- pm_currency
-- pm_country
-- pm_social
-- pm_email_content
-- pm_popup

-- **** Edit with the name of your database ****
-- CREATE DATABASE IF NOT EXISTS `MY_DATABASE`;
-- USE `MY_DATABASE`;

-- **** Uncomment the following line if you are allowed to create users ****
-- GRANT SELECT, INSERT, UPDATE, DELETE ON `MY_DATABASE`.* TO `MY_DB_USER`@`localhost` IDENTIFIED BY 'MY_DB_PASS' WITH MAX_QUERIES_PER_HOUR 0 MAX_CONNECTIONS_PER_HOUR 0 MAX_UPDATES_PER_HOUR 0 MAX_USER_CONNECTIONS 0;

-- ================= CREATION OF THE TABLE pm_user ===============

CREATE TABLE IF NOT EXISTS pm_user(
    `id` int NOT NULL AUTO_INCREMENT,
    `firstname` varchar(100),
    `lastname` varchar(100),
    `email` varchar(100),
    `login` varchar(50),
    `pass` varchar(100),
    `type` varchar(20),
    `company` varchar(255),
    `add_date` int,
    `edit_date` int,
    `checked` int DEFAULT 0,
    `confirm_token` varchar(255),
    `confirm_expire` int,
    `reset_token` varchar(64),
    `reset_expire` int,
    PRIMARY KEY(id)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- **** Edit with the informations of the admin user ****
INSERT INTO `pm_user` (`id`, `firstname`, `lastname`, `email`, `login`, `pass`, `type`, `company`, `add_date`, `edit_date`, `checked`, `confirm_token`, `confirm_expire`, `reset_token`, `reset_expire`) VALUES
(1, 'Administrator', '', 'USER_EMAIL', 'USER_LOGIN', 'USER_PASS_HASH', 'administrator', '', INSTALL_DATE, INSTALL_DATE, 1, NULL, NULL, NULL, NULL);

-- ================= CREATION OF THE TABLE pm_edit_lock ===============

CREATE TABLE IF NOT EXISTS pm_edit_lock(
    `module` varchar(64) NOT NULL,
    `item_id` int NOT NULL,
    `user_id` int NOT NULL,
    `lock_token` char(64) NOT NULL,
    `last_seen` int NOT NULL,
    PRIMARY KEY (`module`, `item_id`),
    KEY `idx_edit_lock_user` (`user_id`),
    KEY `idx_edit_lock_last_seen` (`last_seen`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- ================= CREATION OF THE TABLE pm_autosave ===============

CREATE TABLE IF NOT EXISTS pm_autosave(
    `module` varchar(64) NOT NULL,
    `item_key` varchar(80) NOT NULL,
    `user_id` int NOT NULL,
    `payload` mediumtext NOT NULL,
    `base_hash` char(64) NOT NULL,
    `schema_hash` char(64) NOT NULL,
    `updated_at` int NOT NULL,
    PRIMARY KEY (`module`, `item_key`),
    KEY `idx_autosave_user` (`user_id`),
    KEY `idx_autosave_updated_at` (`updated_at`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- ================= CREATION OF THE TABLE pm_activity ===============

CREATE TABLE IF NOT EXISTS pm_activity(
    `id` bigint NOT NULL AUTO_INCREMENT,
    `module` varchar(64) NOT NULL,
    `item_id` int NOT NULL,
    `user_id` int NOT NULL,
    `action` varchar(32) NOT NULL,
    `created_at` int NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_activity_item` (`module`, `item_id`, `created_at`),
    KEY `idx_activity_user` (`user_id`, `created_at`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- ================= CREATION OF THE TABLE pm_trash ===============

CREATE TABLE IF NOT EXISTS pm_trash(
    `id` bigint NOT NULL AUTO_INCREMENT,
    `module` varchar(64) NOT NULL,
    `item_id` int NOT NULL,
    `label` varchar(250) NOT NULL DEFAULT '',
    `status_data` text,
    `deleted_by` int DEFAULT NULL,
    `deleted_at` int NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_trash_item` (`module`, `item_id`),
    KEY `idx_trash_date` (`deleted_at`, `module`),
    KEY `idx_trash_user` (`deleted_by`, `deleted_at`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- ================= CREATION OF THE TABLE pm_url_history ===============

CREATE TABLE IF NOT EXISTS pm_url_history(
    `id` bigint NOT NULL AUTO_INCREMENT,
    `source_path` varchar(500) NOT NULL,
    `source_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `module` varchar(64) NOT NULL,
    `item_id` int NOT NULL,
    `lang` int NOT NULL,
    `created_at` int NOT NULL,
    `hit_count` int NOT NULL DEFAULT 0,
    `last_hit_at` int DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_url_history_source` (`source_hash`),
    KEY `idx_url_history_target` (`module`, `item_id`, `lang`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- ================= CREATION OF THE TABLE pm_rate_limit ===============

CREATE TABLE IF NOT EXISTS pm_rate_limit(
    `bucket` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `hits` int NOT NULL DEFAULT 0,
    `expires_at` int NOT NULL,
    PRIMARY KEY (`bucket`),
    KEY `idx_rate_limit_expires` (`expires_at`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- ================= CREATION OF THE TABLE pm_extension ===============

CREATE TABLE IF NOT EXISTS pm_extension(
    `name` varchar(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `version` varchar(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `enabled` tinyint NOT NULL DEFAULT 0,
    `installed_at` int NOT NULL,
    `updated_at` int NOT NULL,
    PRIMARY KEY (`name`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- ================= CREATION OF THE TABLE pm_migration ===============

CREATE TABLE IF NOT EXISTS pm_migration(
    `scope` varchar(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `migration` varchar(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `applied_at` int NOT NULL,
    PRIMARY KEY (`scope`, `migration`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- ================= CREATION OF THE TABLE pm_option ===============

CREATE TABLE IF NOT EXISTS pm_option(
    `scope` varchar(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `name` varchar(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `value` mediumtext NOT NULL,
    `updated_at` int NOT NULL,
    PRIMARY KEY (`scope`, `name`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- ================= CREATION OF THE TABLE pm_lang ===============

CREATE TABLE IF NOT EXISTS pm_lang(
    `id` int NOT NULL AUTO_INCREMENT,
    `title` varchar(20),
    `locale` varchar(20),
    `main` int DEFAULT 0,
    `checked` int DEFAULT 0,
    `rank` int DEFAULT 0,
    `tag` varchar(20),
    `rtl` int DEFAULT 0,
    PRIMARY KEY(id)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

--
-- Content OF THE TABLE pm_lang
--

INSERT INTO `pm_lang` (`id`, `title`, `locale`, `main`, `checked`, `rank`, `tag`, `rtl`) VALUES
(2, 'English', 'en_GB', 1, 1, 1, 'en', 0);

-- ============== CREATION OF THE TABLE pm_lang_file =============

CREATE TABLE IF NOT EXISTS pm_lang_file (
    `id` int NOT NULL AUTO_INCREMENT,
    `id_item` int NOT NULL,
    `home` int DEFAULT 0,
    `checked` int DEFAULT 1,
    `rank` int DEFAULT 0,
    `file` varchar(250),
    `label` varchar(250),
    `type` varchar(20),
    `focal_x` decimal(5,2) NOT NULL DEFAULT 50.00,
    `focal_y` decimal(5,2) NOT NULL DEFAULT 50.00,
    PRIMARY KEY(id)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_lang_file ADD CONSTRAINT lang_file_fkey FOREIGN KEY (id_item) REFERENCES pm_lang(id) ON UPDATE NO ACTION ON DELETE CASCADE;

--
-- Content OF THE TABLE pm_lang_file
--

INSERT INTO `pm_lang_file` (`id`, `id_item`, `home`, `checked`, `rank`, `file`, `label`, `type`) VALUES
(2, 2, 0, 1, 1, 'gb.png', '', 'image');

-- ================= CREATION OF THE TABLE pm_form ===============

CREATE TABLE IF NOT EXISTS pm_form (
    `id` int NOT NULL AUTO_INCREMENT,
    `lang` int NOT NULL,
    `title` varchar(250) NOT NULL,
    `slug` varchar(100) NOT NULL,
    `recipients` text,
    `store_submissions` int NOT NULL DEFAULT 1,
    `email_subject` varchar(250),
    `submit_label` varchar(100) NOT NULL,
    `success_message` text NOT NULL,
    `checked` int DEFAULT 0,
    `rank` int DEFAULT 0,
    `add_date` int,
    `edit_date` int,
    PRIMARY KEY (`id`, `lang`),
    UNIQUE KEY `idx_form_slug_lang` (`slug`, `lang`),
    KEY `idx_form_checked_lang` (`checked`, `lang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_form ADD CONSTRAINT form_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;

-- ============= CREATION OF THE TABLE pm_form_field ============

CREATE TABLE IF NOT EXISTS pm_form_field (
    `id` int NOT NULL AUTO_INCREMENT,
    `lang` int NOT NULL,
    `id_form` int NOT NULL,
    `rank` int DEFAULT 0,
    `name` varchar(100) NOT NULL,
    `label` varchar(250) NOT NULL,
    `type` varchar(32) NOT NULL,
    `placeholder` varchar(250),
    `required` int NOT NULL DEFAULT 0,
    `validation` varchar(32) NOT NULL DEFAULT 'none',
    `options` text,
    PRIMARY KEY (`id`, `lang`),
    UNIQUE KEY `idx_form_field_name_lang` (`id_form`, `lang`, `name`),
    KEY `idx_form_field_order` (`id_form`, `lang`, `rank`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_form_field ADD CONSTRAINT form_field_form_fkey FOREIGN KEY (id_form, lang) REFERENCES pm_form(id, lang) ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE pm_form_field ADD CONSTRAINT form_field_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;

-- ========== CREATION OF THE TABLE pm_form_submission ==========

CREATE TABLE IF NOT EXISTS pm_form_submission (
    `id` bigint NOT NULL AUTO_INCREMENT,
    `id_form` int NOT NULL,
    `lang` int NOT NULL,
    `form_slug` varchar(100) NOT NULL,
    `form_title` varchar(250) NOT NULL,
    `source_path` varchar(500),
    `payload` longtext NOT NULL,
    `add_date` int NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_form_submission_form_date` (`id_form`, `lang`, `add_date`),
    KEY `idx_form_submission_date` (`add_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================= CREATION OF THE TABLE pm_page ===============

CREATE TABLE IF NOT EXISTS pm_page (
    `id` int NOT NULL AUTO_INCREMENT,
    `lang` int NOT NULL,
    `name` varchar(50),
    `title` varchar(250),
    `subtitle` varchar(250),
    `title_tag` varchar(250),
    `alias` varchar(100),
    `descr` longtext,
    `robots` varchar(20),
    `keywords` varchar(250),
    `text` longtext,
    `id_parent` int,
    `page_model` varchar(50),
    `article_model` varchar(50),
    `home` int DEFAULT 0,
    `checked` int DEFAULT 0,
    `rank` int DEFAULT 0,
    `add_date` int,
    `edit_date` int,
    `comment` int DEFAULT 0,
    `rating` int DEFAULT 0,
    `system` int DEFAULT 0,
    `show_langs` text,
    `hide_langs` text,
    PRIMARY KEY(id, lang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_page ADD CONSTRAINT page_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;

--
-- Content OF THE TABLE pm_page
--

INSERT INTO `pm_page` (`id`, `lang`, `name`, `title`, `subtitle`, `title_tag`, `alias`, `descr`, `robots`, `keywords`, `text`, `id_parent`, `page_model`, `article_model`, `home`, `checked`, `rank`, `add_date`, `edit_date`, `comment`, `rating`, `system`, `show_langs`, `hide_langs`) VALUES
(1, 2, 'Home', 'Create and manage your own website', 'PH Hotelier', 'PH Hotelier – create and manage your own website', '', 'A multilingual content management system to build and run a professional website: pages, blog, widgets, media and forms.', 'index,follow', '', '<p>PH Hotelier runs professional websites: pages and blog, menus and widgets, media, forms and comments, in as many languages as you need. Its administration stays simple, its pages load fast, and its security is built in.</p><p>Everything on this site is sample content. Log in to the administration to make it yours: each block of this page is a widget, each entry of the menu a page, and each card an article.</p>', NULL, 'home', '', 1, 1, 1, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(2, 2, 'Contact', 'Contact', '', 'Contact', 'contact', '', 'index,follow', '', '<h2 style=\"text-align: center;\">Get in touch with us</h2>\r\n', NULL, 'contact', '', 0, 1, 4, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(3, 2, 'Legal notices', 'Legal notices', '', 'Legal notices', 'legal-notices', '', 'index,follow', '', '<div class=\"container\"><div class=\"row\"><div class=\"col col-12\"><h2>Publisher</h2><p>[Company name], [legal form] with a capital of [amount], registered in [city] under number [number], VAT number [number].<br>Registered office: [address]<br>Phone: [phone] – E-mail: [e-mail]<br>Publishing director: [name]</p><h2>Hosting</h2><p>[Name of the host], [address], [phone].</p><h2>Intellectual property</h2><p>The texts, photos and logos of this website belong to [Company name] or to their authors. Any reproduction without permission is forbidden.</p><h2>Personal data</h2><p>See the Privacy policy page.</p></div></div></div>', NULL, 'page', '', 0, 1, 5, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(4, 2, 'Features', 'Everything a website needs', 'Features', 'Features of PH Hotelier', 'features', 'Content, design, languages, search engines, security and extensions: what PH Hotelier brings to a professional website.', 'index,follow', '', '<div class=\"container\"><div class=\"row\"><div class=\"col col-12\"><p class=\"lead\">PH Hotelier gathers what a professional website needs, without plugins to hunt for: write, translate, organise, publish and keep your site safe from one administration.</p></div></div><div class=\"row\"><div class=\"col col-4\"><h2>Content</h2><p>Pages in a tree, articles with their own page, tags and publication dates, a media library whose images are resized for every screen, forms built in the administration, and comments with ratings, published once you accept them.</p></div><div class=\"col col-4\"><h2>Design</h2><p>A responsive theme in your colours and with your logo, widgets placed on every page or on the pages you choose, and a child theme for deeper changes, which updates never overwrite.</p></div><div class=\"col col-4\"><h2>Languages</h2><p>As many languages as you need, right-to-left ones included: each page, article, widget, menu and e-mail has its version in every language, and visitors switch with the language selector.</p></div></div><div class=\"row\"><div class=\"col col-4\"><h2>Search engines</h2><p>Clean addresses, title tags and descriptions, canonical and hreflang tags, a sitemap, redirections kept when an address changes, and light pages with images in WebP.</p></div><div class=\"col col-4\"><h2>Security</h2><p>Protected forms, strict security headers, passwords hashed with current algorithms, limited login attempts, and a Diagnostic screen that checks your server.</p></div><div class=\"col col-4\"><h2>Extensions</h2><p>Extensions add modules, pages, widgets and scheduled tasks without touching the core, and update in one click.</p></div></div><div class=\"row\"><div class=\"col col-12\"><p>The articles below tell more about each of them.</p></div></div></div>', NULL, 'page', 'article', 0, 1, 2, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(5, 2, 'Search', 'Search', '', 'Search', 'search', '', 'noindex,nofollow', '', '', NULL, 'search', '', 0, 1, 6, INSTALL_DATE, INSTALL_DATE, 0, NULL, 1, NULL, NULL),
(6, 2, '404', '404 Error: Page not found!', '', '404 Not Found', '404', '', 'noindex,nofollow', '', '<p>The wanted URL was not found on this server.<br />\r\nThe page you wish to display does not exist, or is temporarily unavailable.</p>\r\n\r\n<p>Thank you for trying the following actions :</p>\r\n\r\n<ul>\r\n	<li>Be sure the URL in the address bar of your browser is correctly spelt and formated.</li>\r\n	<li>If you reached this page by clicking a link or if you think that it is about an error of the server, contact the administrator to alert him.</li>\r\n</ul>\r\n', NULL, '404', '', 0, 1, 7, INSTALL_DATE, INSTALL_DATE, 0, NULL, 1, NULL, NULL),
(7, 2, 'Blog', 'Blog', '', 'Blog', 'blog', '', 'index,follow', '', '', NULL, 'blog', 'article-blog', 0, 1, 3, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(8, 2, 'Privacy policy', 'Privacy policy', '', 'Privacy policy', 'privacy-policy', '', 'index,follow', '', '<p class="lead">This policy explains which personal data [Company name] collects on this website, why, how long it keeps them and how to exercise your rights. [Complete or remove the passages in brackets before going live.]</p><h2>Data controller</h2><p>[Company name], [legal form], [address], [contact e-mail]. [If any: data protection officer and their e-mail address.]</p><h2>Data collected and purposes</h2><ul><li><strong>Contact form</strong>: name, e-mail address and message, to answer you (legitimate interest). They are kept [3 years] after the last exchange.</li><li><strong>Customer account</strong>: name, e-mail address and encrypted password, to manage your account (performance of the contract). They are kept until the account is deleted, which you can do at any time from the My account page.</li><li><strong>Audience measurement and third-party content</strong>: only with your consent, which you give or withdraw at any time with the “Cookies” button at the bottom of the page.</li></ul><h2>Recipients</h2><p>The data are meant for [Company name] and its technical processors: the host of the website ([name and address of the host]) and [if any, the e-mail delivery provider]. They are neither sold nor rented. [State any transfer outside the European Union and its safeguards.]</p><h2>Cookies</h2><p>The cookies the website needs to work (session, security, memory of your choices) are always on. The others are only set with your consent, which you can change at any time with the “Cookies” button.</p><h2>Your rights</h2><p>You may access your data, have them corrected or erased, restrict their processing, object to it, receive a copy in a common format and withdraw your consent at any time. Write to [contact e-mail]. You may also lodge a complaint with the data protection authority of your country.</p>', NULL, 'privacy', '', 0, 1, 7, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL);

-- ============== CREATION OF THE TABLE pm_page_file =============

CREATE TABLE IF NOT EXISTS pm_page_file (
    `id` int NOT NULL AUTO_INCREMENT,
    `lang` int NOT NULL,
    `id_item` int NOT NULL,
    `home` int DEFAULT 0,
    `checked` int DEFAULT 1,
    `rank` int DEFAULT 0,
    `file` varchar(250),
    `label` varchar(250),
    `type` varchar(20),
    PRIMARY KEY(id,lang)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_page_file ADD CONSTRAINT page_file_fkey FOREIGN KEY (id_item, lang) REFERENCES pm_page(id, lang) ON UPDATE NO ACTION ON DELETE CASCADE;
ALTER TABLE pm_page_file ADD CONSTRAINT page_file_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;

-- ================= CREATION OF THE TABLE pm_menu ===============

CREATE TABLE IF NOT EXISTS pm_menu(
    `id` int NOT NULL AUTO_INCREMENT,
    `lang` int NOT NULL,
    `name` varchar(50),
    `title` varchar(250),
    `id_parent` int,
    `item_type` varchar(30),
    `id_item` int,
    `url` text,
    `main` int DEFAULT 1,
    `footer` int DEFAULT 0,
    `checked` int DEFAULT 0,
    `rank` int DEFAULT 0,
    PRIMARY KEY(id, lang)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_menu ADD CONSTRAINT menu_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;

--
-- Content OF THE TABLE pm_menu
--

INSERT INTO `pm_menu` (`id`, `lang`, `name`, `title`, `id_parent`, `item_type`, `id_item`, `url`, `main`, `footer`, `checked`, `rank`) VALUES
(1, 2, 'Home', '', NULL, 'page', 1, '', 1, 0, 1, 1),
(2, 2, 'Contact', '', NULL, 'page', 2, '', 1, 1, 1, 4),
(3, 2, 'Legal notices', '', NULL, 'page', 3, '', 0, 1, 1, 5),
(4, 2, 'Features', '', NULL, 'page', 4, '', 1, 0, 1, 2),
(5, 2, 'Privacy policy', '', NULL, 'page', 8, '', 0, 1, 1, 6);

-- ================ CREATION OF THE TABLE pm_media ===============

CREATE TABLE IF NOT EXISTS pm_media_folder(
    `id` int NOT NULL AUTO_INCREMENT,
    `parent_id` int DEFAULT NULL,
    `name` varchar(120) NOT NULL,
    PRIMARY KEY(id),
    KEY media_folder_parent_idx (`parent_id`),
    CONSTRAINT media_folder_parent_fkey FOREIGN KEY (`parent_id`) REFERENCES pm_media_folder(`id`) ON DELETE RESTRICT ON UPDATE NO ACTION
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pm_media(
    `id` int NOT NULL AUTO_INCREMENT,
    `folder_id` int DEFAULT NULL,
    KEY media_folder_idx (`folder_id`),
    PRIMARY KEY(id)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_media ADD CONSTRAINT media_folder_fkey FOREIGN KEY (`folder_id`) REFERENCES pm_media_folder(`id`) ON DELETE SET NULL ON UPDATE NO ACTION;

-- ============== CREATION OF THE TABLE pm_media_file ============

CREATE TABLE IF NOT EXISTS pm_media_file (
    `id` int NOT NULL AUTO_INCREMENT,
    `id_item` int NOT NULL,
    `home` int DEFAULT 0,
    `checked` int DEFAULT 1,
    `rank` int DEFAULT 0,
    `file` varchar(250),
    `label` varchar(250),
    `type` varchar(20),
    PRIMARY KEY(id)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_media_file ADD CONSTRAINT media_file_fkey FOREIGN KEY (id_item) REFERENCES pm_media(id) ON UPDATE NO ACTION ON DELETE CASCADE;

-- ================ CREATION OF THE TABLE pm_text ================

CREATE TABLE IF NOT EXISTS pm_text(
    `id` int NOT NULL AUTO_INCREMENT,
    `lang` int NOT NULL,
    `name` varchar(50),
    `value` text,
    PRIMARY KEY(id, lang)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_text ADD CONSTRAINT text_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;

--
-- Content OF THE TABLE pm_text
--

INSERT INTO `pm_text` (`id`, `lang`, `name`, `value`) VALUES
(1, 2, 'CREATION', 'Creation'),
(2, 2, 'MESSAGE', 'Message'),
(3, 2, 'EMAIL', 'E-mail'),
(4, 2, 'PHONE', 'Phone'),
(5, 2, 'FAX', 'Fax'),
(6, 2, 'COMPANY', 'Company'),
(7, 2, 'COPY_CODE', 'Copy the code'),
(8, 2, 'SUBJECT', 'Subject'),
(9, 2, 'REQUIRED_FIELD', 'Required field'),
(10, 2, 'INVALID_CAPTCHA_CODE', 'Invalid security code'),
(11, 2, 'INVALID_EMAIL', 'Invalid email address'),
(12, 2, 'FIRSTNAME', 'Firstname'),
(13, 2, 'LASTNAME', 'Lastname'),
(14, 2, 'ADDRESS', 'Address'),
(15, 2, 'POSTCODE', 'Post code'),
(16, 2, 'CITY', 'City'),
(17, 2, 'MOBILE', 'Mobile'),
(18, 2, 'ADD', 'Add'),
(19, 2, 'EDIT', 'Edit'),
(20, 2, 'INVALID_INPUT', 'Invalid input'),
(21, 2, 'MAIL_DELIVERY_FAILURE', 'A failure occurred during the delivery of this message.'),
(22, 2, 'MAIL_DELIVERY_SUCCESS', 'Thank you for your interest, your message has been sent.\nWe will contact you as soon as possible.'),
(23, 2, 'SEND', 'Send'),
(24, 2, 'FORM_ERRORS', 'The following form contains some errors.'),
(25, 2, 'FROM_DATE', 'From'),
(26, 2, 'TO_DATE', 'till'),
(27, 2, 'FROM', 'From'),
(28, 2, 'TO', 'to'),
(29, 2, 'BOOK', 'Book'),
(30, 2, 'READMORE', 'Read more'),
(31, 2, 'BACK', 'Back'),
(32, 2, 'DISCOVER', 'Discover'),
(33, 2, 'ALL', 'All'),
(34, 2, 'ALL_RIGHTS_RESERVED', 'All rights reserved'),
(35, 2, 'FORGOTTEN_PASSWORD', 'Forgotten password?'),
(36, 2, 'LOG_IN', 'Log in'),
(37, 2, 'SIGN_UP', 'Sign up'),
(38, 2, 'LOG_OUT', 'Log out'),
(39, 2, 'SEARCH', 'Search'),
(40, 2, 'RESET_PASS_SUCCESS', 'Your new password was sent to you on your e-mail.'),
(41, 2, 'PASS_TOO_SHORT', 'The password must contain 12 characters at least'),
(42, 2, 'PASS_DONT_MATCH', 'The passwords don''t match'),
(43, 2, 'ACCOUNT_EXISTS', 'An account already exists with this e-mail'),
(44, 2, 'ACCOUNT_CREATED', 'Your account was well created.'),
(45, 2, 'INCORRECT_LOGIN', 'Incorrect login information.'),
(46, 2, 'I_SIGN_UP', 'I sign up'),
(47, 2, 'ALREADY_HAVE_ACCOUNT', 'I already have an account'),
(48, 2, 'MY_ACCOUNT', 'My account'),
(49, 2, 'COMMENTS', 'Comments'),
(50, 2, 'LET_US_KNOW', 'Let us know what you think'),
(51, 2, 'COMMENT_SUCCESS', 'Thank you for your interest, your comment will be checked.'),
(52, 2, 'NO_SEARCH_RESULT', 'No result. Check the spelling terms of search (> 3 characters) or try other words.'),
(53, 2, 'SEARCH_EXCEEDED', 'Number of researches exceeded.'),
(54, 2, 'SECONDS', 'seconds'),
(55, 2, 'FOR_A_TOTAL_OF', 'for a total of'),
(56, 2, 'COMMENT', 'Comment'),
(57, 2, 'VIEW', 'View'),
(58, 2, 'RECENT_ARTICLES', 'Recent articles'),
(59, 2, 'RSS_FEED', 'RSS feed'),
(60, 2, 'RATINGS', 'Rating(s)'),
(61, 2, 'COOKIES_NOTICE', 'Cookies help us provide better user experience. By using our website, you agree to the use of cookies.'),
(62, 2, 'RESULTS', 'Results'),
(63, 2, 'TAGS', 'Tags'),
(64, 2, 'ARCHIVES', 'Archives'),
(65, 2, 'LOAD_MORE', 'Load more'),
(66, 2, 'PRIVACY_POLICY_AGREEMENT', '<small>I agree that the information I enter in this form may be used to process my request. To find out how we handle your data and how to exercise your rights, please see our [privacy_policy].</small>'),
(67, 2, 'DISCOVER_ALSO', 'Discover also'),
(68, 2, 'GET_IN_TOUCH', 'Get in touch'),
(69, 2, 'FOLLOW_US', 'Follow us'),
(70, 2, 'WHATS_NEW', 'What''s new?'),
(71, 2, 'SHARE', 'Share'),
(72, 2, 'PREV', 'Previous'),
(73, 2, 'NEXT', 'Next'),
(74, 2, 'CONTACT_US', 'Contact us'),
(75, 2, 'PASSWORD', 'Password'),
(76, 2, 'SIGNUP_SUCCESS_MSG', 'Thank you for registering. You will receive a confirmation link by email. Please click the link to confirm your registration.'),
(77, 2, 'INVALID_CREDENTIALS', 'Invalid credentials'),
(78, 2, 'EMAIL_CONFIRM_SUCCESS', 'Your account has been successfully activated. You can now sign in to your account.'),
(79, 2, 'RESET_LINK_SENT', 'A reset link has been sent to the address provided.'),
(80, 2, 'INVALID_RESET_LINK', 'The reset link is invalid or expired.'),
(81, 2, 'PASSWORD_RESET_SUCCESS', 'Your password has been successfully reset.'),
(82, 2, 'FORGOT_PASSWORD', 'Forgot password'),
(83, 2, 'SEND_RESET_LINK', 'Send reset link'),
(84, 2, 'NEW_PASSWORD', 'New password'),
(85, 2, 'CONFIRM_PASSWORD', 'Confirm password'),
(86, 2, 'RESET_PASSWORD', 'Reset password'),
(87, 2, 'BACK_TO_LOGIN', 'Back to login'),
(88, 2, 'COOKIES_BANNER_LABEL', 'Cookie banner'),
(89, 2, 'COOKIES_BANNER_TEXT', 'We use cookies to measure our audience and personalise content. You can accept, refuse or customise your choices.'),
(90, 2, 'COOKIES_MORE_INFO', 'Learn more'),
(92, 2, 'COOKIES_ACCEPT_ALL', 'Accept all'),
(93, 2, 'COOKIES_CUSTOMIZE', 'Customise'),
(94, 2, 'COOKIES_PREFERENCES', 'Cookie preferences'),
(95, 2, 'COOKIES_NECESSARY', 'Necessary'),
(96, 2, 'COOKIES_NECESSARY_HELP', 'Required for the site to work (always on).'),
(97, 2, 'COOKIES_STATISTICS', 'Statistics'),
(98, 2, 'COOKIES_STATISTICS_HELP', 'Audience measurement (e.g. Google Analytics).'),
(99, 2, 'COOKIES_MARKETING', 'Marketing'),
(100, 2, 'COOKIES_MARKETING_HELP', 'Personalisation, retargeting (e.g. Meta Pixel).'),
(101, 2, 'COOKIES_SAVE', 'Save'),
(102, 2, 'COOKIES_CANCEL', 'Cancel'),
(103, 2, 'COOKIES_OPEN', 'Cookies'),
(104, 2, 'INVALID_RECAPTCHA', 'The anti-robot check failed. Please try again.'),
(105, 2, 'INVALID_CONFIRMATION_LINK', 'This confirmation link is no longer valid. Sign up again to receive a new one.'),
(106, 2, 'COOKIES_REJECT_ALL', 'Reject all'),
(107, 2, 'DELETE_ACCOUNT', 'Delete my account'),
(108, 2, 'DELETE_ACCOUNT_NOTICE', 'Your account and your details are erased. What the law requires to keep, such as your bookings and invoices, is kept without link to an account.'),
(109, 2, 'DELETE_ACCOUNT_PASSWORD', 'Your password'),
(110, 2, 'DELETE_ACCOUNT_CONFIRM', 'I want to delete my account for good.'),
(111, 2, 'DELETE_ACCOUNT_BUTTON', 'Delete my account'),
(112, 2, 'DELETE_ACCOUNT_ERROR', 'Tick the confirmation and type your password.'),
(113, 2, 'ACCOUNT_DELETED', 'Your account has been deleted.'),
(114, 2, 'DEMO_DISABLED', 'This action is not available in the demo.'),
(115, 2, 'YOUR_RATING', 'Your rating'),
(116, 2, 'OR', 'or'),
(117, 2, 'PASSWORD_MIN_LENGTH', 'At least 12 characters.'),
(118, 2, 'TOO_MANY_SIGNUPS', 'Too many sign-ups from your connection. Please try again in an hour.'),
(119, 2, 'PRIVACY_AUDIENCE_TITLE', 'Audience measurement'),
(120, 2, 'PRIVACY_AUDIENCE_CONSENT', 'We measure the traffic of this website with %s, only if you accept the statistics cookies. You can change your mind at any time with the “Cookies” button at the bottom of the page.'),
(121, 2, 'PRIVACY_AUDIENCE_PLAIN', 'We measure the traffic of this website with %s.'),
(122, 2, 'PRIVACY_AUDIENCE_TOOLS_BOTH', 'Google Analytics and Matomo'),
(123, 2, 'PRIVACY_AUDIENCE_EXEMPT', 'We measure the traffic of this website with Matomo, set up to produce anonymous statistics only: your IP address is shortened, the data are used for this website alone and are never combined with other data or passed on, any measurement cookie lasts 13 months at most and the statistics are kept for 25 months at most. This measurement does not need your consent, but you can object to it below.'),
(124, 2, 'PRIVACY_AUDIENCE_OBJECT', 'You can object to the Matomo measurement below.'),
(125, 2, 'PRIVACY_AUDIENCE_OPTOUT_LABEL', 'Include my visits in the statistics'),
(126, 2, 'PRIVACY_AUDIENCE_OPTOUT_ON', 'Your visits are counted. Untick the box to stop it.'),
(127, 2, 'PRIVACY_AUDIENCE_OPTOUT_OFF', 'Your visits are no longer counted in this browser.'),
(128, 2, 'PRIVACY_AUDIENCE_OPTOUT_BLOCKED', 'Your browser blocks the measurement: your visits are not counted.'),
(129, 2, 'PRIVACY_POLICY_LINK', 'privacy policy'),
(130, 2, 'CALL_BAR_CALL', 'Call'),
(131, 2, 'CALL_BAR_WRITE', 'Contact us'),
(132, 2, 'CALL_BAR_LABEL', 'Contact options'),
(133, 2, 'YES', 'Yes'),
(134, 2, 'NO', 'No'),
(135, 2, 'CLOSE_SEARCH', 'Close search'),
(136, 2, 'OPEN_MENU', 'Open menu'),
(137, 2, 'CLOSE_MENU', 'Close menu'),
(138, 2, 'BACK_TO_TOP', 'Back to top'),
(139, 2, 'WEBSITE', 'Website'),
(140, 2, 'BACKGROUND_VIDEO', 'Background video'),
(141, 2, 'CAROUSEL', 'carousel'),
(142, 2, 'REVIEW', 'Review'),
(143, 2, 'REVIEWS', 'Customer reviews'),
(144, 2, 'IMAGE', 'Image'),
(145, 2, 'IMAGES', 'Images'),
(146, 2, 'TESTIMONIAL', 'Testimonial'),
(147, 2, 'TESTIMONIALS', 'Testimonials'),
(148, 2, 'LOAD_ERROR', 'Loading failed.'),
(149, 2, 'RETRY', 'Try again'),
(150, 2, 'ALL_LOADED', 'All articles have been loaded.'),
(151, 2, 'SHOW_PASSWORD', 'Show password'),
(152, 2, 'HIDE_PASSWORD', 'Hide password'),
(153, 2, 'CLOSE', 'Close'),
(154, 2, 'LOADING', 'Loading…'),
(155, 2, 'RATING_STAR', '%s out of 5'),
(156, 2, 'SHARE_ON', 'Share on %s'),
(157, 2, 'SHARE_BY_EMAIL', 'Share by email'),
(158, 2, 'SITE_UPDATE_TITLE', 'We are updating our website'),
(159, 2, 'SITE_UPDATE_TEXT', 'Please come back in a few minutes.'),
(160, 2, 'OPEN_SUBMENU', 'Open submenu'),
(161, 2, 'CLOSE_SUBMENU', 'Close submenu');

-- =============== CREATION OF THE TABLE pm_widget ===============

CREATE TABLE IF NOT EXISTS pm_widget(
    `id` int NOT NULL AUTO_INCREMENT,
    `lang` int NOT NULL,
    `title` varchar(250),
    `subtitle` varchar(250),
    `showtitle` int,
    `pos` varchar(50),
    `allpages` int,
    `pages` varchar(250),
    `type` varchar(250),
    `class` varchar(250),
    `content` longtext,
    `checked` int DEFAULT 0,
    `rank` int DEFAULT 0,
    PRIMARY KEY(id, lang)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_widget ADD CONSTRAINT widget_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;

--
-- Content OF THE TABLE pm_widget
--

INSERT INTO `pm_widget` (`id`, `lang`, `title`, `subtitle`, `showtitle`, `pos`, `allpages`, `pages`, `type`, `class`, `content`, `checked`, `rank`) VALUES
(1, 2, 'About us', NULL, 1, 'footer_col_3', 1, '', '', '', '<p>This text is a widget of the footer. Present your company in a few lines, then change it in the administration, under Widgets.</p>', 1, 13),
(3, 2, 'What PH Hotelier brings you', 'Features', 1, 'main_before', 0, '1', 'check_list', '', '<h4><i class=\"fa-light fa-pen-to-square\"></i> Simple to manage</h4><p>Pages, articles, menus and media in clear forms, with a draft kept as you type.</p><hr><h4><i class=\"fa-light fa-language\"></i> In every language</h4><p>Each piece of content in each language of the site, right-to-left ones included.</p><hr><h4><i class=\"fa-light fa-shield-halved\"></i> Secure by design</h4><p>Protected forms, strict security headers and limited login attempts.</p><hr><h4><i class=\"fa-light fa-puzzle-piece\"></i> Ready to extend</h4><p>Extensions add modules, pages and widgets, and update in one click.</p>', 1, 1),
(4, 2, 'Get in touch', NULL, 0, 'footer_col_1', 1, '', 'contact_informations', '', '', 1, 11),
(5, 2, 'Blog side', NULL, 0, 'right', 0, '7', 'blog_side', '', '', 1, 10),
(6, 2, 'Navigation', NULL, 1, 'footer_col_2', 1, '', 'footer_menu', '', '', 1, 12),
(7, 2, 'Articles pages', NULL, 0, 'main_after', 1, '', 'articles_grid', '', '', 1, 8),
(8, 2, 'Featured single article home', NULL, 0, 'main_before', 0, '1', 'featured_home_single', '', '', 1, 2),
(9, 2, 'Featured articles home', NULL, 0, 'main_before', 0, '1', 'featured_home', '', '', 1, 4),
(10, 2, 'Parallax background', NULL, 0, 'main_after', 0, '1', 'parallax_home', '', '<h2 style=\"text-align:center;\">Ready to build your site?</h2><p style=\"text-align:center;\">Log in to the administration: every block of this page waits for your words, your images and your colours.</p>', 1, 9),
(12, 2, 'Testimonials', NULL, 0, 'main_before', 0, '1', 'testimonials', '', '', 1, 6),
(13, 2, 'Video Background', NULL, 0, 'main_before', 0, '1', 'video_background', '', '<h2>Bring your pages to life</h2><p>A silent video behind your words: here, the Earth at night, seen from the International Space Station.</p>', 1, 7),
(14, 2, 'Banner full width', NULL, 0, 'main_before', 0, '1', 'banner_full_width', '', '<h2 style=\"text-align:center;\">Your message, full width</h2><p style=\"text-align:center;\">A banner to announce an offer, an event or a new service, on the pages you choose.</p>', 1, 5),
(15, 2, 'Banner Ad', NULL, 0, 'main_before', 0, '1', '', '', '<figure class=\"image\"><a href=\"#\"><img style=\"aspect-ratio:1320/413;\" src=\"medias/uploads/66ab91d3d587b/banner-ad.jpg\" width=\"1320\" height=\"413\" alt=\"Business Conference, 20 - 21 November\"></a></figure>', 1, 3),
(16, 2, 'Slideshow', NULL, 0, 'hero', 0, '1', 'slideshow', '', '', 1, 0);

-- ============= CREATION OF THE TABLE pm_widget_file ===========

CREATE TABLE IF NOT EXISTS pm_widget_file (
    `id` int NOT NULL AUTO_INCREMENT,
    `lang` int NOT NULL,
    `id_item` int NOT NULL,
    `home` int DEFAULT 0,
    `checked` int DEFAULT 1,
    `rank` int DEFAULT 0,
    `file` varchar(250),
    `label` varchar(250),
    `type` varchar(20),
    PRIMARY KEY(id, lang)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_widget_file ADD CONSTRAINT widget_file_fkey FOREIGN KEY (id_item, lang) REFERENCES pm_widget(id, lang) ON UPDATE NO ACTION ON DELETE CASCADE;
ALTER TABLE pm_widget_file ADD CONSTRAINT widget_file_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;

--
-- Content OF THE TABLE pm_widget_file
--

INSERT INTO `pm_widget_file` (`id`, `lang`, `id_item`, `home`, `checked`, `rank`, `file`, `label`, `type`) VALUES
(1, 2, 13, 0, 1, 1, 'video.mp4', '', 'other'),
(2, 2, 10, 0, 1, 2, 'bg-parallax.jpg', '', 'image'),
(3, 2, 14, 0, 1, 1, 'banner.jpg', '', 'image');

-- ================ CREATION OF THE TABLE pm_article =============

CREATE TABLE IF NOT EXISTS pm_article(
    `id` int NOT NULL AUTO_INCREMENT,
    `lang` int NOT NULL,
    `title` varchar(250),
    `subtitle` varchar(250),
    `title_tag` varchar(250),
    `alias` varchar(100),
    `short_text` text,
    `descr` text,
    `text` longtext,
    `url` varchar(250),
    `tags` varchar(250),
    `robots` varchar(20) DEFAULT 'index,follow',
    `id_page` int,
    `users` text,
    `home` int DEFAULT 0,
    `checked` int DEFAULT 0,
    `rank` int DEFAULT 0,
    `add_date` int,
    `edit_date` int,
    `publish_date` int,
    `unpublish_date` int,
    `comment` int DEFAULT 0,
    `rating` int DEFAULT 0,
    `show_langs` text,
    `hide_langs` text,
    PRIMARY KEY(id, lang)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_article ADD CONSTRAINT article_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE pm_article ADD CONSTRAINT article_page_fkey FOREIGN KEY (id_page, lang) REFERENCES pm_page(id, lang) ON DELETE CASCADE ON UPDATE NO ACTION;

--
-- Content OF THE TABLE pm_article
--

INSERT INTO `pm_article` (`id`, `lang`, `title`, `subtitle`, `alias`, `short_text`, `text`, `url`, `tags`, `id_page`, `users`, `home`, `checked`, `rank`, `add_date`, `edit_date`, `publish_date`, `unpublish_date`, `comment`, `rating`, `show_langs`, `hide_langs`) VALUES
(1, 2, 'Manage your content in minutes', '', 'manage-your-content', 'An administration that stays clear: pages, articles, widgets and media edited in the same forms, a draft kept as you type, and a trash to restore what was deleted.', '<p>Every piece of content is edited in the same kind of form, with a tab per language: a page, an article, a widget or a slide. The form keeps a draft while you type, and warns you when someone else is editing the same item. Articles have their own page, a summary for the lists, tags, and publication and end dates, so that a piece of news appears and disappears on its own. Pages form a tree, each with its model (a text page, a blog, a contact page), and the menus and the search follow them in every language.</p><h3>Images that fit every screen</h3><p>Upload an image once: it is resized for phones, tablets and computers, with a lighter WebP copy, and you choose the point of the image that stays in view when it is cropped.</p><ul><li>Drafts kept automatically</li><li>Trash to restore what was deleted</li><li>Accounts for administrators, managers and editors</li></ul>', '', '', 4, '1', 1, 1, 1, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', ''),
(2, 2, 'Extend it with extensions', '', 'extensions', 'Extensions add modules, pages, widgets and scheduled tasks to the site without touching its core, and update in one click.', '<p>An extension is a folder of its own: its classes, its administration modules, its pages and templates, its public files and its database migrations. PH Hotelier loads it, installs it and updates it, so that the core and each extension evolve apart.</p><h3>Made for developers</h3><p>An extension declares its routes, its screens and its settings, hooks into the pages with actions and filters, and runs its scheduled tasks with those of the site. A theme can override its templates, as those of the core.</p><h3>Updates without surprises</h3><p>Upload the new files, then click Update now: the database is brought up to date, and until then visitors are told that the site is being updated, never shown an error.</p><ul><li>Database migrations with their history</li><li>Settings and permissions per extension</li><li>An Extensions page to enable, disable and update</li></ul>', '', '', 4, '1', 1, 1, 2, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', ''),
(3, 2, 'Speak your visitors'' language', '', 'languages', 'Each page, article, widget, menu and e-mail exists in every language of the site, right-to-left ones included, with a language selector for the visitors.', '<p>Add a language in the administration, and each piece of content receives a copy to translate, with a tab per language in its form. The addresses carry the language, and search engines learn which page translates which.</p><h3>Right to left</h3><p>In Arabic or Hebrew, the whole site is mirrored: menus, carousels, forms and buttons read from right to left.</p><h3>The texts of the interface</h3><p>The buttons, labels and e-mails of the site are texts you translate in the administration, and the administration itself speaks English, French, Spanish, Portuguese, Dutch, Russian and Turkish.</p>', '', '', 4, '1', 1, 1, 3, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', ''),
(4, 2, 'Design it your way', '', 'design', 'Your logo and your colours, widgets placed where you want them, and a child theme for deeper changes, which updates never overwrite.', '<p>Set your logo, favicon, e-mail banner and two colours in the settings: the whole theme follows. Then compose each page with widgets, shown on every page or on the ones you choose, in the positions of the theme.</p><h3>Widgets ready to use</h3><p>Slideshow, banners, parallax and video backgrounds, grids of articles, featured articles, testimonials, lists with icons, contact details, image carousels and blocks of your own.</p><h3>A child theme for the rest</h3><p>Copy only the files you change into a theme of your own: PH Hotelier takes the others from the default theme, and an update never overwrites your work.</p>', '', '', 4, '1', 1, 1, 4, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', '');

-- ============= CREATION OF THE TABLE pm_article_file ===========

CREATE TABLE IF NOT EXISTS pm_article_file (
    `id` int NOT NULL AUTO_INCREMENT,
    `lang` int NOT NULL,
    `id_item` int NOT NULL,
    `home` int DEFAULT 0,
    `checked` int DEFAULT 1,
    `rank` int DEFAULT 0,
    `file` varchar(250),
    `label` varchar(250),
    `type` varchar(20),
    PRIMARY KEY(id, lang)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_article_file ADD CONSTRAINT article_file_fkey FOREIGN KEY (id_item, lang) REFERENCES pm_article(id, lang) ON UPDATE NO ACTION ON DELETE CASCADE;
ALTER TABLE pm_article_file ADD CONSTRAINT article_file_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;

--
-- Content OF THE TABLE pm_article_file
--

INSERT INTO `pm_article_file` (`id`, `lang`, `id_item`, `home`, `checked`, `rank`, `file`, `label`, `type`) VALUES
(1, 2, 1, 0, 1, 1, 'sample.jpg', '', 'image'),
(2, 2, 2, 0, 1, 2, 'sample2.jpg', '', 'image'),
(3, 2, 3, 0, 1, 3, 'sample3.jpg', '', 'image'),
(4, 2, 4, 0, 1, 4, 'sample4.jpg', '', 'image');

-- ============== CREATION OF THE TABLES OF THE CUSTOM FIELDS ==============
-- Fields added to the pages and the articles (Articles › Custom fields, see common/services/CustomFields.php),
-- and their values: one row for each field, item and language (0 for a field that is not translated).

CREATE TABLE IF NOT EXISTS pm_custom_field(
    `id` int NOT NULL AUTO_INCREMENT,
    `module` varchar(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `name` varchar(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `type` varchar(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `label` text NOT NULL,
    `help` text NOT NULL,
    `options` text NOT NULL,
    `unit` varchar(20) NOT NULL DEFAULT '',
    `multi` tinyint NOT NULL DEFAULT 0,
    `shown` tinyint NOT NULL DEFAULT 1,
    `rank` int NOT NULL DEFAULT 0,
    `updated_at` int NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `custom_field_name` (`module`, `name`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pm_custom_field_value(
    `id_field` int NOT NULL,
    `id_item` int NOT NULL,
    `lang` int NOT NULL DEFAULT 0,
    `value` mediumtext NOT NULL,
    PRIMARY KEY (`id_field`, `id_item`, `lang`),
    KEY `custom_field_value_item` (`id_item`),
    CONSTRAINT `custom_field_value_field` FOREIGN KEY (`id_field`) REFERENCES pm_custom_field(`id`) ON DELETE CASCADE
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- ================ CREATION OF THE TABLE pm_comment =============

CREATE TABLE IF NOT EXISTS pm_comment (
    `id` int NOT NULL AUTO_INCREMENT,
    `item_type` varchar(30),
    `id_item` int,
    `rating` int,
    `checked` int DEFAULT 0,
    `add_date` int,
    `edit_date` int,
    `name` varchar(100),
    `email` varchar(100),
    `title` varchar(250),
    `msg` longtext,
    `ip` varchar(50),
    PRIMARY KEY(id),
    KEY `idx_comment_item` (`item_type`, `id_item`, `checked`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- ================= CREATION OF THE TABLE pm_tag ================

CREATE TABLE IF NOT EXISTS pm_tag(
    `id` int NOT NULL AUTO_INCREMENT,
    `lang` int NOT NULL,
    `value` varchar(250),
    `pages` varchar(250),
    `checked` int DEFAULT 0,
    `rank` int DEFAULT 0,
    PRIMARY KEY(id, lang)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_tag ADD CONSTRAINT tag_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;

-- ================= CREATION OF THE TABLE pm_slide ==============

CREATE TABLE IF NOT EXISTS pm_slide(
    `id` int NOT NULL AUTO_INCREMENT,
    `lang` int NOT NULL,
    `legend` text,
    `url` varchar(250),
    `id_page` int,
    `checked` int DEFAULT 0,
    `rank` int DEFAULT 0,
    PRIMARY KEY(id, lang)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_slide ADD CONSTRAINT slide_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;
ALTER TABLE pm_slide ADD CONSTRAINT slide_page_fkey FOREIGN KEY (id_page, lang) REFERENCES pm_page(id, lang) ON DELETE CASCADE ON UPDATE NO ACTION;

--
-- Content OF THE TABLE pm_slide
--

INSERT INTO `pm_slide` (`id`, `lang`, `legend`, `url`, `id_page`, `checked`, `rank`) VALUES
(1, 2, '<h1>Your website, your way<br><small>PH Hotelier</small></h1><p>Pages, blog, menus, widgets and media, managed from one clear administration.</p>', '', 1, 1, 1),
(2, 2, '<h2 class=\"h1\">In every language<br><small>Right to left included</small></h2><p>Each page, article, widget and e-mail in as many languages as your visitors speak.</p>', '', 1, 1, 2);

-- ============== CREATION OF THE TABLE pm_slide_file ============

CREATE TABLE IF NOT EXISTS pm_slide_file (
    `id` int NOT NULL AUTO_INCREMENT,
    `lang` int NOT NULL,
    `id_item` int NOT NULL,
    `home` int DEFAULT 0,
    `checked` int DEFAULT 1,
    `rank` int DEFAULT 0,
    `file` varchar(250),
    `label` varchar(250),
    `type` varchar(20),
    PRIMARY KEY(id, lang)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_slide_file ADD CONSTRAINT slide_file_fkey FOREIGN KEY (id_item, lang) REFERENCES pm_slide(id, lang) ON UPDATE NO ACTION ON DELETE CASCADE;
ALTER TABLE pm_slide_file ADD CONSTRAINT slide_file_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;

--
-- Content OF THE TABLE pm_slide_file
--

INSERT INTO `pm_slide_file` (`id`, `lang`, `id_item`, `home`, `checked`, `rank`, `file`, `label`, `type`) VALUES
(1, 2, 1, 0, 1, 2, 'slide1.jpg', '', 'image'),
(2, 2, 2, 0, 1, 3, 'slide2.jpg', '', 'image');

-- =============== CREATION OF THE TABLE pm_location =============

CREATE TABLE IF NOT EXISTS pm_location(
    `id` int NOT NULL AUTO_INCREMENT,
    `name` varchar(100),
    `address` varchar(250),
    `lat` double,
    `lng` double,
    `checked` int DEFAULT 0,
    `pages` text,
    PRIMARY KEY(id)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

--
-- Content OF THE TABLE pm_location
--

INSERT INTO `pm_location` (`id`, `name`, `address`, `lat`, `lng`, `checked`, `pages`) VALUES
(1, 'Big Ben', 'London SW1A 0AA', '51.500729', '-0.124625', 1, '2');

-- ================ CREATION OF THE TABLE pm_message =============

CREATE TABLE IF NOT EXISTS pm_message (
    `id` int NOT NULL AUTO_INCREMENT,
    `add_date` int,
    `edit_date` int,
    `name` varchar(100),
    `email` varchar(100),
    `address` longtext,
    `phone` varchar(100),
    `subject` varchar(250),
    `msg` longtext,
    PRIMARY KEY(id)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- =============== CREATION OF THE TABLE pm_currency =============

CREATE TABLE IF NOT EXISTS pm_currency(
    `id` int NOT NULL AUTO_INCREMENT,
    `code` varchar(5),
    `sign` varchar(5),
    `main` int DEFAULT 0,
    `rank` int DEFAULT 0,
    PRIMARY KEY(id)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

--
-- Content of the table pm_currency
--

INSERT INTO `pm_currency` (`id`, `code`, `sign`, `main`, `rank`) VALUES
(1, 'PHP', '₱', 1, 1),
(2, 'USD', '$', 0, 2),
(3, 'EUR', '€', 0, 3),
(4, 'GBP', '£', 0, 4),
(5, 'INR', '₹', 0, 5),
(6, 'AUD', 'A$', 0, 6),
(7, 'CAD', 'C$', 0, 7),
(8, 'CNY', '¥', 0, 8),
(9, 'TRY', '₺', 0, 9);

-- =============== CREATION OF THE TABLE pm_country ==============

CREATE TABLE IF NOT EXISTS pm_country(
    `id` int NOT NULL AUTO_INCREMENT,
    `name` varchar(100),
    `code` varchar(3),
    PRIMARY KEY(id)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

--
-- Content of the table pm_country
--

INSERT INTO pm_country VALUES
(null, 'Afghanistan', 'AF'),
(null, 'Åland', 'AX'),
(null, 'Albania', 'AL'),
(null, 'Algeria', 'DZ'),
(null, 'American Samoa', 'AS'),
(null, 'Andorra', 'AD'),
(null, 'Angola', 'AO'),
(null, 'Anguilla', 'AI'),
(null, 'Antarctica', 'AQ'),
(null, 'Antigua and Barbuda', 'AG'),
(null, 'Argentina', 'AR'),
(null, 'Armenia', 'AM'),
(null, 'Aruba', 'AW'),
(null, 'Australia', 'AU'),
(null, 'Austria', 'AT'),
(null, 'Azerbaijan', 'AZ'),
(null, 'Bahamas', 'BS'),
(null, 'Bahrain', 'BH'),
(null, 'Bangladesh', 'BD'),
(null, 'Barbados', 'BB'),
(null, 'Belarus', 'BY'),
(null, 'Belgium', 'BE'),
(null, 'Belize', 'BZ'),
(null, 'Benin', 'BJ'),
(null, 'Bermuda', 'BM'),
(null, 'Bhutan', 'BT'),
(null, 'Bolivia', 'BO'),
(null, 'Bonaire', 'BQ'),
(null, 'Bosnia and Herzegovina', 'BA'),
(null, 'Botswana', 'BW'),
(null, 'Bouvet Island', 'BV'),
(null, 'Brazil', 'BR'),
(null, 'British Indian Ocean Territory', 'IO'),
(null, 'British Virgin Islands', 'VG'),
(null, 'Brunei', 'BN'),
(null, 'Bulgaria', 'BG'),
(null, 'Burkina Faso', 'BF'),
(null, 'Burundi', 'BI'),
(null, 'Cambodia', 'KH'),
(null, 'Cameroon', 'CM'),
(null, 'Canada', 'CA'),
(null, 'Cape Verde', 'CV'),
(null, 'Cayman Islands', 'KY'),
(null, 'Central African Republic', 'CF'),
(null, 'Chad', 'TD'),
(null, 'Chile', 'CL'),
(null, 'China', 'CN'),
(null, 'Christmas Island', 'CX'),
(null, 'Cocos [Keeling] Islands', 'CC'),
(null, 'Colombia', 'CO'),
(null, 'Comoros', 'KM'),
(null, 'Cook Islands', 'CK'),
(null, 'Costa Rica', 'CR'),
(null, 'Croatia', 'HR'),
(null, 'Cuba', 'CU'),
(null, 'Curacao', 'CW'),
(null, 'Cyprus', 'CY'),
(null, 'Czech Republic', 'CZ'),
(null, 'Democratic Republic of the Congo', 'CD'),
(null, 'Denmark', 'DK'),
(null, 'Djibouti', 'DJ'),
(null, 'Dominica', 'DM'),
(null, 'Dominican Republic', 'DO'),
(null, 'East Timor', 'TL'),
(null, 'Ecuador', 'EC'),
(null, 'Egypt', 'EG'),
(null, 'El Salvador', 'SV'),
(null, 'Equatorial Guinea', 'GQ'),
(null, 'Eritrea', 'ER'),
(null, 'Estonia', 'EE'),
(null, 'Ethiopia', 'ET'),
(null, 'Falkland Islands', 'FK'),
(null, 'Faroe Islands', 'FO'),
(null, 'Fiji', 'FJ'),
(null, 'Finland', 'FI'),
(null, 'France', 'FR'),
(null, 'French Guiana', 'GF'),
(null, 'French Polynesia', 'PF'),
(null, 'French Southern Territories', 'TF'),
(null, 'Gabon', 'GA'),
(null, 'Gambia', 'GM'),
(null, 'Georgia', 'GE'),
(null, 'Germany', 'DE'),
(null, 'Ghana', 'GH'),
(null, 'Gibraltar', 'GI'),
(null, 'Greece', 'GR'),
(null, 'Greenland', 'GL'),
(null, 'Grenada', 'GD'),
(null, 'Guadeloupe', 'GP'),
(null, 'Guam', 'GU'),
(null, 'Guatemala', 'GT'),
(null, 'Guernsey', 'GG'),
(null, 'Guinea', 'GN'),
(null, 'Guinea-Bissau', 'GW'),
(null, 'Guyana', 'GY'),
(null, 'Haiti', 'HT'),
(null, 'Heard Island and McDonald Islands', 'HM'),
(null, 'Honduras', 'HN'),
(null, 'Hong Kong', 'HK'),
(null, 'Hungary', 'HU'),
(null, 'Iceland', 'IS'),
(null, 'India', 'IN'),
(null, 'Indonesia', 'ID'),
(null, 'Iran', 'IR'),
(null, 'Iraq', 'IQ'),
(null, 'Ireland', 'IE'),
(null, 'Isle of Man', 'IM'),
(null, 'Israel', 'IL'),
(null, 'Italy', 'IT'),
(null, 'Ivory Coast', 'CI'),
(null, 'Jamaica', 'JM'),
(null, 'Japan', 'JP'),
(null, 'Jersey', 'JE'),
(null, 'Jordan', 'JO'),
(null, 'Kazakhstan', 'KZ'),
(null, 'Kenya', 'KE'),
(null, 'Kiribati', 'KI'),
(null, 'Kosovo', 'XK'),
(null, 'Kuwait', 'KW'),
(null, 'Kyrgyzstan', 'KG'),
(null, 'Laos', 'LA'),
(null, 'Latvia', 'LV'),
(null, 'Lebanon', 'LB'),
(null, 'Lesotho', 'LS'),
(null, 'Liberia', 'LR'),
(null, 'Libya', 'LY'),
(null, 'Liechtenstein', 'LI'),
(null, 'Lithuania', 'LT'),
(null, 'Luxembourg', 'LU'),
(null, 'Macao', 'MO'),
(null, 'Macedonia', 'MK'),
(null, 'Madagascar', 'MG'),
(null, 'Malawi', 'MW'),
(null, 'Malaysia', 'MY'),
(null, 'Maldives', 'MV'),
(null, 'Mali', 'ML'),
(null, 'Malta', 'MT'),
(null, 'Marshall Islands', 'MH'),
(null, 'Martinique', 'MQ'),
(null, 'Mauritania', 'MR'),
(null, 'Mauritius', 'MU'),
(null, 'Mayotte', 'YT'),
(null, 'Mexico', 'MX'),
(null, 'Micronesia', 'FM'),
(null, 'Moldova', 'MD'),
(null, 'Monaco', 'MC'),
(null, 'Mongolia', 'MN'),
(null, 'Montenegro', 'ME'),
(null, 'Montserrat', 'MS'),
(null, 'Morocco', 'MA'),
(null, 'Mozambique', 'MZ'),
(null, 'Myanmar [Burma]', 'MM'),
(null, 'Namibia', 'NA'),
(null, 'Nauru', 'NR'),
(null, 'Nepal', 'NP'),
(null, 'Netherlands', 'NL'),
(null, 'New Caledonia', 'NC'),
(null, 'New Zealand', 'NZ'),
(null, 'Nicaragua', 'NI'),
(null, 'Niger', 'NE'),
(null, 'Nigeria', 'NG'),
(null, 'Niue', 'NU'),
(null, 'Norfolk Island', 'NF'),
(null, 'North Korea', 'KP'),
(null, 'Northern Mariana Islands', 'MP'),
(null, 'Norway', 'NO'),
(null, 'Oman', 'OM'),
(null, 'Pakistan', 'PK'),
(null, 'Palau', 'PW'),
(null, 'Palestine', 'PS'),
(null, 'Panama', 'PA'),
(null, 'Papua New Guinea', 'PG'),
(null, 'Paraguay', 'PY'),
(null, 'Peru', 'PE'),
(null, 'Philippines', 'PH'),
(null, 'Pitcairn Islands', 'PN'),
(null, 'Poland', 'PL'),
(null, 'Portugal', 'PT'),
(null, 'Puerto Rico', 'PR'),
(null, 'Qatar', 'QA'),
(null, 'Republic of the Congo', 'CG'),
(null, 'Réunion', 'RE'),
(null, 'Romania', 'RO'),
(null, 'Russia', 'RU'),
(null, 'Rwanda', 'RW'),
(null, 'Saint Barthélemy', 'BL'),
(null, 'Saint Helena', 'SH'),
(null, 'Saint Kitts and Nevis', 'KN'),
(null, 'Saint Lucia', 'LC'),
(null, 'Saint Martin', 'MF'),
(null, 'Saint Pierre and Miquelon', 'PM'),
(null, 'Saint Vincent and the Grenadines', 'VC'),
(null, 'Samoa', 'WS'),
(null, 'San Marino', 'SM'),
(null, 'São Tomé and Príncipe', 'ST'),
(null, 'Saudi Arabia', 'SA'),
(null, 'Senegal', 'SN'),
(null, 'Serbia', 'RS'),
(null, 'Seychelles', 'SC'),
(null, 'Sierra Leone', 'SL'),
(null, 'Singapore', 'SG'),
(null, 'Sint Maarten', 'SX'),
(null, 'Slovakia', 'SK'),
(null, 'Slovenia', 'SI'),
(null, 'Solomon Islands', 'SB'),
(null, 'Somalia', 'SO'),
(null, 'South Africa', 'ZA'),
(null, 'South Georgia and the South Sandwich Islands', 'GS'),
(null, 'South Korea', 'KR'),
(null, 'South Sudan', 'SS'),
(null, 'Spain', 'ES'),
(null, 'Sri Lanka', 'LK'),
(null, 'Sudan', 'SD'),
(null, 'Suriname', 'SR'),
(null, 'Svalbard and Jan Mayen', 'SJ'),
(null, 'Swaziland', 'SZ'),
(null, 'Sweden', 'SE'),
(null, 'Switzerland', 'CH'),
(null, 'Syria', 'SY'),
(null, 'Taiwan', 'TW'),
(null, 'Tajikistan', 'TJ'),
(null, 'Tanzania', 'TZ'),
(null, 'Thailand', 'TH'),
(null, 'Togo', 'TG'),
(null, 'Tokelau', 'TK'),
(null, 'Tonga', 'TO'),
(null, 'Trinidad and Tobago', 'TT'),
(null, 'Tunisia', 'TN'),
(null, 'Turkey', 'TR'),
(null, 'Turkmenistan', 'TM'),
(null, 'Turks and Caicos Islands', 'TC'),
(null, 'Tuvalu', 'TV'),
(null, 'U.S. Minor Outlying Islands', 'UM'),
(null, 'U.S. Virgin Islands', 'VI'),
(null, 'Uganda', 'UG'),
(null, 'Ukraine', 'UA'),
(null, 'United Arab Emirates', 'AE'),
(null, 'United Kingdom', 'GB'),
(null, 'United States', 'US'),
(null, 'Uruguay', 'UY'),
(null, 'Uzbekistan', 'UZ'),
(null, 'Vanuatu', 'VU'),
(null, 'Vatican City', 'VA'),
(null, 'Venezuela', 'VE'),
(null, 'Vietnam', 'VN'),
(null, 'Wallis and Futuna', 'WF'),
(null, 'Western Sahara', 'EH'),
(null, 'Yemen', 'YE'),
(null, 'Zambia', 'ZM'),
(null, 'Zimbabwe', 'ZW');

-- =============== CREATION OF THE TABLE pm_social ===============

CREATE TABLE IF NOT EXISTS pm_social(
    `id` int NOT NULL AUTO_INCREMENT,
    `type` varchar(50),
    `url` text,
    `checked` int DEFAULT 1,
    `rank` int DEFAULT 0,
    PRIMARY KEY(id)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- ============ CREATION OF THE TABLE pm_email_content ===========

CREATE TABLE IF NOT EXISTS pm_email_content(
    `id` int NOT NULL AUTO_INCREMENT,
    `lang` int NOT NULL,
    `name` varchar(50),
    `subject` varchar(250),
    `content` text,
    PRIMARY KEY(id, lang)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

ALTER TABLE pm_email_content ADD CONSTRAINT email_content_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;

--
-- Content of the table pm_email_content
--

INSERT INTO `pm_email_content` (`id`, `lang`, `name`, `subject`, `content`) VALUES
(1, 2, 'CONTACT', 'Contact', '<b>Name:</b> {name}<br><b>Address:</b> {address}<br><b>Phone:</b> {phone}<br><b>E-mail:</b> {email}<br><b>Message:</b><br>{msg}'),
(2, 2, 'RESET_PASSWORD', 'Your new password', '<p>Hi {name}</p><p>You requested a new password from <a href=\"{url}\">{url}</a><br>Bellow, your new connection informations<br>Username: {login}<br>Password: <strong>{pass}</strong><br>You can modify this random password in your settings.</p>'),
(3, 2, 'SIGNUP_CONFIRMATION', 'Sign up confirmation', '<p>Hello {name}</p><p>Your account has been successfully created on <a href=\"{site_url}\">{site_url}</a>.<br>To activate your account, please confirm your registration by clicking the link below:<br><br><a style=\"background-color:#002043;border-radius:4px;color:#ffffff;display:inline-block;padding:10px 15px;text-decoration:none;\" href=\"{confirm_url}\">Activate my account </a><br><br>If the button does not work, please copy and paste the following link into your browser:<br>{confirm_url}</p><p>Once your account has been activated, you will be able to sign in using your email address and the password you chose during registration.</p>'),
(4, 2, 'RESET_PASSWORD_REQUEST', 'Password reset', '<p>Hello {name},</p><p>A password reset request has been made for your account.</p><p>To choose a new password, click the link below:</p><p><a href=\"{reset_url}\">{reset_url}</a></p><p>This link is valid for 1 hour.</p><p>If you did not initiate this request, you can ignore this email.</p><p>{site_url}</p>');

-- ============== CREATION OF THE TABLE pm_popup ==============

	CREATE TABLE pm_popup(
		`id` int NOT NULL AUTO_INCREMENT,
		`lang` int NOT NULL,
		`title` varchar(250),
		`content` text,
		`allpages` text,
		`pages` text,
		`background` varchar(20),
		`checked` int DEFAULT 0,
		`publish_date` int,
		`unpublish_date` int,
		PRIMARY KEY(id, lang)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

	ALTER TABLE pm_popup ADD CONSTRAINT popup_lang_fkey FOREIGN KEY (lang) REFERENCES pm_lang(id) ON DELETE CASCADE ON UPDATE NO ACTION;
