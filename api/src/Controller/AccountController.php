<?php

namespace App\Controller;

use App\Entity\Account;
use App\Service\RiotApi;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Normalizer\GetSetMethodNormalizer;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpException;

#[Route('/api', name: 'api', methods: ['GET'])]
class AccountController extends AbstractController
{
    /**
     * Looks up a player by Riot ID ("Name#TAG", URL-encoded as Name%23TAG) on a platform
     * such as euw1. Without a tag, the platform's default tag is tried (Name#EUW on euw1).
     * Riot replaced summoner names with Riot IDs, so the lookup goes through account-v1
     * (Riot ID => puuid) and then summoner-v4 by puuid.
     */
    #[Route('/account/{username}/region/{region}', name: 'app_account')]
    public function index(ManagerRegistry $doctrine, RiotApi $riot, string $username, string $region): JsonResponse
    {
        $region = strtolower($region);
        if (!$riot->isPlatform($region)) {
            return $this->json(['error' => 'Unknown region ' . $region], 400);
        }
        [$gameName, $tagLine] = $riot->parseRiotId($username, $region);
        if ($gameName === '' || $tagLine === '') {
            return $this->json(['error' => 'Use a Riot ID such as Name#TAG'], 400);
        }

        $entityManager = $doctrine->getManager();
        $repository = $entityManager->getRepository(Account::class);
        $account = $repository->findOneBy(['name' => $gameName . '#' . $tagLine, 'region' => $region]);

        if (!$account) {
            try {
                $riotAccount = $riot->getAccountByRiotId($gameName, $tagLine, $region);
                $summoner = $riotAccount ? $riot->getSummonerByPuuid($riotAccount['puuid'], $region) : null;
            } catch (HttpException $e) {
                return $this->json(['error' => 'Riot API error: ' . $e->getMessage()], 502);
            }
            if (!$riotAccount || !$summoner) {
                return $this->json(['error' => 'Player not found on ' . $region], 404);
            }

            // The same player may already be cached under an older spelling of the Riot ID.
            $account = $repository->findOneBy(['puuid' => $riotAccount['puuid'], 'region' => $region]) ?? new Account();
            $account->setPuuid($riotAccount['puuid']);
            $account->setName($riotAccount['gameName'] . '#' . $riotAccount['tagLine']);
            $account->setAccountId($summoner['accountId'] ?? null);
            $account->setProfileIconId($summoner['profileIconId']);
            $account->setRevisionDate($summoner['revisionDate']);
            $account->setSummonerLevel($summoner['summonerLevel']);
            $account->setRegion($region);
            $entityManager->persist($account);
            $entityManager->flush();
        }

        $serializer = new Serializer([new GetSetMethodNormalizer()], [new JsonEncoder()]);
        return $this->json(json_decode($serializer->serialize([$account], 'json'), true));
    }
}
