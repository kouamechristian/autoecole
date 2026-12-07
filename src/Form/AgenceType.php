<?php

namespace App\Form;

use App\Entity\Agence;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;

/**
 * Agence : coordonnées et logo. Le code n'est saisi qu'à la création.
 */
class AgenceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, ['label' => 'Nom de l\'agence'])
            ->add('code', TextType::class, [
                'label' => 'Code', 'disabled' => !$options['creation'],
                'attr' => ['maxlength' => 10, 'style' => 'text-transform: uppercase'],
                'help' => $options['creation']
                    ? 'Ex. AG02. Il apparaît dans les matricules et les numéros de reçu : il ne pourra plus être modifié.'
                    : 'Le code n\'est pas modifiable : il apparaît dans les matricules et les numéros de reçu.',
            ])
            ->add('adresse', TextType::class, ['label' => 'Adresse', 'required' => false])
            ->add('ville', TextType::class, ['label' => 'Ville', 'required' => false])
            ->add('telephone', TelType::class, ['label' => 'Téléphone', 'required' => false])
            ->add('email', EmailType::class, ['label' => 'E-mail', 'required' => false])
            ->add('logoFichier', FileType::class, [
                'label' => 'Logo', 'mapped' => false, 'required' => false,
                'help' => 'PNG, JPG ou WebP, 1 Mo maximum. Il remplace la lettre sur les fiches d\'inscription et les reçus.',
                'constraints' => [new Image(maxSize: '1M', mimeTypes: ['image/png', 'image/jpeg', 'image/webp'],
                    mimeTypesMessage: 'Le logo doit être une image PNG, JPG ou WebP.', maxSizeMessage: 'Le logo ne doit pas dépasser 1 Mo.')],
            ]);
        if ($options['logo_existant']) {
            $builder->add('supprimerLogo', CheckboxType::class, ['label' => 'Supprimer le logo actuel', 'mapped' => false, 'required' => false]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Agence::class, 'creation' => false, 'logo_existant' => false]);
    }
}
