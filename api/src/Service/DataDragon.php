<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Riot's Data Dragon CDN (static data: champions, items, summoner spells).
 * The latest game version is read from versions.json and cached for a day.
 */
class DataDragon
{
    private const BASE_URL = 'https://ddragon.leagueoflegends.com';
    /** Used only if versions.json can't be reached. */
    public const FALLBACK_VERSION = '16.23.1';

    public function __construct(
        private HttpClientInterface $client,
        private CacheInterface $cache,
        private string $locale,
        private ?LoggerInterface $logger = null,
    ) {
    }

    public function latestVersion(): string
    {
        return $this->cache->get('ddragon_latest_version', function (ItemInterface $item): string {
            try {
                $versions = $this->client->request('GET', self::BASE_URL . '/api/versions.json')->toArray();
                $item->expiresAfter(86400);
                return (string) $versions[0];
            } catch (\Throwable $e) {
                $this->logger?->warning('Data Dragon versions.json unreachable: {message}', ['message' => $e->getMessage()]);
                $item->expiresAfter(300); // retry soon
                return self::FALLBACK_VERSION;
            }
        });
    }

    public function locale(): string
    {
        return $this->locale;
    }

    /**
     * "data" of a static data file such as champion.json, item.json or summoner.json.
     */
    public function data(string $file, ?string $version = null): array
    {
        $url = sprintf('%s/cdn/%s/data/%s/%s', self::BASE_URL, $version ?? $this->latestVersion(), $this->locale, $file);
        return $this->client->request('GET', $url)->toArray()['data'];
    }
}
