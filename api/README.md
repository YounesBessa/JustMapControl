# api_lol – JustMapControl back end

Symfony 7.4 (LTS) REST API behind [**JustMapControl**](https://github.com/YounesBessa/JustMapControl), a school project (2022) that replays a League of Legends match on the map: kills, objectives and the scoreboard over time.

The API sits between the React front end and the [Riot Games API](https://developer.riotgames.com/). It looks up a player, fetches their recent matches and the match timelines, and caches everything in a MySQL/MariaDB database so the same data isn't requested from Riot twice. The Riot API key stays on the server.

```
JustMapControl (React) ──HTTP──▶ api_lol (Symfony) ──▶ Riot API (account-v1, summoner-v4, match-v5)
                                        │          └─▶ Data Dragon (champions, items, spells)
                                        ▼
                                 MySQL / MariaDB cache
```

## Endpoints

All routes are prefixed with `/api` and return JSON.

| Route | Description |
| --- | --- |
| `GET /api/account/{riotId}/region/{region}` | Player account (`puuid`, Riot ID, level…) looked up by **Riot ID** `Name#TAG`, URL-encoded as `Name%23TAG`. Without a tag, the region's default tag is used (`Name` on `euw1` → `Name#EUW`). `region` is a platform id like `euw1`, `na1`, `kr`. Fetched from Riot (account-v1, then summoner-v4) on the first call, then served from the database. `404` if the player doesn't exist. |
| `GET /api/matchs/{puuid}` | The player's last 20 matches, most recent first, with their champion, level, K/D/A, duration and result. New matches are fetched from Riot on each call; matches already stored are not requested again. |
| `GET /api/match/{matchId}/account/{puuid}` | Full match details (Riot match-v5 `info`: participants, teams, objectives). Each participant's `summonerName` is filled with their Riot ID, since Riot no longer sends summoner names. |
| `GET /api/match/timeline/{matchId}` | Match timeline (Riot match-v5 timeline `info.frames`), used to replay events on the map. |
| `GET /api/champions`, `/api/champions/{id}` | Champions stored in the database. |
| `GET /api/items`, `/api/items/{id}` | Items stored in the database. |
| `GET /api/spell`, `/api/spell/{id}` | Summoner spells stored in the database. |
| `GET /api/BDDchampions`, `/api/BDDitems`, `/api/BDDSpell` | One-off import of champions, items and spells from Data Dragon (12.17.1, French) into the database. |

## Tech stack

PHP 8.4+, Symfony 7.4 LTS, Doctrine ORM 3 / DBAL 4 with DoctrineMigrationsBundle 4, Symfony HttpClient and Serializer, NelmioCorsBundle, PHPUnit 13.

Symfony 7.4 is a long-term support release (bug fixes until November 2028, security fixes until November 2029). Symfony 7.4 itself runs on PHP 8.2, but DoctrineBundle 3, DoctrineMigrationsBundle 4 and PHPUnit 13 require PHP 8.4.

## Getting started

Requirements: PHP 8.4 or later (with the `ctype`, `iconv`, `pdo_mysql` and, for the tests, `pdo_sqlite` extensions), Composer 2, MySQL 8 or MariaDB 10.4+ (or the MariaDB service in `compose.yaml`), and a Riot API key from the [Riot developer portal](https://developer.riotgames.com/).

```bash
git clone https://github.com/YounesBessa/api_lol.git
cd api_lol
composer install
```

Put your secrets in `.env.local` (ignored by git), never in `.env`:

```dotenv
APP_SECRET=<a random string>
API_KEY="RGAPI-..."
DATABASE_URL="mysql://user:password@127.0.0.1:3306/api_lol?serverVersion=11.8.5-MariaDB&charset=utf8mb4"
```

Set `serverVersion` to the version of your server (for example `8.0.32` for MySQL, `10.4.11-MariaDB` for MariaDB 10.4).

To run MariaDB with Docker instead, `docker compose up -d database` starts MariaDB 11.8 (user `app`, password `!ChangeMe!`, database `api_lol`), and `docker compose port database 3306` gives the host port to put in `DATABASE_URL`.

Then create the database and start the server:

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate   # also upgrades a database created in 2022
symfony server:start        # or: php -S 127.0.0.1:8000 -t public
```

Call `/api/BDDchampions`, `/api/BDDitems` and `/api/BDDSpell` once to fill the static data, then point the front end at the API:

```dotenv
# JustMapControl/.env
REACT_APP_API_URL=http://127.0.0.1:8000/api/
```

| Variable | Description |
| --- | --- |
| `API_KEY` | Riot API key (sent as `X-Riot-Token`) |
| `APP_SECRET` | Symfony secret |
| `DATABASE_URL` | Doctrine connection string |
| `CORS_ALLOW_ORIGIN` | Regex of origins allowed by CORS (`(.*)` by default) |
| `RIOT_API_BASE_URL` | Riot API base URL, `{host}` being replaced by the routing value (`euw1`, `europe`…). Defaults to `https://{host}.api.riotgames.com`; change it only to point at a mock server in tests. |

## Tests

```bash
php bin/phpunit
```

The tests use SQLite (see `.env.test`) and never call Riot: in the test environment, HttpClient answers with `tests/RiotApiMock.php`.

## Limitations

- Riot development keys expire every 24 hours; a long-running deployment needs a personal or production key.
- Routes accept any HTTP method, and there is no rate limiting. A Riot error while loading a match or timeline returns `502`; while refreshing the match list, the cached matches are returned instead.
- Data Dragon version 12.17.1 and the `fr_FR` locale are hard-coded.

## Authors

School project by **Younes Bessa** and the JustMapControl team (2022).
