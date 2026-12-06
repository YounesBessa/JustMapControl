<?php

namespace App\Controller;

use App\Entity\Champions;
use App\Entity\Items;
use App\Entity\Spell;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Normalizer\GetSetMethodNormalizer;
use Symfony\Component\Serializer\Serializer;

/**
 * Champions, items and summoner spells stored by `bin/console app:import-static-data`.
 */
#[Route('/api', name: 'api_', methods: ['GET'])]
class StaticDataController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    #[Route('/champions', name: 'champions')]
    public function champions(): JsonResponse
    {
        return $this->list(Champions::class, []);
    }

    #[Route('/champions/{id}', name: 'champion', requirements: ['id' => '\d+'])]
    public function champion(int $id): JsonResponse
    {
        return $this->list(Champions::class, ['idChamp' => $id]);
    }

    #[Route('/items', name: 'items')]
    public function items(): JsonResponse
    {
        return $this->list(Items::class, []);
    }

    #[Route('/items/{id}', name: 'item', requirements: ['id' => '\d+'])]
    public function item(int $id): JsonResponse
    {
        return $this->list(Items::class, ['itemID' => $id]);
    }

    #[Route('/spell', name: 'spells')]
    public function spells(): JsonResponse
    {
        return $this->list(Spell::class, []);
    }

    #[Route('/spell/{id}', name: 'spell', requirements: ['id' => '\d+'])]
    public function spell(int $id): JsonResponse
    {
        return $this->list(Spell::class, ['idKey' => $id]);
    }

    private function list(string $class, array $criteria): JsonResponse
    {
        $rows = $this->em->getRepository($class)->findBy($criteria);
        $serializer = new Serializer([new GetSetMethodNormalizer()], [new JsonEncoder()]);

        return $this->json(json_decode($serializer->serialize($rows, 'json'), true));
    }
}
