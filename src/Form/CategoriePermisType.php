<?php

namespace App\Form;

use App\Entity\CategoriePermis;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CategoriePermisType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('code', TextType::class, ['label' => 'Code', 'help' => 'Ex. A, B, C, D'])
            ->add('libelle', TextType::class, ['label' => 'Libellé'])
            ->add('ageMinimum', IntegerType::class, ['label' => 'Âge minimum (ans)'])
            ->add('conditions', TextareaType::class, ['label' => 'Conditions', 'required' => false, 'attr' => ['rows' => 4]])
            ->add('actif', CheckboxType::class, ['label' => 'Active', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => CategoriePermis::class]);
    }
}
