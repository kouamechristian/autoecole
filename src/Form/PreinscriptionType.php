<?php

namespace App\Form;

use App\Entity\Agence;
use App\Entity\CategoriePermis;
use App\Entity\Forfait;
use App\Entity\Prospect;
use App\Repository\CategoriePermisRepository;
use App\Repository\ForfaitRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

/**
 * Formulaire public de préinscription (sans connexion).
 * Le champ « siteWeb » est un pot de miel : invisible pour un humain, rempli par les robots.
 * Le mot de passe (non mappé) crée l'accès à « Mon espace », avec le téléphone comme identifiant.
 */
class PreinscriptionType extends AbstractType
{
    public const CHAMP_PIEGE = 'siteWeb';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Agence $agence */
        $agence = $options['agence'];

        $builder
            ->add('nom', TextType::class, ['label' => 'Nom', 'attr' => ['autocomplete' => 'family-name']])
            ->add('prenom', TextType::class, ['label' => 'Prénoms', 'attr' => ['autocomplete' => 'given-name']])
            ->add('telephone', TelType::class, ['label' => 'Téléphone (WhatsApp de préférence)', 'attr' => ['autocomplete' => 'tel', 'placeholder' => '+225 07 00 00 00 00']])
            ->add('email', EmailType::class, ['label' => 'E-mail', 'required' => false, 'attr' => ['autocomplete' => 'email']])
            ->add('motDePasse', RepeatedType::class, [
                'type' => PasswordType::class, 'mapped' => false,
                'invalid_message' => 'Les deux mots de passe ne sont pas identiques.',
                'first_options' => ['label' => 'Mot de passe de votre espace', 'attr' => ['autocomplete' => 'new-password'],
                    'help' => '8 caractères minimum, avec au moins une lettre et un chiffre. Vous vous connecterez avec votre numéro de téléphone.'],
                'second_options' => ['label' => 'Confirmez le mot de passe', 'attr' => ['autocomplete' => 'new-password']],
                'constraints' => [
                    new NotBlank(message: 'Choisissez un mot de passe pour suivre votre dossier en ligne.'),
                    new Length(min: 8, max: 4096, minMessage: 'Le mot de passe doit contenir au moins 8 caractères.'),
                    new Regex('/(?=.*[A-Za-zÀ-ÿ])(?=.*\d)/u', message: 'Le mot de passe doit contenir au moins une lettre et un chiffre.'),
                ],
            ])
            ->add('categoriesPermis', EntityType::class, [
                'label' => 'Permis souhaité(s)', 'class' => CategoriePermis::class,
                'query_builder' => fn (CategoriePermisRepository $r) => $r->qbActives(),
                'multiple' => true, 'expanded' => true,
                'choice_label' => fn (CategoriePermis $c) => 'Permis '.$c->getCode().' – '.$c->getLibelle(),
                'choice_attr' => fn (CategoriePermis $c) => ['data-code' => $c->getCode()],
                'help' => 'Cochez un ou plusieurs permis.',
                'attr' => ['class' => 'v-cases'],
                'label_attr' => ['class' => 'required'],
                'constraints' => [new Count(min: 1, minMessage: 'Cochez au moins un permis.')],
            ])
            ->add('forfaits', EntityType::class, [
                'label' => 'Formule(s) qui vous intéressent', 'class' => Forfait::class, 'required' => false,
                'query_builder' => fn (ForfaitRepository $r) => $r->qbActifs($agence),
                'multiple' => true, 'expanded' => true,
                'choice_label' => fn (Forfait $f) => $f->getLibelle(),
                // Données utilisées par l'affichage par permis et le calcul automatique (prix, heures).
                'choice_attr' => fn (Forfait $f) => [
                    'data-categorie' => $f->getCategoriePermis()->getId(),
                    'data-prix' => $f->getPrix(),
                    'data-code' => $f->getNbHeuresCode(),
                    'data-conduite' => $f->getNbHeuresConduite(),
                    'data-libelle' => $f->getLibelle(),
                ],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Message (disponibilités, questions…)', 'mapped' => false, 'required' => false,
                'attr' => ['rows' => 3, 'maxlength' => 1000],
                'constraints' => [new Length(max: 1000)],
            ])
            ->add('consentement', CheckboxType::class, [
                'label' => 'J\'accepte d\'être recontacté(e) par l\'auto-école au sujet de ma demande.',
                'mapped' => false,
                'constraints' => [new IsTrue(message: 'Votre accord est nécessaire pour que nous puissions vous recontacter.')],
            ])
            ->add(self::CHAMP_PIEGE, TextType::class, [
                'label' => 'Ne pas remplir ce champ', 'mapped' => false, 'required' => false,
                'attr' => ['autocomplete' => 'off', 'tabindex' => '-1'],
                'row_attr' => ['class' => 'champ-piege', 'aria-hidden' => 'true'],
            ]);

        // Le permis de chaque formule choisie est toujours coché (avant la validation), même sans JavaScript.
        $builder->addEventListener(FormEvents::SUBMIT, static function (FormEvent $event): void {
            $prospect = $event->getData();
            if ($prospect instanceof Prospect) {
                foreach ($prospect->getForfaits() as $forfait) {
                    $prospect->addCategoriePermis($forfait->getCategoriePermis());
                }
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Prospect::class, 'csrf_protection' => true]);
        $resolver->setRequired('agence');
        $resolver->setAllowedTypes('agence', Agence::class);
    }
}
