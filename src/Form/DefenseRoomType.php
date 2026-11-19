<?php

namespace App\Form;

use App\Entity\DefenseRoom;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DefenseRoomType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Nom de la salle'])
            ->add('capacity', IntegerType::class, ['label' => 'Capacité'])
            ->add('building', TextType::class, ['label' => 'Bâtiment', 'required' => false])
            ->add('description', TextType::class, ['label' => 'Description', 'required' => false, 'attr' => ['rows' => 3]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => DefenseRoom::class]);
    }
}
