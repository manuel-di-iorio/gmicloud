<?php
$env = parse_ini_file(__DIR__ . '/../.env');

$config = [
  "appEnv" => $env['APP_ENV'] ?? 'production',
  "dbHost" => $env['DB_HOST'],
  "dbUsername" => $env['DB_USERNAME'],
  "dbPassword" => $env['DB_PASSWORD'],
  "dbDatabase" => $env['DB_DATABASE'],
  "discordLoginClientId" => $env['DISCORD_LOGIN_CLIENT_ID'],
  "discordLoginClientSecret" => $env['DISCORD_LOGIN_CLIENT_SECRET'],
  "host" => $env['HOST'],
  "analytics" => $env['ANALYTICS'] === 'true',
  "analyticsId" => $env['ANALYTICS_ID'],
  "platformTitle" => $env['PLATFORM_TITLE'],
  "platformDescription" => $env['PLATFORM_DESCRIPTION'],
  "logo" => $env['LOGO'],
  "logoWidth" => $env['LOGO_WIDTH'],
  "logoHeight" => $env['LOGO_HEIGHT'],
  "loginCallback" => $env['LOGIN_CALLBACK'],
  "playerLoginCallback" => $env['PLAYER_LOGIN_CALLBACK'] ?? '',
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
