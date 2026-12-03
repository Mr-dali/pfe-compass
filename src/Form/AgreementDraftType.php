<?php

namespace App\Form;

use App\Entity\Convention;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AgreementDraftType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre de la convention',
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Contenu de la convention',
                'attr' => ['rows' => 10],
            ])
            ->add('startDate', DateType::class, [
                'label' => 'Date de début du stage',
                'widget' => 'single_text',
                'input' => 'datetime',
                'required' => false,
            ])
            ->add('endDate', DateType::class, [
                'label' => 'Date de fin du stage',
                'widget' => 'single_text',
                'input' => 'datetime',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Convention::class,
        ]);
    }
}
