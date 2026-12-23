<?php

const PLAYER_TOKEN_TTL = 180 * 24 * 60 * 60; // 180 days

/** Create a player authentication token with issued-at and expiry claims. */
function player_token_create(int $userId): string {
  $now = time();
  return aes_encrypt(json_encode(["id" => $userId, "iat" => $now, "exp" => $now + PLAYER_TOKEN_TTL]), true);
}

/**
 * Decrypt and validate a player token.
 * Legacy tokens without an exp claim remain valid for SDK compatibility.
 */
function player_token_read(string $token): ?array {
  if ($token === "") {
    return null;
  }
  try {
    $data = json_decode(aes_decrypt($token, true), true);
  } catch (Throwable $e) {
    return null;
  }
  if (!is_array($data) || !isset($data["id"])) {
    return null;
  }
  if (isset($data["exp"]) && is_numeric($data["exp"]) && (int)$data["exp"] < time()) {
    return null;
  }
  return $data;
}
