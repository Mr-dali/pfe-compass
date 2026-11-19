<?php

namespace App\Form;

use App\Entity\Milestone;
use App\Entity\PfeSubject;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MilestoneType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', ChoiceType::class, [
                'choices' => [
                    'Revue de littérature' => 'Literature Review',
                    'Conception' => 'Design',
                    'Implémentation' => 'Implementation',
                    'Tests' => 'Testing',
                    'Rapport' => 'Report',
                    'Soutenance' => 'Defense',
                    'Autre' => 'Other',
                ],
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
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'En attente' => 'Pending',
                    'En cours' => 'In Progress',
                    'Soumis' => 'Submitted',
                    'Terminé' => 'Completed',
                    'Rejeté' => 'Rejected',
                ],
                'label' => 'Statut',
            ])
            ->add('dueDate', DateType::class, [
                'label' => 'Date d\'échéance',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('weight', IntegerType::class, [
                'label' => 'Poids (%)',
                'required' => false,
                'attr' => ['min' => 0, 'max' => 100],
            ])
            ->add('pfeSubject', EntityType::class, [
                'class' => PfeSubject::class,
                'choice_label' => function (PfeSubject $p) {
                    return $p->getTitle() . ' (' . $p->getStudent()->getFirstName() . ' ' . $p->getStudent()->getLastName() . ')';
                },
                'label' => 'Sujet PFE',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Milestone::class,
        ]);
    }
}
