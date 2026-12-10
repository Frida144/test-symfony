<?php
namespace App\Controller;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use App\Entity\User;

class EmailController extends AbstractController{
#[Route('/email', name: 'app_email')]
    public function index(MailerInterface $mailer): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $email = new TemplatedEmail()
            ->from('hello@example.com')
            ->to($user->getEmail())
            //->cc('cc@example.com')
            //->bcc('bcc@example.com')
            //->replyTo('fabien@example.com')
            //->priority(Email::PRIORITY_HIGH)
            ->subject('Time for Symfony Mailer!')
            ->text('Sending emails is fun again!')
            ->htmlTemplate('email/welcome.html.twig')
            ->context([
                'username'   => $user->getFirstname(),
                'user_email' => $user->getEmail(),
            ])
        ;
        try {

            $mailer->send($email);
        } catch (TransportExceptionInterface $t) {
            //traitement de l'exception
        }

        return $this->render('email/index.html.twig', [
            'controller_name' => 'EmailController',
        ]);
    }
    }