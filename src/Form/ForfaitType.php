<?php

namespace App\Form;

use App\Entity\Agence;
use App\Entity\CategoriePermis;
use App\Entity\Forfait;
use App\Repository\CategoriePermisRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ForfaitType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('libelle', TextType::class, ['label' => 'Libellé'])
            ->add('categoriePermis', EntityType::class, [
                'label' => 'Catégorie de permis',
                'class' => CategoriePermis::class,
                'query_builder' => fn (CategoriePermisRepository $r) => $r->createQueryBuilder('c')->orderBy('c.code'),
                'placeholder' => '— Choisir —',
            ])
            ->add('prix', IntegerType::class, ['label' => 'Prix (FCFA)'])
            ->add('nbHeuresCode', IntegerType::class, ['label' => 'Heures de code'])
            ->add('nbHeuresConduite', IntegerType::class, ['label' => 'Heures de conduite'])
            ->add('prixHeureSupConduite', IntegerType::class, ['label' => 'Prix heure de conduite supplémentaire (FCFA)'])
            ->add('description', TextareaType::class, ['label' => 'Description', 'required' => false, 'attr' => ['rows' => 3]])
            ->add('actif', CheckboxType::class, ['label' => 'Actif', 'required' => false]);

        if ($options['choix_agence']) {
            $builder->add('agence', EntityType::class, [
                'label' => 'Agence',
                'class' => Agence::class,
                'required' => false,
                'placeholder' => 'Toutes les agences (forfait global)',
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Forfait::class, 'choix_agence' => false]);
        $resolver->setAllowedTypes('choix_agence', 'bool');
    }
}
