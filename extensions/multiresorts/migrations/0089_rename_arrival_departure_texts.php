<?php

/**
 * Standardizes shipped English front-office texts, e-mail templates, and terms
 * heading from "Arrival / Departure" to "Check-in / Check-out". Only exact
 * shipped English defaults are updated so customized wording stays intact.
 */
return static function (\PDO $db): void {
    $texts = [
        'MR_CHOOSE_STAY_DATES' => ['Arrival – departure', 'Check-in – check-out'],
        'MR_ERROR_SEARCH_DATES' => ['Choose an arrival and a departure date.', 'Choose a check-in and a check-out date.'],
        'MR_ERROR_SEARCH_PAST' => ['The arrival date has passed.', 'The check-in date has passed.'],
        'MR_ERROR_SEARCH_DEPARTURE' => ['The departure must follow the arrival.', 'The check-out must follow the check-in.'],
        'MR_FREE_CANCELLATION' => ['Free cancellation up to %d days before arrival', 'Free cancellation up to %d days before check-in'],
        'MR_FREE_CANCELLATION_ARRIVAL' => ['Free cancellation until the day of arrival', 'Free cancellation until the day of check-in'],
        'MR_REASON_CLOSED_ARRIVAL' => ['No arrival on this day', 'No check-in on this day'],
        'MR_REASON_CLOSED_DEPARTURE' => ['No departure on this day', 'No check-out on this day'],
        'MR_REASON_MAX_ADVANCE' => ['This offer opens closer to the arrival', 'This offer opens closer to check-in'],
        'MR_COMMENTS_HINT' => ['Arrival time, baby cot, dietary needs…', 'Check-in time, baby cot, dietary needs…'],
        'MR_PAY_BEFORE_ARRIVAL' => ['before the arrival', 'before check-in'],
    ];

    $updateText = $db->prepare('UPDATE pm_text SET value = :new WHERE name = :name AND value = :old');
    foreach ($texts as $name => [$old, $new]) {
        $updateText->execute([
            ':new' => $new,
            ':name' => $name,
            ':old' => $old,
        ]);
    }

    $emailReplacements = [
        '<br>Arrival: {arrival}<br>Departure: {departure}<br>' => '<br>Check-in: {arrival}<br>Check-out: {departure}<br>',
    ];
    $updateEmail = $db->prepare('UPDATE pm_email_content SET content = REPLACE(content, :old, :new) WHERE content LIKE :pattern');
    foreach ($emailReplacements as $old => $new) {
        $updateEmail->execute([
            ':old' => $old,
            ':new' => $new,
            ':pattern' => '%' . $old . '%',
        ]);
    }

    $updatePage = $db->prepare('UPDATE pm_page SET text = REPLACE(text, :old, :new) WHERE text LIKE :pattern');
    $updatePage->execute([
        ':old' => '<h2>Arrival and departure</h2>',
        ':new' => '<h2>Check-in and check-out</h2>',
        ':pattern' => '%<h2>Arrival and departure</h2>%',
    ]);
};
