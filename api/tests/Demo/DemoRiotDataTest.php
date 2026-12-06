<?php

namespace App\Tests\Demo;

use App\Demo\DemoRiotData;
use App\Demo\RiotHttpClientFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\NativeHttpClient;

/**
 * The demo matches must look like real match-v5 data and agree with their timelines.
 */
final class DemoRiotDataTest extends TestCase
{
    public function testEveryDemoPlayerHasConsistentMatches(): void
    {
        $data = new DemoRiotData();
        foreach (DemoRiotData::PLAYERS as $player) {
            $account = $data->account(strtolower($player['gameName']), $player['tagLine']);
            self::assertNotNull($account, 'Riot ID lookups are case-insensitive');
            self::assertSame(78, strlen($account['puuid']));
            self::assertNotNull($data->summoner($account['puuid']));

            $ids = $data->matchIds($account['puuid']);
            self::assertCount(8, $ids);
            foreach ($ids as $matchId) {
                $this->assertConsistent($data->match($matchId), $data->timeline($matchId), $account['puuid']);
            }
        }
    }

    public function testMatchesAreDeterministic(): void
    {
        $id = (new DemoRiotData())->matchIds(DemoRiotData::puuid('Baron Steal#EUW'))[0];
        self::assertSame((new DemoRiotData())->timeline($id), (new DemoRiotData())->timeline($id));
        self::assertNull((new DemoRiotData())->match('EUW1_123'));
        self::assertNull((new DemoRiotData())->account('Nobody', 'EUW'));
    }

    public function testDemoModeSwapsTheHttpClient(): void
    {
        $real = new NativeHttpClient();
        self::assertSame($real, RiotHttpClientFactory::create($real, false));
        self::assertInstanceOf(MockHttpClient::class, RiotHttpClientFactory::create($real, true));
    }

    private function assertConsistent(array $match, array $timeline, string $puuid): void
    {
        $info = $match['info'];
        self::assertCount(10, $info['participants']);
        self::assertContains($puuid, $match['metadata']['participants']);
        self::assertSame(range(1, 10), array_column($info['participants'], 'participantId'));

        $kills = $deaths = $assists = array_fill(1, 10, 0);
        $events = array_merge(...array_column($timeline['info']['frames'], 'events'));
        foreach ($events as $event) {
            if ($event['type'] === 'CHAMPION_KILL') {
                ++$kills[$event['killerId']];
                ++$deaths[$event['victimId']];
                foreach ($event['assistingParticipantIds'] as $id) {
                    ++$assists[$id];
                }
                self::assertNotSame($info['participants'][$event['killerId'] - 1]['teamId'], $info['participants'][$event['victimId'] - 1]['teamId']);
            }
        }
        foreach ($info['participants'] as $p) {
            self::assertSame($kills[$p['participantId']], $p['kills']);
            self::assertSame($deaths[$p['participantId']], $p['deaths']);
            self::assertSame($assists[$p['participantId']], $p['assists']);
            self::assertSame($p['teamId'] === ($info['teams'][0]['win'] ? 100 : 200), $p['win']);
        }
        self::assertSame(array_sum(array_slice($kills, 0, 5)), $info['teams'][0]['objectives']['champion']['kills']);
        self::assertSame(array_sum(array_slice($kills, 5, 5)), $info['teams'][1]['objectives']['champion']['kills']);
        self::assertNotSame($info['teams'][0]['win'], $info['teams'][1]['win']);

        $frames = $timeline['info']['frames'];
        self::assertSame(intdiv($info['gameDuration'], 60) + 2, count($frames));
        self::assertSame($info['gameDuration'] * 1000, end($frames)['timestamp']);
        self::assertSame('GAME_END', end($events)['type']);
        foreach ($frames as $frame) {
            self::assertCount(10, $frame['participantFrames']);
            foreach ($frame['participantFrames'] as $pf) {
                self::assertGreaterThanOrEqual(0, $pf['position']['x']);
                self::assertLessThanOrEqual(15000, $pf['position']['y']);
            }
        }
    }
}
