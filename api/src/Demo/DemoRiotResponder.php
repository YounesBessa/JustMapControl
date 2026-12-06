<?php

namespace App\Demo;

use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Answers Riot API requests from DemoRiotData, in the format of the real endpoints.
 * Used as the HTTP client of RiotApi when RIOT_DEMO=1 (see RiotHttpClientFactory).
 */
final class DemoRiotResponder
{
    public function __construct(private DemoRiotData $data = new DemoRiotData())
    {
    }

    public function __invoke(string $method, string $url, array $options = []): ResponseInterface
    {
        $parts = parse_url($url);
        $host = explode('.', $parts['host'] ?? '')[0];
        $path = rawurldecode($parts['path'] ?? '');
        parse_str($parts['query'] ?? '', $query);

        if (preg_match('#^/riot/account/v1/accounts/by-riot-id/([^/]+)/([^/]+)$#', $path, $m)) {
            return self::json($host === 'europe' ? $this->data->account($m[1], $m[2]) : null);
        }
        if (preg_match('#^/lol/summoner/v4/summoners/by-puuid/(.+)$#', $path, $m)) {
            return self::json($host === DemoRiotData::PLATFORM ? $this->data->summoner($m[1]) : null);
        }
        if (preg_match('#^/lol/match/v5/matches/by-puuid/(.+)/ids$#', $path, $m)) {
            return self::json($this->data->matchIds($m[1], (int) ($query['count'] ?? 20)));
        }
        if (preg_match('#^/lol/match/v5/matches/([^/]+)/timeline$#', $path, $m)) {
            return self::json($this->data->timeline($m[1]));
        }
        if (preg_match('#^/lol/match/v5/matches/([^/]+)$#', $path, $m)) {
            return self::json($this->data->match($m[1]));
        }

        return self::json(null);
    }

    private static function json(?array $data): MockResponse
    {
        if ($data === null) {
            return new MockResponse('{"status":{"message":"Data not found","status_code":404}}', ['http_code' => 404]);
        }
        return new MockResponse(json_encode($data), ['response_headers' => ['content-type' => 'application/json']]);
    }
}
