<?php

namespace App\Form;

use App\Entity\Milestone;
use App\Enum\MilestoneCategory;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Range;

class MilestoneType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', EnumType::class, [
                'class' => MilestoneCategory::class,
                'choice_label' => static fn (MilestoneCategory $category): string => match ($category) {
                    MilestoneCategory::LITERATURE_REVIEW => 'Revue de littérature',
                    MilestoneCategory::DESIGN => 'Conception',
                    MilestoneCategory::IMPLEMENTATION => 'Implémentation',
                    MilestoneCategory::FINAL_REPORT => 'Rapport final',
                },
                'label' => 'Type de jalon',
            ])
            ->add('title', TextType::class, [
                'label' => 'Titre',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 3],
            ])
            ->add('dueDate', DateType::class, [
                'label' => 'Date d\'échéance',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('weight', IntegerType::class, [
                'label' => 'Poids (%)',
                'required' => false,
                'attr' => ['min' => 0, 'max' => 100],
                'constraints' => [new Range(min: 0, max: 100)],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Milestone::class,
        ]);
    }
}
