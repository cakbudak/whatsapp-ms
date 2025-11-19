<?php

namespace App\Command;

use App\Entity\OutboxJob;
use App\Entity\WhatsappMessage;
use App\Repository\OutboxJobRepository;
use App\Repository\WhatsappAccountRepository;
use App\Repository\WhatsappPhoneNumberRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;

#[AsCommand(
    name: 'app:process-outbox',
    description: 'Process pending outbox jobs',
)]
class ProcessOutboxCommand extends Command
{
    private OutboxJobRepository $outboxJobRepository;
    private WhatsappAccountRepository $accountRepository;
    private WhatsappPhoneNumberRepository $phoneNumberRepository;
    private EntityManagerInterface $entityManager;
    private HttpClientInterface $httpClient;
    private LoggerInterface $logger;
    private string $appEnv;

    public function __construct(
        OutboxJobRepository $outboxJobRepository,
        WhatsappAccountRepository $accountRepository,
        WhatsappPhoneNumberRepository $phoneNumberRepository,
        EntityManagerInterface $entityManager,
        HttpClientInterface $httpClient,
        LoggerInterface $logger,
        string $appEnv
    ) {
        $this->outboxJobRepository = $outboxJobRepository;
        $this->accountRepository = $accountRepository;
        $this->phoneNumberRepository = $phoneNumberRepository;
        $this->entityManager = $entityManager;
        $this->httpClient = $httpClient;
        $this->logger = $logger;
        $this->appEnv = $appEnv;

        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Only process jobs that are pending and due
        $qb = $this->outboxJobRepository->createQueryBuilder('j')
            ->where('j.status = :status')
            ->andWhere('j.next_run_at <= :now')
            ->setParameter('status', 'pending')
            ->setParameter('now', new \DateTime())
            ->orderBy('j.next_run_at', 'ASC')
            ->setMaxResults(50); // Process in batches of 50 to avoid timeouts

        $pendingJobs = $qb->getQuery()->getResult();

        if (empty($pendingJobs)) {
            return Command::SUCCESS;
        }

        $output->writeln('Found ' . count($pendingJobs) . ' jobs to process');

        foreach ($pendingJobs as $job) {
            $message = $this->entityManager->getRepository(WhatsappMessage::class)->find($job->getMessageId());
            if (!$message) {
                $job->setStatus('failed');
                $this->entityManager->flush(); // Flush immediately
                continue;
            }

            // Get recipient from conversation -> contact
            $conversation = $this->entityManager->getRepository(\App\Entity\WhatsappConversation::class)->find($message->getConversationId());
            if (!$conversation) {
                $job->setStatus('failed');
                $this->entityManager->flush();
                continue;
            }
            $contact = $this->entityManager->getRepository(\App\Entity\WhatsappContact::class)->find($conversation->getContactId());
            if (!$contact) {
                $job->setStatus('failed');
                $this->entityManager->flush();
                continue;
            }
            $to = $contact->getWaId();

            // Find account and phone number for this team
            $teamId = $message->getTeamId();
            $account = $this->accountRepository->findOneBy(['team_id' => $teamId, 'status' => 'active']);
            if (!$account) {
                $this->logger->error('No active WhatsApp account found for team: ' . $teamId);
                $message->setStatus('FAILED');
                $message->setErrorMessage('No active WhatsApp account found for team');
                $job->setStatus('failed');
                $this->entityManager->flush();
                continue;
            }

            // Find default phone number for this account
            $phoneNumber = $this->phoneNumberRepository->findOneBy([
                'whatsapp_account_id' => $account->getId(),
                'is_default' => true
            ]);

            if (!$phoneNumber) {
                // Fallback: Use any active phone number for this account
                $phoneNumber = $this->phoneNumberRepository->findOneBy([
                    'whatsapp_account_id' => $account->getId(),
                    'status' => 'active'
                ]);
            }

            if (!$phoneNumber) {
                $this->logger->error('No phone number found for account: ' . $account->getId());
                $message->setStatus('FAILED');
                $message->setErrorMessage('No phone number found for account');
                $job->setStatus('failed');
                $this->entityManager->flush();
                continue;
            }

            $phoneNumberId = $phoneNumber->getMetaPhoneNumberId();
            $accessToken = $account->getAccessToken();

            if ($this->appEnv === 'dev') {
                // Simulate sending in dev mode
                $message->setMetaMessageId('dev_' . time());
                $message->setStatus('SENT');
                $job->setStatus('done');
                $output->writeln("DEV: Would send to {$to} via phone number {$phoneNumberId}");
            } else {
                try {
                    // Prepare request data
                    $type = strtolower($message->getType());
                    $requestData = [
                        'messaging_product' => 'whatsapp',
                        'to' => $to,
                        'type' => $type,
                    ];

                    if ($type === 'text') {
                        $requestData['text'] = ['body' => $message->getBody()];
                    } elseif ($message->getPayloadJson()) {
                        // Merge payload_json into request data
                        $requestData = array_merge($requestData, $message->getPayloadJson());
                    }

                    // Send the message
                    $response = $this->httpClient->request('POST', "https://graph.facebook.com/v18.0/{$phoneNumberId}/messages", [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $accessToken,
                            'Content-Type' => 'application/json',
                        ],
                        'json' => $requestData,
                    ]);

                    $data = $response->toArray();
                    if (isset($data['messages'][0]['id'])) {
                        $message->setMetaMessageId($data['messages'][0]['id']);
                        $message->setStatus('SENT');
                        $job->setStatus('done');
                        $this->logger->info('Message sent successfully', [
                            'message_id' => $message->getId(),
                            'meta_message_id' => $data['messages'][0]['id'],
                            'phone_number_id' => $phoneNumberId
                        ]);
                    } else {
                        $message->setStatus('FAILED');
                        $job->setStatus('failed');
                        $this->logger->error('Failed to send message: No message ID in response');
                    }
                } catch (\Exception $e) {
                    $message->setStatus('FAILED');
                    $message->setErrorMessage($e->getMessage());
                    $job->setStatus('failed');
                    $job->setAttempts($job->getAttempts() + 1);
                    if ($job->getAttempts() < 3) {
                        $job->setNextRunAt((new \DateTime())->modify('+5 minutes'));
                        $job->setStatus('pending');
                    }
                    $this->logger->error('Exception sending message: ' . $e->getMessage());
                }
            }

            // Flush after each job to ensure progress is saved and reduce race conditions
            $this->entityManager->flush();
        }

        $output->writeln('Processed ' . count($pendingJobs) . ' jobs');

        return Command::SUCCESS;
    }
}
