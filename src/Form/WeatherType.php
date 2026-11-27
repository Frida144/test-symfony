<?php

namespace App\Form;

use App\Entity\Weather;
use App\Entity\Category;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;

class WeatherType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('input', TextType::class, [
                'label' => '',
                'attr' => ['placeholder' => 'titre'],
                'required' => true,
                'empty_data' => '',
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
