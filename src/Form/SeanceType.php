<?php

namespace App\Form;

use App\Entity\Agence;
use App\Entity\Inscription;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Enum\StatutInscription;
use App\Enum\TypeSeance;
use App\Service\Planning;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotNull;

/**
 * Planification d'une séance. Date, heure et durée ne sont pas liées à l'entité :
 * le contrôleur en déduit le début et la fin.
 */
class SeanceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Agence|null $agence */
        $agence = $options['agence'];

        $builder
            ->add('inscription', EntityType::class, [
                'label' => 'Élève et formule', 'class' => Inscription::class,
                'disabled' => $options['inscription_figee'],
                'query_builder' => function (EntityRepository $r) use ($agence) {
                    $qb = $r->createQueryBuilder('i')->join('i.eleve', 'e')->addSelect('e')->join('i.forfait', 'f')->addSelect('f')
                        ->andWhere('i.statut = :enCours')->setParameter('enCours', StatutInscription::EN_COURS->value)
                        ->orderBy('e.nom', 'ASC')->addOrderBy('e.prenom', 'ASC');
                    if ($agence) {
                        $qb->andWhere('i.agence = :agence')->setParameter('agence', $agence);
                    }

                    return $qb;
                },
                'choice_label' => fn (Inscription $i) => sprintf('%s (%s) – %s · reste %d h code, %d h conduite',
                    $i->getEleve()->getNomComplet(), $i->getEleve()->getMatricule(), $i->getForfait()->getLibelle(),
                    $i->getHeuresCodeRestantes(), $i->getHeuresConduiteRestantes()),
                'choice_attr' => fn (Inscription $i) => ['data-moniteur' => $i->getMoniteurReferent()?->getId()],
                'placeholder' => '— Choisir l\'élève —',
                'constraints' => [new NotNull(message: 'Choisissez l\'élève.')],
            ])
            ->add('type', EnumType::class, [
                'label' => 'Type de séance', 'class' => TypeSeance::class, 'expanded' => true,
                'choice_label' => fn (TypeSeance $t) => $t->label(),
                'constraints' => [new NotNull(message: 'Choisissez le type de séance.')],
                'setter' => function (Seance $s, ?TypeSeance $t): void { if ($t) { $s->setType($t); } },
            ])
            ->add('date', DateType::class, [
                'label' => 'Date', 'mapped' => false, 'widget' => 'single_text', 'input' => 'datetime_immutable',
                'data' => $options['date'], 'constraints' => [new NotNull(message: 'Indiquez la date.')],
            ])
            ->add('heure', TimeType::class, [
                'label' => 'Heure de début', 'mapped' => false, 'widget' => 'single_text', 'input' => 'datetime_immutable',
                'data' => $options['heure'], 'attr' => ['step' => 1800, 'min' => '06:00', 'max' => '21:00'],
                'constraints' => [new NotNull(message: 'Indiquez l\'heure.')],
            ])
            ->add('duree', ChoiceType::class, [
                'label' => 'Durée', 'mapped' => false,
                'choices' => array_combine(array_map(fn (int $h) => $h.' h', Planning::DUREES), Planning::DUREES),
                'data' => $options['duree'],
            ])
            ->add('moniteur', EntityType::class, [
                'label' => 'Moniteur', 'class' => Utilisateur::class, 'required' => false,
                'choices' => $options['moniteurs'], 'choice_label' => fn (Utilisateur $u) => $u->getNomComplet(),
                'placeholder' => '— Aucun —', 'help' => 'Obligatoire pour une séance de conduite.',
            ])
            ->add('vehicule', TextType::class, [
                'label' => 'Véhicule', 'required' => false,
                'attr' => ['placeholder' => 'Immatriculation ou nom du véhicule', 'maxlength' => 50],
                'constraints' => [new Length(max: 50)],
                'help' => 'Pour la conduite : un véhicule ne peut pas être réservé deux fois au même moment.',
            ])
            ->add('commentaire', TextareaType::class, ['label' => 'Commentaire', 'required' => false, 'attr' => ['rows' => 2]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Seance::class,
            'agence' => null,
            'moniteurs' => [],
            'inscription_figee' => false,
            'date' => null,
            'heure' => null,
            'duree' => 1,
        ]);
    }
}
