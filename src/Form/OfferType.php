<?php

namespace App\Form;

use App\Entity\Company;
use App\Entity\Offer;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OfferType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'attr' => ['placeholder' => 'Ex: Développement d\'une application web avec Symfony'],
            ])
            ->add('description', TextareaType::class, [
                'attr' => ['rows' => 5, 'placeholder' => 'Décrivez le sujet du PFE en détail...'],
            ])
            ->add('requiredSkills', TextType::class, [
                'required' => false,
                'attr' => ['placeholder' => 'Ex: Symfony, Docker, React (séparés par des virgules)'],
            ])
            ->add('duration', TextType::class, [
                'required' => false,
                'attr' => ['placeholder' => 'Ex: 6 mois'],
            ])
            ->add('location', TextType::class, [
                'required' => false,
                'attr' => ['placeholder' => 'Ex: Paris, France'],
            ])
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'Ouverte' => 'Open',
                    'Fermée' => 'Closed',
                    'Pourvue' => 'Filled',
                ],
            ])
            ->add('company', EntityType::class, [
                'class' => Company::class,
                'choice_label' => 'name',
                'attr' => ['class' => 'form-select'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Offer::class,
        ]);
    }
}
