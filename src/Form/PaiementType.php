<?php

namespace App\Form;

use App\Entity\Paiement;
use App\Enum\ModePaiement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;

/**
 * Encaissement d'un paiement sur une inscription.
 */
class PaiementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('montant', IntegerType::class, [
                'label' => 'Montant (FCFA)',
                'attr' => ['min' => 1, 'step' => 500, 'max' => $options['reste'] ?: null],
                'help' => $options['reste'] ? 'Reste à payer : '.number_format($options['reste'], 0, ',', ' ').' FCFA' : null,
                'constraints' => [new NotNull(message: 'Indiquez le montant.')],
            ])
            ->add('datePaiement', DateType::class, [
                'label' => 'Date du paiement', 'widget' => 'single_text', 'input' => 'datetime_immutable',
                'attr' => ['max' => (new \DateTimeImmutable('today'))->format('Y-m-d')],
                'constraints' => [new NotNull(message: 'Indiquez la date.')],
            ])
            ->add('mode', EnumType::class, [
                'label' => 'Mode de paiement', 'class' => ModePaiement::class, 'expanded' => true,
                'choice_label' => fn (ModePaiement $m) => $m->label(),
                'label_attr' => ['class' => 'radio-inline'],
            ])
            ->add('reference', TextType::class, [
                'label' => 'Référence', 'required' => false,
                'help' => 'Obligatoire sauf en espèces : n° de transaction Mobile Money, de chèque ou de virement.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Paiement::class, 'reste' => 0]);
        $resolver->setAllowedTypes('reste', 'int');
    }
}
