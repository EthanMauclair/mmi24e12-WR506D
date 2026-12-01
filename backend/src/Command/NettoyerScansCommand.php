<?php

namespace App\Command;

use App\Repository\TacheScanRepository;
use App\Service\Photo\TraitementPhoto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Supprime les tâches de scan de plus de 24 heures (jamais validées ni abandonnées) et leur image temporaire.
 */
#[AsCommand(name: 'app:scans:nettoyer', description: 'Supprime les tâches de scan de plus de 24 heures et leur image')]
final class NettoyerScansCommand extends Command
{
    public function __construct(
        private readonly TacheScanRepository $taches,
        private readonly TraitementPhoto $photos,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $anciennes = $this->taches->createQueryBuilder('t')
            ->andWhere('t.createdAt < :limite')
            ->setParameter('limite', new \DateTimeImmutable('-24 hours'))
            ->getQuery()
            ->getResult();

        foreach ($anciennes as $tache) {
            $this->photos->supprimer($tache->getCheminImage());
            $this->em->remove($tache);
        }
        $this->em->flush();

        (new SymfonyStyle($input, $output))->success(\sprintf('%d tâche(s) de scan supprimée(s).', \count($anciennes)));

        return Command::SUCCESS;
    }
}
