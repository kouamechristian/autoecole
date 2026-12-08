<?php

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Suppression multiple commune aux listes du back-office.
 *
 * Règle générale : on ne supprime que ce qui n'est utilisé nulle part. Les éléments refusés
 * sont conservés et regroupés par motif dans un message (ex. « à désactiver plutôt »).
 */
class SuppressionMultiple
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CsrfTokenManagerInterface $csrf,
        private readonly RequestStack $requestStack,
        private readonly StockageFichiers $stockage,
    ) {
    }

    /**
     * Vérifie le jeton CSRF et renvoie les identifiants cochés.
     *
     * @return list<int>
     */
    public function identifiants(Request $request, string $jeton): array
    {
        if (!$this->csrf->isTokenValid(new CsrfToken($jeton, (string) $request->request->get('_token')))) {
            throw new AccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }

        return array_values(array_unique(array_filter(array_map('intval', $request->request->all('ids')), fn (int $id) => $id > 0)));
    }

    /**
     * Identifiants (parmi $ids) référencés par une requête DQL qui renvoie une colonne d'identifiants
     * et utilise le paramètre :ids.
     *
     * @param list<int> $ids
     *
     * @return list<int>
     */
    public function utilises(string $dql, array $ids): array
    {
        if (!$ids) {
            return [];
        }

        return array_map('intval', $this->em->createQuery($dql)->setParameter('ids', $ids)->getSingleColumnResult());
    }

    /**
     * Supprime les éléments autorisés et ajoute les messages flash.
     *
     * @template T of object
     *
     * @param iterable<T>              $elements
     * @param callable(T): ?string     $motifRefus      null = supprimable, sinon le motif du refus
     * @param callable(T): string      $libelle
     * @param (callable(T): list<?string>)|null $fichiers fichiers téléversés à effacer du disque une fois la suppression enregistrée
     *
     * @return int nombre d'éléments supprimés
     */
    public function executer(iterable $elements, callable $motifRefus, callable $libelle, string $nom = 'élément(s)', ?callable $fichiers = null): int
    {
        $supprimes = [];
        $refus = [];
        $aEffacer = [];
        foreach ($elements as $element) {
            $motif = $motifRefus($element);
            if (null === $motif) {
                $supprimes[] = $element;
                // Chemins lus avant le flush : ensuite les collections liées ne sont plus chargeables.
                array_push($aEffacer, ...($fichiers ? $fichiers($element) : []));
                $this->em->remove($element);
            } else {
                $refus[$motif][] = $libelle($element);
            }
        }

        if (!$supprimes && !$refus) {
            $this->flash('warning', 'Aucun élément sélectionné.');

            return 0;
        }

        // Libellés lus avant le flush : après la suppression certaines relations ne sont plus chargeables.
        $libelles = array_map($libelle, $supprimes);
        $this->em->flush();
        foreach (array_filter($aEffacer) as $chemin) {
            $this->stockage->supprimer($chemin);
        }

        if ($supprimes) {
            $this->flash('success', sprintf('%d %s supprimé(s) : %s.', count($supprimes), $nom, $this->liste($libelles)));
        }
        foreach ($refus as $motif => $libellesRefuses) {
            $this->flash('warning', sprintf('Non supprimé(s) — %s : %s.', $motif, $this->liste($libellesRefuses)));
        }

        return count($supprimes);
    }

    /** @param list<string> $libelles */
    private function liste(array $libelles): string
    {
        $max = 10;
        $texte = implode(', ', array_slice($libelles, 0, $max));

        return count($libelles) > $max ? $texte.sprintf(' et %d autre(s)', count($libelles) - $max) : $texte;
    }

    private function flash(string $type, string $message): void
    {
        $session = $this->requestStack->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add($type, $message);
        }
    }
}
