<?php

namespace App\Form;

use App\Entity\Deliverable;
use App\Entity\Milestone;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class DeliverableType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre du livrable',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 3],
            ])
            ->add('file', FileType::class, [
                'label' => 'Fichier',
                'mapped' => false,
                'required' => true,
                'constraints' => [
                    new File([
                        'maxSize' => '10M',
                        'mimeTypes' => [
                            'application/pdf',
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            'application/vnd.ms-word',
                            'application/zip',
                            'application/x-zip-compressed',
                            'text/plain',
                        ],
                        'mimeTypesMessage' => 'Veuillez uploader un fichier valide (PDF, DOC, DOCX, ZIP, TXT).',
                    ]),
                ],
            ])
            ->add('version', NumberType::class, [
                'label' => 'Version',
                'attr' => ['min' => 1],
            ])
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'Soumis' => 'Submitted',
                    'Approuvé' => 'Approved',
                    'Rejeté' => 'Rejected',
                    'En révision' => 'Under Review',
                ],
                'label' => 'Statut',
            ])
            ->add('evaluatorComments', TextareaType::class, [
                'label' => 'Commentaires de l\'évaluateur',
                'required' => false,
                'attr' => ['rows' => 3],
            ])
            ->add('score', NumberType::class, [
                'label' => 'Note (/20)',
                'required' => false,
                'attr' => ['min' => 0, 'max' => 20, 'step' => 0.5],
            ])
            ->add('milestone', EntityType::class, [
                'class' => Milestone::class,
                'choice_label' => function (Milestone $m) {
                    return $m->getTitle() . ' (' . $m->getTypeLabel() . ')';
                },
                'label' => 'Jalon',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Deliverable::class,
        ]);
    }
}
