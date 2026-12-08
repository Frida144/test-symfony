<?php

namespace App\Controller\Admin;

use App\Entity\Book;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;


class BookCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Book::class;
    }
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Livre')
            ->setEntityLabelInPlural('Livres')
            ->setPageTitle(Crud::PAGE_INDEX, 'Liste des livres')
            ->setPageTitle(Crud::PAGE_NEW, 'Créer un livre')
            ->setPageTitle(Crud::PAGE_EDIT, fn(Book $book) => 'Modifier : ' . $book->getTitle())
            ->setPageTitle(Crud::PAGE_DETAIL, fn(Book $book) => 'Détails du livre : ' . $book->getTitle());
    }

    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->update(Crud::PAGE_INDEX, Action::NEW, fn (Action $a) => $a->setLabel('Ajouter un livre'))
            ->update(Crud::PAGE_INDEX, Action::EDIT, fn (Action $a) => $a->setLabel('Modifier'))
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $a) => $a->setLabel('Supprimer'))
            ->update(Crud::PAGE_INDEX, Action::DETAIL, fn (Action $a) => $a->setLabel('Voir'))
            ->update(Crud::PAGE_INDEX, Action::BATCH_DELETE, fn (Action $a) => $a->setLabel('Supprimer la sélection'))
            ->update(Crud::PAGE_DETAIL, Action::EDIT, fn (Action $a) => $a->setLabel('Modifier'))
            ->update(Crud::PAGE_DETAIL, Action::DELETE, fn (Action $a) => $a->setLabel('Supprimer'))
            ->update(Crud::PAGE_DETAIL, Action::INDEX, fn (Action $a) => $a->setLabel('Retour à la liste'))
            ->update(Crud::PAGE_EDIT, Action::SAVE_AND_RETURN, fn (Action $a) => $a->setLabel('Enregistrer'))
            ->update(Crud::PAGE_EDIT, Action::SAVE_AND_CONTINUE, fn (Action $a) => $a->setLabel('Enregistrer et continuer'))
            ->update(Crud::PAGE_NEW, Action::SAVE_AND_RETURN, fn (Action $a) => $a->setLabel('Créer'))
            ->update(Crud::PAGE_NEW, Action::SAVE_AND_ADD_ANOTHER, fn (Action $a) => $a->setLabel('Créer et ajouter un autre'));
    }
    
    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('title'),
            TextareaField::new('resume'),
            TextField::new('author'),
            DateTimeField::new('publishAt')->renderAsNativeWidget(true)->hideOnIndex(),
            ImageField::new('cover')->setBasePath('uploads/images/')->setUploadDir('public/uploads/images/')->hideOnIndex(),
            AssociationField::new('categories')->hideOnIndex(),
            AssociationField::new('users')->hideOnIndex()
        ];
    }
   
}