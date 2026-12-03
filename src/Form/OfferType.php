<?php

namespace App\Form;

use App\Entity\Offer;
use App\Enum\OfferStatus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;

class OfferType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre du sujet',
                'attr' => ['placeholder' => 'Ex. Développement d’une application web avec Symfony'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => ['rows' => 5],
            ])
            ->add('requiredSkills', TextType::class, [
                'label' => 'Compétences requises',
                'required' => false,
                'attr' => ['placeholder' => 'Symfony, Docker, React'],
            ])
            ->add('skillNames', TextType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'Compétences du catalogue',
                'constraints' => [
                    new Length(max: 2000),
                    new Regex(pattern: '/^(?:[^,;\r\n]{0,80}(?:[,;\r\n]+|$))*$/u', message: 'Chaque compétence doit contenir au maximum 80 caractères.'),
                ],
                'data' => implode(', ', array_map(
                    static fn ($link) => $link->getSkill()?->getName() ?? '',
                    $options['data'] instanceof Offer ? $options['data']->getSkills()->toArray() : [],
                )),
                'attr' => ['placeholder' => 'Symfony, SQL, gestion de projet'],
            ])
            ->add('duration', TextType::class, [
                'label' => 'Durée',
                'required' => false,
            ])
            ->add('location', TextType::class, [
                'label' => 'Lieu',
                'required' => false,
            ])
            ->add('status', EnumType::class, [
                'class' => OfferStatus::class,
                'choices' => [OfferStatus::DRAFT, OfferStatus::PUBLISHED, OfferStatus::CLOSED],
                'choice_label' => static fn (OfferStatus $status): string => match ($status) {
                    OfferStatus::DRAFT => 'Brouillon',
                    OfferStatus::PUBLISHED => 'Publiée',
                    OfferStatus::CLOSED => 'Fermée',
                    OfferStatus::ARCHIVED => 'Archivée',
                },
                'label' => 'Statut',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Offer::class,
        ]);
    }
}
