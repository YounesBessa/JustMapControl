<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Thin wrapper around the Riot Games API: routing values, authentication and
 * the account / summoner / match endpoints used by JustMapControl.
 */
class RiotApi
{
    /** Platform (where summoner data lives) => regional route for match-v5. */
    private const MATCH_ROUTES = [
        'euw1' => 'europe', 'eun1' => 'europe', 'tr1' => 'europe', 'ru' => 'europe',
        'na1' => 'americas', 'br1' => 'americas', 'la1' => 'americas', 'la2' => 'americas',
        'kr' => 'asia', 'jp1' => 'asia',
        'oc1' => 'sea',
    ];

    /** Default Riot ID tag lines given when summoner names became Riot IDs. */
    private const DEFAULT_TAGS = [
        'euw1' => 'EUW', 'eun1' => 'EUNE', 'tr1' => 'TR1', 'ru' => 'RU',
        'na1' => 'NA1', 'br1' => 'BR1', 'la1' => 'LAN', 'la2' => 'LAS',
        'kr' => 'KR1', 'jp1' => 'JP1', 'oc1' => 'OCE',
    ];

    public function __construct(
        private HttpClientInterface $client,
        private string $apiKey,
        private string $baseUrl,
    ) {
    }

    public function isPlatform(string $platform): bool
    {
        return isset(self::MATCH_ROUTES[strtolower($platform)]);
    }

    /** Regional route for match-v5 (europe, americas, asia, sea). */
    public function matchRoute(string $platform): string
    {
        return self::MATCH_ROUTES[strtolower($platform)] ?? 'europe';
    }

    /** Regional route for account-v1, which only exists on americas, asia and europe. */
    public function accountRoute(string $platform): string
    {
        $route = $this->matchRoute($platform);
        return $route === 'sea' ? 'asia' : $route;
    }

    /** Platform of a match id such as "EUW1_6141642126". */
    public function platformOfMatch(string $matchId): string
    {
        return strtolower(strtok($matchId, '_'));
    }

    /**
     * Splits "Name#TAG" into [gameName, tagLine]. Without a tag, the default tag of the
     * platform is used (e.g. "Name" on EUW becomes "Name#EUW").
     *
     * @return array{0: string, 1: string}
     */
    public function parseRiotId(string $riotId, string $platform): array
    {
        $riotId = trim($riotId);
        $hash = strrpos($riotId, '#');
        if ($hash !== false) {
            return [trim(substr($riotId, 0, $hash)), trim(substr($riotId, $hash + 1))];
        }
        return [$riotId, self::DEFAULT_TAGS[strtolower($platform)] ?? 'EUW'];
    }

    /** account-v1: Riot ID => { puuid, gameName, tagLine }. Returns null if it doesn't exist. */
    public function getAccountByRiotId(string $gameName, string $tagLine, string $platform): ?array
    {
        return $this->getOrNull($this->accountRoute($platform),
            '/riot/account/v1/accounts/by-riot-id/' . rawurlencode($gameName) . '/' . rawurlencode($tagLine));
    }

    /** summoner-v4: puuid => { puuid, profileIconId, revisionDate, summonerLevel }. */
    public function getSummonerByPuuid(string $puuid, string $platform): ?array
    {
        return $this->getOrNull(strtolower($platform), '/lol/summoner/v4/summoners/by-puuid/' . rawurlencode($puuid));
    }

    /** match-v5: ids of the player's most recent matches. */
    public function getMatchIds(string $puuid, string $platform, int $count = 20): array
    {
        return $this->get($this->matchRoute($platform),
            '/lol/match/v5/matches/by-puuid/' . rawurlencode($puuid) . '/ids', ['count' => $count]);
    }

    public function getMatch(string $matchId): array
    {
        return $this->get($this->matchRoute($this->platformOfMatch($matchId)), '/lol/match/v5/matches/' . rawurlencode($matchId));
    }

    public function getMatchTimeline(string $matchId): array
    {
        return $this->get($this->matchRoute($this->platformOfMatch($matchId)), '/lol/match/v5/matches/' . rawurlencode($matchId) . '/timeline');
    }

    /** Display name of a match participant: Riot ID when present, old summoner name otherwise. */
    public static function participantName(array $participant): string
    {
        $gameName = $participant['riotIdGameName'] ?? '';
        if ($gameName !== '') {
            $tag = $participant['riotIdTagline'] ?? '';
            return $tag !== '' ? $gameName . '#' . $tag : $gameName;
        }
        return $participant['summonerName'] ?? '';
    }

    private function url(string $host, string $path): string
    {
        return str_replace('{host}', $host, $this->baseUrl) . $path;
    }

    private function get(string $host, string $path, array $query = []): array
    {
        return $this->client->request('GET', $this->url($host, $path), [
            'headers' => ['Accept' => 'application/json', 'X-Riot-Token' => $this->apiKey],
            'query' => $query,
        ])->toArray();
    }

    private function getOrNull(string $host, string $path): ?array
    {
        try {
            return $this->get($host, $path);
        } catch (ClientExceptionInterface $e) {
            if ($e->getResponse()->getStatusCode() === 404) {
                return null;
            }
            throw $e;
        }
    }
}
