#!/usr/bin/env python3
"""Daily store search positions for Braille Translator & Scanner.

Runs on a US server (RackNerd, Buffalo NY) so Google Play answers as it does
for US users. For each keyword it records our position in App Store and
Google Play search plus the top 10 apps, writes the day to a JSON file and,
when RANK_POST_URL / RANK_TOKEN are set, posts it to the admin backend.

  python3 ranks.py              # all keywords, print + save + post
  python3 ranks.py --no-post    # save only
  python3 ranks.py --only us    # one country

Config (optional) in /etc/rank-tracker.env:
  RANK_POST_URL=https://braillescanner.com/api/internal/store-ranks
  RANK_TOKEN=<shared secret, same as RANK_TRACKER_TOKEN in the backend .env>
"""
import argparse
import datetime as dt
import html
import json
import os
import random
import re
import sys
import time
import urllib.parse
import urllib.request

APPLE_ID = "1669110413"
PLAY_ID = "uz.mq.braillerecognition"

# Used only when the dashboard's list cannot be fetched (see fetch_jobs).
US_KEYWORDS = [
    "braille",
    "braille translator",
    "braille translate",
    "translate braille",
    "braille scanner",
    "braille reader",
    "braille ai",
    "braille recognition",
    "read braille",
    "braille to english",
    "braille to text",
    "text to braille",
    "english to braille",
    "braille converter",
    "braille decoder",
    "braille camera",
    "braille ocr",
    "scan braille",
    "braille app",
    "braille alphabet",
    "learn braille",
    "braille keyboard",
    "blind",
]
# Other English markets: core words only.
OTHER = {
    "gb": ["braille", "braille translator", "braille scanner", "braille reader", "braille to english"],
    "ca": ["braille", "braille translator", "braille scanner", "braille reader", "braille to english"],
    "au": ["braille", "braille translator", "braille scanner", "braille reader", "braille to english"],
    "in": ["braille", "braille translator", "braille scanner", "braille reader", "braille to english"],
}

UA = ("Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/131.0 Safari/537.36")


def get(url, tries=3):
    last = None
    for i in range(tries):
        try:
            req = urllib.request.Request(url, headers={
                "User-Agent": UA, "Accept-Language": "en-US,en;q=0.9"})
            with urllib.request.urlopen(req, timeout=30) as r:
                return r.read().decode("utf-8", "replace")
        except Exception as e:  # noqa: BLE001
            last = e
            time.sleep(5 * (i + 1))
    raise last


def apple(term, country):
    """Position from the App Store web search (same order as the app's search,
    first page ~12 apps); deeper positions from the iTunes Search API."""
    q = urllib.parse.quote(term)
    page = get(f"https://apps.apple.com/{country}/iphone/search?term={q}")
    seen, top = set(), []
    for m in re.finditer(r'aria-label="([^"]*)" href="https://apps\.apple\.com/'
                         + country + r'/app/[^"]*/id(\d+)"', page):
        name, aid = html.unescape(m.group(1)), m.group(2)
        if aid not in seen:
            seen.add(aid)
            top.append({"id": aid, "name": name})
    rank = next((i + 1 for i, a in enumerate(top) if a["id"] == APPLE_ID), None)
    source = "web"
    if rank is None or len(top) < 10:
        api = json.loads(get("https://itunes.apple.com/search?" + urllib.parse.urlencode(
            {"term": term, "country": country, "entity": "software", "limit": 200})))
        res = api.get("results", [])
        if rank is None:
            rank = next((i + 1 for i, r in enumerate(res)
                         if str(r.get("trackId")) == APPLE_ID), None)
            source = "api"
        if len(top) < 10:
            for r in res:
                if str(r["trackId"]) not in seen and len(top) < 10:
                    seen.add(str(r["trackId"]))
                    top.append({"id": str(r["trackId"]), "name": r.get("trackName", "")})
    return rank, source, top[:10]


def play(term, country):
    q = urllib.parse.quote(term)
    page = get(f"https://play.google.com/store/search?q={q}&c=apps&hl=en&gl={country.upper()}")
    ids = []
    for m in re.finditer(r'/store/apps/details\?id=([A-Za-z0-9_.]+)', page):
        if m.group(1) not in ids:
            ids.append(m.group(1))
    rank = next((i + 1 for i, a in enumerate(ids) if a == PLAY_ID), None)
    top = [{"id": a, "name": play_name(page, a)} for a in ids[:10]]
    return rank, "web", top


SKIP = re.compile(r"^(Contains ads|In-app purchases|Install|Free|Editors' Choice|Everyone|Teen|Mature 17\+|Rated for \S+|[\d.,]+\s*(star|K|M|B)?\+?)$", re.I)


def play_name(page, pkg):
    """Title of the card that links to pkg: vWM94c in the big first card,
    DdYX5 in list cards, otherwise the first text that is not a badge."""
    i = page.find(f"/store/apps/details?id={pkg}")
    chunk = page[i:i + 6000]
    m = re.search(r'class="(?:vWM94c|DdYX5)"[^>]*>([^<]{1,120})<', chunk)
    if m:
        return html.unescape(m.group(1))
    for m in re.finditer(r'<span[^>]*>([^<]{2,120})</span>', chunk):
        text = html.unescape(m.group(1)).strip()
        if not SKIP.match(text):
            return text
    return ""


def load_env(path="/etc/rank-tracker.env"):
    if os.path.exists(path):
        for line in open(path):
            line = line.strip()
            if line and not line.startswith("#") and "=" in line:
                k, v = line.split("=", 1)
                os.environ.setdefault(k.strip(), v.strip())


def fetch_jobs():
    """(country, keyword) pairs from the dashboard card, or None if there is no
    backend configured or it does not answer."""
    url, token = os.environ.get("RANK_POST_URL"), os.environ.get("RANK_TOKEN")
    if not url or not token:
        return None
    try:
        req = urllib.request.Request(url.rstrip("/") + "/keywords", headers={
            "Accept": "application/json", "Authorization": f"Bearer {token}",
            "User-Agent": "rank-tracker/1"})
        with urllib.request.urlopen(req, timeout=30) as r:
            return [(k["country"], k["keyword"]) for k in json.load(r)["keywords"]]
    except Exception as e:  # noqa: BLE001
        print("keyword list not fetched, using the built-in one:", e, flush=True)
        return None


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--no-post", action="store_true")
    ap.add_argument("--only")
    ap.add_argument("--out", default="/var/lib/rank-tracker")
    a = ap.parse_args()
    load_env()

    jobs = fetch_jobs()
    if jobs is None:
        jobs = [("us", k) for k in US_KEYWORDS]
        for c, ks in OTHER.items():
            jobs += [(c, k) for k in ks]
    if a.only:
        jobs = [j for j in jobs if j[0] == a.only]
    if not jobs:
        print("no keywords to check")
        return 0

    day = dt.datetime.now(dt.timezone.utc).date().isoformat()
    rows = []
    for country, kw in jobs:
        for store, fn in (("app_store", apple), ("google_play", play)):
            try:
                rank, source, top = fn(kw, country)
                err = None
            except Exception as e:  # noqa: BLE001
                rank, source, top, err = None, "error", [], str(e)[:200]
            rows.append({"store": store, "country": country, "keyword": kw,
                         "rank": rank, "source": source, "top": top, "error": err})
            print(f"{store:11} {country} {kw:22} {rank if rank else '-':>4} {source}",
                  flush=True)
            time.sleep(random.uniform(2.5, 5.0))

    payload = {"date": day, "checked_at": dt.datetime.now(dt.timezone.utc).isoformat(),
               "rows": rows}
    os.makedirs(a.out, exist_ok=True)
    path = os.path.join(a.out, f"{day}.json")
    with open(path, "w") as f:
        json.dump(payload, f, ensure_ascii=False, indent=1)
    print("saved", path)

    url, token = os.environ.get("RANK_POST_URL"), os.environ.get("RANK_TOKEN")
    if not a.no_post and url and token:
        req = urllib.request.Request(url, data=json.dumps(payload).encode(), method="POST",
                                     headers={"Content-Type": "application/json",
                                              "Accept": "application/json",
                                              "Authorization": f"Bearer {token}",
                                              "User-Agent": "rank-tracker/1"})
        with urllib.request.urlopen(req, timeout=60) as r:
            print("posted", r.status, r.read()[:200].decode())
    errors = sum(1 for r in rows if r["error"])
    return 1 if errors > len(rows) // 2 else 0


if __name__ == "__main__":
    sys.exit(main())
