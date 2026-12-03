<?php

namespace App\Form;

use App\Enum\DeliverableStatus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Range;

class DeliverableEvaluationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('decision', ChoiceType::class, [
                'label' => 'Décision',
                'choices' => [
                    'Valider' => DeliverableStatus::VALIDATED->value,
                    'Demander une correction' => DeliverableStatus::REVISION_REQUESTED->value,
                ],
            ])
            ->add('score', NumberType::class, [
                'label' => 'Note sur 20 (facultative)',
                'required' => false,
                'scale' => 1,
                'constraints' => [new Range(min: 0, max: 20)],
                'attr' => ['min' => 0, 'max' => 20, 'step' => 0.5],
            ])
            ->add('comments', TextareaType::class, [
                'label' => 'Commentaire',
                'required' => false,
                'attr' => ['rows' => 4],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}
