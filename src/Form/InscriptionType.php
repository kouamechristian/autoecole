<?php

namespace App\Form;

use App\Entity\Agence;
use App\Entity\CategoriePermis;
use App\Entity\Forfait;
use App\Entity\Remise;
use App\Repository\ForfaitRepository;
use App\Repository\RemiseRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;

/**
 * Formulaire d'inscription d'un élève à un forfait (non lié directement à l'entité :
 * le contrôleur calcule prix, remise et heures via Inscription::appliquerForfait()).
 */
class InscriptionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Agence $agence */
        $agence = $options['agence'];
        /** @var CategoriePermis|null $categorie */
        $categorie = $options['categorie'];

        $builder
            ->add('forfait', EntityType::class, [
                'label' => 'Forfait', 'class' => Forfait::class,
                'query_builder' => fn (ForfaitRepository $r) => $r->qbActifs($agence, $categorie),
                'placeholder' => '— Choisir un forfait —',
                'constraints' => [new NotNull(message: 'Choisissez un forfait.')],
                'choice_attr' => fn (Forfait $f) => ['data-prix' => $f->getPrix()],
            ])
            ->add('remise', EntityType::class, [
                'label' => 'Remise', 'class' => Remise::class, 'required' => false,
                'query_builder' => fn (RemiseRepository $r) => $r->qbApplicables($agence),
                'placeholder' => 'Aucune remise',
                'choice_attr' => fn (Remise $r) => ['data-type' => $r->getType()->value, 'data-valeur' => $r->getValeur()],
                'help' => $options['remise_a_valider'] ? 'La remise devra être validée par le gérant avant d\'être déduite.' : null,
            ])
            ->add('dateInscription', DateType::class, [
                'label' => 'Date d\'inscription', 'widget' => 'single_text', 'input' => 'datetime_immutable',
                'data' => new \DateTimeImmutable('today'),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['categorie' => null, 'remise_a_valider' => false]);
        $resolver->setRequired('agence');
        $resolver->setAllowedTypes('agence', Agence::class);
    }
}
