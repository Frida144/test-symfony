<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Service\UserService;
use App\Service\EmailService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    public function __construct(
        private UserService $userService,
        private EmailService $emailService,
    ) {}

    #[Route('/register', name: 'app_register')]
    public function register(Request $request): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            //Le mot de passe est déjà hashé par hash_property_path (RegistrationFormType)
            //Récupération du fichier
            $file = $form->get('icon')->getData();

            //Appel du service
            $result = $this->userService->create($user, $file);
            if ($result['type'] === 'success') {
                $this->emailService->sendEmail($user);
            }
            $this->addFlash($result['type'], $result['message']);

            return $this->redirectToRoute($result['type'] === 'success' ? 'app_home' : 'app_register');
        }  
        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}