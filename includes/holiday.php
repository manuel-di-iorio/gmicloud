<?php
/**
 * Holiday theme gate.
 *
 * The theme is active until the end of Epiphany (6 January 2027) in Italy:
 * starting from 7 January 2027 00:00 Europe/Rome it is no longer rendered or
 * loaded, and holiday.js cleans up pages that were left open across midnight.
 */
function holiday_epiphany_end(): int {
  static $end = null;
  if ($end === null) {
    $end = (new DateTimeImmutable('2027-01-07 00:00:00', new DateTimeZone('Europe/Rome')))->getTimestamp();
  }
  return $end;
}

function holiday_is_active(?int $now = null): bool {
  return ($now ?? time()) < holiday_epiphany_end();
}
