"""GMI Cloud client for Python (standard library only)."""

from __future__ import annotations

import json
import os
import time
import urllib.error
import urllib.request
import uuid
import webbrowser
from dataclasses import dataclass
from typing import Any, Dict, List, Optional

from .protocol import (
    MAX_SYNC_BATCH,
    build_list_hash,
    build_score_request,
    percent_encode,
)

PRODUCTION_HOST = "https://gmicloud.altervista.org"
LOCALHOST_HOST = "http://localhost:8080"
HTTP_TIMEOUT = 15
HTTP_RETRIES = 2
POLL_INTERVAL = 3.0
MAX_POLLS = 60


@dataclass
class GmiError:
    code: str
    message: str
    status: int = 0
    retryable: bool = False


@dataclass
class Response:
    ok: bool
    status: int
    data: Dict[str, Any]
    error: Optional[GmiError] = None

    @property
    def code(self) -> str:
        return self.error.code if self.error else ""

    @property
    def message(self) -> str:
        return self.error.message if self.error else ""


class GmiCloud:
    """Leaderboards, Discord player login and offline score sync.

    Example::

        cloud = GmiCloud(123, "YOUR_GAME_SECRET")
        result = cloud.send_score(5000, leaderboard_id=30, player="Harry")
        if result.ok:
            print(result.data["position"])
    """

    def __init__(
        self,
        game_id: int,
        secret: str,
        environment: str = "production",
        *,
        timeout: float = HTTP_TIMEOUT,
        retries: int = HTTP_RETRIES,
    ) -> None:
        self.game_id = int(game_id)
        self.secret = secret
        host = LOCALHOST_HOST if environment == "localhost" else PRODUCTION_HOST
        self.api_base = host + "/api/v1"
        self.auth_base = host + "/player-auth"
        self.timeout = timeout
        self.retries = retries
        self.token = ""
        self.username = ""
        self.user_id = 0
        self._queue: List[Dict[str, Any]] = []
        self._open_browser = webbrowser.open

    # ------------------------------------------------------------------ scores

    @property
    def logged_in(self) -> bool:
        return bool(self.token)

    def send_score(
        self,
        score: Any,
        *,
        leaderboard_id: Optional[int] = None,
        player: str = "",
        tags: str = "",
        insert_mode: Optional[str] = None,
        data: str = "",
        env: Optional[str] = None,
        token: Optional[str] = None,
    ) -> Response:
        """Submit a score. Guests pass ``player``; logged-in players ignore it."""
        player_name = player
        token_value = token if token is not None else self.token
        if self.logged_in and token is None:
            player_name = self.username

        request = build_score_request(
            self.secret, self.game_id, leaderboard_id, tags, score, player_name
        )
        body = request.body
        optional = {
            "insertMode": insert_mode,
            "data": data,
            "env": env,
        }
        for key, value in optional.items():
            if value is not None and str(value) != "":
                body += "&%s=%s" % (key, percent_encode(str(value)))
        if token_value:
            body += "&token=" + percent_encode(token_value)

        response = self._request_with_retry(
            "POST",
            self.api_base + "/scores/add.php",
            body,
            "application/x-www-form-urlencoded",
        )
        if not response.ok and response.error and response.error.retryable:
            self._enqueue(request, score, leaderboard_id, tags, insert_mode, data, env, token_value)
        return response

    def get_scores(
        self,
        leaderboard_id: int,
        *,
        page: Optional[int] = None,
        limit: Optional[int] = None,
        order: Optional[str] = None,
        tags: Optional[str] = None,
        player: Optional[Any] = None,
        include_player: Optional[str] = None,
        start_time: Optional[str] = None,
        end_time: Optional[str] = None,
        env: Optional[str] = None,
        token: Optional[str] = None,
    ) -> Response:
        """Read a leaderboard. The private-leaderboard hash is generated here."""
        query = [
            "game=%d" % self.game_id,
            "leaderboard_id=%d" % int(leaderboard_id),
        ]
        for key, value in {
            "page": page,
            "limit": limit,
            "order": order,
            "tags": tags,
            "startTime": start_time,
            "endTime": end_time,
            "env": env,
        }.items():
            if value is not None and str(value) != "":
                query.append("%s=%s" % (key, percent_encode(str(value))))

        if player is not None and str(player) != "":
            value = player if isinstance(player, str) else str(player)
            if isinstance(player, str):
                from .protocol import base64_encode

                value = base64_encode(player)
            query.append("player=" + percent_encode(value))
        if include_player:
            from .protocol import base64_encode

            query.append("includePlayer=" + percent_encode(base64_encode(include_player)))

        token_value = token if token is not None else self.token
        if token_value:
            query.append("token=" + percent_encode(token_value))
        query.append("hash=" + build_list_hash(self.secret, self.game_id, int(leaderboard_id)))

        return self._request_with_retry(
            "GET", self.api_base + "/scores/list.php?" + "&".join(query), "", ""
        )

    # ------------------------------------------------------------------- login

    def login(
        self,
        *,
        open_browser: bool = True,
        poll_interval: float = POLL_INTERVAL,
        max_polls: int = MAX_POLLS,
    ) -> Response:
        """Open the Discord page and poll until the player logs in (max 3 min)."""
        if self.logged_in:
            return Response(True, 200, self._session_data())

        start = self._request_with_retry("POST", self.auth_base + "/login-start.php", "", "")
        if not start.ok:
            return start

        session = str(start.data.get("session_token", ""))
        if not session:
            return Response(
                False, start.status, {}, GmiError("LoginError", "No session token returned.")
            )

        url = self.auth_base + "/discord/login.php?session=" + percent_encode(session)
        if open_browser:
            self._open_browser(url)

        for _ in range(max_polls):
            time.sleep(poll_interval)
            poll = self._request(
                "GET", self.auth_base + "/check-session.php?session=" + percent_encode(session), "", ""
            )
            if poll.ok and bool(poll.data.get("logged", False)):
                self.token = str(poll.data.get("token", ""))
                self.username = str(poll.data.get("username", ""))
                self.user_id = int(poll.data.get("user_id", 0) or 0)
                return Response(True, poll.status, self._session_data())
            if not poll.ok and poll.error and not poll.error.retryable:
                return poll

        return Response(
            False, 0, {}, GmiError("LoginTimeout", "Login was not completed within 3 minutes.")
        )

    def restore_session(self) -> Response:
        """Validate the current (or saved) token with check-token.php."""
        if not self.token:
            return Response(False, 0, {}, GmiError("NotLoggedIn", "No player token."))
        url = (
            self.auth_base
            + "/check-token.php?token="
            + percent_encode(self.token)
            + "&game=%d" % self.game_id
        )
        response = self._request("GET", url, "", "")
        if not response.ok:
            return response

        data = response.data
        if not bool(data.get("valid", False)) or bool(data.get("is_banned", False)):
            self.clear_token()
            return Response(True, response.status, {"valid": False})

        self.token = str(data.get("token", self.token))
        self.username = str(data.get("username", self.username))
        self.user_id = int(data.get("user_id", self.user_id) or 0)
        return Response(True, response.status, self._session_data())

    def logout(self) -> Response:
        """Log out locally and tell the server (whatever the HTTP result)."""
        token = self.token
        self.clear_token()
        if not token:
            return Response(True, 200, {})
        return self._request(
            "POST", self.api_base + "/player-logout.php?token=" + percent_encode(token), "", ""
        )

    def save_token(self, path: str) -> None:
        """Persist the session as plain JSON (use a platform keystore in production)."""
        if not self.token:
            return
        os.makedirs(os.path.dirname(os.path.abspath(path)), exist_ok=True)
        with open(path, "w", encoding="utf-8") as handle:
            json.dump(self._session_data(), handle)

    def load_token(self, path: str) -> bool:
        try:
            with open(path, "r", encoding="utf-8") as handle:
                data = json.load(handle)
        except (OSError, ValueError):
            return False
        self.token = str(data.get("token", ""))
        self.username = str(data.get("username", ""))
        self.user_id = int(data.get("user_id", 0) or 0)
        return self.logged_in

    def clear_token(self) -> None:
        self.token = ""
        self.username = ""
        self.user_id = 0

    # -------------------------------------------------------------------- sync

    @property
    def queued_operations(self) -> int:
        return len(self._queue)

    def sync(self, operations: Optional[List[Dict[str, Any]]] = None) -> Response:
        """Flush up to 20 queued score submissions through /sync.php."""
        batch = operations if operations is not None else self._queue
        if not batch:
            return Response(True, 0, {"results": []})

        response = self._request_with_retry(
            "POST",
            self.api_base + "/sync.php",
            json.dumps({"operations": batch[:MAX_SYNC_BATCH]}),
            "application/json",
        )
        if not response.ok:
            return response

        results = response.data.get("results", [])
        for entry in results:
            status = str(entry.get("status", ""))
            op_id = str(entry.get("op_id", ""))
            if status in ("applied", "duplicate"):
                self._remove_operation(op_id)
            elif status == "failed":
                code = str(entry.get("error", ""))
                if code not in ("RateLimitExceeded", "MaintenanceMode") and not code.startswith("Network"):
                    self._remove_operation(op_id)
        return Response(True, response.status, {"results": results})

    def flush_queue(self) -> Response:
        return self.sync()

    # ---------------------------------------------------------------- internals

    def _session_data(self) -> Dict[str, Any]:
        return {"token": self.token, "username": self.username, "user_id": self.user_id}

    def _enqueue(self, request, score, leaderboard_id, tags, insert_mode, data, env, token):
        payload: Dict[str, Any] = {
            "game": self.game_id,
            "score": score,
            "player": request.player_base64,
            "hash": request.hash,
        }
        if leaderboard_id is not None:
            payload["leaderboard_id"] = int(leaderboard_id)
        if tags:
            payload["tags"] = str(tags)
        for key, value in {"insertMode": insert_mode, "data": data, "env": env}.items():
            if value is not None and str(value) != "":
                payload[key] = str(value)
        if token:
            payload["token"] = token
        if any(item["payload"].get("hash") == request.hash for item in self._queue):
            return
        self._queue.append(
            {"op_id": uuid.uuid4().hex, "type": "score.submit", "payload": payload}
        )

    def _remove_operation(self, op_id: str) -> None:
        self._queue[:] = [item for item in self._queue if item.get("op_id") != op_id]

    def _request_with_retry(self, method, url, body, content_type) -> Response:
        response = Response(False, 0, {}, GmiError("NetworkError", "Request failed."))
        for attempt in range(self.retries + 1):
            response = self._request(method, url, body, content_type)
            if response.ok or not (response.error and response.error.retryable):
                return response
            if attempt < self.retries:
                time.sleep(0.75 * (2 ** attempt))
        return response

    def _request(self, method: str, url: str, body: str, content_type: str) -> Response:
        data = body.encode("utf-8") if body else None
        headers = {"Accept": "application/json"}
        if content_type:
            headers["Content-Type"] = content_type
        request = urllib.request.Request(url, data=data, headers=headers, method=method)

        try:
            with urllib.request.urlopen(request, timeout=self.timeout) as raw:
                status = int(raw.status)
                text = raw.read().decode("utf-8", errors="replace")
        except urllib.error.HTTPError as error:
            status = int(error.code)
            text = error.read().decode("utf-8", errors="replace")
        except (urllib.error.URLError, TimeoutError, OSError) as error:
            return Response(
                False, 0, {}, GmiError("NetworkError", str(error), 0, True)
            )

        if not text:
            payload: Dict[str, Any] = {}
        else:
            try:
                parsed = json.loads(text)
            except ValueError:
                return Response(
                    False, status, {}, GmiError("InvalidResponse", "Server returned invalid JSON.", status, status >= 500)
                )
            payload = parsed if isinstance(parsed, dict) else {}

        reported = int(payload.get("status", status) or status)
        if status >= 400 or reported >= 400:
            code = str(payload.get("code", "HttpError"))
            message = str(payload.get("message", "Request failed with status %d." % status))
            return Response(
                False,
                status,
                payload,
                GmiError(code, message, status, _retryable(code, status)),
            )
        return Response(True, status, payload)


def _retryable(code: str, status: int) -> bool:
    return status == 429 or status >= 500 or code in ("NetworkError", "RateLimitExceeded", "MaintenanceMode")
