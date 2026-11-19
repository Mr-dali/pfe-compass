<?php

namespace App\Form;

use App\Entity\Company;
use App\Entity\CompanySupervisor;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class CompanySupervisorType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', null, [
                'label' => 'Prénom',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Marie'],
            ])
            ->add('lastName', null, [
                'label' => 'Nom',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Martin'],
            ])
            ->add('email', null, [
                'label' => 'Adresse e-mail',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: marie.martin@entreprise.fr'],
            ])
            ->add('company', null, [
                'label' => 'Entreprise',
                'choice_label' => 'name',
                'attr' => ['class' => 'form-control'],
                'placeholder' => 'Choisir une entreprise',
            ])
            ->add('jobTitle', null, [
                'label' => 'Poste',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Responsable Technique'],
                'required' => false,
            ])
            ->add('plainPassword', RepeatedType::class, [
                'label' => 'Mot de passe',
                'type' => PasswordType::class,
                'first_options' => ['label' => 'Mot de passe', 'attr' => ['class' => 'form-control', 'placeholder' => '••••••••']],
                'second_options' => ['label' => 'Confirmation', 'attr' => ['class' => 'form-control', 'placeholder' => '••••••••']],
                'required' => !$options['data']?->getId(),
                'mapped' => false,
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez saisir un mot de passe.']),
                    new Length(['min' => 8, 'minMessage' => 'Le mot de passe doit contenir au moins {{ limit }} caractères.']),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CompanySupervisor::class,
        ]);
    }
}
