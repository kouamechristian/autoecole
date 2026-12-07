<?php

namespace App\Form;

use App\Entity\Agence;
use App\Entity\Remise;
use App\Enum\TypeRemise;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RemiseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('libelle', TextType::class, ['label' => 'Libellé'])
            ->add('type', EnumType::class, [
                'label' => 'Type',
                'class' => TypeRemise::class,
                'choice_label' => fn (TypeRemise $t) => $t->label(),
            ])
            ->add('valeur', IntegerType::class, ['label' => 'Valeur', 'help' => 'Pourcentage (1 à 100) ou montant en FCFA'])
            ->add('dateDebut', DateType::class, ['label' => 'Date de début', 'required' => false, 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('dateFin', DateType::class, ['label' => 'Date de fin', 'required' => false, 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('active', CheckboxType::class, ['label' => 'Active', 'required' => false]);

        if ($options['choix_agence']) {
            $builder->add('agence', EntityType::class, [
                'label' => 'Agence',
                'class' => Agence::class,
                'required' => false,
                'placeholder' => 'Toutes les agences (remise globale)',
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Remise::class, 'choix_agence' => false]);
        $resolver->setAllowedTypes('choix_agence', 'bool');
    }
}
