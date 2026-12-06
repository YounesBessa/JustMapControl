<?php

namespace App\Demo;

/**
 * Recorded-looking Riot API data for demo mode (RIOT_DEMO=1) and the tests.
 *
 * Riot development keys expire every 24 hours, so a public demo can't rely on the real API.
 * This class knows a few players on euw1 and builds their recent matches and timelines in the
 * exact shape of account-v1, summoner-v4 and match-v5. Everything is generated from a seed
 * (the match id), so the same match always comes back identical, and the numbers are consistent:
 * the kills, deaths and assists of each player, the team objectives and the timeline events agree.
 */
final class DemoRiotData
{
    public const PLATFORM = 'euw1';

    /** Players that can be searched in demo mode: Riot ID, main role, champion pool. */
    public const PLAYERS = [
        ['gameName' => 'MapControl', 'tagLine' => 'DEMO', 'role' => 'JUNGLE', 'champions' => ['LeeSin', 'Viego', 'Vi', 'Graves'], 'level' => 412, 'icon' => 5734],
        ['gameName' => 'Baron Steal', 'tagLine' => 'EUW', 'role' => 'MIDDLE', 'champions' => ['Ahri', 'Syndra', 'Sylas', 'Orianna'], 'level' => 287, 'icon' => 4568],
        ['gameName' => 'Ward Hoarder', 'tagLine' => 'EUW', 'role' => 'UTILITY', 'champions' => ['Thresh', 'Nautilus', 'Lulu', 'Rakan'], 'level' => 198, 'icon' => 3505],
    ];

    private const MATCHES_PER_PLAYER = 8;

    /** Riot IDs of the other players met in the demo games. */
    private const OTHER_PLAYERS = [
        'Kiwi Sauvage#EUW', 'Le Roi Poro#PORO', 'NoFlashNoFear#EUW', 'Tilted Tuesday#2201', 'Gromp Enjoyer#EUW',
        'Minuit Moins Une#FR1', 'Raptor Camp#EUW', 'Blue Buff Thief#EUW', 'Nexus Doré#FR2', 'Krugs Collector#EUW',
        'Smite Diff#666', 'Petit Pingu#EUW', 'Zoneur Pro#EUW', 'Perfect CS#EUW', 'Herald Rider#EUW',
        'Pink Ward#EUW', 'Lane Swap#2014', 'Croissant Gank#FR1', 'Bot Diff#EUW', 'FlashOnF#EUW',
        'Inhib Down#EUW', 'Ace Player#ACE', 'Mid or Feed#EUW', 'Elder Buff#EUW', 'Nashor Hunter#EUW',
        'TP Flank#EUW', 'Shutdown Gold#EUW', 'Vision Score#EUW', 'Late Game Carry#EUW', 'Solo Queue Hero#EUW',
        'Lune Rouge#FR1', 'Chat Noir#MEOW', 'Tower Diver#EUW', 'Kite Master#EUW', 'Calm Toplaner#EUW',
    ];

    private const CHAMPION_IDS = [
        'Darius' => 122, 'Fiora' => 114, 'Aatrox' => 266, 'Ornn' => 516, 'KSante' => 897, 'Renekton' => 58,
        'Camille' => 164, 'Garen' => 86, 'LeeSin' => 64, 'Viego' => 234, 'Vi' => 254, 'Graves' => 104,
        'Sejuani' => 113, 'Kindred' => 203, 'Nidalee' => 76, 'Ahri' => 103, 'Syndra' => 134, 'Orianna' => 61,
        'Sylas' => 517, 'Yasuo' => 157, 'Akali' => 84, 'Zed' => 238, 'Viktor' => 112, 'Lux' => 99,
        'Jinx' => 222, 'Caitlyn' => 51, 'Ezreal' => 81, 'Kaisa' => 145, 'Jhin' => 202, 'Vayne' => 67,
        'Xayah' => 498, 'Ashe' => 22, 'MissFortune' => 21, 'Thresh' => 412, 'Leona' => 89, 'Nautilus' => 111,
        'Rakan' => 497, 'Lulu' => 117, 'Milio' => 902, 'Braum' => 201,
    ];

    private const ROLES = ['TOP', 'JUNGLE', 'MIDDLE', 'BOTTOM', 'UTILITY'];

    private const POOLS = [
        'TOP' => ['Darius', 'Fiora', 'Aatrox', 'Ornn', 'KSante', 'Renekton', 'Camille', 'Garen'],
        'JUNGLE' => ['LeeSin', 'Viego', 'Vi', 'Graves', 'Sejuani', 'Kindred', 'Nidalee'],
        'MIDDLE' => ['Ahri', 'Syndra', 'Orianna', 'Sylas', 'Yasuo', 'Akali', 'Zed', 'Viktor', 'Lux'],
        'BOTTOM' => ['Jinx', 'Caitlyn', 'Ezreal', 'Kaisa', 'Jhin', 'Vayne', 'Xayah', 'Ashe', 'MissFortune'],
        'UTILITY' => ['Thresh', 'Leona', 'Nautilus', 'Rakan', 'Lulu', 'Milio', 'Braum'],
    ];

    /** Completed items in build order, then boots (item ids of the current Data Dragon). */
    private const BUILDS = [
        'Darius' => [[6631, 3053, 3742, 3065, 3075], 3047], 'Fiora' => [[6610, 3074, 3053, 6333, 3026], 3111],
        'Aatrox' => [[3071, 6333, 3053, 6694, 3026], 3047], 'Ornn' => [[3068, 3075, 3065, 3143, 2504], 3047],
        'KSante' => [[3068, 3075, 3065, 3143, 2504], 3111], 'Renekton' => [[3071, 3053, 6333, 3742, 3026], 3047],
        'Camille' => [[3078, 3074, 3053, 6333, 3026], 3111], 'Garen' => [[6631, 3053, 6333, 3742, 3026], 3047],
        'LeeSin' => [[6692, 3071, 6333, 3053, 3026], 3111], 'Viego' => [[3153, 3078, 6333, 3053, 3026], 3047],
        'Vi' => [[6692, 3071, 6333, 3053, 3026], 3047], 'Graves' => [[3142, 6694, 3814, 3036, 3026], 3158],
        'Sejuani' => [[3068, 3075, 3065, 3143, 3742], 3047], 'Kindred' => [[6672, 3153, 3031, 3036, 3026], 3006],
        'Nidalee' => [[6655, 4645, 3089, 3157, 3135], 3020], 'Ahri' => [[6655, 4645, 3089, 3157, 3135], 3020],
        'Syndra' => [[6655, 4645, 3089, 3157, 3135], 3020], 'Orianna' => [[6655, 3089, 4645, 3157, 3135], 3020],
        'Sylas' => [[4633, 3157, 3089, 4645, 3135], 3020], 'Yasuo' => [[3153, 3031, 3046, 3072, 3026], 3006],
        'Akali' => [[4633, 3157, 3089, 4645, 3135], 3020], 'Zed' => [[3142, 6692, 3814, 6694, 3026], 3047],
        'Viktor' => [[6655, 4645, 3089, 3157, 3135], 3020], 'Lux' => [[6655, 4645, 3089, 3157, 3135], 3020],
        'Jinx' => [[6672, 3031, 3046, 3036, 3072], 3006], 'Caitlyn' => [[6672, 3031, 3036, 3046, 3072], 3006],
        'Ezreal' => [[3078, 3161, 3036, 6694, 3026], 3158], 'Kaisa' => [[6672, 3124, 3115, 3135, 3157], 3006],
        'Jhin' => [[3094, 3031, 3036, 3072, 3026], 3009], 'Vayne' => [[3153, 3124, 3091, 3036, 3026], 3006],
        'Xayah' => [[6672, 3031, 3046, 3036, 3072], 3006], 'Ashe' => [[3153, 3124, 3091, 3031, 3026], 3006],
        'MissFortune' => [[3142, 6694, 3814, 3036, 3026], 3006], 'Thresh' => [[3869, 3190, 3109, 3050, 2504], 3111],
        'Leona' => [[3869, 3190, 3109, 3050, 3075], 3047], 'Nautilus' => [[3869, 3190, 3109, 3050, 3742], 3047],
        'Rakan' => [[3876, 3190, 3107, 3109, 3050], 3158], 'Lulu' => [[3876, 6617, 3107, 3504, 3222], 3158],
        'Milio' => [[3876, 6617, 3504, 3107, 3222], 3158], 'Braum' => [[3869, 3190, 3109, 3050, 3143], 3047],
    ];

    /** Summoner spells per role (Flash + one of the second spells). */
    private const SPELLS = [
        'TOP' => [12, 14], 'JUNGLE' => [11], 'MIDDLE' => [14, 12], 'BOTTOM' => [7, 21], 'UTILITY' => [14, 3],
    ];

    /** Map geometry (Summoner's Rift units, blue base bottom-left). */
    private const FOUNTAIN = [100 => [550, 580], 200 => [14300, 14400]];
    private const LANES = [
        'TOP' => [[1700, 3600], [1700, 12000], [2900, 13200], [11300, 13300]],
        'MIDDLE' => [[3300, 3300], [11600, 11600]],
        'BOTTOM' => [[3600, 1700], [12000, 1700], [13200, 2900], [13300, 11300]],
    ];
    private const BLUE_CAMPS = [[3800, 7950], [7750, 4050], [2100, 8450], [8450, 2700], [3800, 6500], [7000, 5400]];
    private const DRAGON_PIT = [9866, 4414];
    private const BARON_PIT = [5007, 10471];
    /** Towers of the blue side per lane, outer to inhibitor; red towers are mirrored. */
    private const BLUE_TOWERS = [
        'TOP_LANE' => [[981, 10441], [1512, 6699], [1169, 4287]],
        'MID_LANE' => [[5846, 6396], [5048, 4812], [3651, 3696]],
        'BOT_LANE' => [[10504, 1029], [6919, 1483], [4281, 1253]],
    ];
    private const TOWER_TYPES = ['OUTER_TURRET', 'INNER_TURRET', 'BASE_TURRET'];
    private const DRAGONS = ['FIRE_DRAGON', 'WATER_DRAGON', 'EARTH_DRAGON', 'AIR_DRAGON', 'HEXTECH_DRAGON', 'CHEMTECH_DRAGON'];

    private int $seed = 1;

    /** account-v1 by Riot ID (case-insensitive like Riot). */
    public function account(string $gameName, string $tagLine): ?array
    {
        foreach (self::PLAYERS as $player) {
            if (strcasecmp($player['gameName'], $gameName) === 0 && strcasecmp($player['tagLine'], $tagLine) === 0) {
                return ['puuid' => self::puuid($player['gameName'] . '#' . $player['tagLine']), 'gameName' => $player['gameName'], 'tagLine' => $player['tagLine']];
            }
        }
        return null;
    }

    /** summoner-v4 by puuid. */
    public function summoner(string $puuid): ?array
    {
        $player = $this->playerByPuuid($puuid);
        if ($player === null) {
            return null;
        }
        return [
            'puuid' => $puuid,
            'profileIconId' => self::PLAYERS[$player]['icon'],
            'revisionDate' => $this->matchStart($player, 0) * 1000 + 3_000_000,
            'summonerLevel' => self::PLAYERS[$player]['level'],
        ];
    }

    /** match-v5 ids of a player, most recent first. */
    public function matchIds(string $puuid, int $count = 20): array
    {
        $player = $this->playerByPuuid($puuid);
        if ($player === null) {
            return [];
        }
        $ids = [];
        for ($k = 0; $k < min($count, self::MATCHES_PER_PLAYER); ++$k) {
            $ids[] = self::matchId($player, $k);
        }
        return $ids;
    }

    public function match(string $matchId): ?array
    {
        $game = $this->game($matchId);
        return $game ? $game['match'] : null;
    }

    public function timeline(string $matchId): ?array
    {
        $game = $this->game($matchId);
        return $game ? $game['timeline'] : null;
    }

    /** Deterministic 78-character puuid, like Riot's. */
    public static function puuid(string $riotId): string
    {
        return substr(strtr(base64_encode(hash('sha512', 'jmc-demo:' . $riotId, true)), '+/', '-_'), 0, 78);
    }

    private static function matchId(int $player, int $k): string
    {
        // Ids grow over time on a platform: the first match of the list is the most recent.
        return 'EUW1_' . (7254180000 - $k * 3907 - $player * 1301);
    }

    private function playerByPuuid(string $puuid): ?int
    {
        foreach (self::PLAYERS as $i => $player) {
            if (self::puuid($player['gameName'] . '#' . $player['tagLine']) === $puuid) {
                return $i;
            }
        }
        return null;
    }

    /** Start of a match, in seconds: a few games a day before 6 December 2026. */
    private function matchStart(int $player, int $k): int
    {
        return 1796544000 - $k * 19800 - $player * 4100;
    }

    /** @return array{match: array, timeline: array}|null */
    private function game(string $matchId): ?array
    {
        foreach (self::PLAYERS as $player => $unused) {
            for ($k = 0; $k < self::MATCHES_PER_PLAYER; ++$k) {
                if (self::matchId($player, $k) === $matchId) {
                    return $this->generate($matchId, $player, $k);
                }
            }
        }
        return null;
    }

    // ---------------------------------------------------------------- generation

    private function rand(): float
    {
        // xorshift32: small, fast and identical on every platform.
        $x = $this->seed;
        $x ^= ($x << 13) & 0xFFFFFFFF;
        $x ^= $x >> 17;
        $x ^= ($x << 5) & 0xFFFFFFFF;
        $this->seed = $x & 0xFFFFFFFF;
        return $this->seed / 4294967296;
    }

    private function between(float $min, float $max): float
    {
        return $min + ($max - $min) * $this->rand();
    }

    private function int(int $min, int $max): int
    {
        return $min + (int) floor($this->rand() * ($max - $min + 1));
    }

    private function pick(array $list): mixed
    {
        return $list[$this->int(0, count($list) - 1)];
    }

    private function generate(string $matchId, int $demoPlayer, int $k): array
    {
        $this->seed = crc32($matchId) ?: 1;
        $demo = self::PLAYERS[$demoPlayer];

        $demoTeam = $this->rand() < 0.5 ? 100 : 200;
        $demoWins = $this->rand() < 0.62;
        $winner = $demoWins ? $demoTeam : 300 - $demoTeam;
        $minutes = $this->int(24, 36);
        $duration = $minutes * 60 + $this->int(5, 55);
        $start = $this->matchStart($demoPlayer, $k);

        // ---- the ten participants (1-5 blue, 6-10 red, in role order)
        $others = self::OTHER_PLAYERS;
        $used = [];
        $participants = [];
        foreach ([100, 200] as $team) {
            foreach (self::ROLES as $r => $role) {
                $id = ($team === 100 ? 1 : 6) + $r;
                if ($team === $demoTeam && $role === $demo['role']) {
                    $riotId = $demo['gameName'] . '#' . $demo['tagLine'];
                    $champion = $this->pick(array_values(array_diff($demo['champions'], $used)));
                } else {
                    do {
                        $riotId = $this->pick($others);
                    } while (in_array($riotId, array_column($participants, 'riotId'), true));
                    $champion = $this->pick(array_values(array_diff(self::POOLS[$role], $used, $demo['champions'])));
                }
                $used[] = $champion;
                $participants[$id] = ['id' => $id, 'team' => $team, 'role' => $role, 'riotId' => $riotId, 'champion' => $champion,
                    'kills' => 0, 'deaths' => 0, 'assists' => 0, 'deathTimes' => [], 'dragons' => 0, 'barons' => 0];
            }
        }
        $byTeamRole = fn (int $team, string $role): int => ($team === 100 ? 1 : 6) + array_search($role, self::ROLES, true);

        // ---- objectives first: dragons, herald, barons, towers
        $events = [];
        $teamObjectives = [100 => ['dragon' => 0, 'baron' => 0, 'riftHerald' => 0, 'tower' => 0, 'inhibitor' => 0], 200 => ['dragon' => 0, 'baron' => 0, 'riftHerald' => 0, 'tower' => 0, 'inhibitor' => 0]];
        $objectiveTimes = []; // minute => [x, y] where the teams group

        $t = $this->between(5.2, 6.5);
        while ($t < $minutes - 1) {
            $team = $this->rand() < 0.64 ? $winner : 300 - $winner;
            $elder = $teamObjectives[100]['dragon'] >= 4 || $teamObjectives[200]['dragon'] >= 4;
            $killer = $byTeamRole($team, $this->rand() < 0.8 ? 'JUNGLE' : 'BOTTOM');
            $events[] = ['type' => 'ELITE_MONSTER_KILL', 'timestamp' => (int) ($t * 60000), 'killerId' => $killer, 'killerTeamId' => $team,
                'monsterType' => 'DRAGON', 'monsterSubType' => $elder ? 'ELDER_DRAGON' : $this->pick(self::DRAGONS), 'position' => ['x' => self::DRAGON_PIT[0], 'y' => self::DRAGON_PIT[1]]];
            ++$teamObjectives[$team]['dragon'];
            ++$participants[$killer]['dragons'];
            $objectiveTimes[(int) ceil($t)] = self::DRAGON_PIT;
            $t += $elder ? 6 : $this->between(5.1, 6.2);
        }
        $t = $this->between(14.2, 15.5);
        $team = $this->rand() < 0.6 ? $winner : 300 - $winner;
        $events[] = ['type' => 'ELITE_MONSTER_KILL', 'timestamp' => (int) ($t * 60000), 'killerId' => $byTeamRole($team, 'JUNGLE'), 'killerTeamId' => $team,
            'monsterType' => 'RIFTHERALD', 'position' => ['x' => self::BARON_PIT[0], 'y' => self::BARON_PIT[1]]];
        ++$teamObjectives[$team]['riftHerald'];
        $objectiveTimes[(int) ceil($t)] = self::BARON_PIT;
        for ($t = $this->between(21, 24); $t < $minutes - 1; $t += $this->between(7, 9)) {
            $team = $this->rand() < 0.75 ? $winner : 300 - $winner;
            $killer = $byTeamRole($team, 'JUNGLE');
            $events[] = ['type' => 'ELITE_MONSTER_KILL', 'timestamp' => (int) ($t * 60000), 'killerId' => $killer, 'killerTeamId' => $team,
                'monsterType' => 'BARON_NASHOR', 'position' => ['x' => self::BARON_PIT[0], 'y' => self::BARON_PIT[1]]];
            ++$teamObjectives[$team]['baron'];
            ++$participants[$killer]['barons'];
            $objectiveTimes[(int) ceil($t)] = self::BARON_PIT;
        }

        // Towers: the winner takes most of them and finishes with the nexus towers.
        foreach ([$winner => $this->int(8, 10), 300 - $winner => $this->int(2, 5)] as $team => $count) {
            $lanes = ['TOP_LANE' => 0, 'MID_LANE' => 0, 'BOT_LANE' => 0];
            $times = [];
            for ($i = 0; $i < $count; ++$i) {
                $times[] = $this->between(11, $minutes - 1.5);
            }
            sort($times);
            foreach ($times as $time) {
                $open = array_keys(array_filter($lanes, fn ($n) => $n < 3));
                if (!$open) {
                    break;
                }
                $lane = $this->pick($open);
                $tier = $lanes[$lane]++;
                [$x, $y] = self::BLUE_TOWERS[$lane][$tier];
                if ($team === 100) {
                    [$x, $y] = self::mirror([$x, $y]); // blue destroys red towers
                }
                $killer = $this->int(1, 5) + ($team === 100 ? 0 : 5);
                $events[] = ['type' => 'BUILDING_KILL', 'timestamp' => (int) ($time * 60000), 'buildingType' => 'TOWER_BUILDING',
                    'laneType' => $lane, 'towerType' => self::TOWER_TYPES[$tier], 'teamId' => 300 - $team, 'killerId' => $killer,
                    'position' => ['x' => $x, 'y' => $y]];
                ++$teamObjectives[$team]['tower'];
                if ($tier === 2) {
                    ++$teamObjectives[$team]['inhibitor'];
                }
            }
        }

        // ---- intended positions of everybody at each frame
        $positions = [];
        for ($m = 0; $m <= $minutes + 1; ++$m) {
            $focus = $objectiveTimes[$m] ?? ($m >= 16 && $this->rand() < 0.45 ? $this->lanePoint('MIDDLE', $this->between(0.35, 0.65)) : null);
            foreach ($participants as $id => $p) {
                $positions[$m][$id] = $this->intendedPosition($p, $m, $focus);
            }
        }

        // ---- champion kills
        $killCount = $this->int(18, 30) + (int) ($minutes * 0.6);
        $killTimes = [];
        for ($i = 0; $i < $killCount; ++$i) {
            $killTimes[] = 2.6 + ($minutes - 2.8) * ($this->rand() ** 0.8);
        }
        sort($killTimes);
        $weights = ['TOP' => 3, 'JUNGLE' => 3, 'MIDDLE' => 4, 'BOTTOM' => 5, 'UTILITY' => 1];
        $first = true;
        foreach ($killTimes as $time) {
            $team = $this->rand() < 0.5 + 0.17 * min(1, $time / 18) ? $winner : 300 - $winner;
            $killer = $this->weighted($team, $weights);
            $victim = $this->weighted(300 - $team, ['TOP' => 3, 'JUNGLE' => 3, 'MIDDLE' => 3, 'BOTTOM' => 4, 'UTILITY' => 3]);
            $assists = [];
            foreach (range($team === 100 ? 1 : 6, $team === 100 ? 5 : 10) as $id) {
                $chance = $participants[$id]['role'] === 'UTILITY' ? 0.65 : ($time > 15 ? 0.45 : 0.22);
                if ($id !== $killer && $this->rand() < $chance) {
                    $assists[] = $id;
                }
            }
            $m = (int) ceil($time);
            [$x, $y] = $positions[$m][$victim];
            $x = self::clamp($x + $this->between(-500, 500));
            $y = self::clamp($y + $this->between(-500, 500));
            $positions[$m][$killer] = [self::clamp($x + $this->between(-700, 700)), self::clamp($y + $this->between(-700, 700))];

            $events[] = ['type' => 'CHAMPION_KILL', 'timestamp' => (int) ($time * 60000), 'killerId' => $killer, 'victimId' => $victim,
                'assistingParticipantIds' => $assists, 'bounty' => $first ? 400 : 300, 'shutdownBounty' => 0, 'killStreakLength' => 0,
                'position' => ['x' => (int) $x, 'y' => (int) $y]];
            if ($first) {
                $events[count($events) - 1]['killType'] = 'KILL_FIRST_BLOOD';
                $first = false;
            }
            ++$participants[$killer]['kills'];
            ++$participants[$victim]['deaths'];
            $participants[$victim]['deathTimes'][] = $time;
            foreach ($assists as $id) {
                ++$participants[$id]['assists'];
            }
        }

        usort($events, fn ($a, $b) => $a['timestamp'] <=> $b['timestamp']);
        $durationMs = $duration * 1000;
        $events[] = ['type' => 'GAME_END', 'timestamp' => $durationMs, 'realTimestamp' => ($start + $duration) * 1000, 'winningTeam' => $winner, 'gameId' => (int) substr($matchId, 5)];

        // ---- end-of-game stats
        $stats = [];
        foreach ($participants as $id => $p) {
            $stats[$id] = $this->finalStats($p, $minutes, $p['team'] === $winner);
        }

        // ---- timeline frames
        $frames = [];
        $frameTimes = range(0, $minutes);
        $frameTimes[] = $duration / 60;
        foreach ($frameTimes as $i => $minute) {
            $timestamp = $i === count($frameTimes) - 1 ? $durationMs : $minute * 60000;
            $from = $i === 0 ? -1 : $frames[$i - 1]['timestamp'];
            $participantFrames = [];
            foreach ($participants as $id => $p) {
                $progress = $minutes > 0 ? min(1, $minute / ($duration / 60)) : 0;
                $dead = false;
                foreach ($p['deathTimes'] as $death) {
                    if ($minute >= $death && $minute - $death < (8 + $death * 0.9) / 60) {
                        $dead = true;
                    }
                }
                [$x, $y] = $minute < 0.01 || $dead ? self::FOUNTAIN[$p['team']] : $positions[min((int) ceil($minute), $minutes + 1)][$id];
                $participantFrames[(string) $id] = [
                    'participantId' => $id,
                    'position' => ['x' => (int) $x, 'y' => (int) $y],
                    'level' => max(1, (int) round(1 + ($stats[$id]['champLevel'] - 1) * $progress ** 0.75)),
                    'xp' => (int) round($stats[$id]['xp'] * $progress ** 1.1),
                    'totalGold' => (int) round(500 + ($stats[$id]['goldEarned'] - 500) * $progress ** 1.12),
                    'currentGold' => $this->int(0, 1300),
                    'minionsKilled' => (int) round($stats[$id]['totalMinionsKilled'] * $progress),
                    'jungleMinionsKilled' => (int) round($stats[$id]['neutralMinionsKilled'] * $progress),
                ];
            }
            $frameEvents = array_values(array_filter($events, fn ($e) => $e['timestamp'] > $from && $e['timestamp'] <= $timestamp));
            $frames[] = ['timestamp' => (int) $timestamp, 'participantFrames' => $participantFrames, 'events' => $frameEvents];
        }

        // ---- match-v5 payloads
        $puuids = [];
        $matchParticipants = [];
        foreach ($participants as $id => $p) {
            [$gameName, $tagLine] = explode('#', $p['riotId']);
            $puuid = self::puuid($p['riotId']);
            $puuids[] = $puuid;
            $matchParticipants[] = [
                'participantId' => $id,
                'puuid' => $puuid,
                'riotIdGameName' => $gameName,
                'riotIdTagline' => $tagLine,
                'summonerName' => '',
                'summonerLevel' => $p['riotId'] === $demo['gameName'] . '#' . $demo['tagLine'] ? $demo['level'] : 30 + crc32($p['riotId']) % 400,
                'profileIcon' => $p['riotId'] === $demo['gameName'] . '#' . $demo['tagLine'] ? $demo['icon'] : 3000 + crc32($p['riotId']) % 2000,
                'teamId' => $p['team'],
                'teamPosition' => $p['role'],
                'individualPosition' => $p['role'],
                'championId' => self::CHAMPION_IDS[$p['champion']],
                'championName' => $p['champion'],
                'kills' => $p['kills'],
                'deaths' => $p['deaths'],
                'assists' => $p['assists'],
                'win' => $p['team'] === $winner,
                'timePlayed' => $duration,
                'baronKills' => $p['barons'],
                'dragonKills' => $p['dragons'],
                'turretsLost' => $teamObjectives[300 - $p['team']]['tower'],
                'firstBloodKill' => false,
            ] + $stats[$id];
        }
        foreach ($events as $event) {
            if (($event['killType'] ?? '') === 'KILL_FIRST_BLOOD') {
                $matchParticipants[$event['killerId'] - 1]['firstBloodKill'] = true;
            }
        }

        $teams = [];
        foreach ([100, 200] as $team) {
            $kills = array_sum(array_map(fn ($p) => $p['team'] === $team ? $p['kills'] : 0, $participants));
            $objectives = ['champion' => ['first' => false, 'kills' => $kills]];
            foreach ($teamObjectives[$team] as $name => $count) {
                $objectives[$name] = ['first' => false, 'kills' => $count];
            }
            $objectives['horde'] = ['first' => false, 'kills' => 0];
            $teams[] = ['teamId' => $team, 'win' => $team === $winner, 'bans' => [], 'objectives' => $objectives];
        }

        $metadata = ['dataVersion' => '2', 'matchId' => $matchId, 'participants' => $puuids];
        $match = ['metadata' => $metadata, 'info' => [
            'endOfGameResult' => 'GameComplete',
            'gameCreation' => ($start - 40) * 1000,
            'gameStartTimestamp' => $start * 1000,
            'gameEndTimestamp' => ($start + $duration) * 1000,
            'gameDuration' => $duration,
            'gameId' => (int) substr($matchId, 5),
            'gameMode' => 'CLASSIC',
            'gameType' => 'MATCHED_GAME',
            'gameVersion' => '16.23.725.1234',
            'mapId' => 11,
            'platformId' => 'EUW1',
            'queueId' => 420,
            'participants' => $matchParticipants,
            'teams' => $teams,
        ]];
        $timeline = ['metadata' => $metadata, 'info' => [
            'endOfGameResult' => 'GameComplete',
            'frameInterval' => 60000,
            'gameId' => (int) substr($matchId, 5),
            'participants' => array_map(fn ($id, $puuid) => ['participantId' => $id, 'puuid' => $puuid], range(1, 10), $puuids),
            'frames' => $frames,
        ]];

        return ['match' => $match, 'timeline' => $timeline];
    }

    private function weighted(int $team, array $weights): int
    {
        $roll = $this->rand() * array_sum($weights);
        foreach (self::ROLES as $r => $role) {
            $roll -= $weights[$role];
            if ($roll < 0) {
                return ($team === 100 ? 1 : 6) + $r;
            }
        }
        return $team === 100 ? 5 : 10;
    }

    private function intendedPosition(array $p, int $minute, ?array $focus): array
    {
        if ($minute === 0) {
            return self::FOUNTAIN[$p['team']];
        }
        if ($focus !== null && $this->rand() < 0.8) {
            return [self::clamp($focus[0] + $this->between(-1200, 1200)), self::clamp($focus[1] + $this->between(-1200, 1200))];
        }
        if ($p['role'] === 'JUNGLE') {
            $camp = $this->pick(self::BLUE_CAMPS);
            if ($p['team'] === 200) {
                $camp = self::mirror($camp);
            }
            if ($minute >= 3 && $this->rand() < 0.3) { // gank: go to a lane
                return $this->lanePoint($this->pick(array_keys(self::LANES)), $this->between(0.4, 0.6));
            }
            return [self::clamp($camp[0] + $this->between(-400, 400)), self::clamp($camp[1] + $this->between(-400, 400))];
        }
        $lane = match ($p['role']) {
            'TOP' => 'TOP',
            'MIDDLE' => 'MIDDLE',
            default => 'BOTTOM',
        };
        if ($minute >= 14 && $p['role'] !== 'TOP') {
            $lane = $this->pick(['MIDDLE', 'BOTTOM', 'MIDDLE', 'TOP']);
        }
        $shift = $p['team'] === 100 ? -0.03 : 0.03;
        [$x, $y] = $this->lanePoint($lane, 0.5 + $shift + $this->between(-0.1, 0.1));
        $offset = $p['role'] === 'UTILITY' ? 350 : 0;
        return [self::clamp($x + $this->between(-300, 300) + $offset), self::clamp($y + $this->between(-300, 300) - $offset)];
    }

    /** Point at a fraction of a lane, 0 being the blue base and 1 the red base. */
    private function lanePoint(string $lane, float $fraction): array
    {
        $points = self::LANES[$lane];
        $lengths = [];
        for ($i = 1; $i < count($points); ++$i) {
            $lengths[] = hypot($points[$i][0] - $points[$i - 1][0], $points[$i][1] - $points[$i - 1][1]);
        }
        $distance = array_sum($lengths) * max(0, min(1, $fraction));
        foreach ($lengths as $i => $length) {
            if ($distance <= $length) {
                $ratio = $length > 0 ? $distance / $length : 0;
                return [
                    $points[$i][0] + ($points[$i + 1][0] - $points[$i][0]) * $ratio,
                    $points[$i][1] + ($points[$i + 1][1] - $points[$i][1]) * $ratio,
                ];
            }
            $distance -= $length;
        }
        return end($points);
    }

    private function finalStats(array $p, int $minutes, bool $win): array
    {
        $role = $p['role'];
        $csPerMinute = ['TOP' => 7.1, 'JUNGLE' => 0.9, 'MIDDLE' => 7.6, 'BOTTOM' => 8.2, 'UTILITY' => 1.1][$role];
        $cs = (int) round($csPerMinute * $minutes * $this->between(0.85, 1.12));
        $neutral = $role === 'JUNGLE' ? (int) round(5.4 * $minutes * $this->between(0.85, 1.1)) : $this->int(0, 8);
        $gold = (int) round(500 + $minutes * ($role === 'UTILITY' ? 190 : 125) + ($cs + $neutral) * 21
            + $p['kills'] * 300 + $p['assists'] * 140 + ($win ? 1200 : 0));
        $level = (int) min(18, round(2 + $minutes * 0.42 + $p['kills'] * 0.12 - $p['deaths'] * 0.06 - ($role === 'UTILITY' ? 1.5 : 0)));
        $toChampions = (int) round([
            'TOP' => 720, 'JUNGLE' => 560, 'MIDDLE' => 880, 'BOTTOM' => 940, 'UTILITY' => 330,
        ][$role] * $minutes * $this->between(0.8, 1.2) + $p['kills'] * 420);

        // Completed items that the gold could buy, then boots, support item first for supports.
        [$core, $boots] = self::BUILDS[$p['champion']];
        $completed = max(1, min(5, intdiv($gold - 1300, 2950)));
        $items = array_slice($core, 0, $completed);
        $items[] = $boots;
        $items = array_pad($items, 6, 0);
        $trinket = match (true) {
            in_array($role, ['JUNGLE', 'UTILITY'], true) => 3364,
            $role === 'BOTTOM' && $minutes > 25 => 3363,
            default => 3340,
        };
        $spells = self::SPELLS[$role];

        return [
            'champLevel' => $level,
            'xp' => (int) (280 * $level * $level / 2 + 300 * $level),
            'goldEarned' => $gold,
            'goldSpent' => $gold - $this->int(150, 900),
            'totalMinionsKilled' => $cs,
            'neutralMinionsKilled' => $neutral,
            'totalDamageDealtToChampions' => $toChampions,
            'totalDamageDealt' => (int) round($toChampions * $this->between(4.5, 7.5) + $neutral * 900),
            'totalDamageTaken' => (int) round([
                'TOP' => 1050, 'JUNGLE' => 1100, 'MIDDLE' => 620, 'BOTTOM' => 560, 'UTILITY' => 640,
            ][$role] * $minutes * $this->between(0.8, 1.2)),
            'visionScore' => (int) round(['TOP' => 0.7, 'JUNGLE' => 1.3, 'MIDDLE' => 0.8, 'BOTTOM' => 0.8, 'UTILITY' => 2.6][$role] * $minutes),
            'wardsPlaced' => (int) round(['TOP' => 0.35, 'JUNGLE' => 0.5, 'MIDDLE' => 0.4, 'BOTTOM' => 0.4, 'UTILITY' => 1.3][$role] * $minutes),
            'visionWardsBoughtInGame' => $this->int($role === 'UTILITY' ? 4 : 0, $role === 'UTILITY' ? 10 : 4),
            'summoner1Id' => 4,
            'summoner2Id' => $this->pick($spells),
            'item0' => $items[0], 'item1' => $items[1], 'item2' => $items[2],
            'item3' => $items[3], 'item4' => $items[4], 'item5' => $items[5], 'item6' => $trinket,
        ];
    }

    private static function mirror(array $point): array
    {
        return [14870 - $point[0], 14980 - $point[1]];
    }

    private static function clamp(float $value): float
    {
        return max(300, min(14600, $value));
    }
}
