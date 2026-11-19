<?php

namespace App\Form;

use App\Entity\AcademicSupervisor;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class AcademicSupervisorType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', null, [
                'label' => 'Prénom',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Jean'],
            ])
            ->add('lastName', null, [
                'label' => 'Nom',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Dupont'],
            ])
            ->add('email', null, [
                'label' => 'Adresse e-mail',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: jean.dupont@univ.fr'],
            ])
            ->add('department', null, [
                'label' => 'Département',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Département Informatique'],
            ])
            ->add('specialties', null, [
                'label' => 'Spécialités',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: IA, Machine Learning'],
                'required' => false,
            ])
            ->add('maxStudents', null, [
                'label' => 'Nombre maximum d\'étudiants',
                'attr' => ['class' => 'form-control'],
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
            'data_class' => AcademicSupervisor::class,
        ]);
    }
}
