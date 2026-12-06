<?php

namespace App\Controller;

use App\Entity\Matchs;
use App\Entity\MatchTimeline;
use App\Entity\Account;
use App\Entity\MatchDetails;
use App\Service\RiotApi;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\ObjectManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Normalizer\GetSetMethodNormalizer;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpException;

#[Route('/api', name: 'api', methods: ['GET'])]
class MatchController extends AbstractController
{
    private const MATCH_COUNT = 20;

    // Full details of one match (Riot match-v5 "info"), cached in the database.
    #[Route('/match/{id}/account/{puuid}', name: 'app_match')]
    public function index(ManagerRegistry $doctrine, RiotApi $riot, string $id, string $puuid): JsonResponse
    {
        $entityManager = $doctrine->getManager();
        $details = $entityManager->getRepository(MatchDetails::class)->findBy(['MatchId' => $id]);
        if (!$details) {
            try {
                $match = $riot->getMatch($id);
            } catch (HttpException $e) {
                return $this->json(['error' => 'Riot API error: ' . $e->getMessage()], 502);
            }
            $details = [$this->storeDetails($entityManager, $id, $match)];
            $entityManager->flush();
        }
        return $this->json($this->toArray($details));
    }

    // The player's last 20 matches with their stats in each one.
    #[Route('/matchs/{puuid}', name: 'app_matchs')]
    public function matchs(ManagerRegistry $doctrine, RiotApi $riot, string $puuid): JsonResponse
    {
        $entityManager = $doctrine->getManager();
        $account = $entityManager->getRepository(Account::class)->findOneBy(['puuid' => $puuid]);
        if (!$account) {
            return $this->json(['error' => 'Unknown player: look it up with /api/account first'], 404);
        }

        $repository = $entityManager->getRepository(Matchs::class);
        try {
            $ids = $riot->getMatchIds($puuid, $account->getRegion(), self::MATCH_COUNT);
            foreach ($ids as $matchId) {
                if ($repository->findOneBy(['puuid' => $puuid, 'idMatch' => $matchId])) {
                    continue; // already cached
                }
                $match = $riot->getMatch($matchId);
                $this->storeParticipant($entityManager, $puuid, $match);
                if (!$entityManager->getRepository(MatchDetails::class)->findOneBy(['MatchId' => $matchId])) {
                    $this->storeDetails($entityManager, $matchId, $match);
                }
            }
            $entityManager->flush();
        } catch (HttpException $e) {
            // Riot unreachable or rate-limited: fall back to what is cached.
        }

        // Most recent first (match ids grow over time on a platform).
        $matches = $repository->findBy(['puuid' => $puuid]);
        usort($matches, fn (Matchs $a, Matchs $b) =>
            (int) substr(strrchr($b->getIdMatch(), '_'), 1) <=> (int) substr(strrchr($a->getIdMatch(), '_'), 1));
        return $this->json($this->toArray(array_slice($matches, 0, self::MATCH_COUNT)));
    }

    // Timeline of a match (Riot match-v5 timeline "info"), cached in the database.
    #[Route('/match/timeline/{matchId}', name: 'app_matchs_timeline')]
    public function matchTimeline(ManagerRegistry $doctrine, RiotApi $riot, string $matchId): JsonResponse
    {
        $entityManager = $doctrine->getManager();
        $timeline = $entityManager->getRepository(MatchTimeline::class)->findOneBy(['idMatch' => $matchId]);
        if (!$timeline) {
            try {
                $content = $riot->getMatchTimeline($matchId);
            } catch (HttpException $e) {
                return $this->json(['error' => 'Riot API error: ' . $e->getMessage()], 502);
            }
            $timeline = new MatchTimeline();
            $timeline->setIdMatch($matchId);
            $timeline->setMatchJson($content['info']);
            $entityManager->persist($timeline);
            $entityManager->flush();
        }
        return $this->json($this->toArray($timeline));
    }

    private function storeDetails(ObjectManager $entityManager, string $matchId, array $match): MatchDetails
    {
        // Riot no longer fills summonerName; give the front end the Riot ID instead.
        foreach ($match['info']['participants'] as &$participant) {
            $participant['summonerName'] = RiotApi::participantName($participant);
        }
        unset($participant);

        $details = new MatchDetails();
        $details->setMatchId($matchId);
        $details->setMatchJson($match['info']);
        $entityManager->persist($details);
        return $details;
    }

    private function storeParticipant(ObjectManager $entityManager, string $puuid, array $match): void
    {
        foreach ($match['info']['participants'] as $p) {
            if ($p['puuid'] !== $puuid) {
                continue;
            }
            $row = new Matchs();
            $row->setPuuid($puuid);
            $row->setIdMatch($match['metadata']['matchId']);
            $row->setGameMode($match['info']['gameMode']);
            $row->setAssists($p['assists']);
            $row->setChampLevel($p['champLevel']);
            $row->setChampionId($p['championId']);
            $row->setChampionName($p['championName']);
            $row->setDeaths($p['deaths']);
            $row->setKills($p['kills']);
            for ($i = 0; $i <= 6; $i++) {
                $row->{'setItem' . $i}($p['item' . $i] ?? 0);
            }
            $row->setTotalDamageDealt($p['totalDamageDealt'] ?? 0);
            $row->setProfileIcon($p['profileIcon'] ?? 0);
            $row->setSummonerId($p['summonerId'] ?? null);
            $row->setSummonerLevel($p['summonerLevel'] ?? 0);
            $row->setSummonerName(RiotApi::participantName($p));
            $row->setTimePlayed($p['timePlayed'] ?? 0);
            $row->setWin($p['win']);
            $row->setGoldEarned($p['goldEarned'] ?? 0);
            $row->setBaronKills($p['baronKills'] ?? 0);
            $row->setDragonKills($p['dragonKills'] ?? 0);
            $row->setSummoner1Id($p['summoner1Id'] ?? 0);
            $row->setSummoner2Id($p['summoner2Id'] ?? 0);
            $row->setTotalMinionsKilled($p['totalMinionsKilled'] ?? 0);
            $row->setTurretLost($p['turretsLost'] ?? 0);
            $row->setVisionWardsBoughtInGame($p['visionWardsBoughtInGame'] ?? 0);
            $entityManager->persist($row);
            return;
        }
    }

    private function toArray($data): array
    {
        $serializer = new Serializer([new GetSetMethodNormalizer()], [new JsonEncoder()]);
        return json_decode($serializer->serialize($data, 'json'), true);
    }
}
