<?php   

function isRequestServiceOpen(
    ?DateTimeImmutable $now = null
): bool {
    $timezone = new DateTimeZone('Asia/Manila');

    $now = $now === null
        ? new DateTimeImmutable('now', $timezone)
        : $now->setTimezone($timezone);

    $day = (int) $now->format('N');
    $time = $now->format('H:i:s');

    return $day >= 1
        && $day <= 4
        && $time >= '08:00:00'
        && $time < '20:00:00';
}

?>