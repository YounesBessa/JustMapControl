<?php

namespace App\Tests\Controller;

use App\Tests\RiotApiMock;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Runs the Riot-backed routes against RiotApiMock and an SQLite database (see .env.test).
 */
final class ApiControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        RiotApiMock::$requests = [];
        self::getContainer()->get('cache.rate_limiter')->clear(); // fresh per-IP quota for each test

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    public function testAccountIsFetchedFromRiotThenCached(): void
    {
        $account = $this->getJson('/api/account/Tester%23EUW/region/euw1');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');
        self::assertSame(RiotApiMock::PUUID, $account[0]['puuid']);
        self::assertSame('Tester#EUW', $account[0]['name']);
        self::assertSame('euw1', $account[0]['region']);
        self::assertSame(321, $account[0]['summonerLevel']);
        self::assertSame(1733400000000, $account[0]['revisionDate']);
        self::assertCount(2, RiotApiMock::$requests);

        // Second call (default tag, upper-case region) comes from the database.
        self::assertSame($account, $this->getJson('/api/account/Tester/region/EUW1'));
        self::assertCount(2, RiotApiMock::$requests);
    }

    public function testAccountErrors(): void
    {
        $this->getJson('/api/account/Nobody%23EUW/region/euw1');
        self::assertResponseStatusCodeSame(404);

        $this->getJson('/api/account/Tester%23EUW/region/xx9');
        self::assertResponseStatusCodeSame(400);

        $this->getJson('/api/account/%23EUW/region/euw1');
        self::assertResponseStatusCodeSame(400);
    }

    public function testMatchList(): void
    {
        $this->getJson('/api/matchs/' . RiotApiMock::PUUID);
        self::assertResponseStatusCodeSame(404); // unknown player until /api/account is called

        $this->getJson('/api/account/Tester%23EUW/region/euw1');
        $matches = $this->getJson('/api/matchs/' . RiotApiMock::PUUID);
        self::assertResponseIsSuccessful();
        self::assertSame(RiotApiMock::MATCHES, array_column($matches, 'idMatch'));
        self::assertSame('Tester#EUW', $matches[0]['summonerName']);
        self::assertTrue($matches[0]['win']);
    }

    public function testMatchDetailsAndTimeline(): void
    {
        $details = $this->getJson('/api/match/EUW1_1000000001/account/' . RiotApiMock::PUUID);
        self::assertResponseIsSuccessful();
        self::assertSame('EUW1_1000000001', $details[0]['matchId']);
        self::assertSame('Player1#EUW', $details[0]['matchJson']['participants'][1]['summonerName']);

        $timeline = $this->getJson('/api/match/timeline/EUW1_1000000002');
        self::assertResponseIsSuccessful();
        self::assertSame('EUW1_1000000002', $timeline['idMatch']);
        self::assertSame(60000, $timeline['matchJson']['frameInterval']);

        $this->getJson('/api/match/timeline/EUW1_9');
        self::assertResponseStatusCodeSame(502);
    }

    public function testDemoPlayerIsServedFromTheDemoData(): void
    {
        $account = $this->getJson('/api/account/MapControl%23DEMO/region/euw1');
        self::assertResponseIsSuccessful();
        self::assertSame('MapControl#DEMO', $account[0]['name']);

        $matches = $this->getJson('/api/matchs/' . $account[0]['puuid']);
        self::assertCount(8, $matches);
        self::assertSame('MapControl#DEMO', $matches[0]['summonerName']);

        $details = $this->getJson('/api/match/' . $matches[0]['idMatch'] . '/account/' . $account[0]['puuid']);
        self::assertCount(10, $details[0]['matchJson']['participants']);
        $timeline = $this->getJson('/api/match/timeline/' . $matches[0]['idMatch']);
        self::assertGreaterThan(20, count($timeline['matchJson']['frames']));
    }

    public function testResetCommandEmptiesTheRiotCache(): void
    {
        $this->getJson('/api/account/Tester%23EUW/region/euw1');
        $this->getJson('/api/matchs/' . RiotApiMock::PUUID);

        $tester = new CommandTester((new Application(self::$kernel))->find('app:reset-riot-cache'));
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('Deleted 5 cached rows', $tester->getDisplay()); // 1 account, 2 matches, 2 details

        RiotApiMock::$requests = [];
        $this->getJson('/api/account/Tester%23EUW/region/euw1');
        self::assertCount(2, RiotApiMock::$requests); // fetched again
    }

    public function testStatus(): void
    {
        self::assertSame(['demo' => false, 'demoPlayers' => []], $this->getJson('/api/status'));
    }

    public function testOnlyGetIsAllowed(): void
    {
        $this->client->request('POST', '/api/account/Tester%23EUW/region/euw1');
        self::assertResponseStatusCodeSame(405);

        $this->client->request('DELETE', '/api/champions');
        self::assertResponseStatusCodeSame(405);
    }

    public function testRateLimitPerClientIp(): void
    {
        $this->client->disableReboot(); // keep the in-memory limiter between requests
        for ($i = 0; $i < 20; ++$i) {
            $this->getJson('/api/champions');
            self::assertResponseIsSuccessful();
        }
        self::assertResponseHeaderSame('X-RateLimit-Remaining', '0');

        $this->getJson('/api/champions');
        self::assertResponseStatusCodeSame(429);
        self::assertResponseHasHeader('Retry-After');

        // Another client IP has its own quota.
        $this->client->request('GET', '/api/champions', server: ['REMOTE_ADDR' => '10.1.2.3']);
        self::assertResponseIsSuccessful();
    }

    private function getJson(string $uri): mixed
    {
        $this->client->request('GET', $uri);

        return json_decode($this->client->getResponse()->getContent(), true);
    }
}
