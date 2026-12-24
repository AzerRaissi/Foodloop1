<?php

namespace App\MessageHandler;

use App\Message\SendNotificationMessage;
use App\Repository\NotificationRepository;
use App\Service\ExpoPushService;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;

#[AsMessageHandler]
final class SendNotificationHandler
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly MailerInterface $mailer,
        private readonly ExpoPushService $push,
        private readonly LoggerInterface $logger,
        #[Autowire('%app.mail_from%')] private readonly string $from,
    ) {
    }

    public function __invoke(SendNotificationMessage $m): void
    {
        $n = $this->notifications->find($m->notificationId);
        if (!$n) {
            return;
        }
        $user = $n->getUser();

        if ($m->email && !$user->isDeleted()) {
            try {
                $this->mailer->send(
                    (new Email())
                        ->from($this->from)
                        ->to($user->getEmail())
                        ->subject('FoodLoop – '.$n->getTitre())
                        ->text($n->getMessage())
                        ->html('<p>'.nl2br(htmlspecialchars($n->getMessage(), \ENT_QUOTES)).'</p><p>— L\'équipe FoodLoop</p>'),
                );
            } catch (\Throwable $e) {
                $this->logger->error('Échec envoi email notification #'.$n->getId().' : '.$e->getMessage());
            }
        }

        if ($m->push) {
            $this->push->send($user->getExpoToken(), $n->getTitre(), $n->getMessage(), $n->getData() + ['type' => $n->getType()->value]);
        }
    }
}
