<?php
/**
 * Holiday theme, New Year fireworks and simulated-clock helpers.
 *
 * All holiday timestamps are in Italy (Europe/Rome):
 * - the holiday theme is active until the end of Epiphany (6 January 2027),
 *   so from 7 January 2027 00:00 it is no longer rendered or loaded;
 * - fireworks are active on New Year's Day only, from 1 January 2027 00:00
 *   until 1 January 2027 23:59:59 (2 January 2027 00:00 is already off).
 *
 * Local preview: when APP_ENV=local, lib/config.php may set holidaySimulatedNow
 * (from HOLIDAY_SIMULATED_NOW in .env). The holiday clock then starts at that
 * timestamp and keeps ticking, so both PHP and browser JS agree on "now".
 * The override is ignored when APP_ENV is anything other than "local".
 */
function holiday_timezone(): DateTimeZone {
  static $tz = null;
  if ($tz === null) {
    $tz = new DateTimeZone('Europe/Rome');
  }
  return $tz;
}

function holiday_simulated_now(): ?int {
  $config = $GLOBALS['config'] ?? null;
  if (!is_array($config) || ($config['appEnv'] ?? '') !== 'local') {
    return null;
  }
  $simulated = $config['holidaySimulatedNow'] ?? null;
  return is_int($simulated) ? $simulated : null;
}

/** Current holiday timestamp: simulated in local preview, real time otherwise. */
function holiday_now(): int {
  return holiday_simulated_now() ?? time();
}

/** Offset to add to real browser time so JS uses the same simulated clock. */
function holiday_clock_offset_ms(): int {
  return (holiday_now() - time()) * 1000;
}

function holiday_newyear(): int {
  static $newYear = null;
  if ($newYear === null) {
    $newYear = (new DateTimeImmutable('2027-01-01 00:00:00', holiday_timezone()))->getTimestamp();
  }
  return $newYear;
}

function holiday_epiphany_end(): int {
  static $end = null;
  if ($end === null) {
    $end = (new DateTimeImmutable('2027-01-07 00:00:00', holiday_timezone()))->getTimestamp();
  }
  return $end;
}

function holiday_is_active(?int $now = null): bool {
  return ($now ?? holiday_now()) < holiday_epiphany_end();
}

/** Fireworks start at 00:00 Europe/Rome on 1 January 2027. */
function holiday_fireworks_start(): int {
  static $start = null;
  if ($start === null) {
    $start = (new DateTimeImmutable('2027-01-01 00:00:00', holiday_timezone()))->getTimestamp();
  }
  return $start;
}

/** Fireworks end at 00:00 Europe/Rome on 2 January 2027 (23:59:59 is still on). */
function holiday_fireworks_end(): int {
  static $end = null;
  if ($end === null) {
    $end = (new DateTimeImmutable('2027-01-02 00:00:00', holiday_timezone()))->getTimestamp();
  }
  return $end;
}

function holiday_fireworks_is_active(?int $now = null): bool {
  $now = $now ?? holiday_now();
  return $now >= holiday_fireworks_start() && $now < holiday_fireworks_end();
}
