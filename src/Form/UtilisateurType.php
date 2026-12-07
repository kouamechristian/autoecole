<?php

namespace App\Form;

use App\Entity\Agence;
use App\Entity\Utilisateur;
use App\Repository\AgenceRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Compte d'un membre de l'équipe (sans mot de passe : il est généré, provisoire).
 */
class UtilisateurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, ['label' => 'Prénom'])
            ->add('nom', TextType::class, ['label' => 'Nom'])
            ->add('email', EmailType::class, ['label' => 'Adresse e-mail (identifiant de connexion)', 'attr' => ['autocomplete' => 'off']])
            ->add('telephone', TelType::class, ['label' => 'Téléphone', 'required' => false])
            ->add('rolePrincipal', ChoiceType::class, [
                'label' => 'Rôle', 'choices' => $options['roles'], 'expanded' => true,
                'constraints' => [new NotBlank(message: 'Choisissez le rôle.')],
                'help' => 'Secrétaire : accueil, élèves, encaissements · Moniteur : planning et examens · Comptable : caisse · Gérant : tout pour son agence.',
            ]);

        if ($options['choix_agence']) {
            $builder->add('agence', EntityType::class, [
                'label' => 'Agence', 'class' => Agence::class, 'required' => false,
                'query_builder' => fn (AgenceRepository $r) => $r->createQueryBuilder('a')->orderBy('a.code', 'ASC'),
                'choice_label' => fn (Agence $a) => $a->getCode().' – '.$a->getNom().($a->isActif() ? '' : ' (désactivée)'),
                'placeholder' => '— Aucune (super administrateur) —',
                'help' => 'Obligatoire, sauf pour un super administrateur qui voit toutes les agences.',
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Utilisateur::class, 'roles' => [], 'choix_agence' => false]);
    }
}
