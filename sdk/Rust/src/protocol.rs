//! Pure implementation of `sdk/PROTOCOL.md`.

pub const PROTOCOL_VERSION: &str = "1.0.0";
pub const MAX_SYNC_BATCH: usize = 20;

/// Signed score submission ready to be sent.
#[derive(Debug, Clone)]
pub struct ScoreRequest {
    pub signed: String,
    pub hash: String,
    pub body: String,
    pub score_text: String,
    pub player_base64: String,
}

/// Standard Base64 (with padding) of the UTF-8 string.
pub fn base64_encode(value: &str) -> String {
    const TABLE: &[u8; 64] = b"ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/";
    let bytes = value.as_bytes();
    let mut out = String::with_capacity((bytes.len() + 2) / 3 * 4);
    for chunk in bytes.chunks(3) {
        let b0 = chunk[0] as u32;
        let b1 = chunk.get(1).copied().unwrap_or(0) as u32;
        let b2 = chunk.get(2).copied().unwrap_or(0) as u32;
        let triple = (b0 << 16) | (b1 << 8) | b2;
        out.push(TABLE[((triple >> 18) & 0x3f) as usize] as char);
        out.push(TABLE[((triple >> 12) & 0x3f) as usize] as char);
        out.push(if chunk.len() > 1 {
            TABLE[((triple >> 6) & 0x3f) as usize] as char
        } else {
            '='
        });
        out.push(if chunk.len() > 2 {
            TABLE[(triple & 0x3f) as usize] as char
        } else {
            '='
        });
    }
    out
}

/// `application/x-www-form-urlencoded` encoding (`+` becomes `%2B`).
pub fn percent_encode(value: &str) -> String {
    let mut out = String::with_capacity(value.len());
    for byte in value.bytes() {
        match byte {
            b'A'..=b'Z' | b'a'..=b'z' | b'0'..=b'9' | b'-' | b'.' | b'_' | b'~' => {
                out.push(byte as char)
            }
            _ => out.push_str(&format!("%{byte:02X}")),
        }
    }
    out
}

/// Format a score exactly as it is signed: `1337`, not `1337.0`.
pub fn format_score(value: f64) -> String {
    if value.is_finite() && value.fract() == 0.0 {
        format!("{value:.0}")
    } else {
        format!("{value}")
    }
}

/// Lowercase hexadecimal SHA-1.
pub fn sha1_hex(value: &str) -> String {
    let mut state: [u32; 5] = [0x67452301, 0xEFCDAB89, 0x98BADCFE, 0x10325476, 0xC3D2E1F0];
    let mut message = value.as_bytes().to_vec();
    let bit_len = (message.len() as u64).wrapping_mul(8);
    message.push(0x80);
    while message.len() % 64 != 56 {
        message.push(0);
    }
    message.extend_from_slice(&bit_len.to_be_bytes());

    for block in message.chunks(64) {
        let mut words = [0u32; 80];
        for index in 0..16 {
            words[index] = u32::from_be_bytes([
                block[index * 4],
                block[index * 4 + 1],
                block[index * 4 + 2],
                block[index * 4 + 3],
            ]);
        }
        for index in 16..80 {
            words[index] = (words[index - 3]
                ^ words[index - 8]
                ^ words[index - 14]
                ^ words[index - 16])
                .rotate_left(1);
        }

        let (mut a, mut b, mut c, mut d, mut e) =
            (state[0], state[1], state[2], state[3], state[4]);
        for (index, word) in words.iter().enumerate() {
            let (f, k) = match index {
                0..=19 => ((b & c) | ((!b) & d), 0x5A827999),
                20..=39 => (b ^ c ^ d, 0x6ED9EBA1),
                40..=59 => ((b & c) | (b & d) | (c & d), 0x8F1BBCDC),
                _ => (b ^ c ^ d, 0xCA62C1D6),
            };
            let temp = a
                .rotate_left(5)
                .wrapping_add(f)
                .wrapping_add(e)
                .wrapping_add(k)
                .wrapping_add(*word);
            e = d;
            d = c;
            c = b.rotate_left(30);
            b = a;
            a = temp;
        }
        state[0] = state[0].wrapping_add(a);
        state[1] = state[1].wrapping_add(b);
        state[2] = state[2].wrapping_add(c);
        state[3] = state[3].wrapping_add(d);
        state[4] = state[4].wrapping_add(e);
    }

    state.iter().map(|word| format!("{word:08x}")).collect()
}

/// Build the canonical string, hash and form body for `POST /scores/add.php`.
pub fn build_score_request(
    secret: &str,
    game_id: i32,
    leaderboard_id: Option<i32>,
    tags: Option<&str>,
    score_text: &str,
    player_name: &str,
) -> ScoreRequest {
    let player_base64 = base64_encode(player_name);
    let mut signed = format!("game={game_id}");
    let mut form = signed.clone();

    if let Some(leaderboard) = leaderboard_id {
        let part = format!("&leaderboard_id={leaderboard}");
        signed.push_str(&part);
        form.push_str(&part);
    }
    if let Some(tags) = tags.filter(|value| !value.is_empty()) {
        signed.push_str("&tags=");
        signed.push_str(tags);
        form.push_str("&tags=");
        form.push_str(&percent_encode(tags));
    }
    signed.push_str(&format!("&score={score_text}&player={player_base64}"));
    form.push_str(&format!(
        "&score={score_text}&player={}",
        percent_encode(&player_base64)
    ));

    let hash = sha1_hex(&(signed.clone() + secret));
    form.push_str("&hash=");
    form.push_str(&hash);
    ScoreRequest {
        signed,
        hash,
        body: form,
        score_text: score_text.to_string(),
        player_base64,
    }
}

/// Hash required by private leaderboards.
pub fn build_list_hash(secret: &str, game_id: i32, leaderboard_id: i32) -> String {
    sha1_hex(&format!("game={game_id}&leaderboard_id={leaderboard_id}{secret}"))
}
