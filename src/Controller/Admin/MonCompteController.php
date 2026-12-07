<?php

namespace App\Controller\Admin;

use App\Entity\Utilisateur;
use App\Form\MotDePasseType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Profil de l'utilisateur connecté et changement de son mot de passe. */
#[IsGranted('ROLE_USER')]
class MonCompteController extends AbstractController
{
    #[Route('/admin/mon-compte', name: 'admin_mon_compte', methods: ['GET', 'POST'])]
    public function index(Request $request, UserPasswordHasherInterface $hasher, EntityManagerInterface $em): Response
    {
        /** @var Utilisateur $moi */
        $moi = $this->getUser();
        $form = $this->createForm(MotDePasseType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $nouveau = (string) $form->get('nouveau')->getData();
            if ($hasher->isPasswordValid($moi, $nouveau)) {
                $form->get('nouveau')->get('first')->addError(new \Symfony\Component\Form\FormError('Choisissez un mot de passe différent de l\'actuel.'));
            } else {
                $moi->setPassword($hasher->hashPassword($moi, $nouveau))->setMotDePasseProvisoire(false);
                $em->flush();
                $this->addFlash('success', 'Votre mot de passe a été changé.');

                return $this->redirectToRoute('app_admin');
            }
        }

        return $this->render('admin/mon_compte.html.twig', ['form' => $form, 'moi' => $moi],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }
}
