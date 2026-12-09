# JustMapControl

A League of Legends match viewer: search a player by Riot ID, pick one of their recent games and replay it minute by minute on the map, with the kill feed and the full scoreboard.

**Live demo:** https://justmapcontrol.demo.younesbessa.com (demo mode with recorded games: search `MapControl#DEMO`, region EUW; no account needed, cache resets nightly)

![Match replay on the map](docs/screenshots/match.webp)

> School project (2022), team of 3 — my role: project setup and routing, pages, header/footer, search bar and region selector, scoreboard styling.

## Features

- **Player search** by region and Riot ID (`Name#TAG`), with the player's last 20 games (result, champion, K/D/A, duration).
- **Map replay**: a slider (or the play button) moves through the game one minute at a time and shows where each champion was, plus the kills, dragons, barons and towers of that minute. The last position shows every event of the game.
- **Kill feed** linked to the map: hovering an entry highlights its spot.
- **Scoreboard**: kills and gold per team, objectives, and for each player the champion, spells, K/D/A, damage, CS, gold and items.
- **Demo mode**: recorded players and matches, so the app works without a Riot API key.

| Search | Scoreboard |
| --- | --- |
| ![Search page](docs/screenshots/search.webp) | ![Scoreboard](docs/screenshots/scoreboard.webp) |

## Tech stack

**React 19 · TypeScript · Vite · PHP 8.4 · Symfony 7.4 LTS · Doctrine · MariaDB · Riot Games API · Docker**

## Run it locally

```bash
docker compose -f compose.demo.yaml up -d --build
```

Open <http://localhost:4100> and search one of the demo players (region **EUW**): **`MapControl#DEMO`** (jungle), **`Baron Steal#EUW`** (mid) or **`Ward Hoarder#EUW`** (support). The app has no user accounts, so there is nothing to log in to.

To use real Riot data instead, put `RIOT_DEMO=0` and `API_KEY=RGAPI-...` (a key from the [Riot developer portal](https://developer.riotgames.com/)) in a `.env` file next to `compose.demo.yaml` (see `.env.example`) and run the same command.

<details><summary>Without Docker (development)</summary>

```bash
# API: PHP 8.4 + Composer, and a MariaDB/MySQL server (or: cd api && docker compose up -d database)
cd api
composer install
# .env.local: APP_SECRET=..., DATABASE_URL=..., and RIOT_DEMO=1 or API_KEY=RGAPI-...
php bin/console doctrine:migrations:migrate
php -S 127.0.0.1:8000 -t public
php bin/phpunit                             # tests (SQLite, Riot API mocked)

# Front end: Node 22.22+
cd frontend
npm ci
VITE_API_URL=http://127.0.0.1:8000/api/ npm run dev    # http://localhost:3000
npm test && npm run lint && npm run build
```

</details>

## How it works

```
Browser ──▶ frontend (React, nginx) ──/api/──▶ api (Symfony) ──▶ Riot API: account-v1, summoner-v4, match-v5
                │                                   │          └─ or the recorded demo data (RIOT_DEMO=1)
                └──▶ Data Dragon CDN (images)        ▼
                                              MariaDB (cache of players, matches, timelines)
```

The API looks the player up (Riot ID → `puuid`), stores each match and timeline the first time it is requested, so Riot is never asked twice for the same data, and keeps the Riot key on the server. The front end draws the timeline frames (champion positions and events every minute) on the map. Images come from Riot's Data Dragon CDN; the latest game version is read from `versions.json` and cached for a day.

<details><summary>Project structure</summary>

```
frontend/                   React 19 + TypeScript (Vite)
├── src/pages/              Home (search) and Match (map + scoreboard)
├── src/components/         Searchbar, ResumeMatch (history), map, beacon, event (kill feed),
│                           scoreboard, champscore (player row), Header, Footer, Spinner
├── src/lib/                API client, Data Dragon helpers, timeline helpers (+ *.test.ts)
├── Dockerfile              static build served by nginx, /api/ proxied to the API
api/                        Symfony 7.4 API
├── src/Controller/         account, matches, timeline, static data, status routes (GET only)
├── src/Demo/               demo players and matches generated in the match-v5 format
├── src/Service/            RiotApi (Riot client), DataDragon (latest version, locale)
├── src/Command/            app:import-static-data, app:reset-riot-cache
├── src/EventSubscriber/    per-IP rate limiting on /api
├── tests/                  PHPUnit (RiotApiMock answers instead of Riot)
├── Dockerfile              PHP 8.4 + Apache, runs the migrations on start
compose.demo.yaml           MariaDB + API + front end, demo mode by default
docs/screenshots/
```

</details>

<details><summary>API endpoints</summary>

All routes are `GET` and return JSON. They are limited to `API_RATE_LIMIT` requests per minute per IP (`429` with `Retry-After` beyond).

| Route | Description |
| --- | --- |
| `/api/account/{riotId}/region/{region}` | Player by Riot ID (`Name%23TAG`; without a tag the region's default tag is used) on a platform such as `euw1`. `404` if unknown. |
| `/api/matchs/{puuid}` | The player's last 20 matches, most recent first. |
| `/api/match/{matchId}/account/{puuid}` | Match details (match-v5 `info`: participants, teams, objectives). |
| `/api/match/timeline/{matchId}` | Match timeline (match-v5 timeline `info.frames`). |
| `/api/status` | `{ demo, demoPlayers }`, used by the front end to show the demo hint. |
| `/api/champions[/{id}]`, `/api/items[/{id}]`, `/api/spell[/{id}]` | Static data imported with `php bin/console app:import-static-data`. |

`php bin/console app:reset-riot-cache` empties the cached players and matches (to run nightly on a public demo).

</details>

<details><summary>Configuration</summary>

`compose.demo.yaml` (root `.env`, see `.env.example`):

| Variable | Default | Description |
| --- | --- | --- |
| `FRONT_PORT`, `API_PORT` | `4100`, `4101` | Ports on the host |
| `RIOT_DEMO` | `1` | `1` = recorded demo data, `0` = real Riot API |
| `API_KEY` | empty | Riot API key, needed when `RIOT_DEMO=0` |
| `APP_SECRET` | demo value | Symfony secret, set a random one when deploying |
| `DB_USER`, `DB_PASSWORD` | `jmc`, demo value | MariaDB credentials |
| `DDRAGON_LOCALE` | `fr_FR` | Language of the imported static data |
| `API_RATE_LIMIT` | `60` | Requests per minute per IP on `/api` |
| `VITE_API_URL` | `/api/` | API base URL baked into the front-end build |

API only (`api/.env`, override in `api/.env.local`): `DATABASE_URL`, `CORS_ALLOW_ORIGIN`, `TRUSTED_PROXIES`, `RIOT_API_BASE_URL` (to point at a mock server).

</details>

## Notes

- Riot development API keys expire every 24 hours; a permanent deployment with real data needs a personal or production key from Riot (the demo mode needs none).
- Champion, item and map images are loaded from Riot's Data Dragon CDN.
- JustMapControl isn't endorsed by Riot Games. League of Legends and its assets belong to Riot Games, Inc.

## Team & credits

School project (autumn 2022) by:

- **[Younes Bessa](https://github.com/YounesBessa)** — about 80 of the 131 front-end commits: Create React App + TypeScript setup, React Router and routing (`/`, `/match/:id/:puuid`), the Home and Match pages, Header and Footer, the first version of the search bar and the region selector, most of the scoreboard and player-row styling (team tables, blue/red colours, responsive layout), styling of the event list and the map, and the merges of the feature branches. The back end comes from his [api_lol](https://github.com/YounesBessa/api_lol) repository (built with the team in 2022).
- **[m02xime](https://github.com/m02xime)** — most of the data fetching: account search, match history, dynamic scoreboard, item and spell images, the hover link between the map and the kill feed, and the mobile CSS.
- **[ClemBlue](https://github.com/ClemBlue)** — the map, the beacons, the timeline slider, the kill and objective events, and work on the scoreboard design.

The front end and the back end were two repositories, merged here with their history: [JustMapControl](https://github.com/YounesBessa/JustMapControl) (front end) and [api_lol](https://github.com/YounesBessa/api_lol) (Symfony API). Updated in 2026: Vite, Symfony 7.4, demo mode, rate limiting, latest Data Dragon version, tests and a refreshed UI.

Game data and images: [Riot Games API](https://developer.riotgames.com/) and Data Dragon.
