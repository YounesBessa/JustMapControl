<?php

namespace App\Tests;

use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Fake Riot API used in the test environment (framework.http_client.mock_response_factory),
 * so the tests never call the real Riot servers.
 *
 * Knows one player, Tester#EUW on euw1, who played the matches EUW1_1000000002 and EUW1_1000000001.
 */
final class RiotApiMock
{
    public const PUUID = 'puuid-tester-0001';
    public const MATCHES = ['EUW1_1000000002', 'EUW1_1000000001'];

    /** @var list<string> URLs requested, for assertions */
    public static array $requests = [];

    public function __invoke(string $method, string $url, array $options = []): ResponseInterface
    {
        self::$requests[] = $url;
        $parts = parse_url($url);
        $host = explode('.', $parts['host'])[0];
        $path = rawurldecode($parts['path']);

        if (preg_match('#^/riot/account/v1/accounts/by-riot-id/([^/]+)/([^/]+)$#', $path, $m)) {
            return $host === 'europe' && $m[1] === 'Tester' && $m[2] === 'EUW'
                ? self::json(['puuid' => self::PUUID, 'gameName' => 'Tester', 'tagLine' => 'EUW'])
                : self::notFound();
        }
        if (preg_match('#^/lol/summoner/v4/summoners/by-puuid/(.+)$#', $path, $m)) {
            return $host === 'euw1' && $m[1] === self::PUUID
                ? self::json(['puuid' => self::PUUID, 'profileIconId' => 29, 'revisionDate' => 1733400000000, 'summonerLevel' => 321])
                : self::notFound();
        }
        if (preg_match('#^/lol/match/v5/matches/by-puuid/(.+)/ids$#', $path, $m)) {
            return self::json($m[1] === self::PUUID ? self::MATCHES : []);
        }
        if (preg_match('#^/lol/match/v5/matches/([^/]+)/timeline$#', $path, $m)) {
            return in_array($m[1], self::MATCHES, true)
                ? self::json(['metadata' => ['matchId' => $m[1]], 'info' => ['frameInterval' => 60000, 'frames' => [['timestamp' => 0, 'events' => []]]]])
                : self::notFound();
        }
        if (preg_match('#^/lol/match/v5/matches/([^/]+)$#', $path, $m)) {
            return in_array($m[1], self::MATCHES, true) ? self::json(self::match($m[1])) : self::notFound();
        }

        return self::notFound();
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

    private static function json(array $data): MockResponse
    {
        return new MockResponse(json_encode($data), ['response_headers' => ['content-type' => 'application/json']]);
    }

    private static function notFound(): MockResponse
    {
        return new MockResponse('{"status":{"status_code":404}}', ['http_code' => 404]);
    }
}
