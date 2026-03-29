<?php
namespace App\Command;

use App\Entity\Admin;
use App\Repository\AdminRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-admin', description: 'Create an admin user if one does not exist')]
class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly AdminRepository $adminRepository
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('username', InputArgument::REQUIRED, 'Admin username')
            ->addOption('password', null, InputOption::VALUE_OPTIONAL, 'Plain password (will be hashed)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $username = trim((string) $input->getArgument('username'));
        $password = (string) $input->getOption('password');

        if ($username === '') {
            $io->error('Username cannot be empty.');
            return Command::FAILURE;
        }

        if ($this->adminRepository->findOneBy(['username' => $username])) {
            $io->success(sprintf('Admin "%s" already exists. Nothing to do.', $username));
            return Command::SUCCESS;
        }

        if ($password === '') {
            $password = bin2hex(random_bytes(6));
            $io->note(sprintf('No password provided. Generated temporary password: %s', $password));
        }

        $admin = new Admin();
        $admin->setUsername($username);
        $hashed = $this->passwordHasher->hashPassword($admin, $password);
        $admin->setPassword($hashed);

        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        $io->success(sprintf('Admin "%s" created.', $username));
        return Command::SUCCESS;
    }
}
