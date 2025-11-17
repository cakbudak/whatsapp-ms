<?php

namespace App\Command;

use App\Entity\OutboxJob;
use App\Repository\OutboxJobRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:process-outbox',
    description: 'Process pending outbox jobs',
)]
class ProcessOutboxCommand extends Command
{
    private OutboxJobRepository $outboxJobRepository;
    private EntityManagerInterface $entityManager;

    public function __construct(OutboxJobRepository $outboxJobRepository, EntityManagerInterface $entityManager)
    {
        $this->outboxJobRepository = $outboxJobRepository;
        $this->entityManager = $entityManager;

        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $pendingJobs = $this->outboxJobRepository->findBy(['status' => 'PENDING']);

        foreach ($pendingJobs as $job) {
            // TODO: Process job, e.g., send message via API
            $job->setStatus('DONE');
            $this->entityManager->flush();
        }

        $output->writeln('Processed ' . count($pendingJobs) . ' jobs');

        return Command::SUCCESS;
    }
}
