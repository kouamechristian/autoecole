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
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotNull;

/**
 * Formulaire public de préinscription (sans connexion).
 * Le champ « siteWeb » est un pot de miel : invisible pour un humain, rempli par les robots.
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
            ->add('categoriePermis', EntityType::class, [
                'label' => 'Permis souhaité', 'class' => CategoriePermis::class,
                'query_builder' => fn (CategoriePermisRepository $r) => $r->qbActives(),
                'placeholder' => '— Choisir —',
                'constraints' => [new NotNull(message: 'Choisissez le permis souhaité.')],
            ])
            ->add('forfait', EntityType::class, [
                'label' => 'Formule qui vous intéresse', 'class' => Forfait::class, 'required' => false,
                'query_builder' => fn (ForfaitRepository $r) => $r->qbActifs($agence),
                'placeholder' => 'Je ne sais pas encore',
                'group_by' => fn (Forfait $f) => 'Permis '.$f->getCategoriePermis()->getCode(),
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
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Prospect::class, 'csrf_protection' => true]);
        $resolver->setRequired('agence');
        $resolver->setAllowedTypes('agence', Agence::class);
    }
}
