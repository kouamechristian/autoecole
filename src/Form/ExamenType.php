<?php

namespace App\Form;

use App\Entity\Agence;
use App\Entity\Examen;
use App\Entity\Inscription;
use App\Enum\StatutInscription;
use App\Enum\TypeExamen;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;

/**
 * Inscription d'un élève à un examen. Date et heure ne sont pas liées à l'entité : le contrôleur les assemble.
 */
class ExamenType extends AbstractType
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
                'choice_label' => fn (Inscription $i) => sprintf('%s (%s) – %s · %s',
                    $i->getEleve()->getNomComplet(), $i->getEleve()->getMatricule(), $i->getForfait()->getLibelle(), $i->getEleve()->getStatutParcours()->label()),
                'placeholder' => '— Choisir l\'élève —',
                'constraints' => [new NotNull(message: 'Choisissez l\'élève.')],
            ])
            ->add('type', EnumType::class, [
                'label' => 'Examen', 'class' => TypeExamen::class, 'expanded' => true,
                'choice_label' => fn (TypeExamen $t) => $t->label(),
                'disabled' => $options['type_fige'],
                'constraints' => [new NotNull(message: 'Choisissez l\'examen.')],
                'setter' => function (Examen $x, ?TypeExamen $t): void { if ($t) { $x->setType($t); } },
            ])
            ->add('date', DateType::class, [
                'label' => 'Date', 'mapped' => false, 'widget' => 'single_text', 'input' => 'datetime_immutable',
                'data' => $options['date'], 'constraints' => [new NotNull(message: 'Indiquez la date de l\'examen.')],
            ])
            ->add('heure', TimeType::class, [
                'label' => 'Heure de convocation', 'mapped' => false, 'widget' => 'single_text', 'input' => 'datetime_immutable',
                'data' => $options['heure'], 'attr' => ['step' => 900],
                'constraints' => [new NotNull(message: 'Indiquez l\'heure.')],
            ])
            ->add('centre', TextType::class, [
                'label' => 'Centre d\'examen',
                'attr' => ['list' => 'centres-examen', 'maxlength' => 150, 'placeholder' => 'Lieu de l\'examen'],
                'constraints' => [new NotBlank(message: 'Indiquez le centre d\'examen.'), new Length(max: 150)],
            ])
            ->add('observations', TextareaType::class, ['label' => 'Observations', 'required' => false, 'attr' => ['rows' => 2]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Examen::class,
            'agence' => null,
            'inscription_figee' => false,
            'type_fige' => false,
            'date' => null,
            'heure' => null,
        ]);
    }
}
