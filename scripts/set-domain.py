#!/usr/bin/env python3
"""Set the canonical site domain in robots.txt and sitemap.xml.

The domain lives in robots.txt ("Sitemap:" line) and sitemap.xml (every
<loc>). Those files are fetched by crawlers that do not run JavaScript,
so they need absolute URLs baked in. The current domain is read from
robots.txt. index.html is NOT handled here: it carries no hardcoded
domain — og/twitter meta tags and the Website contact link resolve from
the serving origin at runtime via initSiteDomain() in assets/js/script.js.

Usage:
    python3 scripts/set-domain.py <new-domain>
    python3 scripts/set-domain.py --show        # print current domain (default)

<new-domain> may be "example.com", "https://example.com" or
"https://example.com/" and is normalised to an origin without trailing slash.
Every other link is relative, so this covers a host/domain move completely.
"""

import re
import sys
import xml.etree.ElementTree as ET
from pathlib import Path
from urllib.parse import urlsplit

ROOT = Path(__file__).resolve().parent.parent
TARGETS = ("robots.txt", "sitemap.xml")
SITEMAP_LINE = re.compile(r"^\s*Sitemap:\s*(https?://[^\s]+)\s*$", re.MULTILINE)
SITEMAP_NS = "{http://www.sitemaps.org/schemas/sitemap/0.9}"
SENTINEL = "\x00ORIGIN\x00"

def die(message):
    print(f"error: {message}", file=sys.stderr)
    raise SystemExit(1)

def normalize(value):
    raw = value.strip().rstrip("/")
    if "://" not in raw:
        raw = f"https://{raw}"
    parts = urlsplit(raw)
    host = parts.netloc.lower()
    if parts.scheme not in ("http", "https"):
        die(f"unsupported scheme {parts.scheme!r}; use http or https")
    if not host or "@" in host or parts.path not in ("", "/") or parts.query or parts.fragment:
        die(f"{value!r} is not a bare origin; expected example.com or https://example.com")
    if "." not in host and host != "localhost":
        die(f"{host!r} does not look like a domain name")
    return f"{parts.scheme}://{host}", host

def current_origin(robots_text):
    match = SITEMAP_LINE.search(robots_text)
    if not match:
        die("robots.txt has no 'Sitemap:' line; cannot detect the current domain")
    parts = urlsplit(match.group(1))
    return f"{parts.scheme}://{parts.netloc.lower()}"

def rewrite(text, old_host, new_origin, new_host):
    """Replace full-URL forms first, then any remaining bare-domain text."""
    full_count = 0
    for scheme in ("https", "http"):
        form = f"{scheme}://{old_host}"
        full_count += text.count(form)
        text = text.replace(form, SENTINEL)
    bare_pattern = re.compile(rf"(?<![\w.-]){re.escape(old_host)}(?![\w.-])")
    bare_count = len(bare_pattern.findall(text))
    text = bare_pattern.sub(new_host, text)
    return text.replace(SENTINEL, new_origin), full_count, bare_count

def check_sitemap(text, origin):
    try:
        root = ET.fromstring(text)
    except ET.ParseError as exc:
        die(f"sitemap.xml would not be valid XML after edit: {exc}")
    locs = [(el.text or "") for el in root.iter(f"{SITEMAP_NS}loc")]
    bad = [loc for loc in locs if not loc.startswith(origin)]
    if bad:
        die(f"sitemap.xml still has URLs outside {origin}: {bad}")
    return len(locs)

def main(argv):
    paths = {name: ROOT / name for name in TARGETS}
    missing = [name for name, path in paths.items() if not path.is_file()]
    if missing:
        die("missing required file(s): " + ", ".join(missing))

    old_origin = current_origin(paths["robots.txt"].read_text(encoding="utf-8"))
    old_host = urlsplit(old_origin).netloc.lower()

    if len(argv) == 1 or argv[1] == "--show":
        print(old_host)
        return
    if len(argv) != 2:
        die("expected exactly one argument; usage: python3 scripts/set-domain.py <new-domain>")
    if argv[1].startswith("-"):
        die(f"unknown option {argv[1]!r}; use --show to print the current domain")

    new_origin, new_host = normalize(argv[1])
    if new_origin == old_origin:
        print(f"Domain already set to {new_origin}; nothing to do.")
        return

    pending = {}
    for name, path in paths.items():
        updated, full, bare = rewrite(
            path.read_text(encoding="utf-8"), old_host, new_origin, new_host
        )
        pending[name] = (path, updated, full, bare)

    url_count = check_sitemap(pending["sitemap.xml"][1], new_origin)

    for name, (path, updated, full, bare) in pending.items():
        written = updated != path.read_text(encoding="utf-8")
        if written:
            path.write_text(updated, encoding="utf-8")
        note = "" if full + bare else "  [warning: no occurrences found]"
        print(f"{name}: {full + bare} replacement(s) [full={full}, bare={bare}]"
              f"{'' if written else ' [unchanged]'}{note}")

    print(f"{old_host} -> {new_host}")
    print(f"sitemap.xml: {url_count} <loc> URL(s), all under {new_origin}")


if __name__ == "__main__":
    main(sys.argv)
