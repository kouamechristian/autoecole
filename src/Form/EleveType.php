<?php

namespace App\Form;

use App\Entity\Agence;
use App\Entity\CategoriePermis;
use App\Entity\Eleve;
use App\Enum\Sexe;
use App\Enum\StatutParcours;
use App\Enum\TypePiece;
use App\Repository\CategoriePermisRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\NotNull;

class EleveType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, ['label' => 'Nom'])
            ->add('prenom', TextType::class, ['label' => 'Prénoms'])
            ->add('dateNaissance', DateType::class, ['label' => 'Date de naissance', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('lieuNaissance', TextType::class, ['label' => 'Lieu de naissance', 'required' => false])
            ->add('sexe', EnumType::class, [
                'label' => 'Sexe', 'class' => Sexe::class, 'expanded' => true,
                'choice_label' => fn (Sexe $s) => $s->label(),
                'label_attr' => ['class' => 'radio-inline'],
            ])
            ->add('telephone', TelType::class, ['label' => 'Téléphone', 'attr' => ['placeholder' => '+225 07 00 00 00 00']])
            ->add('email', EmailType::class, ['label' => 'E-mail', 'required' => false])
            ->add('adresse', TextType::class, ['label' => 'Adresse', 'required' => false])
            ->add('typePiece', ChoiceType::class, [
                'label' => 'Type de pièce d\'identité', 'required' => false,
                'choices' => TypePiece::CHOIX, 'placeholder' => '— Choisir —',
            ])
            ->add('numeroPiece', TextType::class, ['label' => 'N° de pièce', 'required' => false])
            ->add('categoriePermis', EntityType::class, [
                'label' => 'Catégorie de permis', 'class' => CategoriePermis::class,
                'query_builder' => fn (CategoriePermisRepository $r) => $r->qbActives(),
                'placeholder' => '— Choisir —',
            ])
            ->add('statutParcours', EnumType::class, [
                'label' => 'Statut du parcours', 'class' => StatutParcours::class,
                'choice_label' => fn (StatutParcours $s) => $s->label(),
                // Valeur absente ou invalide : erreur de formulaire plutôt qu'une erreur 500 sur le setter non nullable.
                'constraints' => [new NotNull(message: 'Choisissez le statut du parcours.')],
                'setter' => function (Eleve $eleve, ?StatutParcours $statut): void {
                    if (null !== $statut) {
                        $eleve->setStatutParcours($statut);
                    }
                },
            ])
            ->add('photoFichier', FileType::class, [
                'label' => 'Photo', 'mapped' => false, 'required' => false,
                'help' => 'JPG ou PNG, 2 Mo maximum',
                'constraints' => [new Image(maxSize: '2M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp'], mimeTypesMessage: 'Formats acceptés : JPG, PNG, WebP.')],
                'attr' => ['accept' => 'image/*'],
            ]);

        if ($options['choix_agence']) {
            $builder->add('agence', EntityType::class, ['label' => 'Agence', 'class' => Agence::class]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Eleve::class, 'choix_agence' => false]);
        $resolver->setAllowedTypes('choix_agence', 'bool');
    }
}
