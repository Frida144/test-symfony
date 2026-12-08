<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Form\ChangePasswordType;
use App\Service\UserService;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;


class UserCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Utilisateur')
            ->setEntityLabelInPlural('Utilisateurs')
            ->setPageTitle(Crud::PAGE_INDEX, 'Liste des utilisateurs')
            ->setPageTitle(Crud::PAGE_NEW, 'Créer un utilisateur')
            ->setPageTitle(Crud::PAGE_EDIT, fn(User $user) => 'Modifier : ' . $user->getFirstname() . ' ' . $user->getLastname())
            ->setPageTitle(Crud::PAGE_DETAIL, fn(User $user) => 'Profil de ' . $user->getFirstname() . ' ' . $user->getLastname());
    }


    public function configureActions(Actions $actions): Actions
    {
        $changePassword = Action::new(
            'changePassword',
            'Modifier le mot de passe',
            'fa fa-key'
        )
            ->linkToCrudAction('changePassword');

        return parent::configureActions($actions)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $changePassword)
            ->setPermission('changePassword', 'ROLE_ADMIN')
            ->update(Crud::PAGE_INDEX, Action::NEW, fn(Action $a) => $a->setLabel('Ajouter un utilisateur'))
            ->update(Crud::PAGE_INDEX, Action::EDIT, fn(Action $a) => $a->setLabel('Modifier'))
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn(Action $a) => $a->setLabel('Supprimer'))
            ->update(Crud::PAGE_INDEX, Action::DETAIL, fn(Action $a) => $a->setLabel('Voir'))
            ->update(Crud::PAGE_INDEX, Action::BATCH_DELETE, fn(Action $a) => $a->setLabel('Supprimer la sélection'))
            ->update(Crud::PAGE_DETAIL, Action::EDIT, fn(Action $a) => $a->setLabel('Modifier'))
            ->update(Crud::PAGE_DETAIL, Action::DELETE, fn(Action $a) => $a->setLabel('Supprimer'))
            ->update(Crud::PAGE_DETAIL, Action::INDEX, fn(Action $a) => $a->setLabel('Retour à la liste'))
            ->update(Crud::PAGE_EDIT, Action::SAVE_AND_RETURN, fn(Action $a) => $a->setLabel('Enregistrer'))
            ->update(Crud::PAGE_EDIT, Action::SAVE_AND_CONTINUE, fn(Action $a) => $a->setLabel('Enregistrer et continuer'))
            ->update(Crud::PAGE_NEW, Action::SAVE_AND_RETURN, fn(Action $a) => $a->setLabel('Créer'))
            ->update(Crud::PAGE_NEW, Action::SAVE_AND_ADD_ANOTHER, fn(Action $a) => $a->setLabel('Créer et ajouter un autre'));
    }

    #[AdminRoute(
        path: '/{id}/change-password',
        name: 'change_password',
        options: ['methods' => ['GET', 'POST']]
    )]
    #[IsGranted('ROLE_ADMIN')]
    public function changePassword(
        #[MapEntity(id: 'id')] User $user,
        Request $request,
        UserService $userService
    ): Response {
        $form = $this->createForm(ChangePasswordType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();

            $userService->changePassword($user, $plainPassword);

            $this->addFlash('success', sprintf('Le mot de passe de %s a été modifié.', $user->getEmail()));

            return $this->redirectToRoute('admin_user_index');
        }

        return $this->render('admin/user/change_password.html.twig', [
            'user' => $user,
            'form' => $form->createView(),
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('firstname'),
            TextField::new('lastname'),
            EmailField::new('email'),
            TextField::new('password')
                ->setFormType(RepeatedType::class)
                ->setFormTypeOptions(
                    [
                        'type' => PasswordType::class,
                        'first_options' => [
                            'label' => 'Password',
                            'hash_property_path' => 'password',
                        ],
                        'second_options' => ['label' => 'Confirm'],
                        'mapped' => false,
                    ]
                )
                ->onlyWhenCreating(),
            ImageField::new('icon')
                ->setBasePath('uploads/images/')
                ->setUploadDir('public/uploads/images/')
                ->hideOnIndex()
                ->setUploadedFileNamePattern('[uuid].[extension]'),
            AssociationField::new('profilIcon', 'Icône de profil'),

        ];
    }
}
