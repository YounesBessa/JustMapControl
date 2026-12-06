<?php

namespace App\Command;

use App\Entity\Champions;
use App\Entity\Items;
use App\Entity\Spell;
use App\Service\DataDragon;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Imports champions, items and summoner spells from the latest Data Dragon version
 * (locale DDRAGON_LOCALE). Rows already stored are kept. Replaces the former
 * GET /api/BDDchampions, /api/BDDitems and /api/BDDSpell routes, which wrote to the database.
 */
#[AsCommand(name: 'app:import-static-data', description: 'Import champions, items and summoner spells from Data Dragon')]
final class ImportStaticDataCommand extends Command
{
    public function __construct(private DataDragon $dataDragon, private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $version = $this->dataDragon->latestVersion();
        $io->text(sprintf('Data Dragon %s (%s)', $version, $this->dataDragon->locale()));

        $champions = 0;
        foreach ($this->dataDragon->data('champion.json', $version) as $champion) {
            if ($this->em->getRepository(Champions::class)->findOneBy(['idName' => $champion['id']])) {
                continue;
            }
            $row = (new Champions())
                ->setIdName($champion['id'])->setIdChamp($champion['key'])->setName($champion['name'])
                ->setTitle($champion['title'])->setBlurb($champion['blurb'])
                ->setImagefull($champion['image']['full'])->setImagesprite($champion['image']['sprite'])
                ->setSpriteX($champion['image']['x'])->setSpriteY($champion['image']['y'])
                ->setSpriteH($champion['image']['h'])->setSpriteW($champion['image']['w']);
            $this->em->persist($row);
            ++$champions;
        }

        $items = 0;
        foreach ($this->dataDragon->data('item.json', $version) as $key => $item) {
            if ($this->em->getRepository(Items::class)->findOneBy(['itemID' => $key])) {
                continue;
            }
            $row = (new Items())
                ->setItemID($key)->setName($item['name'])->setDescription($item['description'])
                ->setPlaintext($item['plaintext'] ?? '')
                ->setImagefull($item['image']['full'])->setImagesprite($item['image']['sprite'])
                ->setSpriteX($item['image']['x'])->setSpriteY($item['image']['y'])
                ->setSpriteH($item['image']['h'])->setSpriteW($item['image']['w'])
                ->setGold($item['gold']['total'])->setStats($item['stats'] ?? []);
            $this->em->persist($row);
            ++$items;
        }

        $spells = 0;
        foreach ($this->dataDragon->data('summoner.json', $version) as $spell) {
            if ($this->em->getRepository(Spell::class)->findOneBy(['idKey' => $spell['key']])) {
                continue;
            }
            $row = (new Spell())
                ->setIdname($spell['id'])->setIdKey($spell['key'])->setName($spell['name'])
                ->setDescription($spell['description'])->setImagefull($spell['image']['full']);
            $this->em->persist($row);
            ++$spells;
        }

        $this->em->flush();
        $io->success(sprintf('Imported %d champions, %d items and %d summoner spells.', $champions, $items, $spells));

        return Command::SUCCESS;
    }
}
