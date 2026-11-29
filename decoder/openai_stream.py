import json
import sys
import urllib.error
import urllib.request


def emit(obj: dict):
    print(json.dumps(obj, ensure_ascii=False), flush=True)


def normalize_endpoint(base_url: str) -> str:
    url = (base_url or "").strip().rstrip("/")
    if not url:
        raise ValueError("Base URL tidak boleh kosong.")
    if url.endswith("/chat/completions"):
        return url
    return f"{url}/chat/completions"


def main():
    raw_stdin = sys.stdin.read()
    if not raw_stdin.strip():
        emit({"type": "error", "message": "Payload stdin kosong."})
        sys.exit(1)

    try:
        cfg = json.loads(raw_stdin)
    except json.JSONDecodeError as exc:
        emit({"type": "error", "message": f"JSON stdin tidak valid: {exc}"})
        sys.exit(1)

    base_url = cfg.get("base_url", "")
    api_key = cfg.get("api_key", "")
    model = cfg.get("model", "gpt-4o-mini")
    messages = cfg.get("messages", [])
    stream = bool(cfg.get("stream", False))
    temperature = float(cfg.get("temperature", 0.2))
    timeout = int(cfg.get("timeout", 45))

    try:
        endpoint = normalize_endpoint(base_url)
    except ValueError as exc:
        emit({"type": "error", "message": str(exc)})
        sys.exit(1)

    body = {
        "model": model,
        "messages": messages,
        "temperature": temperature,
        "stream": stream,
    }

    headers = {
        "Content-Type": "application/json",
        "Accept": "text/event-stream" if stream else "application/json",
        "User-Agent": "Finansia-AI-Client/1.0",
    }
    if api_key:
        headers["Authorization"] = f"Bearer {api_key}"

    req = urllib.request.Request(
        endpoint,
        data=json.dumps(body).encode("utf-8"),
        headers=headers,
        method="POST",
    )

    try:
        with urllib.request.urlopen(req, timeout=timeout) as resp:
            if not stream:
                raw_resp = resp.read().decode("utf-8", errors="replace")
                parsed = json.loads(raw_resp)
                content = ""
                choices = parsed.get("choices") or []
                if choices:
                    msg = choices[0].get("message") or {}
                    content = msg.get("content") or ""
                emit({"type": "complete", "content": content, "raw": parsed})
                return

            full_text = []
            for raw_line in resp:
                line = raw_line.decode("utf-8", errors="replace").strip()
                if not line or line.startswith(":"):
                    continue
                if not line.startswith("data:"):
                    continue

                payload_str = line[5:].strip()
                if payload_str == "[DONE]":
                    break

                try:
                    chunk = json.loads(payload_str)
                except json.JSONDecodeError:
                    continue

                choices = chunk.get("choices") or []
                if not choices:
                    continue

                delta = choices[0].get("delta") or {}
                token = delta.get("content")
                if token:
                    full_text.append(token)
                    emit({"type": "delta", "content": token})

            emit({"type": "done", "content": "".join(full_text)})

    except urllib.error.HTTPError as exc:
        err_body = exc.read().decode("utf-8", errors="replace")
        emit({"type": "error", "status": exc.code, "message": f"HTTP {exc.code}: {err_body[:400]}"})
        sys.exit(1)
    except Exception as exc:
        emit({"type": "error", "message": str(exc)})
        sys.exit(1)


if __name__ == "__main__":
    main()
