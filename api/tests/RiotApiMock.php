<?php

namespace App\Tests;

use App\Demo\DemoRiotResponder;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Fake Riot API and Data Dragon used in the test environment
 * (framework.http_client.mock_response_factory), so the tests never call the real servers.
 *
 * Knows one minimal player, Tester#EUW on euw1, who played EUW1_1000000002 and EUW1_1000000001.
 * Any other request is answered from the demo data (App\Demo\DemoRiotData), like in RIOT_DEMO mode.
 */
final class RiotApiMock
{
    public const PUUID = 'puuid-tester-0001';
    public const MATCHES = ['EUW1_1000000002', 'EUW1_1000000001'];
    public const DDRAGON_VERSION = '16.23.1';

    /** @var list<string> URLs requested, for assertions */
    public static array $requests = [];

    public function __invoke(string $method, string $url, array $options = []): ResponseInterface
    {
        self::$requests[] = $url;
        $parts = parse_url($url);
        $host = explode('.', $parts['host'])[0];
        $path = rawurldecode($parts['path']);

        if ($host === 'ddragon') {
            return $this->dataDragon($path);
        }
        if (preg_match('#^/riot/account/v1/accounts/by-riot-id/Tester/EUW$#', $path)) {
            return $host === 'europe'
                ? self::json(['puuid' => self::PUUID, 'gameName' => 'Tester', 'tagLine' => 'EUW'])
                : self::notFound();
        }
        if ($path === '/lol/summoner/v4/summoners/by-puuid/' . self::PUUID) {
            return $host === 'euw1'
                ? self::json(['puuid' => self::PUUID, 'profileIconId' => 29, 'revisionDate' => 1733400000000, 'summonerLevel' => 321])
                : self::notFound();
        }
        if ($path === '/lol/match/v5/matches/by-puuid/' . self::PUUID . '/ids') {
            return self::json(self::MATCHES);
        }
        if (preg_match('#^/lol/match/v5/matches/(EUW1_100000000[12])/timeline$#', $path, $m)) {
            return self::json(['metadata' => ['matchId' => $m[1]], 'info' => ['frameInterval' => 60000, 'frames' => [['timestamp' => 0, 'events' => []]]]]);
        }
        if (preg_match('#^/lol/match/v5/matches/(EUW1_100000000[12])$#', $path, $m)) {
            return self::json(self::match($m[1]));
        }

        return (new DemoRiotResponder())($method, $url, $options);
    }

    public static function match(string $id): array
    {
        $participants = [];
        for ($i = 0; $i < 10; ++$i) {
            $participants[] = [
                'puuid' => $i === 0 ? self::PUUID : 'puuid-other-' . $i,
                'riotIdGameName' => $i === 0 ? 'Tester' : 'Player' . $i,
                'riotIdTagline' => 'EUW',
                'summonerName' => '',
                'assists' => 3, 'champLevel' => 14, 'championId' => 100 + $i, 'championName' => 'Champ' . $i,
                'deaths' => 2, 'kills' => 5, 'item0' => 1001, 'item6' => 3340,
                'totalDamageDealt' => 120000, 'profileIcon' => 29, 'summonerLevel' => 100, 'timePlayed' => 1800,
                'win' => $i < 5, 'goldEarned' => 11000, 'summoner1Id' => 4, 'summoner2Id' => 14,
            ];
        }

        return [
            'metadata' => ['matchId' => $id],
            'info' => ['gameMode' => 'CLASSIC', 'gameDuration' => 1800, 'participants' => $participants],
        ];
    }

    private function dataDragon(string $path): MockResponse
    {
        if ($path === '/api/versions.json') {
            return self::json([self::DDRAGON_VERSION, '16.22.1', '16.21.1']);
        }
        $image = fn (string $full) => ['full' => $full, 'sprite' => 'sprite0.png', 'group' => 'x', 'x' => 0, 'y' => 0, 'w' => 48, 'h' => 48];
        return match ($path) {
            '/cdn/' . self::DDRAGON_VERSION . '/data/fr_FR/champion.json' => self::json(['data' => [
                'Ahri' => ['id' => 'Ahri', 'key' => '103', 'name' => 'Ahri', 'title' => 'le renard à neuf queues', 'blurb' => '...', 'image' => $image('Ahri.png')],
                'LeeSin' => ['id' => 'LeeSin', 'key' => '64', 'name' => 'Lee Sin', 'title' => 'le moine aveugle', 'blurb' => '...', 'image' => $image('LeeSin.png')],
            ]]),
            '/cdn/' . self::DDRAGON_VERSION . '/data/fr_FR/item.json' => self::json(['data' => [
                '3078' => ['name' => 'Force de la trinité', 'description' => '...', 'plaintext' => '', 'image' => $image('3078.png'), 'gold' => ['total' => 3333], 'stats' => ['FlatPhysicalDamageMod' => 36]],
            ]]),
            '/cdn/' . self::DDRAGON_VERSION . '/data/fr_FR/summoner.json' => self::json(['data' => [
                'SummonerFlash' => ['id' => 'SummonerFlash', 'key' => '4', 'name' => 'Saut éclair', 'description' => '...', 'image' => $image('SummonerFlash.png')],
            ]]),
            default => self::notFound(),
        };
    }

    private static function json(array $data): MockResponse
    {
        return new MockResponse(json_encode($data), ['response_headers' => ['content-type' => 'application/json']]);
    }

    private static function notFound(): MockResponse
    {
        return new MockResponse('{"status":{"status_code":404}}', ['http_code' => 404]);
    }
}
