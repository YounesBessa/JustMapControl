<?php

namespace App\Tests\Controller;

use App\Tests\RiotApiMock;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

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

    private function getJson(string $uri): mixed
    {
        $this->client->request('GET', $uri);

        return json_decode($this->client->getResponse()->getContent(), true);
    }
}
