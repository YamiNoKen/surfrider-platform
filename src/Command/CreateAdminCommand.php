<?php

namespace App\Command;

use App\Entity\Administrator;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Create the first or an additional StageHub administrator account.'
)]
class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = strtolower(trim((string) $io->ask('Administrator email')));
        $firstName = trim((string) $io->ask('First name'));
        $lastName = trim((string) $io->ask('Last name'));
        $password = (string) $io->askHidden('Password (at least 12 characters)');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $firstName === '' || $lastName === '' || strlen($password) < 12) {
            $io->error('Enter a valid email, both names, and a password of at least 12 characters.');
            return Command::FAILURE;
        }

        if ($this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]) !== null) {
            $io->error('An account already exists with this email address.');
            return Command::FAILURE;
        }

        $admin = (new Administrator())
            ->setEmail($email)
            ->setFirstName($firstName)
            ->setLastName($lastName);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, $password));

        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        $io->success(sprintf('Administrator account created for %s.', $email));

        return Command::SUCCESS;
    }
}
