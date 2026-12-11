"""Start or inspect the loopback matcher for the Windows development preview."""

import http.client
import json
import os
from pathlib import Path
import re
import subprocess
import sys


BINARY = Path.home() / ".local/share/kolabriva/preview/bin/kolabriva-matcher"
PORT = 8781


def local_settings():
    settings = {}
    environment = Path(__file__).resolve().parents[2] / "server/.env"
    with environment.open(encoding="utf-8-sig") as lines:
        for line in lines:
            name, _, raw = line.partition("=")
            if name not in {"MATCHER_API_KEY", "MATCHER_URL"}:
                continue
            value = raw.strip()
            if value[:1] in {'"', "'"} and value[-1:] == value[0]:
                value = value[1:-1]
            else:
                value = value.partition(" #")[0].strip()
            settings[name] = value
    if settings.get("MATCHER_URL") != f"http://127.0.0.1:{PORT}" or len(settings.get("MATCHER_API_KEY", "")) < 32:
        raise ValueError("Konfigurasi matcher lokal belum lengkap.")
    return settings["MATCHER_API_KEY"]


def check(key):
    listener = subprocess.check_output(["ss", "-H", "-ltnp", f"sport = :{PORT}"], text=True).strip()
    if not listener:
        return 3
    pid = re.search(r"pid=(\d+)", listener)
    if not pid or len(listener.splitlines()) != 1 or listener.split()[3] != f"127.0.0.1:{PORT}":
        return 4
    if not (Path("/proc") / pid[1] / "exe").samefile(BINARY):
        return 4
    request = {"required_skills": ["riset"], "candidates": [{"user_id": 1, "skills": ["riset"], "availability_score": 1, "experience_score": 1}]}
    conn = http.client.HTTPConnection("127.0.0.1", PORT, timeout=3)
    try:
        conn.request("POST", "/v1/match", json.dumps(request), {"Content-Type": "application/json", "X-Service-Key": key})
        response = conn.getresponse()
        if response.status != 200:
            return 4
        return 0 if json.load(response).get("matches") == [{"user_id": 1, "matched_skills": ["riset"], "score": 100}] else 4
    finally:
        conn.close()


def main():
    key = local_settings()
    if not BINARY.is_file():
        return 5
    status = check(key)
    if sys.argv[1:] == ["start"] and status == 3:
        os.environ["MATCHER_API_KEY"] = key
        os.environ["APP_URL"] = f"http://127.0.0.1:{PORT}"
        os.chdir(BINARY.parent)
        os.execv(BINARY, [str(BINARY), "serve", "--host", "127.0.0.1", "--port", str(PORT), "--quiet"])
    return status


if __name__ == "__main__":
    try:
        sys.exit(main())
    except (OSError, ValueError, subprocess.SubprocessError, http.client.HTTPException):
        sys.exit(5)
