<?php

return static function (PDO $db): void {
    // 1. Venues catalog table
    $db->exec(
        'CREATE TABLE IF NOT EXISTS pm_venue ('
        . '`id` int NOT NULL AUTO_INCREMENT,'
        . '`title` varchar(200) NOT NULL,'
        . '`alias` varchar(180) NOT NULL,'
        . '`category` varchar(80) NOT NULL DEFAULT \'Weddings\','
        . '`capacity_seated` int NOT NULL DEFAULT 100,'
        . '`capacity_standing` int NOT NULL DEFAULT 150,'
        . '`area_sqm` int NOT NULL DEFAULT 0,'
        . '`price_full_day` decimal(12,2) NOT NULL DEFAULT 0.00,'
        . '`price_half_day` decimal(12,2) NOT NULL DEFAULT 0.00,'
        . '`price_hourly` decimal(12,2) NOT NULL DEFAULT 0.00,'
        . '`amenities` varchar(500) NOT NULL DEFAULT \'\','
        . '`image_url` varchar(500) NOT NULL DEFAULT \'\','
        . '`description` text,'
        . '`checked` tinyint NOT NULL DEFAULT 1,'
        . '`rank` int NOT NULL DEFAULT 0,'
        . '`add_date` int NOT NULL DEFAULT 0,'
        . '`edit_date` int NOT NULL DEFAULT 0,'
        . 'PRIMARY KEY (`id`),'
        . 'UNIQUE KEY `uniq_venue_alias` (`alias`)'
        . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    // 2. Media gallery table for native admin module uploads
    $db->exec(
        'CREATE TABLE IF NOT EXISTS pm_venue_file ('
        . '`id` int NOT NULL AUTO_INCREMENT,'
        . '`id_item` int NOT NULL,'
        . '`file` varchar(255) NOT NULL,'
        . '`label` varchar(255) NOT NULL DEFAULT \'\','
        . '`type` varchar(20) NOT NULL DEFAULT \'image\','
        . '`home` tinyint NOT NULL DEFAULT 0,'
        . '`checked` tinyint NOT NULL DEFAULT 1,'
        . '`rank` int NOT NULL DEFAULT 0,'
        . 'PRIMARY KEY (`id`),'
        . 'KEY `idx_venue_file_item` (`id_item`)'
        . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    // 3. Venue bookings / event reservations table
    $db->exec(
        'CREATE TABLE IF NOT EXISTS pm_venue_booking ('
        . '`id` int NOT NULL AUTO_INCREMENT,'
        . '`reference` varchar(40) NOT NULL,'
        . '`id_venue` int NOT NULL,'
        . '`event_type` varchar(80) NOT NULL,'
        . '`event_date` varchar(20) NOT NULL,'
        . '`time_slot` varchar(30) NOT NULL DEFAULT \'full_day\','
        . '`guests` int NOT NULL DEFAULT 50,'
        . '`setup_style` varchar(60) NOT NULL DEFAULT \'Banquet Rounds\','
        . '`client_name` varchar(180) NOT NULL,'
        . '`client_email` varchar(180) NOT NULL,'
        . '`client_phone` varchar(80) NOT NULL,'
        . '`company` varchar(180) NOT NULL DEFAULT \'\','
        . '`estimated_total` decimal(12,2) NOT NULL DEFAULT 0.00,'
        . '`status` varchar(30) NOT NULL DEFAULT \'pending\','
        . '`notes` text,'
        . '`add_date` int NOT NULL DEFAULT 0,'
        . '`edit_date` int NOT NULL DEFAULT 0,'
        . 'PRIMARY KEY (`id`),'
        . 'UNIQUE KEY `uniq_venue_bk_ref` (`reference`),'
        . 'KEY `idx_venue_bk_slot` (`id_venue`, `event_date`, `time_slot`),'
        . 'KEY `idx_venue_bk_status` (`status`)'
        . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    // 4. Seed 3 ready-to-book sample venues (only when empty)
    $existingCount = (int) $db->query('SELECT COUNT(*) FROM pm_venue')->fetchColumn();
    if ($existingCount === 0) {
        $now = time();
        $seed = [
            [
                'title' => 'Grand Ballroom',
                'alias' => 'grand-ballroom',
                'category' => 'Weddings',
                'capacity_seated' => 350,
                'capacity_standing' => 500,
                'area_sqm' => 620,
                'price_full_day' => 85000.00,
                'price_half_day' => 52000.00,
                'price_hourly' => 12000.00,
                'amenities' => 'Crystal Chandeliers, LED Video Wall, Pro Sound System, Bridal Suite, Stage Lighting, High-Speed Wi-Fi, Dedicated Parking',
                'image_url' => '',
                'description' => '<p>Our flagship pillarless ballroom designed for unforgettable weddings, gala dinners, and grand corporate celebrations. Features customizable lighting, built-in stage, acoustic paneling, and direct access to our banquet kitchen.</p>',
                'rank' => 1,
            ],
            [
                'title' => 'Executive Conference Hall',
                'alias' => 'executive-conference-hall',
                'category' => 'Conferences',
                'capacity_seated' => 180,
                'capacity_standing' => 240,
                'area_sqm' => 310,
                'price_full_day' => 45000.00,
                'price_half_day' => 28000.00,
                'price_hourly' => 7500.00,
                'amenities' => 'Dual 4K Projectors, Conference Audio, Wireless Mics, High-Speed Wi-Fi, Whiteboard & Flipcharts, Coffee Break Foyer',
                'image_url' => '',
                'description' => '<p>Purpose-built for corporate conferences, executive summits, product launches, and multi-day seminars. Supports Theater, Classroom, U-Shape, and Boardroom configurations with reliable fiber connectivity.</p>',
                'rank' => 2,
            ],
            [
                'title' => 'Garden Pavilion',
                'alias' => 'garden-pavilion',
                'category' => 'Garden / Outdoor',
                'capacity_seated' => 140,
                'capacity_standing' => 220,
                'area_sqm' => 400,
                'price_full_day' => 55000.00,
                'price_half_day' => 34000.00,
                'price_hourly' => 8500.00,
                'amenities' => 'Open-Air Canopy, String Fairy Lights, Lawn Seating, Sound System, Cocktail Bar Area, Rain Backup Option',
                'image_url' => '',
                'description' => '<p>Lush landscaped outdoor pavilion ideal for sunset ceremonies, intimate receptions, birthdays, and evening cocktail socials under warm ambient lighting.</p>',
                'rank' => 3,
            ],
        ];
        $ins = $db->prepare(
            'INSERT INTO pm_venue (title, alias, category, capacity_seated, capacity_standing, area_sqm, price_full_day, price_half_day, price_hourly, amenities, image_url, description, checked, `rank`, add_date, edit_date)'
            . ' VALUES (:title, :alias, :category, :seated, :standing, :area, :full_day, :half_day, :hourly, :amenities, :image_url, :description, 1, :rank, :add_date, :edit_date)'
        );
        foreach ($seed as $v) {
            $ins->execute([
                ':title' => $v['title'],
                ':alias' => $v['alias'],
                ':category' => $v['category'],
                ':seated' => $v['capacity_seated'],
                ':standing' => $v['capacity_standing'],
                ':area' => $v['area_sqm'],
                ':full_day' => $v['price_full_day'],
                ':half_day' => $v['price_half_day'],
                ':hourly' => $v['price_hourly'],
                ':amenities' => $v['amenities'],
                ':image_url' => $v['image_url'],
                ':description' => $v['description'],
                ':rank' => $v['rank'],
                ':add_date' => $now,
                ':edit_date' => $now,
            ]);
        }
    }

    // 5. Ensure the Venues page and main navbar menu item exist
    $languages = $db->query('SELECT id, tag FROM pm_lang ORDER BY `rank`, id')->fetchAll(PDO::FETCH_ASSOC) ?: [];
    if ($languages === []) {
        return;
    }

    $pageCheck = $db->prepare('SELECT id FROM pm_page WHERE page_model = :model LIMIT 1');
    $pageCheck->execute([':model' => 'venues_list']);
    $pageId = (int) ($pageCheck->fetchColumn() ?: 0);

    if ($pageId <= 0) {
        $pageId = (int) $db->query('SELECT COALESCE(MAX(id), 0) + 1 FROM pm_page')->fetchColumn();
        $rank = (int) $db->query('SELECT COALESCE(MAX(`rank`), 0) + 1 FROM pm_page')->fetchColumn();
        $now = time();
        $aliasTaken = $db->prepare('SELECT 1 FROM pm_page WHERE lang = :lang AND alias = :alias LIMIT 1');
        $insertPage = $db->prepare(
            'INSERT INTO pm_page (id, lang, name, title, alias, robots, text, page_model, article_model, home, checked, `rank`, add_date, edit_date, `system`)'
            . ' VALUES (:id, :lang, :name, :title, :alias, :robots, :text, :page_model, :article_model, 0, 1, :rank, :add_date, :edit_date, 0)'
        );
        foreach ($languages as $language) {
            $langId = (int) $language['id'];
            $alias = 'venues';
            for ($suffix = 2; ; $suffix++) {
                $aliasTaken->execute([':lang' => $langId, ':alias' => $alias]);
                if ($aliasTaken->fetchColumn() === false) {
                    break;
                }
                $alias = 'venues-' . $suffix;
            }
            $insertPage->execute([
                ':id' => $pageId,
                ':lang' => $langId,
                ':name' => 'Venues',
                ':title' => 'Event Venues & Halls',
                ':alias' => $alias,
                ':robots' => 'index,follow',
                ':text' => '',
                ':page_model' => 'venues_list',
                ':article_model' => '',
                ':rank' => $rank,
                ':add_date' => $now,
                ':edit_date' => $now,
            ]);
        }
    }

    $menuCheck = $db->prepare("SELECT id FROM pm_menu WHERE item_type = 'page' AND id_item = :page LIMIT 1");
    $menuCheck->execute([':page' => $pageId]);
    if ($menuCheck->fetchColumn() === false) {
        $menuId = (int) $db->query('SELECT COALESCE(MAX(id), 0) + 1 FROM pm_menu')->fetchColumn();
        $menuRank = (int) $db->query('SELECT COALESCE(MAX(`rank`), 0) + 1 FROM pm_menu WHERE main = 1')->fetchColumn();
        $insertMenu = $db->prepare(
            'INSERT INTO pm_menu (id, lang, name, title, id_parent, item_type, id_item, url, main, footer, checked, `rank`)'
            . " VALUES (:id, :lang, :name, '', NULL, 'page', :page, '', 1, 0, 1, :rank)"
        );
        foreach ($languages as $language) {
            $insertMenu->execute([
                ':id' => $menuId,
                ':lang' => (int) $language['id'],
                ':name' => 'Venues',
                ':page' => $pageId,
                ':rank' => $menuRank,
            ]);
        }
    }
};
