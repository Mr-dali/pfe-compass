<?php

namespace App\Form;

use App\Entity\AcademicSupervisor;
use App\Entity\Company;
use App\Entity\CompanySupervisor;
use App\Entity\PfeSubject;
use App\Entity\Student;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class PfeSubjectType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', null, [
                'label' => 'Titre du PFE',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Développement d\'une application web de gestion'],
            ])
            ->add('subjectCode', null, [
                'label' => 'Code du sujet',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: PFE-2024-001'],
                'required' => false,
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => ['class' => 'form-control', 'rows' => 5, 'placeholder' => 'Description détaillée du sujet...'],
                'required' => false,
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Proposé' => 'Proposed',
                    'Approuvé' => 'Approved',
                    'En cours' => 'In Progress',
                    'En révision' => 'Under Review',
                    'Terminé' => 'Completed',
                    'Annulé' => 'Cancelled',
                ],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('student', null, [
                'label' => 'Étudiant',
                'choice_label' => function (Student $s) {
                    return $s->getFullName() . ' (' . $s->getStudentNumber() . ')';
                },
                'attr' => ['class' => 'form-control'],
                'placeholder' => 'Choisir un étudiant',
                'constraints' => [new NotBlank(['message' => 'Veuillez sélectionner un étudiant.'])],
            ])
            ->add('academicSupervisor', null, [
                'label' => 'Encadrant universitaire',
                'choice_label' => 'fullName',
                'attr' => ['class' => 'form-control'],
                'placeholder' => 'Choisir un encadrant',
                'required' => false,
            ])
            ->add('companySupervisor', null, [
                'label' => 'Encadrant entreprise',
                'choice_label' => 'fullName',
                'attr' => ['class' => 'form-control'],
                'placeholder' => 'Choisir un encadrant',
                'required' => false,
            ])
            ->add('company', null, [
                'label' => 'Entreprise',
                'choice_label' => 'name',
                'attr' => ['class' => 'form-control'],
                'placeholder' => 'Choisir une entreprise',
                'required' => false,
            ])
            ->add('startDate', DateType::class, [
                'label' => 'Date de début',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
                'required' => false,
            ])
            ->add('endDate', DateType::class, [
                'label' => 'Date de fin',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
                'required' => false,
            ])
            ->add('defenseDate', DateType::class, [
                'label' => 'Date de soutenance',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
                'required' => false,
            ])
            ->add('evaluation', TextareaType::class, [
                'label' => 'Évaluation',
                'attr' => ['class' => 'form-control', 'rows' => 4, 'placeholder' => 'Commentaires d\'évaluation...'],
                'required' => false,
            ])
            ->add('grade', null, [
                'label' => 'Note',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: 18/20'],
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PfeSubject::class,
        ]);
    }
}
