<?php

namespace App\Command;

use App\Entity\Account;
use App\Entity\MatchDetails;
use App\Entity\Matchs;
use App\Entity\MatchTimeline;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Empties the database cache of Riot data (players, match lists, match details, timelines).
 * They are fetched again on the next request: from Riot, or from the demo data when RIOT_DEMO=1.
 * Meant to be run nightly on the public demo. Static data (champions, items, spells) is kept.
 */
#[AsCommand(name: 'app:reset-riot-cache', description: 'Delete the cached players and matches')]
final class ResetRiotCacheCommand extends Command
{
    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $deleted = 0;
        foreach ([Matchs::class, MatchDetails::class, MatchTimeline::class, Account::class] as $class) {
            $deleted += $this->em->createQuery('DELETE FROM ' . $class)->execute();
        }
        (new SymfonyStyle($input, $output))->success(sprintf('Deleted %d cached rows.', $deleted));

        return Command::SUCCESS;
    }
}
