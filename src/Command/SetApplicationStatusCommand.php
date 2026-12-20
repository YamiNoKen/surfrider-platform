<?php

namespace App\Command;

use App\Repository\ApplicationRepository;
use App\Service\ApplicationWorkflow;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:application:set-status', description: 'Change the status of an application (accepted, rejected, withdrawn)')]
class SetApplicationStatusCommand extends Command
{
    public function __construct(
        private readonly ApplicationRepository $applications,
        private readonly ApplicationWorkflow $workflow,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('id', InputArgument::REQUIRED, 'Application id')
            ->addArgument('status', InputArgument::REQUIRED, 'New status');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $application = $this->applications->find((int) $input->getArgument('id'));

        if ($application === null) {
            $io->error('Application not found.');
            return Command::FAILURE;
        }

        try {
            $this->workflow->transition($application, (string) $input->getArgument('status'));
        } catch (\DomainException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }

        $io->success('Status updated and student notified.');
        return Command::SUCCESS;
    }
}