<?php

namespace App\Form;

use App\Entity\Agence;
use App\Entity\CategoriePermis;
use App\Entity\Forfait;
use App\Entity\Prospect;
use App\Enum\SourceProspect;
use App\Enum\StatutProspect;
use App\Repository\CategoriePermisRepository;
use App\Repository\ForfaitRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;

class ProspectType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Agence|null $agence */
        $agence = $options['agence'];

        $builder
            ->add('nom', TextType::class, ['label' => 'Nom'])
            ->add('prenom', TextType::class, ['label' => 'Prénoms'])
            ->add('telephone', TelType::class, ['label' => 'Téléphone'])
            ->add('email', EmailType::class, ['label' => 'E-mail', 'required' => false])
            ->add('categoriesPermis', EntityType::class, [
                'label' => 'Permis souhaité(s)', 'class' => CategoriePermis::class, 'required' => false,
                'query_builder' => fn (CategoriePermisRepository $r) => $r->qbActives(),
                'multiple' => true, 'expanded' => true,
                'choice_label' => fn (CategoriePermis $c) => $c->getCode().' – '.$c->getLibelle(),
            ])
            ->add('forfait', EntityType::class, [
                'label' => 'Forfait souhaité', 'class' => Forfait::class, 'required' => false,
                'query_builder' => fn (ForfaitRepository $r) => $r->qbActifs($agence), 'placeholder' => '— Aucun —',
                'group_by' => fn (Forfait $f) => 'Permis '.$f->getCategoriePermis()->getCode(),
            ])
            ->add('source', EnumType::class, [
                'label' => 'Source', 'class' => SourceProspect::class, 'choice_label' => fn (SourceProspect $s) => $s->label(),
                // Valeur absente : erreur de formulaire plutôt qu'une erreur 500 sur le setter non nullable.
                'constraints' => [new NotNull(message: 'Choisissez la source.')],
                'setter' => function (Prospect $p, ?SourceProspect $s): void { if ($s) { $p->setSource($s); } },
            ])
            ->add('statut', EnumType::class, [
                'label' => 'Statut', 'class' => StatutProspect::class, 'choice_label' => fn (StatutProspect $s) => $s->label(),
                'constraints' => [new NotNull(message: 'Choisissez le statut.')],
                'setter' => function (Prospect $p, ?StatutProspect $s): void { if ($s) { $p->setStatut($s); } },
            ])
            ->add('dateRappel', DateType::class, ['label' => 'Date de rappel', 'required' => false, 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('nouvelleNote', TextareaType::class, ['label' => 'Ajouter une note', 'mapped' => false, 'required' => false, 'attr' => ['rows' => 3]]);

        // Une formule choisie sans permis coché : on coche le permis de la formule.
        $builder->addEventListener(FormEvents::SUBMIT, static function (FormEvent $event): void {
            $prospect = $event->getData();
            if ($prospect instanceof Prospect && $prospect->getForfait() && $prospect->getCategoriesPermis()->isEmpty()) {
                $prospect->addCategoriePermis($prospect->getForfait()->getCategoriePermis());
            }
        });

        if ($options['choix_agence']) {
            $builder->add('agence', EntityType::class, ['label' => 'Agence', 'class' => Agence::class]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Prospect::class, 'agence' => null, 'choix_agence' => false]);
    }
}
