<?php

namespace App\Tests\Command;

use App\Entity\Champions;
use App\Entity\Items;
use App\Entity\Spell;
use App\Tests\RiotApiMock;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class ImportStaticDataCommandTest extends KernelTestCase
{
    public function testImportsTheLatestDataDragonVersionOnce(): void
    {
        $kernel = self::bootKernel();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
        RiotApiMock::$requests = [];

        $tester = new CommandTester((new Application($kernel))->find('app:import-static-data'));
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('2 champions, 1 items and 1 summoner spells', $tester->getDisplay());
        self::assertContains('https://ddragon.leagueoflegends.com/cdn/' . RiotApiMock::DDRAGON_VERSION . '/data/fr_FR/champion.json', RiotApiMock::$requests);
        self::assertSame('Lee Sin', $em->getRepository(Champions::class)->findOneBy(['idChamp' => 64])->getName());

        // A second run keeps the rows already stored.
        $tester->execute([]);
        self::assertStringContainsString('0 champions, 0 items and 0 summoner spells', $tester->getDisplay());
        self::assertCount(2, $em->getRepository(Champions::class)->findAll());
        self::assertCount(1, $em->getRepository(Items::class)->findAll());
        self::assertCount(1, $em->getRepository(Spell::class)->findAll());
    }
}
