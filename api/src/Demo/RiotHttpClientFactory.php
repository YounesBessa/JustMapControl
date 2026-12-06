<?php

namespace App\Demo;

use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * HTTP client given to RiotApi: the real one, or in demo mode (RIOT_DEMO=1) a client that
 * answers from the recorded demo data and never calls Riot.
 */
final class RiotHttpClientFactory
{
    public static function create(HttpClientInterface $client, bool $demo): HttpClientInterface
    {
        return $demo ? new MockHttpClient(new DemoRiotResponder()) : $client;
    }
}
