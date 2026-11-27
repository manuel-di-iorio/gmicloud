package com.gmicloud;

import java.math.BigDecimal;
import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.security.NoSuchAlgorithmException;
import java.util.Base64;

/** Pure implementation of sdk/PROTOCOL.md. No network, no dependencies. */
public final class Protocol {
    public static final String VERSION = "1.0.0";
    public static final int MAX_SYNC_BATCH = 20;

    private Protocol() {
    }

    /** Signed score submission ready to be sent. */
    public static final class ScoreRequest {
        public final String signed;
        public final String hash;
        public final String body;
        public final String scoreText;
        public final String playerBase64;

        ScoreRequest(String signed, String hash, String body, String scoreText, String playerBase64) {
            this.signed = signed;
            this.hash = hash;
            this.body = body;
            this.scoreText = scoreText;
            this.playerBase64 = playerBase64;
        }
    }

    /** Standard Base64 (with padding) of the UTF-8 string. */
    public static String base64Encode(String value) {
        return Base64.getEncoder().encodeToString(bytes(value == null ? "" : value));
    }

    /** application/x-www-form-urlencoded encoding (`+` becomes `%2B`). */
    public static String percentEncode(String value) {
        return URLEncoder.encode(value == null ? "" : value, StandardCharsets.UTF_8);
    }

    /** Format a score exactly as it is signed: 1337, not 1337.0. */
    public static String formatScore(long value) {
        return Long.toString(value);
    }

    public static String formatScore(double value) {
        if (Double.isNaN(value) || Double.isInfinite(value)) {
            return "0";
        }
        if (value == Math.rint(value) && Math.abs(value) < 9007199254740992.0) {
            return Long.toString((long) value);
        }
        return BigDecimal.valueOf(value).stripTrailingZeros().toPlainString();
    }

    /** Lowercase hexadecimal SHA-1. */
    public static String sha1Hex(String value) {
        try {
            MessageDigest digest = MessageDigest.getInstance("SHA-1");
            byte[] bytes = digest.digest(bytes(value));
            char[] hex = new char[bytes.length * 2];
            final char[] alphabet = "0123456789abcdef".toCharArray();
            for (int index = 0; index < bytes.length; index++) {
                int current = bytes[index] & 0xFF;
                hex[index * 2] = alphabet[current >>> 4];
                hex[index * 2 + 1] = alphabet[current & 0x0F];
            }
            return new String(hex);
        } catch (NoSuchAlgorithmException exception) {
            throw new IllegalStateException("SHA-1 is not available", exception);
        }
    }

    /** Build the canonical string, hash and form body for POST /scores/add.php. */
    public static ScoreRequest buildScoreRequest(
            String secret,
            int gameId,
            Integer leaderboardId,
            String tags,
            double score,
            String playerName) {
        String scoreText = formatScore(score);
        String playerBase64 = base64Encode(playerName);
        StringBuilder signed = new StringBuilder("game=").append(gameId);
        StringBuilder form = new StringBuilder(signed);

        if (leaderboardId != null) {
            String part = "&leaderboard_id=" + leaderboardId;
            signed.append(part);
            form.append(part);
        }
        if (tags != null && !tags.isEmpty()) {
            signed.append("&tags=").append(tags);
            form.append("&tags=").append(percentEncode(tags));
        }
        signed.append("&score=").append(scoreText).append("&player=").append(playerBase64);
        form.append("&score=").append(scoreText).append("&player=").append(percentEncode(playerBase64));

        String hash = sha1Hex(signed.toString() + (secret == null ? "" : secret));
        form.append("&hash=").append(hash);
        return new ScoreRequest(signed.toString(), hash, form.toString(), scoreText, playerBase64);
    }

    /** Hash required by private leaderboards. */
    public static String buildListHash(String secret, int gameId, int leaderboardId) {
        return sha1Hex("game=" + gameId + "&leaderboard_id=" + leaderboardId + (secret == null ? "" : secret));
    }

    private static byte[] bytes(String value) {
        return (value == null ? "" : value).getBytes(StandardCharsets.UTF_8);
    }
}
