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
(1, 'Français', 'fr_FR', 0, 1, 2, 'fr', 0),
(2, 'English', 'en_GB', 1, 1, 1, 'en', 0),
(3, 'العربية', 'ar_SA', 0, 1, 3, 'ar', 1);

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
(1, 1, 0, 1, 2, 'fr.png', '', 'image'),
(2, 2, 0, 1, 1, 'gb.png', '', 'image'),
(3, 3, 0, 1, 3, 'ar.png', '', 'image');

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
(1, 1, 'Accueil', 'Créez et gérez votre propre site web', 'PH Hotelier', 'PH Hotelier – créez et gérez votre propre site web', '', 'Un système de gestion de contenu multilingue pour construire et animer un site professionnel : pages, blog, widgets, médias et formulaires.', 'index,follow', '', '<p>PH Hotelier fait tourner des sites professionnels : pages et blog, menus et widgets, médias, formulaires et commentaires, dans autant de langues que nécessaire. Son administration reste simple, ses pages se chargent vite et sa sécurité est intégrée.</p><p>Tout ce que vous voyez ici est un contenu d''exemple. Connectez-vous à l''administration pour vous l''approprier : chaque bloc de cette page est un widget, chaque entrée du menu une page, et chaque carte un article.</p>', NULL, 'home', '', 1, 1, 1, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(1, 2, 'Home', 'Create and manage your own website', 'PH Hotelier', 'PH Hotelier – create and manage your own website', '', 'A multilingual content management system to build and run a professional website: pages, blog, widgets, media and forms.', 'index,follow', '', '<p>PH Hotelier runs professional websites: pages and blog, menus and widgets, media, forms and comments, in as many languages as you need. Its administration stays simple, its pages load fast, and its security is built in.</p><p>Everything on this site is sample content. Log in to the administration to make it yours: each block of this page is a widget, each entry of the menu a page, and each card an article.</p>', NULL, 'home', '', 1, 1, 1, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(1, 3, 'الرئيسية', 'أنشئوا موقعكم الإلكتروني وأديروه بأنفسكم', 'PH Hotelier', 'PH Hotelier – أنشئوا موقعكم الإلكتروني وأديروه بأنفسكم', '', 'نظام متعدد اللغات لإدارة المحتوى، لبناء موقع احترافي وتشغيله: صفحات ومدونة وودجات ووسائط ونماذج.', 'index,follow', '', '<p>يشغّل PH Hotelier مواقع احترافية: صفحات ومدونة، وقوائم وودجات، ووسائط، ونماذج وتعليقات، بكل اللغات التي تحتاجونها. تبقى لوحة الإدارة بسيطة، وتُحمَّل الصفحات بسرعة، والأمان جزء من بنيته منذ البداية.</p><p>كل ما في هذا الموقع محتوى تجريبي. سجّلوا الدخول إلى لوحة الإدارة لتجعلوه موقعكم: كل كتلة في هذه الصفحة ودجة، وكل بند في القائمة صفحة، وكل بطاقة مقال.</p>', NULL, 'home', '', 1, 1, 1, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(2, 1, 'Contact', 'Contact', '', 'Contact', 'contact', '', 'index,follow', '', '<h2 style=\"text-align: center;\">Restons en contact</h2>\r\n', NULL, 'contact', '', 0, 1, 4, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(2, 2, 'Contact', 'Contact', '', 'Contact', 'contact', '', 'index,follow', '', '<h2 style=\"text-align: center;\">Get in touch with us</h2>\r\n', NULL, 'contact', '', 0, 1, 4, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(2, 3, 'اتصل بنا', 'اتصل بنا', '', 'اتصل بنا', 'contact', '', 'index,follow', '', '<h2 style=\"text-align: center;\">تواصلوا معنا</h2>\r\n', NULL, 'contact', '', 0, 1, 4, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(3, 1, 'Mentions légales', 'Mentions légales', '', 'Mentions légales', 'mentions-legales', '', 'index,follow', '', '<div class=\"container\"><div class=\"row\"><div class=\"col col-12\"><h2>Éditeur du site</h2><p>[Nom de la société], [forme juridique] au capital de [montant], immatriculée au RCS de [ville] sous le numéro [numéro], TVA intracommunautaire [numéro].<br>Siège social : [adresse]<br>Téléphone : [téléphone] – E-mail : [e-mail]<br>Directeur de la publication : [nom]</p><h2>Hébergement</h2><p>[Nom de l''hébergeur], [adresse], [téléphone].</p><h2>Propriété intellectuelle</h2><p>Les textes, photos et logos de ce site appartiennent à [Nom de la société] ou à leurs auteurs. Toute reproduction sans autorisation est interdite.</p><h2>Données personnelles</h2><p>Voir la page Politique de confidentialité.</p></div></div></div>', NULL, 'page', '', 0, 1, 5, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(3, 2, 'Legal notices', 'Legal notices', '', 'Legal notices', 'legal-notices', '', 'index,follow', '', '<div class=\"container\"><div class=\"row\"><div class=\"col col-12\"><h2>Publisher</h2><p>[Company name], [legal form] with a capital of [amount], registered in [city] under number [number], VAT number [number].<br>Registered office: [address]<br>Phone: [phone] – E-mail: [e-mail]<br>Publishing director: [name]</p><h2>Hosting</h2><p>[Name of the host], [address], [phone].</p><h2>Intellectual property</h2><p>The texts, photos and logos of this website belong to [Company name] or to their authors. Any reproduction without permission is forbidden.</p><h2>Personal data</h2><p>See the Privacy policy page.</p></div></div></div>', NULL, 'page', '', 0, 1, 5, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(3, 3, 'الإشعار القانوني', 'الإشعار القانوني', '', 'الإشعار القانوني', 'legal-notices', '', 'index,follow', '', '<div class=\"container\"><div class=\"row\"><div class=\"col col-12\"><h2>الناشر</h2><p>[اسم الشركة]، [الشكل القانوني] برأس مال قدره [المبلغ]، مسجّلة في [المدينة] تحت الرقم [الرقم]، رقم ضريبة القيمة المضافة [الرقم].<br>المقر الرئيسي: [العنوان]<br>الهاتف: [الهاتف] – البريد الإلكتروني: [البريد الإلكتروني]<br>مدير النشر: [الاسم]</p><h2>الاستضافة</h2><p>[اسم شركة الاستضافة]، [العنوان]، [الهاتف].</p><h2>الملكية الفكرية</h2><p>النصوص والصور والشعارات المنشورة على هذا الموقع ملك لـ[اسم الشركة] أو لأصحابها. يُمنع نسخها أو إعادة نشرها دون إذن.</p><h2>البيانات الشخصية</h2><p>راجعوا صفحة سياسة الخصوصية.</p></div></div></div>', NULL, 'page', '', 0, 1, 5, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(4, 1, 'Fonctionnalités', 'Tout ce qu''il faut à un site web', 'Fonctionnalités', 'Fonctionnalités de PH Hotelier', 'fonctionnalites', 'Contenus, design, langues, moteurs de recherche, sécurité et extensions : ce que PH Hotelier apporte à un site professionnel.', 'index,follow', '', '<div class=\"container\"><div class=\"row\"><div class=\"col col-12\"><p class=\"lead\">PH Hotelier réunit ce qu''il faut à un site professionnel, sans modules à chercher ailleurs : écrire, traduire, organiser, publier et protéger votre site depuis une seule administration.</p></div></div><div class=\"row\"><div class=\"col col-4\"><h2>Contenus</h2><p>Des pages en arborescence, des articles avec leur propre page, des étiquettes et des dates de publication, une médiathèque dont les images sont redimensionnées pour chaque écran, des formulaires construits dans l''administration, et des commentaires avec notes, publiés une fois acceptés.</p></div><div class=\"col col-4\"><h2>Design</h2><p>Un thème adaptatif à vos couleurs et avec votre logo, des widgets placés sur toutes les pages ou sur celles de votre choix, et un thème enfant pour aller plus loin, qu''aucune mise à jour n''écrase.</p></div><div class=\"col col-4\"><h2>Langues</h2><p>Autant de langues que nécessaire, de droite à gauche comprises : chaque page, article, widget, menu et e-mail existe dans chaque langue, et les visiteurs changent de langue avec le sélecteur.</p></div></div><div class=\"row\"><div class=\"col col-4\"><h2>Moteurs de recherche</h2><p>Des adresses propres, des balises de titre et de description, des balises canonical et hreflang, un plan du site, des redirections gardées quand une adresse change, et des pages légères aux images en WebP.</p></div><div class=\"col col-4\"><h2>Sécurité</h2><p>Des formulaires protégés, des en-têtes de sécurité stricts, des mots de passe chiffrés avec les algorithmes actuels, des tentatives de connexion limitées, et un écran Diagnostic qui contrôle votre serveur.</p></div><div class=\"col col-4\"><h2>Extensions</h2><p>Les extensions ajoutent des modules, des pages, des widgets et des tâches planifiées sans toucher au cœur, et se mettent à jour en un clic.</p></div></div><div class=\"row\"><div class=\"col col-12\"><p>Les articles ci-dessous en disent plus sur chacun de ces points.</p></div></div></div>', NULL, 'page', 'article', 0, 1, 2, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(4, 2, 'Features', 'Everything a website needs', 'Features', 'Features of PH Hotelier', 'features', 'Content, design, languages, search engines, security and extensions: what PH Hotelier brings to a professional website.', 'index,follow', '', '<div class=\"container\"><div class=\"row\"><div class=\"col col-12\"><p class=\"lead\">PH Hotelier gathers what a professional website needs, without plugins to hunt for: write, translate, organise, publish and keep your site safe from one administration.</p></div></div><div class=\"row\"><div class=\"col col-4\"><h2>Content</h2><p>Pages in a tree, articles with their own page, tags and publication dates, a media library whose images are resized for every screen, forms built in the administration, and comments with ratings, published once you accept them.</p></div><div class=\"col col-4\"><h2>Design</h2><p>A responsive theme in your colours and with your logo, widgets placed on every page or on the pages you choose, and a child theme for deeper changes, which updates never overwrite.</p></div><div class=\"col col-4\"><h2>Languages</h2><p>As many languages as you need, right-to-left ones included: each page, article, widget, menu and e-mail has its version in every language, and visitors switch with the language selector.</p></div></div><div class=\"row\"><div class=\"col col-4\"><h2>Search engines</h2><p>Clean addresses, title tags and descriptions, canonical and hreflang tags, a sitemap, redirections kept when an address changes, and light pages with images in WebP.</p></div><div class=\"col col-4\"><h2>Security</h2><p>Protected forms, strict security headers, passwords hashed with current algorithms, limited login attempts, and a Diagnostic screen that checks your server.</p></div><div class=\"col col-4\"><h2>Extensions</h2><p>Extensions add modules, pages, widgets and scheduled tasks without touching the core, and update in one click.</p></div></div><div class=\"row\"><div class=\"col col-12\"><p>The articles below tell more about each of them.</p></div></div></div>', NULL, 'page', 'article', 0, 1, 2, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(4, 3, 'المزايا', 'كل ما يحتاجه موقعكم الإلكتروني', 'المزايا', 'مزايا PH Hotelier', 'features', 'المحتوى والتصميم واللغات ومحركات البحث والأمان والإضافات: ما يقدّمه PH Hotelier لموقع احترافي.', 'index,follow', '', '<div class=\"container\"><div class=\"row\"><div class=\"col col-12\"><p class=\"lead\">يجمع PH Hotelier كل ما يحتاجه موقع احترافي، دون البحث عن إضافات هنا وهناك: اكتبوا وترجموا ونظّموا وانشروا، وحافظوا على أمان موقعكم، من لوحة إدارة واحدة.</p></div></div><div class=\"row\"><div class=\"col col-4\"><h2>المحتوى</h2><p>صفحات منظّمة في شجرة، ومقالات لكلٍّ منها صفحتها، ووسوم وتواريخ نشر، ومكتبة وسائط تُهيَّأ صورها لكل شاشة، ونماذج تُنشأ من لوحة الإدارة، وتعليقات مع تقييمات لا تُنشر إلا بعد موافقتكم.</p></div><div class=\"col col-4\"><h2>التصميم</h2><p>قالب متجاوب بألوانكم وشعاركم، وودجات تظهر في كل الصفحات أو في الصفحات التي تختارونها، وقالب فرعي للتعديلات الأعمق، لا تمسّه التحديثات أبدًا.</p></div><div class=\"col col-4\"><h2>اللغات</h2><p>كل اللغات التي تحتاجونها، بما فيها اللغات التي تُكتب من اليمين إلى اليسار: لكل صفحة ومقال وودجة وقائمة ورسالة بريد إلكتروني نسختها في كل لغة، وينتقل الزوار بينها من محدِّد اللغة.</p></div></div><div class=\"row\"><div class=\"col col-4\"><h2>محركات البحث</h2><p>عناوين واضحة، ووسوم العنوان والأوصاف، ووسوم canonical وhreflang، وخريطة للموقع، وتحويلات تُحفظ عند تغيّر العنوان، وصفحات خفيفة بصور WebP.</p></div><div class=\"col col-4\"><h2>الأمان</h2><p>نماذج محمية، وترويسات أمان صارمة، وكلمات مرور محفوظة بخوارزميات تجزئة حديثة، ومحاولات دخول محدودة، وشاشة تشخيص تفحص خادمكم.</p></div><div class=\"col col-4\"><h2>الإضافات</h2><p>تضيف الإضافات وحدات وصفحات وودجات ومهامّ مجدولة دون المساس بنواة النظام، وتُحدَّث بنقرة واحدة.</p></div></div><div class=\"row\"><div class=\"col col-12\"><p>تتناول المقالات أدناه كل جانب من هذه الجوانب بمزيد من التفصيل.</p></div></div></div>', NULL, 'page', 'article', 0, 1, 2, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(5, 1, 'Recherche', 'Recherche', '', 'Recherche', 'recherche', '', 'noindex,nofollow', '', '', NULL, 'search', '', 0, 1, 6, INSTALL_DATE, INSTALL_DATE, 0, NULL, 1, NULL, NULL),
(5, 2, 'Search', 'Search', '', 'Search', 'search', '', 'noindex,nofollow', '', '', NULL, 'search', '', 0, 1, 6, INSTALL_DATE, INSTALL_DATE, 0, NULL, 1, NULL, NULL),
(5, 3, 'بحث', 'بحث', '', 'بحث', 'search', '', 'noindex,nofollow', '', '', NULL, 'search', '', 0, 1, 6, INSTALL_DATE, INSTALL_DATE, 0, NULL, 1, NULL, NULL),
(6, 1, '404', 'Erreur 404 : Page introuvable !', '', '404 Page introuvable', '404', '', 'noindex,nofollow', '', '<p>L\'URL demandée n\'a pas été trouvée sur ce serveur.<br />\r\nLa page que vous voulez afficher n\'existe pas, ou est temporairement indisponible.</p>\r\n\r\n<p>Merci d\'essayer les actions suivantes :</p>\r\n\r\n<ul>\r\n	<li>Assurez-vous que l\'URL dans la barre d\'adresse de votre navigateur est correctement orthographiée et formatée.</li>\r\n	<li>Si vous avez atteint cette page en cliquant sur un lien ou si vous pensez que cela concerne une erreur du serveur, contactez l\'administrateur pour l\'alerter.</li>\r\n</ul>\r\n', NULL, '404', '', 0, 1, 7, INSTALL_DATE, INSTALL_DATE, 0, NULL, 1, NULL, NULL),
(6, 2, '404', '404 Error: Page not found!', '', '404 Not Found', '404', '', 'noindex,nofollow', '', '<p>The wanted URL was not found on this server.<br />\r\nThe page you wish to display does not exist, or is temporarily unavailable.</p>\r\n\r\n<p>Thank you for trying the following actions :</p>\r\n\r\n<ul>\r\n	<li>Be sure the URL in the address bar of your browser is correctly spelt and formated.</li>\r\n	<li>If you reached this page by clicking a link or if you think that it is about an error of the server, contact the administrator to alert him.</li>\r\n</ul>\r\n', NULL, '404', '', 0, 1, 7, INSTALL_DATE, INSTALL_DATE, 0, NULL, 1, NULL, NULL),
(6, 3, '404', 'خطأ 404: الصفحة غير موجودة!', '', '404 الصفحة غير موجودة', '404', '', 'noindex,nofollow', '', '<p>لم يُعثر على العنوان المطلوب على هذا الخادم.<br />\r\nالصفحة التي تريدون عرضها غير موجودة، أو غير متاحة مؤقتًا.</p>\r\n\r\n<p>نرجو منكم تجربة ما يلي:</p>\r\n\r\n<ul>\r\n\t<li>تأكدوا من كتابة العنوان في شريط المتصفح كتابةً صحيحة.</li>\r\n\t<li>إذا وصلتم إلى هذه الصفحة عبر رابط، أو كنتم تظنون أن الخطأ من الخادم، فتواصلوا مع مسؤول الموقع لإبلاغه.</li>\r\n</ul>\r\n', NULL, '404', '', 0, 1, 7, INSTALL_DATE, INSTALL_DATE, 0, NULL, 1, NULL, NULL),
(7, 1, 'Blog', 'Blog', '', 'Blog', 'blog', '', 'index,follow', '', '', NULL, 'blog', 'article-blog', 0, 1, 3, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(7, 2, 'Blog', 'Blog', '', 'Blog', 'blog', '', 'index,follow', '', '', NULL, 'blog', 'article-blog', 0, 1, 3, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(7, 3, 'المدونة', 'المدونة', '', 'المدونة', 'blog', '', 'index,follow', '', '', NULL, 'blog', 'article-blog', 0, 1, 3, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(8, 1, 'Politique de confidentialité', 'Politique de confidentialité', '', 'Politique de confidentialité', 'politique-de-confidentialite', '', 'index,follow', '', '<p class="lead">Cette politique explique quelles données personnelles [Nom de la société] recueille sur ce site, pourquoi, combien de temps elle les garde et comment exercer vos droits. [Complétez ou retirez les passages entre crochets avant la mise en ligne.]</p><h2>Responsable du traitement</h2><p>[Nom de la société], [forme juridique], [adresse], [e-mail de contact]. [Le cas échéant : délégué à la protection des données et son adresse e-mail.]</p><h2>Données recueillies et finalités</h2><ul><li><strong>Formulaire de contact</strong> : nom, adresse e-mail et message, pour vous répondre (intérêt légitime). Ils sont gardés [3 ans] après le dernier échange.</li><li><strong>Compte client</strong> : nom, adresse e-mail et mot de passe chiffré, pour gérer votre compte (exécution du contrat). Ils sont gardés jusqu''à la suppression du compte, que vous pouvez faire à tout moment depuis la page Mon compte.</li><li><strong>Mesure d''audience et contenus de tiers</strong> : seulement avec votre accord, que vous donnez ou retirez à tout moment par le bouton « Cookies » en bas de page.</li></ul><h2>Destinataires</h2><p>Les données sont destinées à [Nom de la société] et à ses sous-traitants techniques : l''hébergeur du site ([nom et adresse de l''hébergeur]) et [le cas échéant, le prestataire d''envoi des e-mails]. Elles ne sont ni vendues ni louées. [Précisez tout transfert hors de l''Union européenne et ses garanties.]</p><h2>Cookies</h2><p>Les cookies nécessaires au fonctionnement du site (session, sécurité, mémoire de vos choix) sont toujours actifs. Les autres ne sont déposés qu''avec votre accord, que vous pouvez modifier à tout moment par le bouton « Cookies ».</p><h2>Vos droits</h2><p>Vous pouvez accéder à vos données, les faire rectifier ou effacer, en limiter le traitement, vous y opposer, en recevoir une copie dans un format courant et retirer votre accord à tout moment. Écrivez à [e-mail de contact]. Vous pouvez aussi saisir l''autorité de protection des données de votre pays (en France, la CNIL : www.cnil.fr).</p>', NULL, 'privacy', '', 0, 1, 7, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(8, 2, 'Privacy policy', 'Privacy policy', '', 'Privacy policy', 'privacy-policy', '', 'index,follow', '', '<p class="lead">This policy explains which personal data [Company name] collects on this website, why, how long it keeps them and how to exercise your rights. [Complete or remove the passages in brackets before going live.]</p><h2>Data controller</h2><p>[Company name], [legal form], [address], [contact e-mail]. [If any: data protection officer and their e-mail address.]</p><h2>Data collected and purposes</h2><ul><li><strong>Contact form</strong>: name, e-mail address and message, to answer you (legitimate interest). They are kept [3 years] after the last exchange.</li><li><strong>Customer account</strong>: name, e-mail address and encrypted password, to manage your account (performance of the contract). They are kept until the account is deleted, which you can do at any time from the My account page.</li><li><strong>Audience measurement and third-party content</strong>: only with your consent, which you give or withdraw at any time with the “Cookies” button at the bottom of the page.</li></ul><h2>Recipients</h2><p>The data are meant for [Company name] and its technical processors: the host of the website ([name and address of the host]) and [if any, the e-mail delivery provider]. They are neither sold nor rented. [State any transfer outside the European Union and its safeguards.]</p><h2>Cookies</h2><p>The cookies the website needs to work (session, security, memory of your choices) are always on. The others are only set with your consent, which you can change at any time with the “Cookies” button.</p><h2>Your rights</h2><p>You may access your data, have them corrected or erased, restrict their processing, object to it, receive a copy in a common format and withdraw your consent at any time. Write to [contact e-mail]. You may also lodge a complaint with the data protection authority of your country.</p>', NULL, 'privacy', '', 0, 1, 7, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL),
(8, 3, 'سياسة الخصوصية', 'سياسة الخصوصية', '', 'سياسة الخصوصية', 'privacy-policy', '', 'index,follow', '', '<p class=\"lead\">توضّح هذه السياسة البيانات الشخصية التي تجمعها [اسم الشركة] على هذا الموقع، وسبب جمعها، ومدة الاحتفاظ بها، وطريقة ممارسة حقوقكم. [أكملوا المقاطع الواردة بين قوسين أو احذفوها قبل نشر الموقع.]</p><h2>المسؤول عن معالجة البيانات</h2><p>[اسم الشركة]، [الشكل القانوني]، [العنوان]، [البريد الإلكتروني للتواصل]. [إن وُجد: مسؤول حماية البيانات وعنوان بريده الإلكتروني.]</p><h2>البيانات التي نجمعها والغرض منها</h2><ul><li><strong>نموذج الاتصال</strong>: الاسم وعنوان البريد الإلكتروني والرسالة، للرد عليكم (المصلحة المشروعة). تُحفظ [3 سنوات] بعد آخر تواصل.</li><li><strong>حساب العميل</strong>: الاسم وعنوان البريد الإلكتروني وكلمة المرور المشفّرة، لإدارة حسابكم (تنفيذ العقد). تُحفظ إلى أن يُحذف الحساب، وهو ما يمكنكم فعله في أي وقت من صفحة «حسابي».</li><li><strong>قياس عدد الزوار والمحتوى الخارجي</strong>: بموافقتكم فقط، وهي موافقة تمنحونها أو تسحبونها في أي وقت عبر زر «ملفات تعريف الارتباط» أسفل الصفحة.</li></ul><h2>الجهات التي تتلقى البيانات</h2><p>البيانات مخصّصة لـ[اسم الشركة] ولمزوّديها التقنيين: شركة استضافة الموقع ([اسمها وعنوانها]) و[إن وُجد، مزوّد خدمة إرسال البريد الإلكتروني]. لا تُباع ولا تُؤجَّر. [اذكروا أي نقل للبيانات إلى خارج الاتحاد الأوروبي والضمانات المرافقة له.]</p><h2>ملفات تعريف الارتباط</h2><p>ملفات تعريف الارتباط التي يحتاجها الموقع ليعمل (الجلسة، والأمان، وحفظ اختياراتكم) مفعّلة دائمًا. أما غيرها فلا تُستخدم إلا بموافقتكم، ويمكنكم تغيير اختياركم في أي وقت عبر زر «ملفات تعريف الارتباط».</p><h2>حقوقكم</h2><p>يحق لكم الاطلاع على بياناتكم وتصحيحها أو حذفها، وتقييد معالجتها والاعتراض عليها، والحصول على نسخة منها بصيغة شائعة، وسحب موافقتكم في أي وقت. راسلونا على [البريد الإلكتروني للتواصل]. ويمكنكم أيضًا تقديم شكوى إلى هيئة حماية البيانات في بلدكم.</p>', NULL, 'privacy', '', 0, 1, 7, INSTALL_DATE, INSTALL_DATE, 0, NULL, 0, NULL, NULL);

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
(1, 1, 'Accueil', '', NULL, 'page', 1, '', 1, 0, 1, 1),
(1, 2, 'Home', '', NULL, 'page', 1, '', 1, 0, 1, 1),
(1, 3, 'الرئيسية', '', NULL, 'page', 1, '', 1, 0, 1, 1),
(2, 1, 'Contact', '', NULL, 'page', 2, '', 1, 1, 1, 4),
(2, 2, 'Contact', '', NULL, 'page', 2, '', 1, 1, 1, 4),
(2, 3, 'اتصل بنا', '', NULL, 'page', 2, '', 1, 1, 1, 4),
(3, 1, 'Mentions légales', '', NULL, 'page', 3, '', 0, 1, 1, 5),
(3, 2, 'Legal notices', '', NULL, 'page', 3, '', 0, 1, 1, 5),
(3, 3, 'الإشعار القانوني', '', NULL, 'page', 3, '', 0, 1, 1, 5),
(4, 1, 'Fonctionnalités', '', NULL, 'page', 4, '', 1, 0, 1, 2),
(4, 2, 'Features', '', NULL, 'page', 4, '', 1, 0, 1, 2),
(4, 3, 'المزايا', '', NULL, 'page', 4, '', 1, 0, 1, 2),
(5, 1, 'Politique de confidentialité', '', NULL, 'page', 8, '', 0, 1, 1, 6),
(5, 2, 'Privacy policy', '', NULL, 'page', 8, '', 0, 1, 1, 6),
(5, 3, 'سياسة الخصوصية', '', NULL, 'page', 8, '', 0, 1, 1, 6);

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
(1, 1, 'CREATION', 'Création'),
(1, 2, 'CREATION', 'Creation'),
(1, 3, 'CREATION', 'الإنشاء'),
(2, 1, 'MESSAGE', 'Message'),
(2, 2, 'MESSAGE', 'Message'),
(2, 3, 'MESSAGE', 'الرسالة'),
(3, 1, 'EMAIL', 'E-mail'),
(3, 2, 'EMAIL', 'E-mail'),
(3, 3, 'EMAIL', 'البريد الإلكتروني'),
(4, 1, 'PHONE', 'Tél.'),
(4, 2, 'PHONE', 'Phone'),
(4, 3, 'PHONE', 'الهاتف'),
(5, 1, 'FAX', 'Fax'),
(5, 2, 'FAX', 'Fax'),
(5, 3, 'FAX', 'الفاكس'),
(6, 1, 'COMPANY', 'Société'),
(6, 2, 'COMPANY', 'Company'),
(6, 3, 'COMPANY', 'الشركة'),
(7, 1, 'COPY_CODE', 'Recopiez le code'),
(7, 2, 'COPY_CODE', 'Copy the code'),
(7, 3, 'COPY_CODE', 'انسخوا الرمز'),
(8, 1, 'SUBJECT', 'Sujet'),
(8, 2, 'SUBJECT', 'Subject'),
(8, 3, 'SUBJECT', 'الموضوع'),
(9, 1, 'REQUIRED_FIELD', 'Champ requis'),
(9, 2, 'REQUIRED_FIELD', 'Required field'),
(9, 3, 'REQUIRED_FIELD', 'حقل مطلوب'),
(10, 1, 'INVALID_CAPTCHA_CODE', 'Le code de sécurité saisi est incorrect'),
(10, 2, 'INVALID_CAPTCHA_CODE', 'Invalid security code'),
(10, 3, 'INVALID_CAPTCHA_CODE', 'رمز الأمان غير صحيح'),
(11, 1, 'INVALID_EMAIL', 'Adresse e-mail invalide'),
(11, 2, 'INVALID_EMAIL', 'Invalid email address'),
(11, 3, 'INVALID_EMAIL', 'عنوان البريد الإلكتروني غير صالح'),
(12, 1, 'FIRSTNAME', 'Prénom'),
(12, 2, 'FIRSTNAME', 'Firstname'),
(12, 3, 'FIRSTNAME', 'الاسم الأول'),
(13, 1, 'LASTNAME', 'Nom'),
(13, 2, 'LASTNAME', 'Lastname'),
(13, 3, 'LASTNAME', 'اسم العائلة'),
(14, 1, 'ADDRESS', 'Adresse'),
(14, 2, 'ADDRESS', 'Address'),
(14, 3, 'ADDRESS', 'العنوان'),
(15, 1, 'POSTCODE', 'Code postal'),
(15, 2, 'POSTCODE', 'Post code'),
(15, 3, 'POSTCODE', 'الرمز البريدي'),
(16, 1, 'CITY', 'Ville'),
(16, 2, 'CITY', 'City'),
(16, 3, 'CITY', 'المدينة'),
(17, 1, 'MOBILE', 'Portable'),
(17, 2, 'MOBILE', 'Mobile'),
(17, 3, 'MOBILE', 'الجوال'),
(18, 1, 'ADD', 'Ajouter'),
(18, 2, 'ADD', 'Add'),
(18, 3, 'ADD', 'إضافة'),
(19, 1, 'EDIT', 'Modifier'),
(19, 2, 'EDIT', 'Edit'),
(19, 3, 'EDIT', 'تعديل'),
(20, 1, 'INVALID_INPUT', 'Saisie invalide'),
(20, 2, 'INVALID_INPUT', 'Invalid input'),
(20, 3, 'INVALID_INPUT', 'إدخال غير صالح'),
(21, 1, 'MAIL_DELIVERY_FAILURE', 'Echec lors de l''envoi du message.'),
(21, 2, 'MAIL_DELIVERY_FAILURE', 'A failure occurred during the delivery of this message.'),
(21, 3, 'MAIL_DELIVERY_FAILURE', 'تعذّر إرسال هذه الرسالة.'),
(22, 1, 'MAIL_DELIVERY_SUCCESS', 'Merci de votre intérêt, votre message a bien été envoyé.\nNous vous contacterons dans les plus brefs délais.'),
(22, 2, 'MAIL_DELIVERY_SUCCESS', 'Thank you for your interest, your message has been sent.\nWe will contact you as soon as possible.'),
(22, 3, 'MAIL_DELIVERY_SUCCESS', 'شكرًا لاهتمامكم، تم إرسال رسالتكم.\nسنتواصل معكم في أقرب وقت ممكن.'),
(23, 1, 'SEND', 'Envoyer'),
(23, 2, 'SEND', 'Send'),
(23, 3, 'SEND', 'إرسال'),
(24, 1, 'FORM_ERRORS', 'Le formulaire comporte des erreurs.'),
(24, 2, 'FORM_ERRORS', 'The following form contains some errors.'),
(24, 3, 'FORM_ERRORS', 'يحتوي النموذج التالي على بعض الأخطاء.'),
(25, 1, 'FROM_DATE', 'Du'),
(25, 2, 'FROM_DATE', 'From'),
(25, 3, 'FROM_DATE', 'من'),
(26, 1, 'TO_DATE', 'au'),
(26, 2, 'TO_DATE', 'till'),
(26, 3, 'TO_DATE', 'حتى'),
(27, 1, 'FROM', 'De'),
(27, 2, 'FROM', 'From'),
(27, 3, 'FROM', 'من'),
(28, 1, 'TO', 'à'),
(28, 2, 'TO', 'to'),
(28, 3, 'TO', 'إلى'),
(29, 1, 'BOOK', 'Réserver'),
(29, 2, 'BOOK', 'Book'),
(29, 3, 'BOOK', 'احجز'),
(30, 1, 'READMORE', 'Lire la suite'),
(30, 2, 'READMORE', 'Read more'),
(30, 3, 'READMORE', 'اقرأ المزيد'),
(31, 1, 'BACK', 'Retour'),
(31, 2, 'BACK', 'Back'),
(31, 3, 'BACK', 'رجوع'),
(32, 1, 'DISCOVER', 'Découvrir'),
(32, 2, 'DISCOVER', 'Discover'),
(32, 3, 'DISCOVER', 'اكتشف'),
(33, 1, 'ALL', 'Tous'),
(33, 2, 'ALL', 'All'),
(33, 3, 'ALL', 'الكل'),
(34, 1, 'ALL_RIGHTS_RESERVED', 'Tous droits réservés'),
(34, 2, 'ALL_RIGHTS_RESERVED', 'All rights reserved'),
(34, 3, 'ALL_RIGHTS_RESERVED', 'جميع الحقوق محفوظة'),
(35, 1, 'FORGOTTEN_PASSWORD', 'Mot de passe oublié ?'),
(35, 2, 'FORGOTTEN_PASSWORD', 'Forgotten password?'),
(35, 3, 'FORGOTTEN_PASSWORD', 'هل نسيتم كلمة المرور؟'),
(36, 1, 'LOG_IN', 'Connexion'),
(36, 2, 'LOG_IN', 'Log in'),
(36, 3, 'LOG_IN', 'تسجيل الدخول'),
(37, 1, 'SIGN_UP', 'Inscription'),
(37, 2, 'SIGN_UP', 'Sign up'),
(37, 3, 'SIGN_UP', 'إنشاء حساب'),
(38, 1, 'LOG_OUT', 'Déconnexion'),
(38, 2, 'LOG_OUT', 'Log out'),
(38, 3, 'LOG_OUT', 'تسجيل الخروج'),
(39, 1, 'SEARCH', 'Rechercher'),
(39, 2, 'SEARCH', 'Search'),
(39, 3, 'SEARCH', 'بحث'),
(40, 1, 'RESET_PASS_SUCCESS', 'Votre nouveau mot de passe vous a été envoyé sur votre adresse e-mail.'),
(40, 2, 'RESET_PASS_SUCCESS', 'Your new password was sent to you on your e-mail.'),
(40, 3, 'RESET_PASS_SUCCESS', 'تم إرسال كلمة المرور الجديدة إلى بريدكم الإلكتروني.'),
(41, 1, 'PASS_TOO_SHORT', 'Le mot de passe doit contenir 12 caractères au minimum'),
(41, 2, 'PASS_TOO_SHORT', 'The password must contain 12 characters at least'),
(41, 3, 'PASS_TOO_SHORT', 'يجب أن تتكوّن كلمة المرور من 12 حرفًا على الأقل'),
(42, 1, 'PASS_DONT_MATCH', 'Les mots de passe doivent correspondre'),
(42, 2, 'PASS_DONT_MATCH', 'The passwords don''t match'),
(42, 3, 'PASS_DONT_MATCH', 'كلمتا المرور غير متطابقتين'),
(43, 1, 'ACCOUNT_EXISTS', 'Un compte existe déjà avec cette adresse e-mail'),
(43, 2, 'ACCOUNT_EXISTS', 'An account already exists with this e-mail'),
(43, 3, 'ACCOUNT_EXISTS', 'يوجد حساب مسجّل بهذا البريد الإلكتروني'),
(44, 1, 'ACCOUNT_CREATED', 'Votre compte a bien été créé.'),
(44, 2, 'ACCOUNT_CREATED', 'Your account was well created.'),
(44, 3, 'ACCOUNT_CREATED', 'تم إنشاء حسابكم بنجاح.'),
(45, 1, 'INCORRECT_LOGIN', 'Les informations de connexion sont incorrectes.'),
(45, 2, 'INCORRECT_LOGIN', 'Incorrect login information.'),
(45, 3, 'INCORRECT_LOGIN', 'بيانات تسجيل الدخول غير صحيحة.'),
(46, 1, 'I_SIGN_UP', 'Je m''inscris'),
(46, 2, 'I_SIGN_UP', 'I sign up'),
(46, 3, 'I_SIGN_UP', 'إنشاء حسابي'),
(47, 1, 'ALREADY_HAVE_ACCOUNT', 'J''ai déjà un compte'),
(47, 2, 'ALREADY_HAVE_ACCOUNT', 'I already have an account'),
(47, 3, 'ALREADY_HAVE_ACCOUNT', 'لديّ حساب بالفعل'),
(48, 1, 'MY_ACCOUNT', 'Mon compte'),
(48, 2, 'MY_ACCOUNT', 'My account'),
(48, 3, 'MY_ACCOUNT', 'حسابي'),
(49, 1, 'COMMENTS', 'Commentaires'),
(49, 2, 'COMMENTS', 'Comments'),
(49, 3, 'COMMENTS', 'التعليقات'),
(50, 1, 'LET_US_KNOW', 'Donnez-nous votre avis'),
(50, 2, 'LET_US_KNOW', 'Let us know what you think'),
(50, 3, 'LET_US_KNOW', 'أخبرونا برأيكم'),
(51, 1, 'COMMENT_SUCCESS', 'Merci de votre intérêt, votre commentaire va être soumis à validation.'),
(51, 2, 'COMMENT_SUCCESS', 'Thank you for your interest, your comment will be checked.'),
(51, 3, 'COMMENT_SUCCESS', 'شكرًا لاهتمامكم، سيُراجَع تعليقكم قبل نشره.'),
(52, 1, 'NO_SEARCH_RESULT', 'Aucun résultat. Vérifiez l''orthographe des termes de recherche (> 3 caractères) ou essayez d''autres mots.'),
(52, 2, 'NO_SEARCH_RESULT', 'No result. Check the spelling terms of search (> 3 characters) or try other words.'),
(52, 3, 'NO_SEARCH_RESULT', 'لا توجد نتائج. تحققوا من كتابة كلمات البحث (أكثر من 3 أحرف) أو جرّبوا كلمات أخرى.'),
(53, 1, 'SEARCH_EXCEEDED', 'Nombre de recherches dépassé.'),
(53, 2, 'SEARCH_EXCEEDED', 'Number of researches exceeded.'),
(53, 3, 'SEARCH_EXCEEDED', 'تم تجاوز عدد عمليات البحث المسموح بها.'),
(54, 1, 'SECONDS', 'secondes'),
(54, 2, 'SECONDS', 'seconds'),
(54, 3, 'SECONDS', 'ثوانٍ'),
(55, 1, 'FOR_A_TOTAL_OF', 'sur un total de'),
(55, 2, 'FOR_A_TOTAL_OF', 'for a total of'),
(55, 3, 'FOR_A_TOTAL_OF', 'بإجمالي'),
(56, 1, 'COMMENT', 'Commentaire'),
(56, 2, 'COMMENT', 'Comment'),
(56, 3, 'COMMENT', 'تعليق'),
(57, 1, 'VIEW', 'Visionner'),
(57, 2, 'VIEW', 'View'),
(57, 3, 'VIEW', 'عرض'),
(58, 1, 'RECENT_ARTICLES', 'Articles récents'),
(58, 2, 'RECENT_ARTICLES', 'Recent articles'),
(58, 3, 'RECENT_ARTICLES', 'أحدث المقالات'),
(59, 1, 'RSS_FEED', 'Flux RSS'),
(59, 2, 'RSS_FEED', 'RSS feed'),
(59, 3, 'RSS_FEED', 'خلاصة RSS'),
(60, 1, 'RATINGS', 'Note(s)'),
(60, 2, 'RATINGS', 'Rating(s)'),
(60, 3, 'RATINGS', 'التقييمات'),
(61, 1, 'COOKIES_NOTICE', 'Les cookies nous aident à fournir une meilleure expérience utilisateur. En utilisant notre site, vous acceptez l''utilisation de cookies.'),
(61, 2, 'COOKIES_NOTICE', 'Cookies help us provide better user experience. By using our website, you agree to the use of cookies.'),
(61, 3, 'COOKIES_NOTICE', 'تساعدنا ملفات تعريف الارتباط على تقديم تجربة أفضل. باستخدامكم لموقعنا، فإنكم توافقون على استخدام ملفات تعريف الارتباط.'),
(62, 1, 'RESULTS', 'Résultats'),
(62, 2, 'RESULTS', 'Results'),
(62, 3, 'RESULTS', 'النتائج'),
(63, 1, 'TAGS', 'Tags'),
(63, 2, 'TAGS', 'Tags'),
(63, 3, 'TAGS', 'الوسوم'),
(64, 1, 'ARCHIVES', 'Archives'),
(64, 2, 'ARCHIVES', 'Archives'),
(64, 3, 'ARCHIVES', 'الأرشيف'),
(65, 1, 'LOAD_MORE', 'Voir plus'),
(65, 2, 'LOAD_MORE', 'Load more'),
(65, 3, 'LOAD_MORE', 'عرض المزيد'),
(66, 1, 'PRIVACY_POLICY_AGREEMENT', '<small>J''accepte que les informations saisies dans ce formulaire soient utilisées pour traiter ma demande. Pour en savoir plus sur la gestion de vos données et pour exercer vos droits, reportez-vous à notre [privacy_policy].</small>'),
(66, 2, 'PRIVACY_POLICY_AGREEMENT', '<small>I agree that the information I enter in this form may be used to process my request. To find out how we handle your data and how to exercise your rights, please see our [privacy_policy].</small>'),
(66, 3, 'PRIVACY_POLICY_AGREEMENT', '<small>أوافق على استخدام المعلومات التي أُدخلها في هذا النموذج لمعالجة طلبي. لمعرفة المزيد عن كيفية تعاملنا مع بياناتكم وكيفية ممارسة حقوقكم، يُرجى الاطلاع على [privacy_policy].</small>'),
(67, 1, 'DISCOVER_ALSO', 'Découvrez aussi'),
(67, 2, 'DISCOVER_ALSO', 'Discover also'),
(67, 3, 'DISCOVER_ALSO', 'اكتشفوا أيضًا'),
(68, 1, 'GET_IN_TOUCH', 'Restons en contact'),
(68, 2, 'GET_IN_TOUCH', 'Get in touch'),
(68, 3, 'GET_IN_TOUCH', 'تواصلوا معنا'),
(69, 1, 'FOLLOW_US', 'Suivez-nous'),
(69, 2, 'FOLLOW_US', 'Follow us'),
(69, 3, 'FOLLOW_US', 'تابعونا'),
(70, 1, 'WHATS_NEW', 'Quoi de neuf ?'),
(70, 2, 'WHATS_NEW', 'What''s new?'),
(70, 3, 'WHATS_NEW', 'ما الجديد؟'),
(71, 1, 'SHARE', 'Partager'),
(71, 2, 'SHARE', 'Share'),
(71, 3, 'SHARE', 'مشاركة'),
(72, 1, 'PREV', 'Précédent'),
(72, 2, 'PREV', 'Previous'),
(72, 3, 'PREV', 'السابق'),
(73, 1, 'NEXT', 'Suivant'),
(73, 2, 'NEXT', 'Next'),
(73, 3, 'NEXT', 'التالي'),
(74, 1, 'CONTACT_US', 'Contactez-nous'),
(74, 2, 'CONTACT_US', 'Contact us'),
(74, 3, 'CONTACT_US', 'اتصلوا بنا'),
(75, 1, 'PASSWORD', 'Mot de passe'),
(75, 2, 'PASSWORD', 'Password'),
(75, 3, 'PASSWORD', 'كلمة المرور'),
(76, 1, 'SIGNUP_SUCCESS_MSG', 'Merci pour votre inscription. Vous allez recevoir par email le lien de confirmation de votre adresse email. Cliquez sur le lien pour valider votre inscription'),
(76, 2, 'SIGNUP_SUCCESS_MSG', 'Thank you for registering. You will receive a confirmation link by email. Please click the link to confirm your registration.'),
(76, 3, 'SIGNUP_SUCCESS_MSG', 'شكرًا لتسجيلكم. ستصلكم رسالة بالبريد الإلكتروني تحتوي على رابط التأكيد. يُرجى النقر على الرابط لتأكيد تسجيلكم.'),
(77, 1, 'INVALID_CREDENTIALS', 'Identifiants invalides'),
(77, 2, 'INVALID_CREDENTIALS', 'Invalid credentials'),
(77, 3, 'INVALID_CREDENTIALS', 'بيانات الدخول غير صحيحة'),
(78, 1, 'EMAIL_CONFIRM_SUCCESS', 'Votre compte a été activé avec succès. Vous pouvez maintenant vous connecter à votre espace'),
(78, 2, 'EMAIL_CONFIRM_SUCCESS', 'Your account has been successfully activated. You can now sign in to your account.'),
(78, 3, 'EMAIL_CONFIRM_SUCCESS', 'تم تفعيل حسابكم بنجاح. يمكنكم الآن تسجيل الدخول إلى حسابكم.'),
(79, 1, 'RESET_LINK_SENT', 'Un lien de réinitialisation a été envoyé à l''adresse indiquée.'),
(79, 2, 'RESET_LINK_SENT', 'A reset link has been sent to the address provided.'),
(79, 3, 'RESET_LINK_SENT', 'تم إرسال رابط إعادة التعيين إلى العنوان المُدخل.'),
(80, 1, 'INVALID_RESET_LINK', 'Le lien de réinitialisation est invalide ou expiré.'),
(80, 2, 'INVALID_RESET_LINK', 'The reset link is invalid or expired.'),
(80, 3, 'INVALID_RESET_LINK', 'رابط إعادة التعيين غير صالح أو منتهي الصلاحية.'),
(81, 1, 'PASSWORD_RESET_SUCCESS', 'Votre mot de passe a bien été réinitialisé.'),
(81, 2, 'PASSWORD_RESET_SUCCESS', 'Your password has been successfully reset.'),
(81, 3, 'PASSWORD_RESET_SUCCESS', 'تمت إعادة تعيين كلمة المرور بنجاح.'),
(82, 1, 'FORGOT_PASSWORD', 'Mot de passe oublié'),
(82, 2, 'FORGOT_PASSWORD', 'Forgot password'),
(82, 3, 'FORGOT_PASSWORD', 'نسيت كلمة المرور'),
(83, 1, 'SEND_RESET_LINK', 'Envoyer le lien de réinitialisation'),
(83, 2, 'SEND_RESET_LINK', 'Send reset link'),
(83, 3, 'SEND_RESET_LINK', 'إرسال رابط إعادة التعيين'),
(84, 1, 'NEW_PASSWORD', 'Nouveau mot de passe'),
(84, 2, 'NEW_PASSWORD', 'New password'),
(84, 3, 'NEW_PASSWORD', 'كلمة المرور الجديدة'),
(85, 1, 'CONFIRM_PASSWORD', 'Confirmer le mot de passe'),
(85, 2, 'CONFIRM_PASSWORD', 'Confirm password'),
(85, 3, 'CONFIRM_PASSWORD', 'تأكيد كلمة المرور'),
(86, 1, 'RESET_PASSWORD', 'Réinitialiser le mot de passe'),
(86, 2, 'RESET_PASSWORD', 'Reset password'),
(86, 3, 'RESET_PASSWORD', 'إعادة تعيين كلمة المرور'),
(87, 1, 'BACK_TO_LOGIN', 'Retour à la connexion'),
(87, 2, 'BACK_TO_LOGIN', 'Back to login'),
(87, 3, 'BACK_TO_LOGIN', 'العودة إلى تسجيل الدخول'),
(88, 1, 'COOKIES_BANNER_LABEL', 'Bandeau cookies'),
(88, 2, 'COOKIES_BANNER_LABEL', 'Cookie banner'),
(88, 3, 'COOKIES_BANNER_LABEL', 'شريط ملفات تعريف الارتباط'),
(89, 1, 'COOKIES_BANNER_TEXT', 'Nous utilisons des cookies pour mesurer l''audience et personnaliser le contenu. Vous pouvez accepter, refuser ou personnaliser vos choix.'),
(89, 2, 'COOKIES_BANNER_TEXT', 'We use cookies to measure our audience and personalise content. You can accept, refuse or customise your choices.'),
(89, 3, 'COOKIES_BANNER_TEXT', 'نستخدم ملفات تعريف الارتباط لقياس عدد الزوار وتخصيص المحتوى. يمكنكم القبول أو الرفض أو تخصيص اختياراتكم.'),
(90, 1, 'COOKIES_MORE_INFO', 'En savoir plus'),
(90, 2, 'COOKIES_MORE_INFO', 'Learn more'),
(90, 3, 'COOKIES_MORE_INFO', 'اعرف المزيد'),
(92, 1, 'COOKIES_ACCEPT_ALL', 'Tout accepter'),
(92, 2, 'COOKIES_ACCEPT_ALL', 'Accept all'),
(92, 3, 'COOKIES_ACCEPT_ALL', 'قبول الكل'),
(93, 1, 'COOKIES_CUSTOMIZE', 'Personnaliser'),
(93, 2, 'COOKIES_CUSTOMIZE', 'Customise'),
(93, 3, 'COOKIES_CUSTOMIZE', 'تخصيص'),
(94, 1, 'COOKIES_PREFERENCES', 'Préférences cookies'),
(94, 2, 'COOKIES_PREFERENCES', 'Cookie preferences'),
(94, 3, 'COOKIES_PREFERENCES', 'تفضيلات ملفات تعريف الارتباط'),
(95, 1, 'COOKIES_NECESSARY', 'Nécessaires'),
(95, 2, 'COOKIES_NECESSARY', 'Necessary'),
(95, 3, 'COOKIES_NECESSARY', 'ضرورية'),
(96, 1, 'COOKIES_NECESSARY_HELP', 'Indispensables au fonctionnement du site (toujours actifs).'),
(96, 2, 'COOKIES_NECESSARY_HELP', 'Required for the site to work (always on).'),
(96, 3, 'COOKIES_NECESSARY_HELP', 'لازمة لعمل الموقع (مفعّلة دائمًا).'),
(97, 1, 'COOKIES_STATISTICS', 'Statistiques'),
(97, 2, 'COOKIES_STATISTICS', 'Statistics'),
(97, 3, 'COOKIES_STATISTICS', 'الإحصائيات'),
(98, 1, 'COOKIES_STATISTICS_HELP', 'Mesure d''audience (ex. Google Analytics).'),
(98, 2, 'COOKIES_STATISTICS_HELP', 'Audience measurement (e.g. Google Analytics).'),
(98, 3, 'COOKIES_STATISTICS_HELP', 'قياس عدد الزوار (مثل Google Analytics).'),
(99, 1, 'COOKIES_MARKETING', 'Marketing'),
(99, 2, 'COOKIES_MARKETING', 'Marketing'),
(99, 3, 'COOKIES_MARKETING', 'التسويق'),
(100, 1, 'COOKIES_MARKETING_HELP', 'Personnalisation, retargeting (ex. Meta Pixel).'),
(100, 2, 'COOKIES_MARKETING_HELP', 'Personalisation, retargeting (e.g. Meta Pixel).'),
(100, 3, 'COOKIES_MARKETING_HELP', 'التخصيص وإعادة الاستهداف (مثل Meta Pixel).'),
(101, 1, 'COOKIES_SAVE', 'Enregistrer'),
(101, 2, 'COOKIES_SAVE', 'Save'),
(101, 3, 'COOKIES_SAVE', 'حفظ'),
(102, 1, 'COOKIES_CANCEL', 'Annuler'),
(102, 2, 'COOKIES_CANCEL', 'Cancel'),
(102, 3, 'COOKIES_CANCEL', 'إلغاء'),
(103, 1, 'COOKIES_OPEN', 'Cookies'),
(103, 2, 'COOKIES_OPEN', 'Cookies'),
(103, 3, 'COOKIES_OPEN', 'ملفات تعريف الارتباط'),
(104, 1, 'INVALID_RECAPTCHA', 'La vérification anti-robot a échoué. Merci de réessayer.'),
(104, 2, 'INVALID_RECAPTCHA', 'The anti-robot check failed. Please try again.'),
(104, 3, 'INVALID_RECAPTCHA', 'فشل التحقق من أنكم لستم روبوتًا. يُرجى المحاولة مجددًا.'),
(105, 1, 'INVALID_CONFIRMATION_LINK', 'Ce lien de confirmation n''est plus valable. Inscrivez-vous de nouveau pour en recevoir un autre.'),
(105, 2, 'INVALID_CONFIRMATION_LINK', 'This confirmation link is no longer valid. Sign up again to receive a new one.'),
(105, 3, 'INVALID_CONFIRMATION_LINK', 'لم يعد رابط التأكيد هذا صالحًا. سجّلوا مجددًا لتلقي رابط جديد.'),
(106, 1, 'COOKIES_REJECT_ALL', 'Tout refuser'),
(106, 2, 'COOKIES_REJECT_ALL', 'Reject all'),
(106, 3, 'COOKIES_REJECT_ALL', 'رفض الكل'),
(107, 1, 'DELETE_ACCOUNT', 'Supprimer mon compte'),
(107, 2, 'DELETE_ACCOUNT', 'Delete my account'),
(107, 3, 'DELETE_ACCOUNT', 'حذف حسابي'),
(108, 1, 'DELETE_ACCOUNT_NOTICE', 'Votre compte et vos coordonnées sont effacés. Ce que la loi impose de garder, comme vos réservations et vos factures, est conservé sans lien avec un compte.'),
(108, 2, 'DELETE_ACCOUNT_NOTICE', 'Your account and your details are erased. What the law requires to keep, such as your bookings and invoices, is kept without link to an account.'),
(108, 3, 'DELETE_ACCOUNT_NOTICE', 'يُحذف حسابكم وبياناتكم. أما ما يفرض القانون الاحتفاظ به، مثل حجوزاتكم وفواتيركم، فيُحفظ دون ربطه بأي حساب.'),
(109, 1, 'DELETE_ACCOUNT_PASSWORD', 'Votre mot de passe'),
(109, 2, 'DELETE_ACCOUNT_PASSWORD', 'Your password'),
(109, 3, 'DELETE_ACCOUNT_PASSWORD', 'كلمة المرور'),
(110, 1, 'DELETE_ACCOUNT_CONFIRM', 'Je veux supprimer définitivement mon compte.'),
(110, 2, 'DELETE_ACCOUNT_CONFIRM', 'I want to delete my account for good.'),
(110, 3, 'DELETE_ACCOUNT_CONFIRM', 'أريد حذف حسابي نهائيًا.'),
(111, 1, 'DELETE_ACCOUNT_BUTTON', 'Supprimer mon compte'),
(111, 2, 'DELETE_ACCOUNT_BUTTON', 'Delete my account'),
(111, 3, 'DELETE_ACCOUNT_BUTTON', 'حذف حسابي'),
(112, 1, 'DELETE_ACCOUNT_ERROR', 'Cochez la confirmation et tapez votre mot de passe.'),
(112, 2, 'DELETE_ACCOUNT_ERROR', 'Tick the confirmation and type your password.'),
(112, 3, 'DELETE_ACCOUNT_ERROR', 'ضعوا علامة على خانة التأكيد وأدخلوا كلمة المرور.'),
(113, 1, 'ACCOUNT_DELETED', 'Votre compte a été supprimé.'),
(113, 2, 'ACCOUNT_DELETED', 'Your account has been deleted.'),
(113, 3, 'ACCOUNT_DELETED', 'تم حذف حسابكم.'),
(114, 1, 'DEMO_DISABLED', 'Cette action n''est pas disponible sur la démo.'),
(114, 2, 'DEMO_DISABLED', 'This action is not available in the demo.'),
(114, 3, 'DEMO_DISABLED', 'هذا الإجراء غير متاح في النسخة التجريبية.'),
(115, 1, 'YOUR_RATING', 'Votre note'),
(115, 2, 'YOUR_RATING', 'Your rating'),
(115, 3, 'YOUR_RATING', 'تقييمكم'),
(116, 1, 'OR', 'ou'),
(116, 2, 'OR', 'or'),
(116, 3, 'OR', 'أو'),
(117, 1, 'PASSWORD_MIN_LENGTH', '12 caractères au minimum.'),
(117, 2, 'PASSWORD_MIN_LENGTH', 'At least 12 characters.'),
(117, 3, 'PASSWORD_MIN_LENGTH', '12 حرفًا على الأقل.'),
(118, 1, 'TOO_MANY_SIGNUPS', 'Trop d''inscriptions depuis votre connexion. Réessayez dans une heure.'),
(118, 2, 'TOO_MANY_SIGNUPS', 'Too many sign-ups from your connection. Please try again in an hour.'),
(118, 3, 'TOO_MANY_SIGNUPS', 'محاولات تسجيل كثيرة جدًا من اتصالكم. يُرجى المحاولة مجددًا بعد ساعة.'),
(119, 1, 'PRIVACY_AUDIENCE_TITLE', 'Mesure d''audience'),
(119, 2, 'PRIVACY_AUDIENCE_TITLE', 'Audience measurement'),
(119, 3, 'PRIVACY_AUDIENCE_TITLE', 'قياس عدد الزوار'),
(120, 1, 'PRIVACY_AUDIENCE_CONSENT', 'Nous mesurons la fréquentation de ce site avec %s, seulement si vous acceptez les cookies statistiques. Vous pouvez changer d''avis à tout moment avec le bouton « Cookies » en bas de page.'),
(120, 2, 'PRIVACY_AUDIENCE_CONSENT', 'We measure the traffic of this website with %s, only if you accept the statistics cookies. You can change your mind at any time with the “Cookies” button at the bottom of the page.'),
(120, 3, 'PRIVACY_AUDIENCE_CONSENT', 'نقيس عدد زوار هذا الموقع باستخدام %s، فقط إذا قبلتم ملفات تعريف الارتباط الإحصائية. يمكنكم تغيير رأيكم في أي وقت عبر زر «ملفات تعريف الارتباط» أسفل الصفحة.'),
(121, 1, 'PRIVACY_AUDIENCE_PLAIN', 'Nous mesurons la fréquentation de ce site avec %s.'),
(121, 2, 'PRIVACY_AUDIENCE_PLAIN', 'We measure the traffic of this website with %s.'),
(121, 3, 'PRIVACY_AUDIENCE_PLAIN', 'نقيس عدد زوار هذا الموقع باستخدام %s.'),
(122, 1, 'PRIVACY_AUDIENCE_TOOLS_BOTH', 'Google Analytics et Matomo'),
(122, 2, 'PRIVACY_AUDIENCE_TOOLS_BOTH', 'Google Analytics and Matomo'),
(122, 3, 'PRIVACY_AUDIENCE_TOOLS_BOTH', 'Google Analytics وMatomo'),
(123, 1, 'PRIVACY_AUDIENCE_EXEMPT', 'Nous mesurons la fréquentation de ce site avec Matomo, réglé pour ne produire que des statistiques anonymes : votre adresse IP est tronquée, les données ne servent qu''à ce site et ne sont ni croisées avec d''autres ni transmises, les cookies de mesure, s''il y en a, durent 13 mois au plus et les statistiques sont gardées 25 mois au plus. Cette mesure ne demande pas votre accord, mais vous pouvez vous y opposer ci-dessous.'),
(123, 2, 'PRIVACY_AUDIENCE_EXEMPT', 'We measure the traffic of this website with Matomo, set up to produce anonymous statistics only: your IP address is shortened, the data are used for this website alone and are never combined with other data or passed on, any measurement cookie lasts 13 months at most and the statistics are kept for 25 months at most. This measurement does not need your consent, but you can object to it below.'),
(123, 3, 'PRIVACY_AUDIENCE_EXEMPT', 'نقيس عدد زوار هذا الموقع باستخدام Matomo، المضبوط لإنتاج إحصائيات مجهولة الهوية فقط: يُختصر عنوان IP الخاص بكم، وتُستخدم البيانات لهذا الموقع وحده دون دمجها مع بيانات أخرى أو نقلها، ولا تتجاوز مدة ملفات تعريف الارتباط الخاصة بالقياس، إن وُجدت، 13 شهرًا، وتُحفظ الإحصائيات 25 شهرًا على الأكثر. لا يتطلب هذا القياس موافقتكم، ولكن يمكنكم الاعتراض عليه أدناه.'),
(124, 1, 'PRIVACY_AUDIENCE_OBJECT', 'Vous pouvez vous opposer ci-dessous à la mesure de Matomo.'),
(124, 2, 'PRIVACY_AUDIENCE_OBJECT', 'You can object to the Matomo measurement below.'),
(124, 3, 'PRIVACY_AUDIENCE_OBJECT', 'يمكنكم الاعتراض على قياس Matomo أدناه.'),
(125, 1, 'PRIVACY_AUDIENCE_OPTOUT_LABEL', 'Compter mes visites dans les statistiques'),
(125, 2, 'PRIVACY_AUDIENCE_OPTOUT_LABEL', 'Include my visits in the statistics'),
(125, 3, 'PRIVACY_AUDIENCE_OPTOUT_LABEL', 'احتساب زياراتي في الإحصائيات'),
(126, 1, 'PRIVACY_AUDIENCE_OPTOUT_ON', 'Vos visites sont comptées. Décochez la case pour qu''elles ne le soient plus.'),
(126, 2, 'PRIVACY_AUDIENCE_OPTOUT_ON', 'Your visits are counted. Untick the box to stop it.'),
(126, 3, 'PRIVACY_AUDIENCE_OPTOUT_ON', 'زياراتكم محتسبة. ألغوا تحديد المربع لإيقاف ذلك.'),
(127, 1, 'PRIVACY_AUDIENCE_OPTOUT_OFF', 'Vos visites ne sont plus comptées dans ce navigateur.'),
(127, 2, 'PRIVACY_AUDIENCE_OPTOUT_OFF', 'Your visits are no longer counted in this browser.'),
(127, 3, 'PRIVACY_AUDIENCE_OPTOUT_OFF', 'لم تعد زياراتكم تُحتسب في هذا المتصفح.'),
(128, 1, 'PRIVACY_AUDIENCE_OPTOUT_BLOCKED', 'Votre navigateur bloque la mesure : vos visites ne sont pas comptées.'),
(128, 2, 'PRIVACY_AUDIENCE_OPTOUT_BLOCKED', 'Your browser blocks the measurement: your visits are not counted.'),
(128, 3, 'PRIVACY_AUDIENCE_OPTOUT_BLOCKED', 'يحظر متصفحكم القياس: لا تُحتسب زياراتكم.'),
(129, 1, 'PRIVACY_POLICY_LINK', 'politique de confidentialité'),
(129, 2, 'PRIVACY_POLICY_LINK', 'privacy policy'),
(129, 3, 'PRIVACY_POLICY_LINK', 'سياسة الخصوصية'),
(130, 1, 'CALL_BAR_CALL', 'Appeler'),
(130, 2, 'CALL_BAR_CALL', 'Call'),
(130, 3, 'CALL_BAR_CALL', 'اتصلوا بنا'),
(131, 1, 'CALL_BAR_WRITE', 'Nous écrire'),
(131, 2, 'CALL_BAR_WRITE', 'Contact us'),
(131, 3, 'CALL_BAR_WRITE', 'راسلونا'),
(132, 1, 'CALL_BAR_LABEL', 'Nous contacter'),
(132, 2, 'CALL_BAR_LABEL', 'Contact options'),
(132, 3, 'CALL_BAR_LABEL', 'خيارات التواصل'),
(133, 1, 'YES', 'Oui'),
(133, 2, 'YES', 'Yes'),
(133, 3, 'YES', 'نعم'),
(134, 1, 'NO', 'Non'),
(134, 2, 'NO', 'No'),
(134, 3, 'NO', 'لا'),
(135, 1, 'CLOSE_SEARCH', 'Fermer la recherche'),
(135, 2, 'CLOSE_SEARCH', 'Close search'),
(135, 3, 'CLOSE_SEARCH', 'إغلاق البحث'),
(136, 1, 'OPEN_MENU', 'Ouvrir le menu'),
(136, 2, 'OPEN_MENU', 'Open menu'),
(136, 3, 'OPEN_MENU', 'فتح القائمة'),
(137, 1, 'CLOSE_MENU', 'Fermer le menu'),
(137, 2, 'CLOSE_MENU', 'Close menu'),
(137, 3, 'CLOSE_MENU', 'إغلاق القائمة'),
(138, 1, 'BACK_TO_TOP', 'Retour en haut de page'),
(138, 2, 'BACK_TO_TOP', 'Back to top'),
(138, 3, 'BACK_TO_TOP', 'العودة إلى أعلى الصفحة'),
(139, 1, 'WEBSITE', 'Site web'),
(139, 2, 'WEBSITE', 'Website'),
(139, 3, 'WEBSITE', 'الموقع الإلكتروني'),
(140, 1, 'BACKGROUND_VIDEO', 'Vidéo d''arrière-plan'),
(140, 2, 'BACKGROUND_VIDEO', 'Background video'),
(140, 3, 'BACKGROUND_VIDEO', 'فيديو الخلفية'),
(141, 1, 'CAROUSEL', 'carrousel'),
(141, 2, 'CAROUSEL', 'carousel'),
(141, 3, 'CAROUSEL', 'عرض دوّار'),
(142, 1, 'REVIEW', 'Avis'),
(142, 2, 'REVIEW', 'Review'),
(142, 3, 'REVIEW', 'مراجعة'),
(143, 1, 'REVIEWS', 'Avis clients'),
(143, 2, 'REVIEWS', 'Customer reviews'),
(143, 3, 'REVIEWS', 'مراجعات العملاء'),
(144, 1, 'IMAGE', 'Image'),
(144, 2, 'IMAGE', 'Image'),
(144, 3, 'IMAGE', 'صورة'),
(145, 1, 'IMAGES', 'Images'),
(145, 2, 'IMAGES', 'Images'),
(145, 3, 'IMAGES', 'الصور'),
(146, 1, 'TESTIMONIAL', 'Témoignage'),
(146, 2, 'TESTIMONIAL', 'Testimonial'),
(146, 3, 'TESTIMONIAL', 'رأي'),
(147, 1, 'TESTIMONIALS', 'Témoignages'),
(147, 2, 'TESTIMONIALS', 'Testimonials'),
(147, 3, 'TESTIMONIALS', 'آراء العملاء'),
(148, 1, 'LOAD_ERROR', 'Le chargement a échoué.'),
(148, 2, 'LOAD_ERROR', 'Loading failed.'),
(148, 3, 'LOAD_ERROR', 'تعذّر التحميل.'),
(149, 1, 'RETRY', 'Réessayer'),
(149, 2, 'RETRY', 'Try again'),
(149, 3, 'RETRY', 'إعادة المحاولة'),
(150, 1, 'ALL_LOADED', 'Tous les articles sont affichés.'),
(150, 2, 'ALL_LOADED', 'All articles have been loaded.'),
(150, 3, 'ALL_LOADED', 'تم عرض جميع المقالات.'),
(151, 1, 'SHOW_PASSWORD', 'Afficher le mot de passe'),
(151, 2, 'SHOW_PASSWORD', 'Show password'),
(151, 3, 'SHOW_PASSWORD', 'إظهار كلمة المرور'),
(152, 1, 'HIDE_PASSWORD', 'Masquer le mot de passe'),
(152, 2, 'HIDE_PASSWORD', 'Hide password'),
(152, 3, 'HIDE_PASSWORD', 'إخفاء كلمة المرور'),
(153, 1, 'CLOSE', 'Fermer'),
(153, 2, 'CLOSE', 'Close'),
(153, 3, 'CLOSE', 'إغلاق'),
(154, 1, 'LOADING', 'Chargement…'),
(154, 2, 'LOADING', 'Loading…'),
(154, 3, 'LOADING', 'جارٍ التحميل…'),
(155, 1, 'RATING_STAR', '%s sur 5'),
(155, 2, 'RATING_STAR', '%s out of 5'),
(155, 3, 'RATING_STAR', '%s من 5'),
(156, 1, 'SHARE_ON', 'Partager sur %s'),
(156, 2, 'SHARE_ON', 'Share on %s'),
(156, 3, 'SHARE_ON', 'مشاركة عبر %s'),
(157, 1, 'SHARE_BY_EMAIL', 'Partager par e-mail'),
(157, 2, 'SHARE_BY_EMAIL', 'Share by email'),
(157, 3, 'SHARE_BY_EMAIL', 'مشاركة عبر البريد الإلكتروني'),
(158, 1, 'SITE_UPDATE_TITLE', 'Nous mettons notre site à jour'),
(158, 2, 'SITE_UPDATE_TITLE', 'We are updating our website'),
(158, 3, 'SITE_UPDATE_TITLE', 'نقوم بتحديث موقعنا'),
(159, 1, 'SITE_UPDATE_TEXT', 'Revenez dans quelques minutes.'),
(159, 2, 'SITE_UPDATE_TEXT', 'Please come back in a few minutes.'),
(159, 3, 'SITE_UPDATE_TEXT', 'يُرجى العودة بعد بضع دقائق.'),
(160, 1, 'OPEN_SUBMENU', 'Ouvrir le sous-menu'),
(160, 2, 'OPEN_SUBMENU', 'Open submenu'),
(160, 3, 'OPEN_SUBMENU', 'فتح القائمة الفرعية'),
(161, 1, 'CLOSE_SUBMENU', 'Fermer le sous-menu'),
(161, 2, 'CLOSE_SUBMENU', 'Close submenu'),
(161, 3, 'CLOSE_SUBMENU', 'إغلاق القائمة الفرعية');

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
(1, 1, 'Qui sommes-nous ?', NULL, 1, 'footer_col_3', 1, '', '', '', '<p>Ce texte est un widget du pied de page. Présentez votre entreprise en quelques lignes, puis modifiez-le dans l''administration, rubrique Widgets.</p>', 1, 13),
(1, 2, 'About us', NULL, 1, 'footer_col_3', 1, '', '', '', '<p>This text is a widget of the footer. Present your company in a few lines, then change it in the administration, under Widgets.</p>', 1, 13),
(1, 3, 'من نحن', NULL, 1, 'footer_col_3', 1, '', '', '', '<p>هذا النص ودجة في تذييل الصفحة. عرّفوا بشركتكم في بضعة أسطر، ثم غيّروه من لوحة الإدارة، في قسم الودجات.</p>', 1, 13),
(3, 1, 'Ce que PH Hotelier vous apporte', 'Fonctionnalités', 1, 'main_before', 0, '1', 'check_list', '', '<h4><i class=\"fa-light fa-pen-to-square\"></i> Simple à gérer</h4><p>Pages, articles, menus et médias dans des formulaires clairs, avec un brouillon gardé pendant la saisie.</p><hr><h4><i class=\"fa-light fa-language\"></i> Dans toutes les langues</h4><p>Chaque contenu dans chaque langue du site, de droite à gauche comprises.</p><hr><h4><i class=\"fa-light fa-shield-halved\"></i> Sûr par conception</h4><p>Formulaires protégés, en-têtes de sécurité stricts et tentatives de connexion limitées.</p><hr><h4><i class=\"fa-light fa-puzzle-piece\"></i> Prêt à évoluer</h4><p>Les extensions ajoutent des modules, des pages et des widgets, et se mettent à jour en un clic.</p>', 1, 1),
(3, 2, 'What PH Hotelier brings you', 'Features', 1, 'main_before', 0, '1', 'check_list', '', '<h4><i class=\"fa-light fa-pen-to-square\"></i> Simple to manage</h4><p>Pages, articles, menus and media in clear forms, with a draft kept as you type.</p><hr><h4><i class=\"fa-light fa-language\"></i> In every language</h4><p>Each piece of content in each language of the site, right-to-left ones included.</p><hr><h4><i class=\"fa-light fa-shield-halved\"></i> Secure by design</h4><p>Protected forms, strict security headers and limited login attempts.</p><hr><h4><i class=\"fa-light fa-puzzle-piece\"></i> Ready to extend</h4><p>Extensions add modules, pages and widgets, and update in one click.</p>', 1, 1),
(3, 3, 'ما يقدّمه لكم PH Hotelier', 'المزايا', 1, 'main_before', 0, '1', 'check_list', '', '<h4><i class=\"fa-light fa-pen-to-square\"></i> سهل الإدارة</h4><p>صفحات ومقالات وقوائم ووسائط في نماذج واضحة، مع مسودة تُحفظ أثناء الكتابة.</p><hr><h4><i class=\"fa-light fa-language\"></i> بكل اللغات</h4><p>كل محتوى بكل لغات الموقع، بما فيها اللغات التي تُكتب من اليمين إلى اليسار.</p><hr><h4><i class=\"fa-light fa-shield-halved\"></i> آمن منذ التصميم</h4><p>نماذج محمية، وترويسات أمان صارمة، ومحاولات دخول محدودة.</p><hr><h4><i class=\"fa-light fa-puzzle-piece\"></i> جاهز للتوسّع</h4><p>تضيف الإضافات وحدات وصفحات وودجات، وتُحدَّث بنقرة واحدة.</p>', 1, 1),
(4, 1, 'Contactez-nous', NULL, 0, 'footer_col_1', 1, '', 'contact_informations', '', '', 1, 11),
(4, 2, 'Get in touch', NULL, 0, 'footer_col_1', 1, '', 'contact_informations', '', '', 1, 11),
(4, 3, 'تواصلوا معنا', NULL, 0, 'footer_col_1', 1, '', 'contact_informations', '', '', 1, 11),
(5, 1, 'Blog side', NULL, 0, 'right', 0, '7', 'blog_side', '', '', 1, 10),
(5, 2, 'Blog side', NULL, 0, 'right', 0, '7', 'blog_side', '', '', 1, 10),
(5, 3, 'الشريط الجانبي للمدونة', NULL, 0, 'right', 0, '7', 'blog_side', '', '', 1, 10),
(6, 1, 'Navigation', NULL, 1, 'footer_col_2', 1, '', 'footer_menu', '', '', 1, 12),
(6, 2, 'Navigation', NULL, 1, 'footer_col_2', 1, '', 'footer_menu', '', '', 1, 12),
(6, 3, 'روابط سريعة', NULL, 1, 'footer_col_2', 1, '', 'footer_menu', '', '', 1, 12),
(7, 1, 'Articles pages', NULL, 0, 'main_after', 1, '', 'articles_grid', '', '', 1, 8),
(7, 2, 'Articles pages', NULL, 0, 'main_after', 1, '', 'articles_grid', '', '', 1, 8),
(7, 3, 'مقالات الصفحات', NULL, 0, 'main_after', 1, '', 'articles_grid', '', '', 1, 8),
(8, 1, 'Article à la Une accueil', NULL, 0, 'main_before', 0, '1', 'featured_home_single', '', '', 1, 2),
(8, 2, 'Featured single article home', NULL, 0, 'main_before', 0, '1', 'featured_home_single', '', '', 1, 2),
(8, 3, 'مقال مميز في الصفحة الرئيسية', NULL, 0, 'main_before', 0, '1', 'featured_home_single', '', '', 1, 2),
(9, 1, 'Articles mis en avant accueil', NULL, 0, 'main_before', 0, '1', 'featured_home', '', '', 1, 4),
(9, 2, 'Featured articles home', NULL, 0, 'main_before', 0, '1', 'featured_home', '', '', 1, 4),
(9, 3, 'مقالات مميزة في الصفحة الرئيسية', NULL, 0, 'main_before', 0, '1', 'featured_home', '', '', 1, 4),
(10, 1, 'Parallax background', NULL, 0, 'main_after', 0, '1', 'parallax_home', '', '<h2 style=\"text-align:center;\">Prêt à construire votre site ?</h2><p style=\"text-align:center;\">Connectez-vous à l''administration : chaque bloc de cette page attend vos mots, vos images et vos couleurs.</p>', 1, 9),
(10, 2, 'Parallax background', NULL, 0, 'main_after', 0, '1', 'parallax_home', '', '<h2 style=\"text-align:center;\">Ready to build your site?</h2><p style=\"text-align:center;\">Log in to the administration: every block of this page waits for your words, your images and your colours.</p>', 1, 9),
(10, 3, 'خلفية متحركة (Parallax)', NULL, 0, 'main_after', 0, '1', 'parallax_home', '', '<h2 style=\"text-align:center;\">هل أنتم مستعدون لبناء موقعكم؟</h2><p style=\"text-align:center;\">سجّلوا الدخول إلى لوحة الإدارة: كل كتلة في هذه الصفحة تنتظر كلماتكم وصوركم وألوانكم.</p>', 1, 9),
(12, 1, 'Témoignages', NULL, 0, 'main_before', 0, '1', 'testimonials', '', '', 1, 6),
(12, 2, 'Testimonials', NULL, 0, 'main_before', 0, '1', 'testimonials', '', '', 1, 6),
(12, 3, 'آراء العملاء', NULL, 0, 'main_before', 0, '1', 'testimonials', '', '', 1, 6),
(13, 1, 'Video Background', NULL, 0, 'main_before', 0, '1', 'video_background', '', '<h2>Donnez vie à vos pages</h2><p>Une vidéo silencieuse derrière vos mots : ici, la Terre de nuit, vue depuis la Station spatiale internationale.</p>', 1, 7),
(13, 2, 'Video Background', NULL, 0, 'main_before', 0, '1', 'video_background', '', '<h2>Bring your pages to life</h2><p>A silent video behind your words: here, the Earth at night, seen from the International Space Station.</p>', 1, 7),
(13, 3, 'خلفية فيديو', NULL, 0, 'main_before', 0, '1', 'video_background', '', '<h2>امنحوا صفحاتكم الحياة</h2><p>فيديو صامت خلف كلماتكم: هنا، الأرض ليلًا كما تبدو من محطة الفضاء الدولية.</p>', 1, 7),
(14, 1, 'Bannière', NULL, 0, 'main_before', 0, '1', 'banner_full_width', '', '<h2 style=\"text-align:center;\">Votre message, sur toute la largeur</h2><p style=\"text-align:center;\">Une bannière pour annoncer une offre, un événement ou un nouveau service, sur les pages de votre choix.</p>', 1, 5),
(14, 2, 'Banner full width', NULL, 0, 'main_before', 0, '1', 'banner_full_width', '', '<h2 style=\"text-align:center;\">Your message, full width</h2><p style=\"text-align:center;\">A banner to announce an offer, an event or a new service, on the pages you choose.</p>', 1, 5),
(14, 3, 'لافتة بعرض الصفحة', NULL, 0, 'main_before', 0, '1', 'banner_full_width', '', '<h2 style=\"text-align:center;\">رسالتكم على عرض الصفحة كله</h2><p style=\"text-align:center;\">لافتة للإعلان عن عرض أو حدث أو خدمة جديدة، في الصفحات التي تختارونها.</p>', 1, 5),
(15, 1, 'Banner Ad', NULL, 0, 'main_before', 0, '1', '', '', '<figure class=\"image\"><a href=\"#\"><img style=\"aspect-ratio:1320/413;\" src=\"medias/uploads/66ab91d3d587b/banner-ad.jpg\" width=\"1320\" height=\"413\" alt=\"Business Conference, 20 - 21 November\"></a></figure>', 1, 3),
(15, 2, 'Banner Ad', NULL, 0, 'main_before', 0, '1', '', '', '<figure class=\"image\"><a href=\"#\"><img style=\"aspect-ratio:1320/413;\" src=\"medias/uploads/66ab91d3d587b/banner-ad.jpg\" width=\"1320\" height=\"413\" alt=\"Business Conference, 20 - 21 November\"></a></figure>', 1, 3),
(15, 3, 'لافتة إعلانية', NULL, 0, 'main_before', 0, '1', '', '', '<figure class=\"image\"><a href=\"#\"><img style=\"aspect-ratio:1320/413;\" src=\"medias/uploads/66ab91d3d587b/banner-ad.jpg\" width=\"1320\" height=\"413\" alt=\"مؤتمر الأعمال، 20 و21 نوفمبر\"></a></figure>', 1, 3),
(16, 1, 'Diaporama', NULL, 0, 'hero', 0, '1', 'slideshow', '', '', 1, 0),
(16, 2, 'Slideshow', NULL, 0, 'hero', 0, '1', 'slideshow', '', '', 1, 0),
(16, 3, 'عرض الشرائح', NULL, 0, 'hero', 0, '1', 'slideshow', '', '', 1, 0);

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
(1, 1, 13, 0, 1, 1, 'video.mp4', '', 'other'),
(1, 2, 13, 0, 1, 1, 'video.mp4', '', 'other'),
(1, 3, 13, 0, 1, 1, 'video.mp4', '', 'other'),
(2, 1, 10, 0, 1, 2, 'bg-parallax.jpg', '', 'image'),
(2, 2, 10, 0, 1, 2, 'bg-parallax.jpg', '', 'image'),
(2, 3, 10, 0, 1, 2, 'bg-parallax.jpg', '', 'image'),
(3, 1, 14, 0, 1, 1, 'banner.jpg', '', 'image'),
(3, 2, 14, 0, 1, 1, 'banner.jpg', '', 'image'),
(3, 3, 14, 0, 1, 1, 'banner.jpg', '', 'image');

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
(1, 1, 'Gérez vos contenus en quelques minutes', '', 'gerer-vos-contenus', 'Une administration qui reste claire : pages, articles, widgets et médias modifiés dans les mêmes formulaires, un brouillon gardé pendant la saisie, et une corbeille pour restaurer ce qui a été supprimé.', '<p>Chaque contenu se modifie dans le même genre de formulaire, avec un onglet par langue : une page, un article, un widget ou une diapositive. Le formulaire garde un brouillon pendant la saisie, et vous prévient quand quelqu''un d''autre modifie le même élément. Les articles ont leur propre page, un résumé pour les listes, des étiquettes, et des dates de publication et de fin, pour qu''une actualité apparaisse et disparaisse d''elle-même. Les pages forment une arborescence, chacune avec son modèle (page de texte, blog, contact), et les menus et la recherche les suivent dans chaque langue.</p><h3>Des images pour chaque écran</h3><p>Déposez une image une seule fois : elle est redimensionnée pour les téléphones, les tablettes et les ordinateurs, avec une copie WebP plus légère, et vous choisissez le point de l''image qui reste visible quand elle est recadrée.</p><ul><li>Brouillons gardés automatiquement</li><li>Corbeille pour restaurer ce qui a été supprimé</li><li>Comptes d''administrateurs, de gestionnaires et de rédacteurs</li></ul>', '', '', 4, '1', 1, 1, 1, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', ''),
(1, 2, 'Manage your content in minutes', '', 'manage-your-content', 'An administration that stays clear: pages, articles, widgets and media edited in the same forms, a draft kept as you type, and a trash to restore what was deleted.', '<p>Every piece of content is edited in the same kind of form, with a tab per language: a page, an article, a widget or a slide. The form keeps a draft while you type, and warns you when someone else is editing the same item. Articles have their own page, a summary for the lists, tags, and publication and end dates, so that a piece of news appears and disappears on its own. Pages form a tree, each with its model (a text page, a blog, a contact page), and the menus and the search follow them in every language.</p><h3>Images that fit every screen</h3><p>Upload an image once: it is resized for phones, tablets and computers, with a lighter WebP copy, and you choose the point of the image that stays in view when it is cropped.</p><ul><li>Drafts kept automatically</li><li>Trash to restore what was deleted</li><li>Accounts for administrators, managers and editors</li></ul>', '', '', 4, '1', 1, 1, 1, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', ''),
(1, 3, 'أديروا محتواكم في دقائق', '', 'manage-your-content', 'لوحة إدارة تبقى واضحة: صفحات ومقالات وودجات ووسائط تُحرَّر في النماذج نفسها، ومسودة تُحفظ أثناء الكتابة، وسلة مهملات لاستعادة ما حُذف.', '<p>يُحرَّر كل محتوى في النوع نفسه من النماذج، مع تبويب لكل لغة: صفحة كان أو مقالًا أو ودجة أو شريحة عرض. يحفظ النموذج مسودة أثناء الكتابة، وينبّهكم حين يحرّر شخص آخر العنصر نفسه. لكل مقال صفحته، وملخّص يظهر في القوائم، ووسوم، وتاريخا نشر وانتهاء، فيظهر الخبر ويختفي من تلقاء نفسه. وتنتظم الصفحات في شجرة، ولكلٍّ منها نوعها (صفحة نصية أو مدونة أو صفحة اتصال)، وتتبعها القوائم والبحث في كل اللغات.</p><h3>صور تناسب كل الشاشات</h3><p>ارفعوا الصورة مرة واحدة: تُهيَّأ بأحجام مناسبة للهواتف والأجهزة اللوحية والحواسيب، مع نسخة أخف بصيغة WebP، وتختارون الجزء الذي يبقى ظاهرًا منها عند قصّها.</p><ul><li>مسودات تُحفظ تلقائيًا</li><li>سلة مهملات لاستعادة ما حُذف</li><li>حسابات للمسؤولين والمديرين والمحرّرين</li></ul>', '', '', 4, '1', 1, 1, 1, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', ''),
(2, 1, 'Étendez-le avec des extensions', '', 'extensions', 'Les extensions ajoutent au site des modules, des pages, des widgets et des tâches planifiées sans toucher à son cœur, et se mettent à jour en un clic.', '<p>Une extension est un dossier à part : ses classes, ses modules d''administration, ses pages et ses gabarits, ses fichiers publics et ses migrations de base de données. PH Hotelier la charge, l''installe et la met à jour : le cœur et chaque extension évoluent séparément.</p><h3>Pensé pour les développeurs</h3><p>Une extension déclare ses routes, ses écrans et ses réglages, s''insère dans les pages par des actions et des filtres, et lance ses tâches planifiées avec celles du site. Un thème peut remplacer ses gabarits, comme ceux du cœur.</p><h3>Des mises à jour sans surprise</h3><p>Déposez les nouveaux fichiers, puis cliquez sur Mettre à jour maintenant : la base est mise à jour, et d''ici là les visiteurs lisent que le site est en cours de mise à jour, jamais une erreur.</p><ul><li>Migrations de base de données avec leur historique</li><li>Réglages et permissions propres à chaque extension</li><li>Une page Extensions pour activer, désactiver et mettre à jour</li></ul>', '', '', 4, '1', 1, 1, 2, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', ''),
(2, 2, 'Extend it with extensions', '', 'extensions', 'Extensions add modules, pages, widgets and scheduled tasks to the site without touching its core, and update in one click.', '<p>An extension is a folder of its own: its classes, its administration modules, its pages and templates, its public files and its database migrations. PH Hotelier loads it, installs it and updates it, so that the core and each extension evolve apart.</p><h3>Made for developers</h3><p>An extension declares its routes, its screens and its settings, hooks into the pages with actions and filters, and runs its scheduled tasks with those of the site. A theme can override its templates, as those of the core.</p><h3>Updates without surprises</h3><p>Upload the new files, then click Update now: the database is brought up to date, and until then visitors are told that the site is being updated, never shown an error.</p><ul><li>Database migrations with their history</li><li>Settings and permissions per extension</li><li>An Extensions page to enable, disable and update</li></ul>', '', '', 4, '1', 1, 1, 2, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', ''),
(2, 3, 'وسّعوه بالإضافات', '', 'extensions', 'تضيف الإضافات إلى الموقع وحدات وصفحات وودجات ومهامّ مجدولة دون المساس بنواته، وتُحدَّث بنقرة واحدة.', '<p>الإضافة مجلد قائم بذاته: فيه أصنافها البرمجية، ووحداتها في لوحة الإدارة، وصفحاتها وقوالبها، وملفاتها العامة، وترحيلات قاعدة البيانات الخاصة بها. يحمّلها PH Hotelier ويثبّتها ويحدّثها، فتتطور النواة وكل إضافة كلٌّ على حدة.</p><h3>مصمَّمة للمطورين</h3><p>تعلن الإضافة عن مساراتها وشاشاتها وإعداداتها، وتتدخل في الصفحات عبر الإجراءات والمرشّحات (hooks)، وتشغّل مهامّها المجدولة مع مهامّ الموقع. ويمكن لقالب الموقع أن يستبدل قوالبها، كما يفعل مع قوالب النواة.</p><h3>تحديثات بلا مفاجآت</h3><p>ارفعوا الملفات الجديدة، ثم انقروا على زر التحديث: تُحدَّث قاعدة البيانات، وإلى أن يكتمل ذلك يُبلَّغ الزوار بأن الموقع قيد التحديث، دون أن تظهر لهم أي رسالة خطأ.</p><ul><li>ترحيلات لقاعدة البيانات مع سجلّها</li><li>إعدادات وصلاحيات لكل إضافة</li><li>صفحة للإضافات تفعّلونها منها وتعطّلونها وتحدّثونها</li></ul>', '', '', 4, '1', 1, 1, 2, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', ''),
(3, 1, 'Parlez la langue de vos visiteurs', '', 'langues', 'Chaque page, article, widget, menu et e-mail existe dans chaque langue du site, de droite à gauche comprises, avec un sélecteur de langue pour les visiteurs.', '<p>Ajoutez une langue dans l''administration : chaque contenu reçoit une copie à traduire, avec un onglet par langue dans son formulaire. Les adresses portent la langue, et les moteurs de recherche savent quelle page traduit laquelle.</p><h3>De droite à gauche</h3><p>En arabe ou en hébreu, tout le site est inversé : menus, carrousels, formulaires et boutons se lisent de droite à gauche.</p><h3>Les textes de l''interface</h3><p>Les boutons, les libellés et les e-mails du site sont des textes que vous traduisez dans l''administration, et l''administration elle-même parle français, anglais, espagnol, portugais, néerlandais, russe et turc.</p>', '', '', 4, '1', 1, 1, 3, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', ''),
(3, 2, 'Speak your visitors'' language', '', 'languages', 'Each page, article, widget, menu and e-mail exists in every language of the site, right-to-left ones included, with a language selector for the visitors.', '<p>Add a language in the administration, and each piece of content receives a copy to translate, with a tab per language in its form. The addresses carry the language, and search engines learn which page translates which.</p><h3>Right to left</h3><p>In Arabic or Hebrew, the whole site is mirrored: menus, carousels, forms and buttons read from right to left.</p><h3>The texts of the interface</h3><p>The buttons, labels and e-mails of the site are texts you translate in the administration, and the administration itself speaks English, French, Spanish, Portuguese, Dutch, Russian and Turkish.</p>', '', '', 4, '1', 1, 1, 3, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', ''),
(3, 3, 'تحدّثوا بلغة زواركم', '', 'languages', 'كل صفحة ومقال وودجة وقائمة ورسالة بريد إلكتروني موجودة بكل لغات الموقع، بما فيها اللغات التي تُكتب من اليمين إلى اليسار، مع محدِّد لغة للزوار.', '<p>أضيفوا لغة من لوحة الإدارة، فيحصل كل محتوى على نسخة تترجمونها، مع تبويب لكل لغة في نموذجه. تحمل العناوين رمز اللغة، وتعرف محركات البحث أي صفحة هي ترجمة لأخرى.</p><h3>من اليمين إلى اليسار</h3><p>بالعربية أو العبرية، ينقلب اتجاه الموقع كله: القوائم وشرائح العرض والنماذج والأزرار تُقرأ من اليمين إلى اليسار، كما في هذه الصفحة.</p><h3>نصوص الواجهة</h3><p>الأزرار والتسميات ورسائل البريد الإلكتروني في الموقع نصوص تترجمونها من لوحة الإدارة، ولوحة الإدارة نفسها متاحة بالإنجليزية والفرنسية والإسبانية والبرتغالية والهولندية والروسية والتركية.</p>', '', '', 4, '1', 1, 1, 3, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', ''),
(4, 1, 'Dessinez-le à votre image', '', 'design', 'Votre logo et vos couleurs, des widgets placés où vous le voulez, et un thème enfant pour aller plus loin, qu''aucune mise à jour n''écrase.', '<p>Choisissez votre logo, votre icône, la bannière de vos e-mails et deux couleurs dans les réglages : tout le thème suit. Composez ensuite chaque page avec des widgets, affichés sur toutes les pages ou sur celles de votre choix, aux emplacements du thème.</p><h3>Des widgets prêts à l''emploi</h3><p>Diaporama, bannières, fonds parallaxe et vidéo, grilles d''articles, articles à la une, témoignages, listes avec icônes, coordonnées, carrousels d''images et blocs à votre façon.</p><h3>Un thème enfant pour le reste</h3><p>Copiez seulement les fichiers que vous modifiez dans un thème à vous : PH Hotelier prend les autres dans le thème par défaut, et une mise à jour n''écrase jamais votre travail.</p>', '', '', 4, '1', 1, 1, 4, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', ''),
(4, 2, 'Design it your way', '', 'design', 'Your logo and your colours, widgets placed where you want them, and a child theme for deeper changes, which updates never overwrite.', '<p>Set your logo, favicon, e-mail banner and two colours in the settings: the whole theme follows. Then compose each page with widgets, shown on every page or on the ones you choose, in the positions of the theme.</p><h3>Widgets ready to use</h3><p>Slideshow, banners, parallax and video backgrounds, grids of articles, featured articles, testimonials, lists with icons, contact details, image carousels and blocks of your own.</p><h3>A child theme for the rest</h3><p>Copy only the files you change into a theme of your own: PH Hotelier takes the others from the default theme, and an update never overwrites your work.</p>', '', '', 4, '1', 1, 1, 4, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', ''),
(4, 3, 'صمّموه على طريقتكم', '', 'design', 'شعاركم وألوانكم، وودجات في الأماكن التي تريدونها، وقالب فرعي للتعديلات الأعمق لا تمسّه التحديثات أبدًا.', '<p>حدّدوا في الإعدادات شعاركم وأيقونة الموقع ولافتة رسائل البريد الإلكتروني ولونين، فيتبعها القالب كله. ثم ركّبوا كل صفحة بالودجات، لتظهر في كل الصفحات أو في الصفحات التي تختارونها، في المواضع التي يتيحها القالب.</p><h3>ودجات جاهزة للاستخدام</h3><p>عرض الشرائح، واللافتات، والخلفيات المتحركة وخلفيات الفيديو، وشبكات المقالات، والمقالات المميزة، وآراء العملاء، والقوائم بالأيقونات، وبيانات الاتصال، ومعارض الصور الدوّارة، وكتل من تصميمكم.</p><h3>قالب فرعي لكل ما تبقّى</h3><p>انسخوا إلى قالب خاص بكم الملفات التي تعدّلونها فقط: يأخذ PH Hotelier بقية الملفات من القالب الافتراضي، ولا يمسّ أي تحديث عملكم.</p>', '', '', 4, '1', 1, 1, 4, INSTALL_DATE, INSTALL_DATE, NULL, NULL, 1, NULL, '', '');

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
(1, 1, 1, 0, 1, 1, 'sample.jpg', '', 'image'),
(1, 2, 1, 0, 1, 1, 'sample.jpg', '', 'image'),
(1, 3, 1, 0, 1, 1, 'sample.jpg', '', 'image'),
(2, 1, 2, 0, 1, 2, 'sample2.jpg', '', 'image'),
(2, 2, 2, 0, 1, 2, 'sample2.jpg', '', 'image'),
(2, 3, 2, 0, 1, 2, 'sample2.jpg', '', 'image'),
(3, 1, 3, 0, 1, 3, 'sample3.jpg', '', 'image'),
(3, 2, 3, 0, 1, 3, 'sample3.jpg', '', 'image'),
(3, 3, 3, 0, 1, 3, 'sample3.jpg', '', 'image'),
(4, 1, 4, 0, 1, 4, 'sample4.jpg', '', 'image'),
(4, 2, 4, 0, 1, 4, 'sample4.jpg', '', 'image'),
(4, 3, 4, 0, 1, 4, 'sample4.jpg', '', 'image');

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
(1, 1, '<h1>Votre site, à votre façon<br><small>PH Hotelier</small></h1><p>Pages, blog, menus, widgets et médias, gérés depuis une administration claire.</p>', '', 1, 1, 1),
(1, 2, '<h1>Your website, your way<br><small>PH Hotelier</small></h1><p>Pages, blog, menus, widgets and media, managed from one clear administration.</p>', '', 1, 1, 1),
(1, 3, '<h1>موقعكم كما تريدونه<br><small>PH Hotelier</small></h1><p>صفحات ومدونة وقوائم وودجات ووسائط، تُدار كلها من لوحة إدارة واحدة واضحة.</p>', '', 1, 1, 1),
(2, 1, '<h2 class=\"h1\">Dans toutes les langues<br><small>De droite à gauche comprises</small></h2><p>Chaque page, article, widget et e-mail dans autant de langues que vos visiteurs en parlent.</p>', '', 1, 1, 2),
(2, 2, '<h2 class=\"h1\">In every language<br><small>Right to left included</small></h2><p>Each page, article, widget and e-mail in as many languages as your visitors speak.</p>', '', 1, 1, 2),
(2, 3, '<h2 class=\"h1\">بكل اللغات<br><small>ومن اليمين إلى اليسار أيضًا</small></h2><p>كل صفحة ومقال وودجة ورسالة بريد إلكتروني بكل اللغات التي يتحدث بها زواركم.</p>', '', 1, 1, 2);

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
(1, 1, 1, 0, 1, 2, 'slide1.jpg', '', 'image'),
(1, 2, 1, 0, 1, 2, 'slide1.jpg', '', 'image'),
(1, 3, 1, 0, 1, 2, 'slide1.jpg', '', 'image'),
(2, 1, 2, 0, 1, 3, 'slide2.jpg', '', 'image'),
(2, 2, 2, 0, 1, 3, 'slide2.jpg', '', 'image'),
(2, 3, 2, 0, 1, 3, 'slide2.jpg', '', 'image');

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
(1, 1, 'CONTACT', 'Contact', '<b>Nom :</b> {name}<br><b>Adresse :</b> {address}<br><b>Téléphone :</b> {phone}<br><b>E-mail :</b> {email}<br><b>Message :</b><br>{msg}'),
(1, 2, 'CONTACT', 'Contact', '<b>Name:</b> {name}<br><b>Address:</b> {address}<br><b>Phone:</b> {phone}<br><b>E-mail:</b> {email}<br><b>Message:</b><br>{msg}'),
(1, 3, 'CONTACT', 'رسالة من نموذج الاتصال', '<b>الاسم:</b> {name}<br><b>العنوان:</b> {address}<br><b>الهاتف:</b> {phone}<br><b>البريد الإلكتروني:</b> {email}<br><b>الرسالة:</b><br>{msg}'),
(2, 1, 'RESET_PASSWORD', 'Votre nouveau mot de passe', '<p>Bonjour {name}</p><p>Vous avez demandé un nouveau mot de passe depuis <a href=\"{url}\">{url}</a>.<br>Voici vos nouvelles informations de connexion :<br>Nom d''utilisateur : {login}<br>Mot de passe : <strong>{pass}</strong><br>Vous pouvez modifier ce mot de passe aléatoire dans vos paramètres.</p>'),
(2, 2, 'RESET_PASSWORD', 'Your new password', '<p>Hi {name}</p><p>You requested a new password from <a href=\"{url}\">{url}</a><br>Bellow, your new connection informations<br>Username: {login}<br>Password: <strong>{pass}</strong><br>You can modify this random password in your settings.</p>'),
(2, 3, 'RESET_PASSWORD', 'كلمة المرور الجديدة', '<p>مرحبًا {name}،</p><p>طلبتم كلمة مرور جديدة على <a href=\"{url}\">{url}</a><br>إليكم بيانات الدخول الجديدة:<br>اسم المستخدم: {login}<br>كلمة المرور: <strong>{pass}</strong><br>يمكنكم تغيير كلمة المرور العشوائية هذه من إعدادات حسابكم.</p>'),
(3, 1, 'SIGNUP_CONFIRMATION', 'Confirmation d''inscription', '<p>Bonjour {name}</p><p>Votre compte a bien été créé sur <a href=\"{site_url}\">{site_url}</a>.<br>Afin d''activer votre accès, merci de confirmer votre inscription en cliquant sur le lien ci-dessous :<br><br><a style=\"background-color:#002043;border-radius:4px;color:#ffffff;display:inline-block;padding:10px 15px;text-decoration:none;\" href=\"{confirm_url}\">Activer mon compte </a><br><br>Si le bouton ne fonctionne pas, copiez/collez ce lien dans votre navigateur :<br>{confirm_url}</p><p>Une fois votre compte activé, vous pourrez vous connecter avec votre adresse email et le mot de passe défini lors de votre inscription.</p>'),
(3, 2, 'SIGNUP_CONFIRMATION', 'Sign up confirmation', '<p>Hello {name}</p><p>Your account has been successfully created on <a href=\"{site_url}\">{site_url}</a>.<br>To activate your account, please confirm your registration by clicking the link below:<br><br><a style=\"background-color:#002043;border-radius:4px;color:#ffffff;display:inline-block;padding:10px 15px;text-decoration:none;\" href=\"{confirm_url}\">Activate my account </a><br><br>If the button does not work, please copy and paste the following link into your browser:<br>{confirm_url}</p><p>Once your account has been activated, you will be able to sign in using your email address and the password you chose during registration.</p>'),
(3, 3, 'SIGNUP_CONFIRMATION', 'تأكيد التسجيل', '<p>مرحبًا {name}،</p><p>تم إنشاء حسابكم بنجاح على <a href=\"{site_url}\">{site_url}</a>.<br>لتفعيل حسابكم، يُرجى تأكيد تسجيلكم بالنقر على الزر أدناه:<br><br><a style=\"background-color:#002043;border-radius:4px;color:#ffffff;display:inline-block;padding:10px 15px;text-decoration:none;\" href=\"{confirm_url}\">تفعيل حسابي</a><br><br>إذا لم يعمل الزر، انسخوا الرابط التالي والصقوه في متصفحكم:<br>{confirm_url}</p><p>بعد تفعيل حسابكم، يمكنكم تسجيل الدخول بعنوان بريدكم الإلكتروني وكلمة المرور التي اخترتموها عند التسجيل.</p>'),
(4, 1, 'RESET_PASSWORD_REQUEST', 'Réinitialisation de votre mot de passe', '<p>Bonjour {name},</p><p>Une demande de réinitialisation de mot de passe a été effectuée pour votre compte.</p><p>Pour choisir un nouveau mot de passe, cliquez sur le lien ci-dessous :</p><p><a href=\"{reset_url}\">{reset_url}</a></p><p>Ce lien est valable pendant 1 heure.</p><p>Si vous n''êtes pas à l''origine de cette demande, vous pouvez ignorer cet email.</p><p>{site_url}</p>'),
(4, 2, 'RESET_PASSWORD_REQUEST', 'Password reset', '<p>Hello {name},</p><p>A password reset request has been made for your account.</p><p>To choose a new password, click the link below:</p><p><a href=\"{reset_url}\">{reset_url}</a></p><p>This link is valid for 1 hour.</p><p>If you did not initiate this request, you can ignore this email.</p><p>{site_url}</p>'),
(4, 3, 'RESET_PASSWORD_REQUEST', 'إعادة تعيين كلمة المرور', '<p>مرحبًا {name}،</p><p>وصلنا طلب لإعادة تعيين كلمة المرور الخاصة بحسابكم.</p><p>لاختيار كلمة مرور جديدة، انقروا على الرابط أدناه:</p><p><a href=\"{reset_url}\">{reset_url}</a></p><p>هذا الرابط صالح لمدة ساعة واحدة.</p><p>إذا لم تطلبوا ذلك، يمكنكم تجاهل هذه الرسالة.</p><p>{site_url}</p>');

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
