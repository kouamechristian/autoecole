<?php

namespace App\Form;

use App\Entity\Document;
use App\Enum\TypeDocument;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotNull;

class DocumentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', EnumType::class, [
                'label' => 'Type de pièce', 'class' => TypeDocument::class,
                'choice_label' => fn (TypeDocument $t) => $t->label(),
            ])
            ->add('fichierUpload', FileType::class, [
                'label' => 'Fichier', 'mapped' => false,
                'help' => 'PDF, JPG ou PNG, 5 Mo maximum',
                'constraints' => [
                    new NotNull(message: 'Choisissez un fichier.'),
                    new File(maxSize: '5M', mimeTypes: ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], mimeTypesMessage: 'Formats acceptés : PDF, JPG, PNG, WebP.'),
                ],
                'attr' => ['accept' => '.pdf,image/*'],
            ])
            ->add('dateDocument', DateType::class, ['label' => 'Date du document', 'widget' => 'single_text', 'input' => 'datetime_immutable', 'required' => false])
            ->add('commentaire', TextType::class, ['label' => 'Commentaire', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Document::class]);
    }
}
