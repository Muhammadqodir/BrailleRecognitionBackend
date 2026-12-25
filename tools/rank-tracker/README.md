# Store rank tracker

`ranks.py` checks where Braille Translator & Scanner shows up in App Store and
Google Play search, once a day, and posts the result to the admin dashboard
(card "Search positions").

It runs on the US server (RackNerd, Buffalo NY) so Google Play answers the way
it does for people in the US. App Store results come from the store's own web
search page (`apps.apple.com/us/iphone/search`, first ~12 apps, same order as
the app); places further down come from the iTunes Search API and are marked
`api`.

## On the server

```
/usr/local/bin/braille-ranks.py      this file
/etc/rank-tracker.env                RANK_POST_URL + RANK_TOKEN (chmod 600)
/var/lib/rank-tracker/YYYY-MM-DD.json one file per day, kept
/var/log/rank-tracker.log            cron output
cron: 0 11 * * *  (UTC)  python3 /usr/local/bin/braille-ranks.py >> /var/log/rank-tracker.log 2>&1
```

The backend needs `RANK_TRACKER_TOKEN` in `.env` with the same value as
`RANK_TOKEN`. Empty token = the endpoint answers 401 to everyone.

Keywords are added and removed on the dashboard card. Each run first asks
`GET <RANK_POST_URL>/keywords` for the list; `US_KEYWORDS` / `OTHER` in the
script are only the fallback when that fails. A re-post of the same day
replaces that day.

`baseline-2026-12-08.json` is the hand check from 8 Dec 2026 (App Store via
the iTunes Search API), posted once so the card has a starting point.
