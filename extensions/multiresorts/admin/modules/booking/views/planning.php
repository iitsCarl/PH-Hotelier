<?php

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Extensions\Multiresorts\Admin\Bookings\Planning;
use DevCarl\Extensions\Multiresorts\Pricing\Stay;

debug_backtrace() || die('Direct access not permitted');

$text = static function ($key, $fallback) use ($adminContext) {
    $value = $adminContext->texts[$key] ?? '';
    return is_string($value) && $value !== '' ? $value : $fallback;
};
$e = static function ($value) {
    return HtmlUtils::escape((string) $value);
};
$format = $planningFormat;
$screenUrl = static function (array $params) use ($planningHotelId, $planningFirst, $planningLength) {
    return 'module=booking&view=planning&' . http_build_query($params + ['hotel' => $planningHotelId, 'from' => $planningFirst, 'days' => $planningLength]);
};
$weekdayMini = $format->weekdays('EEEEEE');
$toneLabels = [
    Planning::CONFIRMED => $text('MR_TONE_CONFIRMED', 'Confirmed, to come'),
    Planning::IN_HOUSE => $text('MR_TONE_INHOUSE', 'In house'),
    Planning::DEPARTED => $text('MR_TONE_DEPARTED', 'Departed'),
    Planning::REQUEST => $text('MR_TONE_REQUEST', 'Request to confirm'),
    Planning::AWAITING => $text('MR_TONE_AWAITING', 'Awaiting payment'),
    Planning::EXTERNAL => $text('MR_TONE_EXTERNAL', 'Stay of a platform')
];
$platformLabels = ['airbnb' => 'Airbnb', 'booking' => 'Booking.com', 'vrbo' => 'Vrbo / Abritel', 'google' => 'Google Agenda', 'other' => $text('MR_ICAL_PLATFORM_OTHER', 'Other platform')];
// Name shown for a booking: a stay of a platform without a guest name shows its platform.
$shownName = static function (array $entry) use ($platformLabels): string {
    return $entry['name'] !== '' ? $entry['name'] : ($platformLabels[$entry['platform']] ?? $entry['reference']);
};
$nights = static function (int $count) use ($text) {
    return sprintf($count > 1 ? $text('MR_NIGHTS', '%d nights') : $text('MR_NIGHT', '%d night'), $count);
};
$people = static function (int $adults, int $children) use ($text) {
    return sprintf($text('MR_GUESTS_ADULTS', '%d adult(s)'), $adults)
        . ($children > 0 ? ', ' . sprintf($text('MR_PARTICIPANT_CHILDREN', '%d child(ren)'), $children) : '');
};
$bookingUrl = static function (int $id) {
    return 'module=booking&view=form&id=' . $id;
};
$days = $planning['days'];
$dayCount = count($days);

// Rows of the grid: months, days, occupancy, arrivals and departures, then
// each room type followed by its rooms and its bookings to place.
$rowCount = 4;
foreach ($planning['rooms'] as $type) {
    $rowCount += 1 + count($type['units']) + count($type['unplaced']);
}

$bar = static function (array $bar, int $row) use ($e, $text, $format, $toneLabels, $platformLabels, $shownName, $nights, $people, $bookingUrl, $planningCanMove) {
    $classes = 'mr-pl-bar is-' . $bar['tone']
        . ($bar['external'] ? ' is-' . preg_replace('/[^a-z]/', '', $bar['platform']) : '')
        . ($bar['conflict'] ? ' is-conflict' : '')
        . ($bar['cutStart'] ? ' is-cut-start' : '')
        . ($bar['cutEnd'] ? ' is-cut-end' : '')
        . ($bar['balance'] > 0 && in_array($bar['tone'], [Planning::IN_HOUSE, Planning::DEPARTED], true) ? ' is-unpaid' : '');
    $dates = $format->range($bar['arrival'], $bar['departure']);
    $name = $shownName($bar);
    $status = $bar['external'] ? sprintf($text('MR_IMPORTED_FROM', 'Imported from %s'), $platformLabels[$bar['platform']] ?? $bar['platform']) : $toneLabels[$bar['tone']];
    $conflict = $bar['conflict'] ? $text('MR_PLANNING_CONFLICT', 'Conflict: its room is taken by another stay over these dates.') : '';
    $label = $name . ' · ' . $bar['reference'] . ' · ' . $dates . ' (' . $nights($bar['nights']) . ') · ' . $status . ($conflict !== '' ? ' · ' . $conflict : '');

    // A stay of a platform keeps the room of its calendar.
    return '<a class="' . $classes . '" href="' . $e($bookingUrl($bar['booking'])) . '"'
        . ' style="grid-row:' . $row . ';grid-column:' . (2 + $bar['start']) . ' / ' . (3 + $bar['end']) . '" data-row="' . $row . '"'
        . ($planningCanMove && !$bar['external'] ? ' draggable="true"' : '')
        . ' data-line="' . $bar['line'] . '" data-booking="' . $bar['booking'] . '" data-room="' . $bar['room'] . '"'
        . ' data-unit="' . ($bar['unit'] ?? '') . '" data-arrival="' . $e($bar['arrival']) . '" data-departure="' . $e($bar['departure']) . '"'
        . ' data-tip-name="' . $e($name) . '" data-tip-reference="' . $e($bar['reference']) . '"'
        . ' data-tip-status="' . $e($status) . '" data-tip-tone="' . $e($bar['tone']) . '"'
        . ' data-tip-dates="' . $e($dates . ' · ' . $nights($bar['nights'])) . '"'
        // The platforms give neither the guests nor the amounts of their stays.
        . ' data-tip-guests="' . $e($bar['external'] && $bar['adults'] === 0 ? '' : $people($bar['adults'], $bar['children'])) . '"'
        . ' data-tip-total="' . $e($bar['external'] ? '' : sprintf($text('MR_TIP_TOTAL', 'Total: %s'), $format->cents($bar['total']))) . '"'
        . ' data-tip-balance="' . $e($bar['balance'] > 0 ? sprintf($text('MR_TIP_BALANCE', 'Balance: %s'), $format->cents($bar['balance'])) : '') . '"'
        . ' data-tip-conflict="' . $e($conflict) . '"'
        . ' aria-label="' . $e($label) . '">'
        . ($bar['conflict'] ? '<i class="fa-light fa-triangle-exclamation mr-pl-bar__conflict" aria-hidden="true"></i>' : '')
        . '<span class="mr-pl-bar__name">' . $e($name) . '</span>'
        . ($bar['balance'] > 0 && in_array($bar['tone'], [Planning::IN_HOUSE, Planning::DEPARTED], true)
            ? '<i class="fa-light fa-coins mr-pl-bar__due" aria-hidden="true"></i>' : '')
        . '</a>';
};

$contentHeaderActions = '';
if (count($planningHotels) > 1) {
    $options = '';
    foreach ($planningHotels as $hotelId => $hotelTitle) {
        $options .= '<option value="' . (int) $hotelId . '"' . ($hotelId === $planningHotelId ? ' selected' : '') . '>' . $e($hotelTitle) . '</option>';
    }
    $contentHeaderActions .= '<form method="get" action="" class="d-flex align-items-center gap-2" data-mr-autosubmit>'
        . '<input type="hidden" name="module" value="booking"><input type="hidden" name="view" value="planning">'
        . '<input type="hidden" name="from" value="' . $e($planningFirst) . '"><input type="hidden" name="days" value="' . (int) $planningLength . '">'
        . '<label class="text-muted small text-nowrap" for="mr-hotel">' . $e($text('MR_HOTEL', 'Hotel')) . '</label>'
        . '<select id="mr-hotel" name="hotel" class="form-select">' . $options . '</select></form>';
}
$contentHeaderActions .= ' <a class="btn btn-outline-secondary" href="module=booking&amp;view=list"><i class="fa-light fa-fw fa-list"></i><span class="d-none d-sm-inline-block"> '
    . $e($text('MR_BOOKINGS_LIST', 'List')) . '</span></a>';
$step = max(7, intdiv($planningLength, 2));
?>
<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5 mr-planning-screen">
            <?php
            $contentHeaderTitle = $text('MR_PLANNING', 'Planning') . ($planningHotelId > 0 ? ' · ' . ($planningHotels[$planningHotelId] ?? '') : '');
            $contentHeaderIcon = 'calendar-days';
            $contentHeaderSubtitle = '';
            require SYSBASE . PMS_ADMIN_FOLDER . '/views/partials/content_header.php';
            ?>

            <?php if ($planningHotelId === 0): ?>
                <div class="alert alert-info"><?php echo $e($text('MR_NO_HOTEL_RATES', 'No hotel is assigned to your account.')); ?></div>
            <?php elseif ($planning['rooms'] === []): ?>
                <div class="alert alert-info"><?php echo $e($text('MR_NO_ROOMS', 'This hotel has no room yet.')); ?></div>
            <?php else: ?>

            <?php if ($planningDesk['arrivals'] !== [] || $planningDesk['departures'] !== [] || $planningDesk['inhouse'] > 0): ?>
                <section class="mr-desk mb-3" aria-label="<?php echo $e($format->dayDate($planningToday)); ?>">
                    <?php foreach ([
                        'arrivals' => ['fa-arrow-right-to-bracket', $text('MR_TODAY_ARRIVALS', 'Checking in today')],
                        'departures' => ['fa-arrow-right-from-bracket', $text('MR_TODAY_DEPARTURES', 'Checking out today')]
                    ] as $list => [$icon, $title]): ?>
                        <div class="mr-desk__list">
                            <h2 class="h6 mb-2"><i class="fa-light fa-fw <?php echo $icon; ?>" aria-hidden="true"></i> <?php echo $e($title); ?> <span class="badge rounded-pill bg-light text-dark"><?php echo count($planningDesk[$list]); ?></span></h2>
                            <?php if ($planningDesk[$list] === []): ?>
                                <p class="text-muted small mb-0"><?php echo $e($text('MR_NONE_TODAY', 'None today.')); ?></p>
                            <?php else: ?>
                                <ul class="list-unstyled mb-0">
                                    <?php foreach ($planningDesk[$list] as $entry): ?>
                                        <li class="mr-desk__item">
                                            <span class="mr-pl-dot is-<?php echo $e($entry['tone']); ?>" title="<?php echo $e($toneLabels[$entry['tone']]); ?>"></span>
                                            <div class="flex-fill">
                                                <a href="<?php echo $e($bookingUrl($entry['booking'])); ?>" class="fw-semibold"><?php echo $e($shownName($entry)); ?></a>
                                                <span class="text-muted small"><?php echo $e($entry['reference']); ?></span>
                                                <div class="small text-muted"><?php echo $e(implode(', ', $entry['rooms']) . ($entry['tone'] === Planning::EXTERNAL && $entry['adults'] === 0 ? '' : ' · ' . $people($entry['adults'], $entry['children'])) . ' · ' . $nights($entry['nights'])); ?></div>
                                            </div>
                                            <?php if ($entry['tone'] === Planning::EXTERNAL): ?>
                                                <span class="mr-platform mr-platform-<?php echo $e($entry['platform']); ?>"><?php echo $e($platformLabels[$entry['platform']] ?? $entry['platform']); ?></span>
                                            <?php elseif ($entry['balance'] > 0): ?>
                                                <span class="badge bg-danger" title="<?php echo $e($text('MR_BALANCE', 'Balance')); ?>"><?php echo $e(sprintf($text('MR_TO_COLLECT', 'To collect: %s'), $format->cents($entry['balance']))); ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-success"><?php echo $e($text('MR_PAYMENT_STATUS_PAID', 'Paid')); ?></span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <div class="mr-desk__count">
                        <strong><?php echo (int) $planningDesk['inhouse']; ?></strong>
                        <span class="small text-muted"><?php echo $e($text('MR_IN_HOUSE_BOOKINGS', 'bookings in house')); ?></span>
                    </div>
                </section>
            <?php endif; ?>

            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <div class="btn-group" role="group">
                    <a class="btn btn-sm btn-outline-secondary" href="<?php echo $e($screenUrl(['from' => Stay::addDays($planningFirst, -$step)])); ?>" title="<?php echo $e($text('MR_EARLIER', 'Earlier')); ?>"><i class="fa-light fa-fw fa-chevron-left"></i></a>
                    <a class="btn btn-sm btn-outline-secondary" href="<?php echo $e($screenUrl(['from' => Stay::addDays($planningToday, -2)])); ?>"><?php echo $e($text('MR_TODAY', 'Today')); ?></a>
                    <a class="btn btn-sm btn-outline-secondary" href="<?php echo $e($screenUrl(['from' => Stay::addDays($planningFirst, $step)])); ?>" title="<?php echo $e($text('MR_LATER', 'Later')); ?>"><i class="fa-light fa-fw fa-chevron-right"></i></a>
                </div>
                <h2 class="h5 mb-0 mx-2"><?php echo $e($format->range($planningFirst, Stay::addDays($planningFirst, $dayCount - 1))); ?></h2>
                <input type="date" class="form-control form-control-sm w-auto" value="<?php echo $e($planningFirst); ?>" data-mr-goto="<?php echo $e($screenUrl(['from' => '__DATE__'])); ?>" aria-label="<?php echo $e($text('MR_GO_TO_DATE', 'Go to a date')); ?>">
                <?php if ($planningCanMove): ?>
                    <a class="btn btn-sm btn-primary ms-auto" href="module=booking&amp;view=edit&amp;hotel=<?php echo (int) $planningHotelId; ?>"><i class="fa-light fa-fw fa-plus"></i> <?php echo $e($text('MR_NEW_BOOKING', 'New booking')); ?></a>
                <?php endif; ?>
                <div class="btn-group<?php echo $planningCanMove ? '' : ' ms-auto'; ?>" role="group" aria-label="<?php echo $e($text('MR_PERIOD_SHOWN', 'Period shown')); ?>">
                    <?php foreach (Planning::LENGTHS as $length): ?>
                        <a class="btn btn-sm btn-outline-secondary<?php echo $length === $planningLength ? ' active' : ''; ?>"<?php echo $length === $planningLength ? ' aria-current="true"' : ''; ?> href="<?php echo $e($screenUrl(['days' => $length])); ?>"><?php echo $e($text('MR_DAYS_' . $length, $length . ' days')); ?></a>
                    <?php endforeach; ?>
                </div>
                <?php if ($adminContext->can('hotel', 'edit')): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="module=hotel&amp;view=calendars&amp;hotel=<?php echo (int) $planningHotelId; ?>"><i class="fa-light fa-fw fa-calendar"></i> <?php echo $e($text('MR_HOTEL_CALENDARS', 'Calendars')); ?></a>
                <?php endif; ?>
            </div>

            <ul class="mr-pl-legend list-inline small mb-2">
                <?php foreach ($toneLabels as $tone => $toneLabel): ?>
                    <li class="list-inline-item"><span class="mr-pl-dot is-<?php echo $e($tone); ?>"></span> <?php echo $e($toneLabel); ?></li>
                <?php endforeach; ?>
                <li class="list-inline-item"><span class="mr-pl-dot mr-pl-dot--blocked"></span> Blocked (Cleaning / Maintenance)</li>
                <li class="list-inline-item"><i class="fa-light fa-coins text-danger" aria-hidden="true"></i> <?php echo $e($text('MR_BALANCE_TO_COLLECT', 'Balance to collect')); ?></li>
                <?php if ($planningCanMove): ?>
                    <li class="list-inline-item text-muted"><i class="fa-light fa-arrows-up-down" aria-hidden="true"></i> <?php echo $e($text('MR_PLANNING_MOVE_NOTICE', 'Drag a booking to another room of the same type to move it.')); ?></li>
                    <li class="list-inline-item text-muted"><i class="fa-light fa-plus" aria-hidden="true"></i> <?php echo $e(!empty($planningCanBlock) ? 'Click and drag free days to book or block dates.' : $text('MR_PLANNING_NEW_NOTICE', 'Click and drag over free days of a room to book it.')); ?></li>
                <?php endif; ?>
            </ul>

            <div class="alert-container">
                <div class="alert alert-success alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-warning alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-danger alert-dismissible fade show" role="alert"></div>
            </div>

            <div class="mr-planning is-<?php echo (int) $planningLength; ?>" data-mr-planning data-csrf="<?php echo $e($csrf_token); ?>" data-xhr="<?php echo $e($planningXhr); ?>"
                 data-first="<?php echo $e($planningFirst); ?>" data-days="<?php echo (int) $dayCount; ?>" data-locale="<?php echo $e(str_replace('_', '-', $format->locale())); ?>"
                 data-can-block="<?php echo !empty($planningCanBlock) ? '1' : '0'; ?>"
                 <?php if ($planningCanMove): ?>data-new-url="<?php echo $e('module=booking&view=edit&hotel=' . $planningHotelId . '&room=__ROOM__&unit=__UNIT__&arrival=__ARRIVAL__&departure=__DEPARTURE__'); ?>" data-text-new="<?php echo $e($text('MR_NEW_BOOKING', 'New booking')); ?>"<?php endif; ?>
                 data-text-taken="<?php echo $e($text('MR_ERROR_ROOM_TAKEN', 'This room is already booked over these dates.')); ?>"
                 data-text-error="<?php echo $e($text('MR_ERROR_SAVE', 'The changes could not be saved.')); ?>">
                <div class="mr-planning__scroll admin-scroll">
                    <div class="mr-planning__grid" style="--mr-days:<?php echo $dayCount; ?>;grid-template-rows:repeat(<?php echo $rowCount; ?>, auto)">
                        <?php foreach ($days as $index => $day): ?>
                            <div class="mr-pl-col<?php echo $day['weekend'] ? ' is-weekend' : ''; ?><?php echo $day['today'] ? ' is-today' : ''; ?>" style="grid-column:<?php echo 2 + $index; ?>" aria-hidden="true"></div>
                        <?php endforeach; ?>

                        <div class="mr-pl-corner" style="grid-row:1 / 3"></div>
                        <?php foreach ($planning['months'] as $month): ?>
                            <div class="mr-pl-month" style="grid-row:1;grid-column:<?php echo 2 + $month['start']; ?> / span <?php echo $month['span']; ?>"><span><?php echo $e($month['span'] >= 4 ? $format->month($month['month']) : $format->monthShort($month['month'] . '-01')); ?></span></div>
                        <?php endforeach; ?>
                        <?php foreach ($days as $index => $day): ?>
                            <div class="mr-pl-day<?php echo $day['weekend'] ? ' is-weekend' : ''; ?><?php echo $day['today'] ? ' is-today' : ''; ?>" style="grid-row:2;grid-column:<?php echo 2 + $index; ?>" title="<?php echo $e($format->dayDate($day['date'])); ?>">
                                <span class="mr-pl-day__weekday"><?php echo $e($weekdayMini[$day['weekday']] ?? ''); ?></span>
                                <span class="mr-pl-day__number"><?php echo (int) $day['day']; ?></span>
                            </div>
                        <?php endforeach; ?>

                        <div class="mr-pl-label mr-pl-label--stat" style="grid-row:3"><?php echo $e($text('MR_OCCUPANCY', 'Occupancy')); ?></div>
                        <?php foreach ($days as $index => $day):
                            $level = $day['occupancy'] === null ? 'none' : ($day['occupancy'] >= 100 ? 'full' : ($day['occupancy'] >= 80 ? 'high' : ($day['occupancy'] >= 50 ? 'mid' : 'low')));
                            ?>
                            <div class="mr-pl-stat is-<?php echo $level; ?>" style="grid-row:3;grid-column:<?php echo 2 + $index; ?>"><?php echo $day['occupancy'] === null ? '–' : (int) $day['occupancy'] . '<small>%</small>'; ?></div>
                        <?php endforeach; ?>

                        <div class="mr-pl-label mr-pl-label--stat" style="grid-row:4"><?php echo $e($text('MR_ARRIVALS_DEPARTURES', 'Check-ins · check-outs')); ?></div>
                        <?php foreach ($days as $index => $day): ?>
                            <div class="mr-pl-moves" style="grid-row:4;grid-column:<?php echo 2 + $index; ?>" title="<?php echo $e(sprintf($text('MR_ARRIVALS_DEPARTURES_COUNT', '%1$d check-in(s), %2$d check-out(s)'), $day['arrivals'], $day['departures'])); ?>">
                                <span class="is-in<?php echo $day['arrivals'] === 0 ? ' is-zero' : ''; ?>"><?php echo (int) $day['arrivals']; ?></span>
                                <span class="is-out<?php echo $day['departures'] === 0 ? ' is-zero' : ''; ?>"><?php echo (int) $day['departures']; ?></span>
                            </div>
                        <?php endforeach; ?>

                        <?php
                        $row = 4;
                        foreach ($planning['rooms'] as $type):
                            $row++;
                            ?>
                            <div class="mr-pl-label mr-pl-label--type" style="grid-row:<?php echo $row; ?>">
                                <span class="mr-pl-label__text" title="<?php echo $e($type['title']); ?>"><?php echo $e($type['title']); ?></span>
                                <?php if ($adminContext->can('room', 'edit')): ?>
                                    <a class="mr-pl-label__edit" href="module=room&amp;view=form&amp;id=<?php echo (int) $type['id']; ?>" title="<?php echo $e($text('MR_UNIT_NAMES', 'Room numbers')); ?>"><i class="fa-light fa-pen" aria-hidden="true"></i></a>
                                <?php endif; ?>
                            </div>
                            <div class="mr-pl-rowbg mr-pl-rowbg--type" style="grid-row:<?php echo $row; ?>"></div>
                            <?php foreach ($days as $index => $day):
                                $left = $type['left'][$index];
                                $closed = $type['closed'][$index];
                                $title = sprintf($text('MR_ROOMS_LEFT', '%1$d room(s) open out of %2$d'), max(0, $type['stock'] - $closed), $type['stock'])
                                    . ' · ' . sprintf($text('MR_ROOMS_BOOKED', '%d booked'), $type['booked'][$index])
                                    . ($closed > 0 ? ' · ' . sprintf($text('MR_ROOMS_CLOSED', '%d closed'), $closed) : '');
                                ?>
                                <div class="mr-pl-left<?php echo $left <= 0 ? ' is-full' : ''; ?><?php echo $left < 0 ? ' is-over' : ''; ?><?php echo $closed > 0 ? ' is-closed' : ''; ?>" style="grid-row:<?php echo $row; ?>;grid-column:<?php echo 2 + $index; ?>" title="<?php echo $e($title); ?>"><?php echo $closed > 0 && $left <= 0 && $type['booked'][$index] === 0 ? '<i class="fa-light fa-lock" aria-hidden="true"></i>' : (int) $left; ?></div>
                            <?php endforeach; ?>

                            <?php foreach ($type['units'] as $unit):
                                $row++;
                                ?>
                                <div class="mr-pl-label mr-pl-label--unit" style="grid-row:<?php echo $row; ?>" data-row="<?php echo $row; ?>"><?php echo $e($unit['name']); ?></div>
                                <?php $unitName = $unit['name']; ?>
                                <div class="mr-pl-rowbg" style="grid-row:<?php echo $row; ?>" data-row="<?php echo $row; ?>" data-drop data-room="<?php echo (int) $type['id']; ?>" data-unit="<?php echo (int) $unit['unit']; ?>" data-name="<?php echo $e($type['title'] . ' · ' . $unitName); ?>"></div>
                                <?php foreach ($unit['bars'] as $unitBar) {
                                    echo $bar($unitBar, $row);
                                }
                                // Render room blocks (emergency cleaning, maintenance, etc.) directly on unit rows.
                                foreach (($planningBlocks ?? []) as $blk) {
                                    if ((int) $blk['room'] !== (int) $type['id']) {
                                        continue;
                                    }
                                    if ($blk['unit'] !== null && (int) $blk['unit'] !== (int) $unit['unit']) {
                                        continue;
                                    }
                                    $bStartIdx = max(0, Stay::daysBetween($planningFirst, (string) $blk['start']));
                                    $bEndDay = Stay::addDays((string) $blk['end'], 1);
                                    $bEndIdx = min($dayCount - 1, Stay::daysBetween($planningFirst, (string) $blk['end']));
                                    if ($bEndIdx < 0 || $bStartIdx >= $dayCount || $bEndIdx < $bStartIdx) {
                                        continue;
                                    }
                                    $bLabel = (string) $blk['reasonLabel'] . ($blk['note'] !== '' ? ' · ' . $blk['note'] : '');
                                    $bDates = $format->range((string) $blk['start'], $bEndDay);
                                    $bAttr = 'class="mr-pl-bar mr-pl-block is-block-' . $e($blk['tone']) . '"'
                                        . ' style="grid-row:' . $row . ';grid-column:' . (2 + $bStartIdx) . ' / ' . (4 + $bEndIdx) . '"'
                                        . ' data-row="' . $row . '"'
                                        . ' data-arrival="' . $e($blk['start']) . '" data-departure="' . $e($bEndDay) . '"'
                                        . ' data-tip-name="' . $e($blk['reasonLabel']) . '"'
                                        . ' data-tip-reference="' . $e($blk['unit'] !== null ? ('Unit #' . $blk['unit']) : 'All units') . '"'
                                        . ' data-tip-status="Blocked"'
                                        . ' data-tip-tone="departed"'
                                        . ' data-tip-dates="' . $e($bDates) . '"'
                                        . ' data-tip-guests="' . $e($blk['note']) . '"'
                                        . ' data-tip-total="' . $e($blk['createdBy'] !== '' ? ('By: ' . $blk['createdBy']) : '') . '"'
                                        . ' data-tip-balance="" data-tip-conflict=""';
                                    if (!empty($planningCanBlock)) {
                                        $bAttr .= ' data-mr-block-edit="' . (int) $blk['id'] . '"'
                                            . ' data-block-room="' . (int) $blk['room'] . '"'
                                            . ' data-block-room-name="' . $e($type['title']) . '"'
                                            . ' data-block-unit="' . ($blk['unit'] !== null ? (int) $blk['unit'] : 'all') . '"'
                                            . ' data-block-start="' . $e($blk['start']) . '"'
                                            . ' data-block-end="' . $e($blk['end']) . '"'
                                            . ' data-block-reason="' . $e($blk['reason']) . '"'
                                            . ' data-block-note="' . $e($blk['note']) . '"'
                                            . ' data-block-sync="' . (!empty($blk['syncHousekeeping']) ? '1' : '0') . '"';
                                    }
                                    echo '<button type="button" ' . $bAttr . '>'
                                        . '<i class="fa-light fa-ban flex-shrink-0" aria-hidden="true"></i>'
                                        . '<span class="mr-pl-bar__name">' . $e($bLabel) . '</span>'
                                        . '</button>';
                                } ?>
                            <?php endforeach; ?>

                            <?php foreach ($type['unplaced'] as $lane):
                                $row++;
                                ?>
                                <div class="mr-pl-label mr-pl-label--unplaced" style="grid-row:<?php echo $row; ?>" title="<?php echo $e($text('MR_TO_PLACE_NOTICE', 'Bookings without a room: drag them to a free room.')); ?>"><i class="fa-light fa-triangle-exclamation" aria-hidden="true"></i> <?php echo $e($text('MR_TO_PLACE', 'To place')); ?></div>
                                <div class="mr-pl-rowbg mr-pl-rowbg--unplaced" style="grid-row:<?php echo $row; ?>" data-row="<?php echo $row; ?>"></div>
                                <?php foreach ($lane as $laneBar) {
                                    echo $bar($laneBar, $row);
                                } ?>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="mr-pl-tip" role="tooltip" hidden></div>
                <div class="mr-pl-pick" hidden>
                    <div class="d-flex align-items-center gap-1 flex-nowrap">
                        <a class="btn btn-sm btn-primary text-nowrap" href="#" data-mr-pick-link><i class="fa-light fa-plus" aria-hidden="true"></i> <span></span></a>
                        <?php if (!empty($planningCanBlock)): ?>
                            <button type="button" class="btn btn-sm btn-danger text-nowrap" data-mr-pick-block><i class="fa-light fa-ban" aria-hidden="true"></i> Block Dates</button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="mr-pl-toast" role="status" aria-live="polite" hidden></div>
            </div>

            <?php if (!empty($planningCanBlock)): ?>
                <div class="modal fade" id="mrBlockModal" tabindex="-1" aria-labelledby="mrBlockModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title fw-bold" id="mrBlockModalLabel"><i class="fa-light fa-ban text-danger me-2"></i><span data-mr-block-title>Block Room Dates</span></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form method="post" action="module=booking&amp;view=planning" id="mr-block-form">
                                <div class="modal-body">
                                    <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                    <input type="hidden" name="action" value="block_save">
                                    <input type="hidden" name="hotel" value="<?php echo (int) $planningHotelId; ?>">
                                    <input type="hidden" name="from" value="<?php echo $e($planningFirst); ?>">
                                    <input type="hidden" name="days" value="<?php echo (int) $planningLength; ?>">
                                    <input type="hidden" name="closing_id" value="0" id="mr-blk-id">
                                    <input type="hidden" name="room_id" value="0" id="mr-blk-room">

                                    <div class="small text-muted mb-3">
                                        Room: <strong id="mr-blk-room-name">—</strong>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold" for="mr-blk-reason">Reason</label>
                                            <select class="form-select" id="mr-blk-reason" name="reason">
                                                <?php foreach (($planningBlockReasons ?? []) as $rKey => $rInfo): ?>
                                                    <option value="<?php echo $e($rKey); ?>"><?php echo $e($rInfo['label']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold" for="mr-blk-unit">Scope</label>
                                            <select class="form-select" id="mr-blk-unit" name="unit">
                                                <option value="all">All units of this room type</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold" for="mr-blk-start">First blocked night</label>
                                            <input type="date" class="form-control" id="mr-blk-start" name="start" required>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold" for="mr-blk-end">Last blocked night</label>
                                            <input type="date" class="form-control" id="mr-blk-end" name="end" required>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold" for="mr-blk-note">Note (optional)</label>
                                        <input type="text" class="form-control" id="mr-blk-note" name="note" maxlength="200" placeholder="e.g. AC compressor repair, deep cleaning…">
                                    </div>

                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="mr-blk-sync" name="sync_housekeeping" value="1" checked>
                                        <label class="form-check-label small" for="mr-blk-sync">
                                            Sync with Housekeeping Board (<strong>Dirty</strong> for cleaning, <strong>Out of Order</strong> for maintenance/renovation)
                                        </label>
                                    </div>
                                </div>
                                <div class="modal-footer justify-content-between">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-danger"><i class="fa-light fa-ban me-1"></i><span data-mr-block-submit>Block Dates</span></button>
                                </div>
                            </form>
                            <form method="post" action="module=booking&amp;view=planning" id="mr-block-delete-form" class="border-top px-3 py-2 bg-light d-none" data-gogo-confirm="Remove this room block and reopen the dates for booking?">
                                <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                <input type="hidden" name="action" value="block_delete">
                                <input type="hidden" name="hotel" value="<?php echo (int) $planningHotelId; ?>">
                                <input type="hidden" name="from" value="<?php echo $e($planningFirst); ?>">
                                <input type="hidden" name="days" value="<?php echo (int) $planningLength; ?>">
                                <input type="hidden" name="closing_id" value="0" id="mr-blk-del-id">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <label class="small text-muted mb-0" for="mr-blk-revert">After unblock:</label>
                                        <select class="form-select form-select-sm" style="width:auto" name="revert_hk" id="mr-blk-revert">
                                            <option value="dirty">Mark Dirty (clean first)</option>
                                            <option value="clean">Mark Clean (ready)</option>
                                            <option value="">Leave Housekeeping as-is</option>
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-light fa-trash-can me-1"></i>Unblock Dates</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</div>
