<?php

namespace App\Form;

use App\Entity\Book;
use App\Entity\Category;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;

class BookType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre du livre',
                'attr' => ['placeholder' => 'titre'],
                'required' => true,
                'empty_data' => '',
            ])

            ->add('author', TextType::class, [
                'label' => 'Auteur du livre',
                'attr' => ['placeholder' => 'auteur'],
                'required' => true,
                'empty_data' => '',
            ])

            ->add('resume', TextareaType::class, [
                'label' => 'résumé du livre',
                'attr' => ['placeholder' => 'resumé'],
                'required' => true,
                'empty_data' => '',
            ])

             ->add('categories', EntityType::class, [
                'label' => 'Catégories',
                'class' => Category::class,
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'choice_label' => 'name'
            ])

             ->add('publishAt', DateType::class, [
                'label' => 'Date de publication',
                'widget' => 'single_text',
                'input'  => 'datetime_immutable',
                'required' => true
            ])

            ->add('cover', FileType::class, [
                'label' => 'Importer une image de couverture',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new Image(
                        maxSize: '1024k',
                        extensions: ['jpg', 'jpeg', 'png'],
                    ),
                ],
            ])

            ->add('save', SubmitType::class, [
                'label' => $options['label_save_edit'],
                'attr' => ['class' => 'btn mt-2']
            ])
           
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Book::class,
            'label_save_edit' => 'Ajouter'
            ]);
            $resolver->setAllowedTypes('label_save_edit', 'string');
    }
}
