<?php

namespace App\Form;

use App\Entity\Company;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CompanyType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', null, [
                'label' => 'Nom de l\'entreprise',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Siemens'],
            ])
            ->add('sector', null, [
                'label' => 'Secteur',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Technologie'],
                'required' => false,
            ])
            ->add('city', null, [
                'label' => 'Ville',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Paris'],
                'required' => false,
            ])
            ->add('isVerified', null, [
                'label' => 'Entreprise vérifiée',
                'attr' => ['class' => 'form-check-input'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Company::class,
        ]);
    }
}
