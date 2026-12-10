<?php

namespace App\Service;

use App\Entity\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;

class EmailService
{
    public function __construct(
        private MailerInterface $mailer,
    ) {}

    public function sendEmail(User $user): void
    {
        $email = new TemplatedEmail()
            ->from('hello@example.com')
            ->to($user->getEmail())
            ->subject('Bienvenue !')
            ->htmlTemplate('email/welcome.html.twig')
            ->context([
                'username'   => $user->getFirstname(),
                'user_email' => $user->getEmail(),
            ]);

        $this->mailer->send($email);
    }
}