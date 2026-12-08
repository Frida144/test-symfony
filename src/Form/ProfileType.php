<?php

namespace App\Form;

use App\Entity\ProfilIcon;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Image;

class ProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstname', TextType::class, [
                'label' => 'Modifier votre Prénom',
                'required' => true,
                'empty_data' => '',
            ])
            ->add('lastname', TextType::class, [
                'label' => 'Modifier votre Nom',
                'required' => true,
                'empty_data' => '',
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email',
                'disabled' => true,
            ])
            ->add('updateEmail', EmailType::class, [
                'label' => 'Modifier votre Email',
                'mapped' => false,
                'required' => false,
                'empty_data' => '',
                'constraints' => [
                    new Email(),
                ],
            ])
            ->add('img', FileType::class, [
                'label' => 'Image de profil (PNG/JPG file)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new Image(
                        maxSize: '1024k',
                        extensions: ['png', 'jpg', 'jpeg'],
                    ),
                ],
            ])
            ->add('edit', SubmitType::class, [
                'label' => 'Editer',
                'attr' => ['class' => 'btn mt-2'],
            ])
            ->add('profilIcon', EntityType::class, [
                'class' => ProfilIcon::class,
                'label' => 'Icône de profil',
                'choice_label' => 'name',
                'required' => false,
                'placeholder' => 'Aucune icône',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
