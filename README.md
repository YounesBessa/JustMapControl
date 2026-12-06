# JustMapControl (JMC)

JustMapControl is a **League of Legends match viewer**. You search for a summoner by region and name and get their recent games. Open a game to see:

- the full scoreboard,
- the team objectives,
- an interactive **map replay** of the kills, frame by frame.

This repository is the **React front-end** of a **group school project** from autumn 2022. The UI is mostly in French.

> The back end that queries the Riot Games API is in its own repository: **[api_lol](https://github.com/YounesBessa/api_lol)** (Symfony). The app needs it running to show any data.

## Team

- **[Younes Bessa](https://github.com/YounesBessa)** (repository owner)
- **[m02xime](https://github.com/m02xime)**
- **[ClemBlue](https://github.com/ClemBlue)**

### My contributions (Younes Bessa)

About 80 of the 131 commits are mine. From the git history:

- **Project setup:** Create React App + TypeScript, React Router, and the routing in `App.tsx` (`/` and `/match/:number/:puuid`).
- **Pages:** `pages/Home.tsx` and `pages/Match.tsx`.
- **Header and Footer** components (layout and styles).
- **Search bar:** the first version of the component, the region selector (EUW, EUNE, NA, KR…) and its styling.
- **Scoreboard and player rows:** most of the styling of `champscore` and `scoreboard` (team tables, blue/red team colours, responsive layout), and the layout of the player rows.
- Styling work on the event list and the map, plus the merges of the feature branches.

**m02xime** wrote most of the data fetching: the account search, the match history (`ResumeMatch`), the dynamic scoreboard and the item/spell images. He also did the hover link between the map and the kill feed and the mobile CSS. **ClemBlue** built the map, the beacons, the timeline slider and the kill and objective events, and also worked on the scoreboard design.

## Features

- **Summoner search** by region (`euw1`, `eun1`, `na1`, `kr`, `jp1`, `br1`, `la1`, `la2`, `oc1`, `tr1`, `ru`) and summoner name.
- **Match history:** win or loss, champion and level, game duration and K/D/A for each game. Click a game to open it.
- **Match page** (`/match/:matchId/:puuid`):
  - **Map replay:** a slider moves through the timeline frames (one per minute). Champion kills appear as blue or red dots on the Summoner's Rift map. The last position of the slider shows every kill of the game.
  - **Kill feed** for the selected frame: champion kills, and elite monsters (dragons by type, Baron, Rift Herald). Hovering a kill highlights its dot on the map.
  - **Scoreboard:** total kills and gold per team as proportional bars, plus baron, dragon and tower counts. Each player row shows the champion, level, summoner spells, K/D/A, damage, CS and items.
- Champion, item and spell images come from Riot's Data Dragon CDN.

## Tech stack

- React 18 + TypeScript (some components in JSX), bootstrapped with Create React App 5 (`react-scripts` 5.0.1)
- React Router 6
- axios
- Plain CSS per component

## Project structure

```
src/
├── App.tsx                 routes
├── pages/
│   ├── Home.tsx            header + search bar + footer
│   └── Match.tsx           map + scoreboard
├── components/
│   ├── Header/ Footer/
│   ├── Searchbar/          region + summoner search, fetches the account
│   ├── ResumeMatch/        match history list
│   ├── map/                timeline slider, beacons and kill feed
│   ├── beacon/             a kill dot on the map
│   ├── event/              a kill-feed entry
│   ├── scoreboard/         team stats and objectives
│   └── champscore/         one player row
└── images/                 header art, map, icons
public/images/              dragon / baron / herald icons, search placeholder
```

## Environment variables

Copy `.env.example` to `.env`:

| Variable | Description |
| --- | --- |
| `REACT_APP_API_URL` | Base URL of the [api_lol](https://github.com/YounesBessa/api_lol) back end, **with a trailing slash** (e.g. `http://127.0.0.1:8000/api/`) |

The front-end uses these endpoints of [api_lol](https://github.com/YounesBessa/api_lol):

| Endpoint | Used by | Expected response |
| --- | --- | --- |
| `GET account/{summonerName}/region/{region}` | Searchbar | array whose first item has a `puuid` |
| `GET matchs/{puuid}` | ResumeMatch | array of `{ idMatch, championName, champLevel, win, timePlayed, kills, deaths, assists }` |
| `GET match/{matchId}/account/{puuid}` | Scoreboard, Map | array whose first item has `matchJson` (the Riot match-v5 `info` object: `participants`, `teams`) |
| `GET match/timeline/{matchId}` | Map | object with `matchJson.frames` (the Riot match-v5 timeline `info.frames`) |

## Install and run

Requires Node.js (tested with Node 24 and npm 11).

```bash
npm ci
cp .env.example .env    # point REACT_APP_API_URL at the back-end
npm start               # http://localhost:3000
npm run build           # production build in build/
```

## Limitations

- Without a running [api_lol](https://github.com/YounesBessa/api_lol), the home page renders but searches return nothing. Errors are logged to the console.
- The player search relies on Riot's summoner-name lookup, which Riot has since removed in favour of Riot IDs (see the [api_lol limitations](https://github.com/YounesBessa/api_lol#limitations)).
- Data Dragon versions are hard-coded (`12.18.1` for champions and spells, `12.20.1` for items). Champions or items released after that version have no image.
- There are no loading or "player not found" messages in the UI.
- No tests (the default CRA test file was removed).
- `src/fonts/Fortheenas_01 Bold.otf` is committed but not used.
