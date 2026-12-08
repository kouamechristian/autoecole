<?php

namespace App\EventSubscriber;

use App\Entity\CompteCandidat;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Suivi des comptes connectés :
 * - date de dernière connexion ;
 * - déconnexion immédiate d'un compte (ou d'une agence) désactivé pendant qu'il est connecté ;
 * - mot de passe provisoire : passage obligé par « Mon compte » pour le changer ;
 * - même chose pour les inscrits de « Mon espace » (dernière connexion, mot de passe provisoire).
 */
class CompteSubscriber implements EventSubscriberInterface
{
    /** Routes accessibles tant que le mot de passe provisoire n'est pas changé. */
    private const ROUTES_AUTORISEES = ['admin_mon_compte', 'app_logout'];

    /** Idem pour « Mon espace ». */
    private const ROUTES_AUTORISEES_ESPACE = ['espace_mot_de_passe', 'espace_deconnexion'];

    public function __construct(
        private readonly Security $security,
        private readonly EntityManagerInterface $em,
        private readonly UrlGeneratorInterface $urls,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'connexion',
            // Après le pare-feu (priorité 8), pour que l'utilisateur soit connu.
            KernelEvents::REQUEST => ['controle', 0],
        ];
    }

    public function connexion(LoginSuccessEvent $event): void
    {
        $utilisateur = $event->getUser();
        if ($utilisateur instanceof Utilisateur || $utilisateur instanceof CompteCandidat) {
            $utilisateur->setDerniereConnexion(new \DateTimeImmutable());
            $this->em->flush();
        }
    }

    public function controle(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        if (str_starts_with($event->getRequest()->getPathInfo(), '/espace')) {
            $this->controleEspace($event);

            return;
        }
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/admin')) {
            return;
        }
        $utilisateur = $this->security->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            return;
        }

        if (!$utilisateur->isActif() || ($utilisateur->getAgence() && !$utilisateur->getAgence()->isActif())) {
            $this->security->logout(false);
            $event->setResponse(new RedirectResponse($this->urls->generate('app_login', ['compte' => 'desactive'])));

            return;
        }

        if ($utilisateur->isMotDePasseProvisoire() && !in_array($event->getRequest()->attributes->get('_route'), self::ROUTES_AUTORISEES, true)) {
            $event->getRequest()->getSession()->getFlashBag()->add('warning', 'Votre mot de passe est provisoire : choisissez votre propre mot de passe pour continuer.');
            $event->setResponse(new RedirectResponse($this->urls->generate('admin_mon_compte')));
        }
    }

    private function controleEspace(RequestEvent $event): void
    {
        $compte = $this->security->getUser();
        if ($compte instanceof CompteCandidat && $compte->isMotDePasseProvisoire()
            && !in_array($event->getRequest()->attributes->get('_route'), self::ROUTES_AUTORISEES_ESPACE, true)) {
            $event->getRequest()->getSession()->getFlashBag()->add('warning', 'Votre mot de passe a été donné par l\'agence : choisissez le vôtre pour continuer.');
            $event->setResponse(new RedirectResponse($this->urls->generate('espace_mot_de_passe')));
        }
    }
}
