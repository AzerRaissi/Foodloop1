<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;

/** Formulaire de contact public (site vitrine). */
final class ContactController extends AbstractController
{
    #[Route('/api/contact', methods: ['POST'])]
    public function send(Request $request, MailerInterface $mailer, #[Autowire('%app.mail_from%')] string $from): JsonResponse
    {
        $d = $request->toArray();
        if (!empty($d['site'])) { // champ piège anti-robots
            return $this->json(['message' => 'Message reçu.'], 202);
        }
        $nom = trim((string) ($d['nom'] ?? ''));
        $email = trim((string) ($d['email'] ?? ''));
        $msg = trim((string) ($d['message'] ?? ''));
        if ('' === $nom || mb_strlen($nom) > 120 || !filter_var($email, \FILTER_VALIDATE_EMAIL) || mb_strlen($msg) < 10 || mb_strlen($msg) > 3000) {
            return $this->json(['error' => 'Vérifiez votre nom, votre email et votre message (10 caractères minimum).'], 422);
        }
        $sujet = mb_substr(strip_tags((string) ($d['sujet'] ?? 'Autre')), 0, 80);

        $mailer->send((new Email())->from($from)->to('contact@foodloop.tn')->replyTo($email)
            ->subject("FoodLoop – Contact : $sujet")->text("De : $nom <$email>\nSujet : $sujet\n\n$msg"));

        return $this->json(['message' => 'Message envoyé.'], 202);
    }
}
