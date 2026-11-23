<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\UserService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Form\ProfileType;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

class UserController extends AbstractController
{
    public function __construct(
        private UserService $userService,
    )  {}

    #[Route(path: '/profile', name: 'app_profile')]
    public function index(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user) {
            throw $this->createNotFoundException('Utilisateur non trouvé');
        }

        return $this->render('user/profile.html.twig', [
            'user' => $user,
        ]);
    }


    #[Route(path: '/profile/edit', name: 'app_profile_edit', methods: ['GET', 'POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function editprofile(Request $request, #[CurrentUser] User $user): Response
    {
        $form = $this->createForm(ProfileType::class, $user, [
            'label_save_edit' => 'Editer',
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->userService->saveUser($user);

            $this->addFlash('notice', 'Le profil de ' . $user->getFirstname() . ' a été modifié');

            return $this->redirectToRoute('app_profile');
        }

        return $this->render('user/profile_new_edit.html.twig', [
            'form'=> $form,
            'user' => $user
        ]); 
    }

}