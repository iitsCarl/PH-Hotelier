<?php

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Common\Utils\UrlUtils;

$e = static fn($v): string => HtmlUtils::escape((string) $v);
$venues = is_array($venues ?? null) ? $venues : [];
$categories = is_array($venueCategories ?? null) ? $venueCategories : [];
$timeSlots = is_array($timeSlots ?? null) ? $timeSlots : [];
$eventTypes = is_array($eventTypes ?? null) ? $eventTypes : [];
$setupStyles = is_array($setupStyles ?? null) ? $setupStyles : [];
$cur = (string) ($currencySign ?? '₱');
$flash = is_array($venueFlash ?? null) ? $venueFlash : null;
$old = is_array($venueFormOld ?? null) ? $venueFormOld : [];
$pageUrl = (string) ($myPage->path ?? '/venues');
?>
<section id="page" class="vn-page">

    <?php require_once UrlUtils::getFromTemplate('views/partials/page_header.php', false); ?>

    <style>
        .vn-section {
            padding: 56px 0 84px;
            background: #f6f8f7;
        }
        .vn-filter-card {
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 18px;
            padding: 20px 22px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.05);
            margin-bottom: 30px;
        }
        .vn-filter-card .form-label {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 6px;
        }
        .vn-filter-card .form-control,
        .vn-filter-card .form-select {
            min-height: 44px;
            border-radius: 11px;
            border-color: #e2e8f0;
            background: #f8fafc;
            font-size: 0.9rem;
        }
        .vn-cats {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 24px;
        }
        .vn-cat-pill {
            display: inline-flex;
            align-items: center;
            padding: 7px 16px;
            border-radius: 999px;
            font-size: 0.84rem;
            font-weight: 700;
            text-decoration: none;
            color: #334155;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            transition: all 160ms ease;
        }
        .vn-cat-pill:hover {
            border-color: var(--main-color, #0b7a3e);
            color: var(--main-color, #0b7a3e);
        }
        .vn-cat-pill.is-active {
            background: var(--main-color, #0b7a3e);
            border-color: var(--main-color, #0b7a3e);
            color: #ffffff;
        }
        .vn-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 24px;
        }
        .vn-card {
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, 0.07);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 14px 36px rgba(15, 23, 42, 0.06);
            display: flex;
            flex-direction: column;
            transition: transform 200ms ease, box-shadow 200ms ease;
        }
        .vn-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 22px 48px rgba(15, 23, 42, 0.1);
        }
        .vn-card__media {
            position: relative;
            height: 220px;
            background:
                radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.2), transparent 45%),
                linear-gradient(135deg, var(--main-color, #0b7a3e) 0%, #102a21 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .vn-card__media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .vn-card__placeholder {
            color: rgba(255, 255, 255, 0.8);
            text-align: center;
        }
        .vn-card__placeholder i {
            font-size: 2.6rem;
            display: block;
            margin-bottom: 6px;
        }
        .vn-card__cat {
            position: absolute;
            top: 14px;
            left: 14px;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.94);
            color: #0f172a;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
        }
        .vn-card__status {
            position: absolute;
            top: 14px;
            right: 14px;
            padding: 5px 11px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 800;
            color: #fff;
        }
        .vn-card__status--ok { background: #059669; }
        .vn-card__status--busy { background: #dc2626; }
        .vn-card__body {
            padding: 22px;
            display: flex;
            flex-direction: column;
            flex: 1 1 auto;
        }
        .vn-card__title {
            font-size: 1.25rem;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 8px;
            text-transform: none;
        }
        .vn-card__specs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 14px;
            font-size: 0.82rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 12px;
        }
        .vn-card__specs i {
            color: var(--main-color, #0b7a3e);
            margin-right: 4px;
        }
        .vn-card__desc {
            font-size: 0.88rem;
            line-height: 1.55;
            color: #64748b;
            margin-bottom: 14px;
        }
        .vn-amenities {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 18px;
        }
        .vn-amenity {
            padding: 3px 10px;
            border-radius: 999px;
            background: #f1f5f9;
            color: #334155;
            font-size: 0.72rem;
            font-weight: 600;
        }
        .vn-card__foot {
            margin-top: auto;
            padding-top: 16px;
            border-top: 1px solid rgba(15, 23, 42, 0.07);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .vn-price small {
            display: block;
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            font-weight: 700;
        }
        .vn-price strong {
            font-size: 1.2rem;
            font-weight: 900;
            color: #0f172a;
        }
        .vn-btn-book {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 10px 18px;
            border: 0;
            border-radius: 11px;
            background: var(--main-color, #0b7a3e);
            color: #ffffff;
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform 160ms ease, filter 160ms ease;
        }
        .vn-btn-book:hover {
            filter: brightness(1.08);
            transform: translateY(-1px);
            color: #ffffff;
        }
        .vn-btn-book:disabled {
            background: #94a3b8;
            cursor: not-allowed;
            transform: none;
        }
        .vn-book-panel {
            margin-top: 48px;
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 22px;
            padding: 36px 38px;
            box-shadow: 0 20px 54px rgba(15, 23, 42, 0.07);
        }
        .vn-book-panel__head {
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid rgba(15, 23, 42, 0.08);
        }
        .vn-book-panel__title {
            font-size: 1.45rem;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 4px;
            text-transform: none;
        }
        .vn-book-panel .form-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
        }
        .vn-book-panel .form-control,
        .vn-book-panel .form-select {
            min-height: 46px;
            border-radius: 11px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .vn-book-panel .form-control:focus,
        .vn-book-panel .form-select:focus {
            background: #ffffff;
            border-color: var(--main-color, #0b7a3e);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.14);
        }
        .vn-estimate-box {
            padding: 14px 18px;
            border-radius: 12px;
            background: rgba(16, 185, 129, 0.08);
            border: 1px solid rgba(16, 185, 129, 0.24);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .vn-estimate-box strong {
            font-size: 1.25rem;
            font-weight: 900;
            color: #065f46;
        }
        @media (max-width: 1199.98px) {
            .vn-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 767.98px) {
            .vn-grid { grid-template-columns: 1fr; }
            .vn-book-panel { padding: 24px 20px; }
        }
    </style>

    <div class="vn-section">
        <div class="container">

            <?php if ($flash !== null): ?>
                <div class="alert <?php echo $flash['type'] === 'success' ? 'alert-success' : 'alert-danger'; ?> d-flex align-items-start gap-2 rounded-3 shadow-sm mb-4" role="alert">
                    <i class="fa-light <?php echo $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?> mt-1" aria-hidden="true"></i>
                    <div>
                        <?php if (!empty($flash['reference'])): ?>
                            <div class="fw-bold mb-1">Booking Reference: <span class="font-monospace"><?php echo $e($flash['reference']); ?></span></div>
                        <?php endif; ?>
                        <div><?php echo $e($flash['message'] ?? ''); ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Availability & Capacity Filter Bar -->
            <form method="get" action="<?php echo HtmlUtils::url($pageUrl); ?>" class="vn-filter-card">
                <?php if ($filterCategory !== ''): ?>
                    <input type="hidden" name="category" value="<?php echo $e($filterCategory); ?>">
                <?php endif; ?>
                <div class="row g-3 align-items-end">
                    <div class="col-md-4 col-sm-6">
                        <label for="vn-f-date" class="form-label">Event Date</label>
                        <input type="date" id="vn-f-date" name="date" class="form-control" min="<?php echo date('Y-m-d'); ?>" value="<?php echo $e($filterDate); ?>">
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label for="vn-f-slot" class="form-label">Time Slot</label>
                        <select id="vn-f-slot" name="slot" class="form-select">
                            <?php foreach ($timeSlots as $k => $lbl): ?>
                                <option value="<?php echo $e($k); ?>"<?php echo $filterSlot === $k ? ' selected' : ''; ?>><?php echo $e($lbl); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label for="vn-f-guests" class="form-label">Minimum Guests</label>
                        <input type="number" id="vn-f-guests" name="guests" class="form-control" min="0" step="10" placeholder="e.g. 120" value="<?php echo $filterGuests > 0 ? (int) $filterGuests : ''; ?>">
                    </div>
                    <div class="col-md-2 col-sm-6 d-grid">
                        <button type="submit" class="vn-btn-book justify-content-center" style="min-height:44px;">
                            <i class="fa-light fa-calendar-days" aria-hidden="true"></i> Check
                        </button>
                    </div>
                </div>
            </form>

            <!-- Category Pills -->
            <?php if ($categories !== []): ?>
                <div class="vn-cats">
                    <a href="<?php echo HtmlUtils::url($pageUrl); ?>" class="vn-cat-pill<?php echo $filterCategory === '' ? ' is-active' : ''; ?>">All Venues</a>
                    <?php foreach ($categories as $cat):
                        $qs = http_build_query(array_filter([
                            'category' => $cat,
                            'date' => $filterDate,
                            'slot' => $filterDate !== '' ? $filterSlot : '',
                            'guests' => $filterGuests > 0 ? $filterGuests : '',
                        ]));
                    ?>
                        <a href="<?php echo HtmlUtils::url($pageUrl . ($qs !== '' ? '?' . $qs : '')); ?>" class="vn-cat-pill<?php echo strcasecmp($filterCategory, $cat) === 0 ? ' is-active' : ''; ?>"><?php echo $e($cat); ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Venue Cards Grid -->
            <?php if ($venues === []): ?>
                <div class="vn-book-panel text-center py-5">
                    <i class="fa-light fa-sparkles fa-2x text-muted mb-2"></i>
                    <h3 class="h5 fw-bold">No matching venues found</h3>
                    <p class="text-muted small mb-3">Try lowering the minimum guest count or selecting a different category.</p>
                    <a href="<?php echo HtmlUtils::url($pageUrl); ?>" class="vn-btn-book">View all venues</a>
                </div>
            <?php else: ?>
                <div class="vn-grid">
                    <?php foreach ($venues as $v):
                        $isBooked = !empty($v['is_booked']);
                        $half = (float) ($v['price_half_day'] ?? 0);
                        $full = (float) ($v['price_full_day'] ?? 0);
                        $descText = trim(strip_tags((string) ($v['description'] ?? '')));
                        if (mb_strlen($descText) > 150) {
                            $descText = mb_substr($descText, 0, 147) . '…';
                        }
                    ?>
                        <article class="vn-card">
                            <div class="vn-card__media">
                                <?php if (!empty($v['photo'])): ?>
                                    <img src="<?php echo HtmlUtils::url($v['photo']); ?>" alt="<?php echo $e($v['title']); ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="vn-card__placeholder">
                                        <i class="fa-light fa-sparkles" aria-hidden="true"></i>
                                        <span class="small fw-bold"><?php echo $e($v['category']); ?></span>
                                    </div>
                                <?php endif; ?>
                                <span class="vn-card__cat"><?php echo $e($v['category']); ?></span>
                                <?php if ($filterDate !== ''): ?>
                                    <span class="vn-card__status <?php echo $isBooked ? 'vn-card__status--busy' : 'vn-card__status--ok'; ?>">
                                        <?php echo $isBooked ? 'Reserved' : 'Available'; ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="vn-card__body">
                                <h2 class="vn-card__title"><?php echo $e($v['title']); ?></h2>
                                <div class="vn-card__specs">
                                    <span><i class="fa-light fa-users" aria-hidden="true"></i><?php echo (int) $v['capacity_seated']; ?> seated</span>
                                    <?php if ((int) $v['capacity_standing'] > 0): ?>
                                        <span><?php echo (int) $v['capacity_standing']; ?> standing</span>
                                    <?php endif; ?>
                                    <?php if ((int) $v['area_sqm'] > 0): ?>
                                        <span><?php echo (int) $v['area_sqm']; ?> sqm</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($descText !== ''): ?>
                                    <p class="vn-card__desc"><?php echo $e($descText); ?></p>
                                <?php endif; ?>
                                <?php if (!empty($v['amenity_list'])): ?>
                                    <div class="vn-amenities">
                                        <?php foreach (array_slice($v['amenity_list'], 0, 4) as $am): ?>
                                            <span class="vn-amenity"><?php echo $e($am); ?></span>
                                        <?php endforeach; ?>
                                        <?php if (count($v['amenity_list']) > 4): ?>
                                            <span class="vn-amenity">+<?php echo count($v['amenity_list']) - 4; ?> more</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="vn-card__foot">
                                    <div class="vn-price">
                                        <small>Full day rate</small>
                                        <strong><?php echo $e($cur . number_format($full, 0)); ?></strong>
                                    </div>
                                    <button
                                        type="button"
                                        class="vn-btn-book"
                                        data-vn-select="<?php echo (int) $v['id']; ?>"
                                        data-vn-title="<?php echo $e($v['title']); ?>"
                                        data-vn-full="<?php echo $full; ?>"
                                        data-vn-half="<?php echo $half > 0 ? $half : round($full * 0.65, 2); ?>"
                                        <?php echo $isBooked ? 'disabled' : ''; ?>
                                    >
                                        <span><?php echo $isBooked ? 'Unavailable' : 'Book Venue'; ?></span>
                                        <?php if (!$isBooked): ?><i class="fa-light fa-arrow-right" aria-hidden="true"></i><?php endif; ?>
                                    </button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Event Venue Reservation Form -->
            <?php if ($venues !== []): ?>
                <div class="vn-book-panel" id="venue-book">
                    <div class="vn-book-panel__head">
                        <h2 class="vn-book-panel__title">Reserve an Event Venue</h2>
                        <p class="text-muted small mb-0">Submit your preferred date, setup, and guest count. Our events coordinator will follow up with a customized quotation.</p>
                    </div>

                    <form method="post" action="<?php echo HtmlUtils::url($pageUrl); ?>" id="vn-booking-form">
                        <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">

                        <div class="row g-3 g-md-4">
                            <div class="col-md-6">
                                <label for="vn-venue" class="form-label">Select Venue *</label>
                                <select id="vn-venue" name="id_venue" class="form-select" required>
                                    <option value="">Choose a venue…</option>
                                    <?php foreach ($venues as $v):
                                        $selId = (int) ($old['id_venue'] ?? 0);
                                        $half = (float) ($v['price_half_day'] ?? 0);
                                        $full = (float) ($v['price_full_day'] ?? 0);
                                    ?>
                                        <option
                                            value="<?php echo (int) $v['id']; ?>"
                                            data-full="<?php echo $full; ?>"
                                            data-half="<?php echo $half > 0 ? $half : round($full * 0.65, 2); ?>"
                                            <?php echo $selId === (int) $v['id'] ? ' selected' : ''; ?>
                                        >
                                            <?php echo $e($v['title'] . ' (' . (int) $v['capacity_seated'] . ' seated · ' . $cur . number_format($full, 0) . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="vn-event-type" class="form-label">Event Type *</label>
                                <select id="vn-event-type" name="event_type" class="form-select" required>
                                    <?php foreach ($eventTypes as $et): ?>
                                        <option value="<?php echo $e($et); ?>"<?php echo ($old['event_type'] ?? '') === $et ? ' selected' : ''; ?>><?php echo $e($et); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="vn-date" class="form-label">Event Date *</label>
                                <input type="date" id="vn-date" name="event_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" value="<?php echo $e($old['event_date'] ?? $filterDate); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label for="vn-slot" class="form-label">Time Slot *</label>
                                <select id="vn-slot" name="time_slot" class="form-select" required>
                                    <?php $selSlot = (string) ($old['time_slot'] ?? $filterSlot);
                                    foreach ($timeSlots as $k => $lbl): ?>
                                        <option value="<?php echo $e($k); ?>"<?php echo $selSlot === $k ? ' selected' : ''; ?>><?php echo $e($lbl); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="vn-guests" class="form-label">Guests *</label>
                                <input type="number" id="vn-guests" name="guests" class="form-control" min="1" value="<?php echo $e($old['guests'] ?? ($filterGuests > 0 ? $filterGuests : 50)); ?>" required>
                            </div>
                            <div class="col-md-2">
                                <label for="vn-setup" class="form-label">Setup Style</label>
                                <select id="vn-setup" name="setup_style" class="form-select">
                                    <?php foreach ($setupStyles as $ss): ?>
                                        <option value="<?php echo $e($ss); ?>"<?php echo ($old['setup_style'] ?? '') === $ss ? ' selected' : ''; ?>><?php echo $e($ss); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="vn-name" class="form-label">Full Name *</label>
                                <input type="text" id="vn-name" name="client_name" class="form-control" value="<?php echo $e($old['client_name'] ?? ''); ?>" placeholder="Your name" required>
                            </div>
                            <div class="col-md-4">
                                <label for="vn-email" class="form-label">Email Address *</label>
                                <input type="email" id="vn-email" name="client_email" class="form-control" value="<?php echo $e($old['client_email'] ?? ''); ?>" placeholder="you@example.com" required>
                            </div>
                            <div class="col-md-4">
                                <label for="vn-phone" class="form-label">Phone Number *</label>
                                <input type="tel" id="vn-phone" name="client_phone" class="form-control" value="<?php echo $e($old['client_phone'] ?? ''); ?>" placeholder="+63 9XX XXX XXXX" required>
                            </div>

                            <div class="col-md-4">
                                <label for="vn-company" class="form-label">Company / Organization</label>
                                <input type="text" id="vn-company" name="company" class="form-control" value="<?php echo $e($old['company'] ?? ''); ?>" placeholder="Optional">
                            </div>
                            <div class="col-md-8">
                                <label for="vn-notes" class="form-label">Special Requests / Catering Notes</label>
                                <input type="text" id="vn-notes" name="notes" class="form-control" value="<?php echo $e($old['notes'] ?? ''); ?>" placeholder="Stage decor, AV needs, buffet menu preferences…">
                            </div>

                            <div class="col-12">
                                <div class="vn-estimate-box">
                                    <div>
                                        <div class="small fw-bold text-uppercase" style="color:#047857;letter-spacing:.06em;">Estimated Venue Rate</div>
                                        <div class="small text-muted">Final quote confirmed after catering &amp; AV review</div>
                                    </div>
                                    <strong id="vn-estimate-val"><?php echo $e($cur . '0'); ?></strong>
                                </div>
                            </div>

                            <div class="col-12 text-end">
                                <button type="submit" class="vn-btn-book px-4 py-3">
                                    <i class="fa-light fa-circle-check" aria-hidden="true"></i>
                                    <span>Submit Venue Reservation</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<script>
(function () {
    var venueSelect = document.getElementById('vn-venue');
    var slotSelect = document.getElementById('vn-slot');
    var estEl = document.getElementById('vn-estimate-val');
    var currency = <?php echo json_encode($cur); ?>;

    function updateEstimate() {
        if (!venueSelect || !slotSelect || !estEl) return;
        var opt = venueSelect.options[venueSelect.selectedIndex];
        if (!opt || !opt.value) {
            estEl.textContent = currency + '0';
            return;
        }
        var full = parseFloat(opt.getAttribute('data-full') || '0');
        var half = parseFloat(opt.getAttribute('data-half') || '0');
        var val = slotSelect.value === 'full_day' ? full : half;
        estEl.textContent = currency + val.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    }

    if (venueSelect) venueSelect.addEventListener('change', updateEstimate);
    if (slotSelect) slotSelect.addEventListener('change', updateEstimate);
    updateEstimate();

    document.querySelectorAll('[data-vn-select]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!venueSelect) return;
            venueSelect.value = btn.getAttribute('data-vn-select') || '';
            updateEstimate();
            var panel = document.getElementById('venue-book');
            if (panel) {
                panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
})();
</script>
