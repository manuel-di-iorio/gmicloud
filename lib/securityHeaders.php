<?php

/**
 * Send the Content-Security-Policy for HTML pages.
 * Basic security headers (frame, nosniff, referrer, HSTS) are set in .htaccess.
 * The API docs page sets its own nonce-based CSP and does not call this function.
 */
function app_send_csp_header(): void {
  if (headers_sent()) {
    return;
  }
  $csp = implode('; ', [
    "default-src 'self'",
    "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://unpkg.com https://www.w3schools.com https://www.googletagmanager.com https://cdn.tailwindcss.com",
    "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://cdn.tailwindcss.com",
    "font-src 'self' data: https://cdnjs.cloudflare.com",
    "img-src 'self' data: blob: https://cdn.discordapp.com https://www.googletagmanager.com https://www.google-analytics.com",
    "connect-src 'self' https://www.google-analytics.com https://region1.google-analytics.com https://www.googletagmanager.com",
    "object-src 'none'",
    "base-uri 'self'",
    "form-action 'self'",
    "frame-ancestors 'self'",
  ]);
  header('Content-Security-Policy: ' . $csp);
}
