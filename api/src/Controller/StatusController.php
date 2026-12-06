<?php

namespace App\Controller;

use App\Demo\DemoRiotData;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Tells the front end whether the API runs in demo mode, and which Riot IDs can be searched then.
 */
class StatusController extends AbstractController
{
    #[Route('/api/status', name: 'api_status', methods: ['GET'])]
    public function __invoke(#[Autowire('%env(bool:RIOT_DEMO)%')] bool $demo): JsonResponse
    {
        return $this->json([
            'demo' => $demo,
            'demoPlayers' => $demo ? array_map(
                fn (array $p) => ['riotId' => $p['gameName'] . '#' . $p['tagLine'], 'region' => DemoRiotData::PLATFORM],
                DemoRiotData::PLAYERS,
            ) : [],
        ]);
    }
}
