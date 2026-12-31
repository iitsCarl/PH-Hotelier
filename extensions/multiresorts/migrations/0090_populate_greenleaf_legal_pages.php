<?php

/**
 * Populate full Greenleaf Hotel legal content for:
 *   1. Legal Notice (updates existing page or creates one + footer link)
 *   2. Privacy Policy (updates existing page or creates one + footer link)
 *   3. Booking Conditions (updates existing page or creates one + footer link)
 *   4. Terms & Conditions (creates a new standalone page + footer link)
 *
 * Uses live site configuration values (PMS_SITE_TITLE, PMS_OWNER, PMS_ADDRESS,
 * PMS_PHONE, PMS_MOBILE, PMS_EMAIL) when present and falls back to Greenleaf
 * Hotel public details. Idempotent: safe to run more than once.
 */
return static function (\PDO $db): void {
    $e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

    $hotelName = defined('PMS_SITE_TITLE') && trim((string) PMS_SITE_TITLE) !== ''
        ? trim((string) PMS_SITE_TITLE)
        : 'Greenleaf Hotel';
    $owner = defined('PMS_OWNER') && trim((string) PMS_OWNER) !== ''
        ? trim((string) PMS_OWNER)
        : 'Greenleaf Hotel';
    $address = defined('PMS_ADDRESS') && trim((string) PMS_ADDRESS) !== ''
        ? trim((string) PMS_ADDRESS)
        : 'San Miguel St, General Santos City (Dadiangas), 9500 South Cotabato, Philippines';
    $phone = defined('PMS_PHONE') && trim((string) PMS_PHONE) !== ''
        ? trim((string) PMS_PHONE)
        : '(083) 552 1111';
    $mobile = defined('PMS_MOBILE') && trim((string) PMS_MOBILE) !== ''
        ? trim((string) PMS_MOBILE)
        : '0998 976 2061';
    $email = defined('PMS_EMAIL') && trim((string) PMS_EMAIL) !== ''
        ? trim((string) PMS_EMAIL)
        : 'reservations@greenleafhotelgensan.com';
    $updatedDate = date('F Y');

    $hHotel = $e($hotelName);
    $hOwner = $e($owner);
    $hAddress = $e($address);
    $hPhone = $e($phone);
    $hMobile = $e($mobile);
    $hEmail = $e($email);
    $phoneLine = $phone !== '' && $mobile !== ''
        ? $hPhone . ' / ' . $hMobile
        : ($phone !== '' ? $hPhone : $hMobile);

    $languages = $db->query('SELECT id, tag FROM pm_lang ORDER BY main DESC, `rank`, id')->fetchAll(\PDO::FETCH_ASSOC);
    if ($languages === []) {
        return;
    }

    $legalNoticeHtml = <<<HTML
<p class="lead">This Legal Notice provides corporate, publisher, and contact information governing the official website and digital booking platform of <strong>{$hHotel}</strong>. <em>Last updated: {$updatedDate}.</em></p>

<h2>1. Publisher &amp; Property Operator</h2>
<ul>
    <li><strong>Property / Brand Name:</strong> {$hHotel}</li>
    <li><strong>Operator / Legal Owner:</strong> {$hOwner}</li>
    <li><strong>Business Address:</strong> {$hAddress}</li>
    <li><strong>Telephone / Mobile:</strong> {$phoneLine}</li>
    <li><strong>Email Address:</strong> <a href="mailto:{$hEmail}">{$hEmail}</a></li>
</ul>

<h2>2. Purpose of This Website</h2>
<p>This website presents room accommodations, hotel amenities, dining, activities, event venues, promotions, and online reservation services operated by {$hHotel}. While we make every effort to keep rates, room descriptions, photographs, and availability accurate and up to date, published information is subject to change without prior notice and does not constitute a binding offer until a booking is formally confirmed.</p>

<h2>3. Intellectual Property</h2>
<p>All content published on this website—including the {$hHotel} name, logo, emblems, photography, video media, written copy, layout, graphics, icons, and source code—is the property of {$hOwner} or its licensors and is protected by applicable Philippine and international intellectual property laws. Any reproduction, distribution, adaptation, framing, or commercial reuse without prior written consent is strictly prohibited.</p>

<h2>4. Accuracy &amp; Availability Disclaimer</h2>
<p>We strive to ensure uninterrupted access to our online services. However, {$hHotel} cannot guarantee that the website will be free from temporary downtime, scheduled maintenance, typographical errors, or technical interruptions caused by third-party networks or payment providers.</p>

<h2>5. Third-Party Links &amp; Services</h2>
<p>This site may link to external websites, maps, video hosts, social media platforms, or secure payment gateways. These third-party services operate independently and are governed by their own terms and privacy policies. {$hHotel} assumes no responsibility for the content, availability, or practices of external sites.</p>

<h2>6. Governing Law &amp; Jurisdiction</h2>
<p>This Legal Notice and your use of this website are governed by the laws of the <strong>Republic of the Philippines</strong>. Any dispute arising in connection with this website shall be submitted to the exclusive jurisdiction of the competent courts of <strong>General Santos City, South Cotabato, Philippines</strong>, unless otherwise required by mandatory consumer protection law.</p>

<h2>7. Contact</h2>
<p>For legal inquiries, copyright concerns, or official correspondence, please contact us at <a href="mailto:{$hEmail}">{$hEmail}</a> or call {$phoneLine}.</p>
HTML;

    $privacyPolicyHtml = <<<HTML
<p class="lead">At <strong>{$hHotel}</strong>, we respect your privacy and are committed to safeguarding personal information in accordance with the <strong>Data Privacy Act of 2012 (Republic Act No. 10173)</strong> and its Implementing Rules and Regulations. This Privacy Policy explains how we collect, use, store, protect, and share your personal data when you visit our website, use our mobile app, or stay with us. <em>Last updated: {$updatedDate}.</em></p>

<h2>1. Personal Information Controller</h2>
<ul>
    <li><strong>Entity:</strong> {$hOwner} ({$hHotel})</li>
    <li><strong>Address:</strong> {$hAddress}</li>
    <li><strong>Data Privacy Contact / Email:</strong> <a href="mailto:{$hEmail}">{$hEmail}</a></li>
    <li><strong>Telephone / Mobile:</strong> {$phoneLine}</li>
</ul>

<h2>2. Information We Collect</h2>
<ul>
    <li><strong>Reservation &amp; Stay Details:</strong> Full name, email address, phone number, mailing address, check-in and check-out dates, room preferences, number of guests (including children’s ages), and special requests.</li>
    <li><strong>Pre-Check-In &amp; Identity Verification:</strong> Government-issued ID details and optional front/back ID images uploaded through our mobile app or presented at the front desk to comply with hotel guest registration and local security requirements.</li>
    <li><strong>Guest Account Profile:</strong> Name, contact details, encrypted password, optional profile photo, and booking history when you create a guest account.</li>
    <li><strong>Event &amp; Venue Inquiries:</strong> Organization name, event type, expected guest count, preferred date, and contact details when inquiring about weddings, conferences, or functions.</li>
    <li><strong>Contact Form &amp; Communications:</strong> Messages, feedback, reviews, and correspondence sent to our team.</li>
    <li><strong>Technical &amp; Cookie Data:</strong> Essential session and security cookies, browser type, and device preferences necessary to keep the website secure and functional.</li>
</ul>

<h2>3. How &amp; Why We Use Your Data</h2>
<ul>
    <li>To process, confirm, manage, and modify room reservations, venue inquiries, and add-on services (<strong>performance of a contract</strong>).</li>
    <li>To verify guest identity, ensure property safety, and maintain accurate registration and billing records (<strong>legal obligation</strong>).</li>
    <li>To communicate booking confirmations, payment receipts, check-in reminders, and customer support responses.</li>
    <li>To improve our rooms, website usability, mobile experience, and hospitality services (<strong>legitimate interest</strong>).</li>
    <li>To prevent fraud, unauthorized access, and abuse of our booking platform.</li>
</ul>

<h2>4. Data Sharing &amp; Third-Party Processors</h2>
<p>We do <strong>not</strong> sell or rent your personal information. We share personal data only as necessary with trusted service providers under confidentiality obligations—such as our hosting infrastructure, email delivery provider, and authorized payment gateways—or when required by Philippine law, court order, or government authorities.</p>

<h2>5. Data Retention &amp; Security</h2>
<p>We retain personal data only for as long as needed to fulfill the purposes outlined in this policy or as required by Philippine tax, accounting, and hospitality regulations (typically up to <strong>3 years</strong> for inquiries and up to the statutory period for billing/accounting records). Account profiles are kept until you request deletion or delete your account from <em>My Account</em>. We apply technical and organizational safeguards including encrypted connections (HTTPS), hashed passwords, role-based staff access controls, and restricted access to guest identification records.</p>

<h2>6. Cookies &amp; Consent</h2>
<p>Essential cookies required for login sessions, CSRF security, booking selections, and cookie-preference storage are always active. Any optional analytics or third-party media cookies are activated only with your consent and can be managed or withdrawn at any time using the <strong>Cookies</strong> control at the bottom of the page.</p>

<h2>7. Your Rights Under the Data Privacy Act</h2>
<p>As a data subject, you have the right to:</p>
<ul>
    <li>Be informed about how your personal data is collected and processed;</li>
    <li>Request access to your personal information held by us;</li>
    <li>Request correction or updating of inaccurate or outdated records;</li>
    <li>Request erasure or blocking of personal data where legally permissible;</li>
    <li>Object to certain processing activities or withdraw consent;</li>
    <li>Request data portability in a structured, commonly used format; and</li>
    <li>Lodge a complaint with the <strong>National Privacy Commission (NPC)</strong> of the Philippines (<a href="https://www.privacy.gov.ph" target="_blank" rel="noopener">www.privacy.gov.ph</a>) if you believe your privacy rights have been violated.</li>
</ul>

<h2>8. Contact Us</h2>
<p>To exercise your data privacy rights or ask questions about this policy, email us at <a href="mailto:{$hEmail}">{$hEmail}</a>, call {$phoneLine}, or write to {$hAddress}.</p>
HTML;

    $bookingConditionsHtml = <<<HTML
<p class="lead">These Booking Conditions govern all room reservations, add-on services, and stays booked directly through the official <strong>{$hHotel}</strong> website, mobile app, or reservations desk. By submitting a booking, you agree to these conditions. <em>Last updated: {$updatedDate}.</em></p>

<h2>1. Reservations &amp; Confirmation</h2>
<ul>
    <li>All reservations are subject to room availability and acceptance by {$hHotel}.</li>
    <li>A reservation is confirmed once you receive an official booking reference and confirmation email (and, where applicable, once required payment or deposit has been cleared).</li>
    <li>Guests making a booking must be at least <strong>18 years old</strong> and legally capable of entering into a binding agreement.</li>
    <li>Please review your confirmation email immediately and notify us right away if any detail (dates, guest count, room type, or name) needs correction.</li>
</ul>

<h2>2. Rates, Taxes &amp; Fees</h2>
<ul>
    <li>Room rates are quoted per stay in the selected currency and include applicable <strong>VAT</strong> unless stated otherwise.</li>
    <li>Any applicable local tourist taxes, service charges, mandatory cleaning fees, or optional add-ons (breakfast, parking, extra bed, airport transfer, activities) are itemized transparently before you confirm payment.</li>
    <li>Seasonal, holiday, and promotional discounts apply strictly to the qualifying dates and room types displayed at booking and cannot be combined unless explicitly stated.</li>
</ul>

<h2>3. Payment &amp; Deposits</h2>
<ul>
    <li>Payment terms depend on the rate plan selected (pay now online, partial deposit, or pay at the hotel).</li>
    <li>Online payments are processed securely through authorized payment partners. {$hHotel} never stores full card numbers on its servers.</li>
    <li>For pay-at-hotel bookings, full settlement is due upon check-in or check-out using accepted payment methods (cash, major cards, or approved e-wallets).</li>
</ul>

<h2>4. Check-In, Check-Out &amp; Identification</h2>
<ul>
    <li>Standard check-in and check-out times are displayed on your booking summary and confirmation email.</li>
    <li>Early check-in and late check-out are subject to availability and may incur additional charges.</li>
    <li>All adult guests are required to present a <strong>valid government-issued photo ID</strong> (or passport for foreign nationals) at check-in, or complete ID verification via our mobile pre-check-in feature.</li>
</ul>

<h2>5. Modifications, Cancellations &amp; No-Shows</h2>
<ul>
    <li>Cancellation and refund rules vary by rate plan and are displayed clearly beside each offer before you book:
        <ul>
            <li><strong>Flexible Rates:</strong> Free cancellation or modification is permitted up to the deadline stated on your offer and confirmation summary.</li>
            <li><strong>Non-Refundable / Promotional Rates:</strong> Bookings are final and non-refundable; changes may not be permitted or may incur fees.</li>
        </ul>
    </li>
    <li>Late cancellations or <strong>no-shows</strong> (failure to arrive on the scheduled check-in date without prior notice) may be charged up to the full booking amount according to your selected offer’s terms.</li>
    <li>Approved refunds are returned via the original payment method and may take several business days depending on your bank or payment provider.</li>
    <li>Booking extensions and room transfers are subject to availability and prevailing room rates.</li>
</ul>

<h2>6. Children, Extra Beds &amp; Occupancy</h2>
<ul>
    <li>Maximum occupancy limits vary by room type and must be observed for comfort and safety.</li>
    <li>Please accurately declare the number of adults and children (including ages) during booking so appropriate bedding and pricing are calculated.</li>
</ul>

<h2>7. House Rules, Conduct &amp; Damages</h2>
<ul>
    <li>Guests are expected to respect quiet hours, fellow guests, hotel staff, and property facilities.</li>
    <li>Smoking is permitted only in designated areas. Unapproved smoking inside non-smoking rooms may result in a specialized cleaning fee.</li>
    <li>Pets are allowed only in designated pet-friendly rooms/policies with prior notice and applicable fees.</li>
    <li>Guests are responsible for any loss, breakage, or damage caused to hotel rooms or property during their stay beyond normal wear and tear.</li>
</ul>

<h2>8. Special Requests &amp; Force Majeure</h2>
<p>Special requests (e.g., high floor, connecting rooms, bed configuration, early arrival) are noted gladly but cannot be guaranteed. {$hHotel} shall not be liable for inability to perform a reservation due to events beyond its reasonable control (natural disasters, severe typhoons, government restrictions, power outages, or civil emergencies), in which case we will work with guests in good faith on rebooking or fair resolution.</p>

<h2>9. Contact Reservations</h2>
<p>For modifications, cancellations, or booking assistance, reach us at <a href="mailto:{$hEmail}">{$hEmail}</a> or call {$phoneLine}.</p>
HTML;

    $termsConditionsHtml = <<<HTML
<p class="lead">Welcome to <strong>{$hHotel}</strong>. These Terms &amp; Conditions govern your access to and use of our website, mobile application, guest account portal, and digital hospitality services. By browsing or using our platform, you agree to comply with these terms. <em>Last updated: {$updatedDate}.</em></p>

<h2>1. Acceptance of Terms</h2>
<p>By accessing <strong>{$hHotel}</strong> online or via our mobile app, you confirm that you have read, understood, and agreed to these Terms &amp; Conditions, together with our <strong>Booking Conditions</strong>, <strong>Privacy Policy</strong>, and <strong>Legal Notice</strong>. If you do not agree, please discontinue use of the platform.</p>

<h2>2. Use of Website &amp; Mobile App</h2>
<ul>
    <li>You agree to use our digital platforms solely for lawful hospitality purposes—such as researching accommodations, making genuine reservations, completing pre-check-in, managing your stays, or submitting venue inquiries.</li>
    <li>You must not scrape, reverse-engineer, overload, introduce malicious code, bypass security controls, or attempt unauthorized access to any portion of the system or other guests’ information.</li>
    <li>Automated, fraudulent, speculative, or false reservations are strictly prohibited and may be cancelled without notice.</li>
</ul>

<h2>3. Guest Accounts</h2>
<ul>
    <li>You are responsible for maintaining the confidentiality of your login credentials and for all activity conducted under your account.</li>
    <li>You agree to provide accurate, current, and complete contact and identification details, and to update them when they change.</li>
    <li>Notify us promptly if you suspect unauthorized access to your account. You may close or delete your account at any time from <em>My Account</em>.</li>
</ul>

<h2>4. Bookings, Venues &amp; Pricing</h2>
<p>All room reservations, extensions, cancellations, and payments are governed by our <strong>Booking Conditions</strong>. Event and venue requests (weddings, conferences, banquets, and private functions) are subject to separate written event confirmation, availability, and package terms. While we take care to display accurate pricing and room details, {$hHotel} reserves the right to correct obvious pricing or typographical errors before confirmation.</p>

<h2>5. Pre-Check-In &amp; QR Codes</h2>
<p>Digital pre-check-in tools, uploaded ID images, and QR codes are provided to expedite front-desk arrival. Final check-in remains subject to verification of your original valid ID and compliance with hotel security and registration policies.</p>

<h2>6. Intellectual Property</h2>
<p>All logos, trademarks, images, video slideshows, room descriptions, software features, and visual designs displayed on our website and mobile app belong to {$hOwner} or its licensors. Unauthorized copying, republication, or commercial exploitation is prohibited.</p>

<h2>7. User Reviews &amp; Submissions</h2>
<p>When submitting a guest review, comment, or inquiry, you grant {$hHotel} a non-exclusive, royalty-free right to display and moderate the submission on its digital platforms. Content that is unlawful, defamatory, offensive, misleading, or infringes third-party rights may be removed.</p>

<h2>8. Third-Party Services &amp; Links</h2>
<p>Our platform integrates third-party services such as payment gateways, map providers, and video players. {$hHotel} is not liable for outages, errors, or policy changes on external third-party platforms beyond our direct control.</p>

<h2>9. Limitation of Liability</h2>
<p>To the fullest extent permitted by Philippine law, {$hHotel} shall not be liable for any indirect, incidental, special, or consequential damages arising from your use of, or inability to use, the website or mobile app. Nothing in these terms excludes liability that cannot be excluded under applicable law.</p>

<h2>10. Changes to These Terms</h2>
<p>We may update these Terms &amp; Conditions periodically to reflect operational, legal, or service updates. Revised versions take effect immediately upon publication on this page, indicated by the updated date above.</p>

<h2>11. Governing Law &amp; Disputes</h2>
<p>These Terms &amp; Conditions are governed by the laws of the <strong>Republic of the Philippines</strong>. Any dispute not amicably resolved shall be brought before the proper courts of <strong>General Santos City, South Cotabato, Philippines</strong>.</p>

<h2>12. Contact Us</h2>
<p>Questions about these Terms &amp; Conditions may be directed to:<br>
<strong>{$hHotel}</strong><br>
{$hAddress}<br>
Phone: {$phoneLine}<br>
Email: <a href="mailto:{$hEmail}">{$hEmail}</a></p>
HTML;

    $specs = [
        [
            'name' => 'Legal notice',
            'title' => 'Legal Notice — ' . $hotelName,
            'alias' => 'legal-notice',
            'page_model' => 'page',
            'text' => $legalNoticeHtml,
            'match_models' => ['legal', 'legal_notice'],
            'match_aliases' => ['legal-notice', 'legal', 'mentions-legales'],
            'match_names' => ['Legal notice', 'Legal Notice'],
            'ensure_footer' => true,
        ],
        [
            'name' => 'Privacy policy',
            'title' => 'Privacy Policy — ' . $hotelName,
            'alias' => 'privacy-policy',
            'page_model' => 'privacy',
            'text' => $privacyPolicyHtml,
            'match_models' => ['privacy'],
            'match_aliases' => ['privacy-policy', 'privacy', 'politique-de-confidentialite'],
            'match_names' => ['Privacy policy', 'Privacy Policy'],
            'ensure_footer' => true,
        ],
        [
            'name' => 'Booking conditions',
            'title' => 'Booking Conditions — ' . $hotelName,
            'alias' => 'booking-conditions',
            'page_model' => 'multiresorts_terms',
            'text' => $bookingConditionsHtml,
            'match_models' => ['multiresorts_terms'],
            'match_aliases' => ['booking-conditions', 'conditions-reservation'],
            'match_names' => ['Booking conditions', 'Booking Conditions'],
            'ensure_footer' => true,
        ],
        [
            'name' => 'Terms & Conditions',
            'title' => 'Terms & Conditions — ' . $hotelName,
            'alias' => 'terms-and-conditions',
            'page_model' => 'page',
            'text' => $termsConditionsHtml,
            'match_models' => [],
            'match_aliases' => ['terms-and-conditions', 'terms-conditions', 'terms'],
            'match_names' => ['Terms & Conditions', 'Terms and Conditions', 'Terms & Condisions'],
            'ensure_footer' => true,
        ],
    ];

    $now = time();

    $findExistingPage = static function (\PDO $db, array $spec): ?int {
        if (!empty($spec['match_models'])) {
            $ph = implode(',', array_fill(0, count($spec['match_models']), '?'));
            $stmt = $db->prepare("SELECT id FROM pm_page WHERE page_model IN ($ph) LIMIT 1");
            $stmt->execute($spec['match_models']);
            $id = $stmt->fetchColumn();
            if ($id !== false) {
                return (int) $id;
            }
        }
        if (!empty($spec['match_aliases'])) {
            $ph = implode(',', array_fill(0, count($spec['match_aliases']), '?'));
            $stmt = $db->prepare("SELECT id FROM pm_page WHERE alias IN ($ph) LIMIT 1");
            $stmt->execute($spec['match_aliases']);
            $id = $stmt->fetchColumn();
            if ($id !== false) {
                return (int) $id;
            }
        }
        if (!empty($spec['match_names'])) {
            $ph = implode(',', array_fill(0, count($spec['match_names']), '?'));
            $stmt = $db->prepare("SELECT id FROM pm_page WHERE name IN ($ph) LIMIT 1");
            $stmt->execute($spec['match_names']);
            $id = $stmt->fetchColumn();
            if ($id !== false) {
                return (int) $id;
            }
        }
        return null;
    };

    $aliasTaken = $db->prepare('SELECT 1 FROM pm_page WHERE lang = :lang AND alias = :alias LIMIT 1');
    $insertPage = $db->prepare(
        'INSERT INTO pm_page (id, lang, name, title, alias, robots, text, page_model, article_model, home, checked, `rank`, add_date, edit_date, `system`)
         VALUES (:id, :lang, :name, :title, :alias, :robots, :text, :page_model, :article_model, 0, 1, :rank, :add_date, :edit_date, 0)'
    );
    $updatePage = $db->prepare(
        'UPDATE pm_page
         SET title = :title, text = :text, checked = 1, edit_date = :edit_date
         WHERE id = :id'
    );
    $menuExists = $db->prepare("SELECT 1 FROM pm_menu WHERE item_type = 'page' AND id_item = :page AND footer = 1 LIMIT 1");
    $insertMenu = $db->prepare(
        'INSERT INTO pm_menu (id, lang, name, title, id_parent, item_type, id_item, url, main, footer, checked, `rank`)'
        . " VALUES (:id, :lang, :name, '', NULL, 'page', :page, '', 0, 1, 1, :rank)"
    );

    foreach ($specs as $spec) {
        $existingId = $findExistingPage($db, $spec);

        if ($existingId !== null) {
            $updatePage->execute([
                ':title' => $spec['title'],
                ':text' => $spec['text'],
                ':edit_date' => $now,
                ':id' => $existingId,
            ]);
            $pageId = $existingId;
        } else {
            $pageId = (int) $db->query('SELECT COALESCE(MAX(id), 0) + 1 FROM pm_page')->fetchColumn();
            $pageRank = (int) $db->query('SELECT COALESCE(MAX(`rank`), 0) + 1 FROM pm_page')->fetchColumn();

            foreach ($languages as $language) {
                $langId = (int) $language['id'];
                $alias = $spec['alias'];
                for ($suffix = 2; ; $suffix++) {
                    $aliasTaken->execute([':lang' => $langId, ':alias' => $alias]);
                    if ($aliasTaken->fetchColumn() === false) {
                        break;
                    }
                    $alias = $spec['alias'] . '-' . $suffix;
                }
                $insertPage->execute([
                    ':id' => $pageId,
                    ':lang' => $langId,
                    ':name' => $spec['name'],
                    ':title' => $spec['title'],
                    ':alias' => $alias,
                    ':robots' => 'index,follow',
                    ':text' => $spec['text'],
                    ':page_model' => $spec['page_model'],
                    ':article_model' => '',
                    ':rank' => $pageRank,
                    ':add_date' => $now,
                    ':edit_date' => $now,
                ]);
            }
        }

        if (!empty($spec['ensure_footer'])) {
            $menuExists->execute([':page' => $pageId]);
            if ($menuExists->fetchColumn() === false) {
                $menuId = (int) $db->query('SELECT COALESCE(MAX(id), 0) + 1 FROM pm_menu')->fetchColumn();
                $menuRank = (int) $db->query('SELECT COALESCE(MAX(`rank`), 0) + 1 FROM pm_menu')->fetchColumn();
                foreach ($languages as $language) {
                    $insertMenu->execute([
                        ':id' => $menuId,
                        ':lang' => (int) $language['id'],
                        ':name' => $spec['name'],
                        ':page' => $pageId,
                        ':rank' => $menuRank,
                    ]);
                }
            }
        }
    }
};
