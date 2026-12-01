<?php

namespace App\Command;

use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Donne (ou retire avec --retirer) le rôle d'administrateur à un compte, désigné par son e-mail ou son nom d'utilisateur.
 */
#[AsCommand(name: 'app:admin:nommer', description: 'Donne ou retire le rôle d\'administrateur à un compte')]
final class NommerAdministrateurCommand extends Command
{
    public function __construct(
        private readonly UtilisateurRepository $utilisateurs,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('compte', InputArgument::REQUIRED, 'E-mail ou nom d\'utilisateur du compte')
            ->addOption('retirer', null, InputOption::VALUE_NONE, 'Retire le rôle d\'administrateur');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $identifiant = mb_strtolower(trim((string) $input->getArgument('compte')));
        $compte = $this->utilisateurs->findOneBy(['email' => $identifiant]) ?? $this->utilisateurs->parPseudo($identifiant);
        if (null === $compte) {
            $io->error(\sprintf('Aucun compte ne correspond à « %s ».', $identifiant));

            return Command::FAILURE;
        }

        $retirer = (bool) $input->getOption('retirer');
        $compte->setRoles($retirer ? [] : ['ROLE_ADMIN']);
        $this->em->flush();
        $io->success(\sprintf('@%s %s.', $compte->getPseudo(), $retirer ? 'n\'est plus administrateur' : 'est maintenant administrateur'));

        return Command::SUCCESS;
    }
}
