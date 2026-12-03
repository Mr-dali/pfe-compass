<?php

namespace App\Form;

use App\Entity\DefenseEntity;
use App\Entity\DefenseRoom;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DefenseRescheduleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('defenseDate', DateTimeType::class, [
                'label' => 'Nouvelle date et heure',
                'widget' => 'single_text',
            ])
            ->add('defenseRoom', EntityType::class, [
                'class' => DefenseRoom::class,
                'choice_label' => 'name',
                'label' => 'Salle',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => DefenseEntity::class]);
    }
}
