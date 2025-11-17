<?php

namespace App\Command;

use App\Entity\OutboxJob;
use App\Entity\WhatsappMessage;
use App\Repository\OutboxJobRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AsCommand(
    name: 'app:process-outbox',
    description: 'Process pending outbox jobs',
)]
class ProcessOutboxCommand extends Command
{
    private OutboxJobRepository $outboxJobRepository;
    private EntityManagerInterface $entityManager;
    private HttpClientInterface $httpClient;
    private string $accessToken;
    private string $phoneNumberId;
    private string $appEnv;

    public function __construct(
        OutboxJobRepository $outboxJobRepository,
        EntityManagerInterface $entityManager,
        HttpClientInterface $httpClient,
        string $whatsappAccessToken,
        string $whatsappPhoneNumberId,
        string $appEnv
    ) {
        $this->outboxJobRepository = $outboxJobRepository;
        $this->entityManager = $entityManager;
        $this->httpClient = $httpClient;
        $this->accessToken = $whatsappAccessToken;
        $this->phoneNumberId = $whatsappPhoneNumberId;
        $this->appEnv = $appEnv;

        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $pendingJobs = $this->outboxJobRepository->findBy(['status' => 'pending']);

        foreach ($pendingJobs as $job) {
            $message = $this->entityManager->getRepository(WhatsappMessage::class)->find($job->getMessageId());
            if (!$message) {
                $job->setStatus('failed');
                continue;
            }

            // Get recipient from conversation -> contact
            $conversation = $this->entityManager->getRepository(\App\Entity\WhatsappConversation::class)->find($message->getConversationId());
            if (!$conversation) {
                $job->setStatus('failed');
                continue;
            }
            $contact = $this->entityManager->getRepository(\App\Entity\WhatsappContact::class)->find($conversation->getContactId());
            if (!$contact) {
                $job->setStatus('failed');
                continue;
            }
            $to = $contact->getWaId();

            if ($this->appEnv === 'dev') {
                // Simulate sending in dev mode
                $message->setMetaMessageId('dev_' . time());
                $message->setStatus('SENT');
                $job->setStatus('done');
            } else {
                try {
                    // Send the message
                    $response = $this->httpClient->request('POST', "https://graph.facebook.com/v18.0/{$this->phoneNumberId}/messages", [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $this->accessToken,
                            'Content-Type' => 'application/json',
                        ],
                        'json' => [
                            'messaging_product' => 'whatsapp',
                            'to' => $to,
                            'type' => 'text',
                            'text' => ['body' => $message->getBody()],
                        ],
                    ]);

                    $data = $response->toArray();
                    if (isset($data['messages'][0]['id'])) {
                        $message->setMetaMessageId($data['messages'][0]['id']);
                        $message->setStatus('SENT');
                        $job->setStatus('done');
                    } else {
                        $message->setStatus('FAILED');
                        $job->setStatus('failed');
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
                }
            }
        }

        $this->entityManager->flush();

        $output->writeln('Processed ' . count($pendingJobs) . ' jobs');

        return Command::SUCCESS;
    }
}
