<?php

namespace App\Form;

use App\Entity\AcademicSupervisor;
use App\Entity\Company;
use App\Entity\CompanySupervisor;
use App\Entity\Convention;
use App\Entity\Student;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ConventionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'attr' => ['placeholder' => 'Ex: Convention de PFE — Développement web Symfony'],
            ])
            ->add('content', TextareaType::class, [
                'attr' => ['rows' => 8, 'placeholder' => 'Contenu détaillé de la convention...'],
            ])
            ->add('student', EntityType::class, [
                'class' => Student::class,
                'choice_label' => 'fullName',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('company', EntityType::class, [
                'class' => Company::class,
                'choice_label' => 'name',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('academicSupervisor', EntityType::class, [
                'class' => AcademicSupervisor::class,
                'choice_label' => 'fullName',
                'required' => false,
                'attr' => ['class' => 'form-select'],
            ])
            ->add('companySupervisor', EntityType::class, [
                'class' => CompanySupervisor::class,
                'choice_label' => 'fullName',
                'required' => false,
                'attr' => ['class' => 'form-select'],
            ])
            ->add('startDate', DateType::class, [
                'widget' => 'single_text',
                'required' => false,
                'attr' => ['class' => 'form-control'],
            ])
            ->add('endDate', DateType::class, [
                'widget' => 'single_text',
                'required' => false,
                'attr' => ['class' => 'form-control'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Convention::class,
        ]);
    }
}
