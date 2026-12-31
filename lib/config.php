<?php
$env = parse_ini_file(__DIR__ . '/../.env');
$appHost = rtrim(trim($env['HOST'] ?? ''), '/');

// OAuth callbacks must be absolute URLs and match the Discord Developer Portal.
// Fall back to HOST when the dedicated variable is missing or empty, so a
// missing .env entry cannot produce an empty redirect_uri.
$loginCallback = trim($env['LOGIN_CALLBACK'] ?? '');
if ($loginCallback === '' && $appHost !== '') {
  $loginCallback = $appHost . '/api/v1/gmi-login.php';
}
$playerLoginCallback = trim($env['PLAYER_LOGIN_CALLBACK'] ?? '');
if ($playerLoginCallback === '' && $appHost !== '') {
  $playerLoginCallback = $appHost . '/player-auth/discord/callback.php';
}

$appEnv = $env['APP_ENV'] ?? 'production';

// Local-only holiday/fireworks preview clock. A value such as
// "2027-01-01T20:00:00+01:00" (Europe/Rome when no offset is given) makes the
// holiday theme behave as if it were that date. It is ignored in production.
$holidaySimulatedNow = null;
$holidaySimulatedNowRaw = trim((string)($env['HOLIDAY_SIMULATED_NOW'] ?? ''));
if ($appEnv === 'local' && $holidaySimulatedNowRaw !== '') {
  try {
    $holidaySimulatedNow = (new DateTimeImmutable($holidaySimulatedNowRaw, new DateTimeZone('Europe/Rome')))->getTimestamp();
  } catch (Throwable $e) {
    $holidaySimulatedNow = null;
  }
}

$config = [
  "appEnv" => $appEnv,
  "holidaySimulatedNow" => $holidaySimulatedNow,
  "dbHost" => $env['DB_HOST'],
  "dbUsername" => $env['DB_USERNAME'],
  "dbPassword" => $env['DB_PASSWORD'],
  "dbDatabase" => $env['DB_DATABASE'],
  "discordLoginClientId" => $env['DISCORD_LOGIN_CLIENT_ID'],
  "discordLoginClientSecret" => $env['DISCORD_LOGIN_CLIENT_SECRET'],
  "host" => $appHost,
  "analytics" => $env['ANALYTICS'] === 'true',
  "analyticsId" => $env['ANALYTICS_ID'],
  "platformTitle" => $env['PLATFORM_TITLE'],
  "platformDescription" => $env['PLATFORM_DESCRIPTION'],
  "logo" => $env['LOGO'],
  "logoWidth" => $env['LOGO_WIDTH'],
  "logoHeight" => $env['LOGO_HEIGHT'],
  "loginCallback" => $loginCallback,
  "playerLoginCallback" => $playerLoginCallback,
  "cookieKey" => $env['COOKIE_KEY'],
  "cookieDomain" => $env['COOKIE_DOMAIN'],
  "recaptchaKey" => $env['RECAPTCHA_KEY'],
  "recaptchaSecret" => $env['RECAPTCHA_SECRET'],
  "maintenance" => $env['MAINTENANCE'] === 'true',
  "maintenanceMessage" => $env['MAINTENANCE_MESSAGE'],
  // Shared secret used to sign and verify hero mini-game score submissions.
  "heroGameSignToken" => $env['HERO_GAME_SIGN_TOKEN'] ?? '',
  // Support chat notifications via Discord webhook.
  "supportDiscordWebhookUrl" => $env['SUPPORT_DISCORD_WEBHOOK_URL'] ?? '',
  "supportDiscordCooldown" => (int)($env['SUPPORT_DISCORD_COOLDOWN'] ?? 60),
];

function asset_version($path) {
  $full = __DIR__ . '/../' . $path;
  return file_exists($full) ? filemtime($full) : '1';
}
