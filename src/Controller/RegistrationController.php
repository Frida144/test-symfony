<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Service\UserService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    public function __construct(
        private UserService $userService,
    ) {}

    #[Route('/register', name: 'app_register')]
    public function register(Request $request): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();

            $user->setPassword($plainPassword);

           //Recuperation de l'image
        $file = $form->get('icon')->getData();
        if(null != $file){
            $fileName = $file->getClientOriginalName();
            $user->setIcon($fileName);
            $file->move('images/', $file->getClientOriginalName());
        }
            $result = $this->userService->create($user);
            $this->addFlash($result['type'], $result['message']);

            return $this->redirectToRoute($result['type'] === 'success' ? 'app_home' : 'app_register');
        }  
        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}