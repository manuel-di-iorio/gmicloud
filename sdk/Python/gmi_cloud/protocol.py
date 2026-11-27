"""Pure implementation of sdk/PROTOCOL.md (no network, no dependencies)."""

from __future__ import annotations

import base64
import hashlib
from dataclasses import dataclass
from typing import Any, Optional
from urllib.parse import quote_plus

PROTOCOL_VERSION = "1.0.0"
MAX_SYNC_BATCH = 20


@dataclass(frozen=True)
class ScoreRequest:
    """Signed score submission ready to be sent."""

    signed: str
    hash: str
    body: str
    score_text: str
    player_base64: str


def base64_encode(value: str) -> str:
    """Standard Base64 (with padding) of the UTF-8 string."""
    return base64.b64encode((value or "").encode("utf-8")).decode("ascii")


def percent_encode(value: str) -> str:
    """application/x-www-form-urlencoded encoding (plus signs become %2B)."""
    return quote_plus(str(value), safe="")


def format_score(value: Any) -> str:
    """Format a score exactly as it is signed: 1337, not 1337.0."""
    if isinstance(value, bool):
        return "1" if value else "0"
    if isinstance(value, int):
        return str(value)
    if isinstance(value, float):
        if value.is_integer():
            return str(int(value))
        return format(value, ".15g")
    return str(value)


def sha1_hex(value: str) -> str:
    return hashlib.sha1(value.encode("utf-8")).hexdigest()


def build_score_request(
    secret: str,
    game_id: int,
    leaderboard_id: Optional[int] = None,
    tags: Optional[str] = None,
    score: Any = 0,
    player_name: str = "",
) -> ScoreRequest:
    """Build the canonical string, hash and form body for POST /scores/add.php."""
    score_text = format_score(score)
    player_b64 = base64_encode(player_name)

    signed = "game=%d" % int(game_id)
    form = signed
    if leaderboard_id is not None:
        part = "&leaderboard_id=%d" % int(leaderboard_id)
        signed += part
        form += part

    tags_text = "" if tags is None else str(tags)
    if tags_text:
        signed += "&tags=%s" % tags_text
        form += "&tags=%s" % percent_encode(tags_text)

    signed += "&score=%s&player=%s" % (score_text, player_b64)
    form += "&score=%s&player=%s" % (score_text, percent_encode(player_b64))

    digest = sha1_hex(signed + secret)
    form += "&hash=" + digest
    return ScoreRequest(
        signed=signed,
        hash=digest,
        body=form,
        score_text=score_text,
        player_base64=player_b64,
    )


def build_list_hash(secret: str, game_id: int, leaderboard_id: int) -> str:
    """Hash required by private leaderboards."""
    canonical = "game=%d&leaderboard_id=%d" % (int(game_id), int(leaderboard_id))
    return sha1_hex(canonical + secret)
