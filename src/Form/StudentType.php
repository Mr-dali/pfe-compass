<?php

namespace App\Form;

use App\Entity\Student;
use App\Entity\Track;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class StudentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', null, [
                'label' => 'Prénom',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Ahmed'],
            ])
            ->add('lastName', null, [
                'label' => 'Nom',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Benali'],
            ])
            ->add('email', null, [
                'label' => 'Adresse e-mail',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: ahmed.benali@etudiant.univ'],
            ])
            ->add('studentNumber', null, [
                'label' => 'Numéro étudiant',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: 2024-001'],
            ])
            ->add('track', null, [
                'label' => 'Filière',
                'choice_label' => 'name',
                'attr' => ['class' => 'form-control'],
                'placeholder' => 'Choisir une filière',
            ])
            ->add('level', null, [
                'label' => 'Niveau',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: ING-3'],
            ])
            ->add('bio', TextareaType::class, [
                'label' => 'Bio',
                'attr' => ['class' => 'form-control', 'rows' => 4, 'placeholder' => 'Brève description...'],
                'required' => false,
            ])
            ->add('skillNames', TextType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'Compétences',
                'constraints' => [
                    new Length(max: 2000),
                    new Regex(pattern: '/^(?:[^,;\r\n]{0,80}(?:[,;\r\n]+|$))*$/u', message: 'Chaque compétence doit contenir au maximum 80 caractères.'),
                ],
                'data' => implode(', ', array_map(
                    static fn ($link) => $link->getSkill()?->getName() ?? '',
                    $options['data'] instanceof Student ? $options['data']->getSkills()->toArray() : [],
                )),
                'attr' => ['class' => 'form-control', 'placeholder' => 'Symfony, SQL, gestion de projet'],
            ])
            ->add('plainPassword', RepeatedType::class, [
                'label' => 'Mot de passe',
                'type' => PasswordType::class,
                'first_options' => ['label' => 'Mot de passe', 'attr' => ['class' => 'form-control', 'placeholder' => '••••••••']],
                'second_options' => ['label' => 'Confirmation', 'attr' => ['class' => 'form-control', 'placeholder' => '••••••••']],
                'required' => !$options['data']?->getId(),
                'mapped' => false,
                'constraints' => $options['data']?->getId() ? [] : [
                    new NotBlank(['message' => 'Veuillez saisir un mot de passe.']),
                    new Length(['min' => 8, 'minMessage' => 'Le mot de passe doit contenir au moins {{ limit }} caractères.']),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Student::class,
        ]);
    }
}
