<?php

namespace App\Tests\Form;

use App\Entity\Deliverable;
use App\Form\DeliverableType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;

class DeliverableTypeTest extends TestCase
{
    public function testValidUploadCanBeSubmittedBeforeItsPrivatePathIsAssigned(): void
    {
        $source = tempnam(sys_get_temp_dir(), 'pfe-upload-');
        file_put_contents($source, "deliverable\n");

        try {
            $validator = Validation::createValidatorBuilder()
                ->enableAttributeMapping()
                ->getValidator();
            $formFactory = Forms::createFormFactoryBuilder()
                ->addExtension(new ValidatorExtension($validator))
                ->getFormFactory();
            $form = $formFactory->create(DeliverableType::class, new Deliverable());
            $form->submit([
                'title' => 'Rapport',
                'description' => '',
                'file' => new UploadedFile($source, 'rapport.txt', 'text/plain', null, true),
            ]);

            self::assertTrue($form->isValid(), (string) $form->getErrors(true, false));
        } finally {
            if (is_file($source)) {
                unlink($source);
            }
        }
    }
}
