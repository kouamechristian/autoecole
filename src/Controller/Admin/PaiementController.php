<?php

namespace App\Controller\Admin;

use App\Entity\Inscription;
use App\Entity\Paiement;
use App\Entity\Utilisateur;
use App\Enum\ModePaiement;
use App\Form\PaiementType;
use App\Repository\InscriptionRepository;
use App\Repository\PaiementRepository;
use App\Service\AgenceContexte;
use App\Service\NumeroRecuGenerateur;
use App\Service\PdfGenerateur;
use App\Service\StockageFichiers;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Caisse : encaissements, reçus, journal de caisse, impayés.
 * Encaissement et journal : secrétaire, comptable, gérant, super admin. Annulation : gérant et super admin.
 */
#[IsGranted('ROLE_USER')]
class PaiementController extends AbstractController
{
    private const CAISSE = "is_granted('ROLE_SECRETAIRE') or is_granted('ROLE_COMPTABLE')";

    public function __construct(
        private readonly AgenceContexte $contexte,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('/admin/inscriptions/{id}/paiement', name: 'admin_paiement_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(new Expression(self::CAISSE))]
    public function new(Request $request, Inscription $inscription, NumeroRecuGenerateur $numeros): Response
    {
        $this->contexte->verifierAcces($inscription->getAgence());
        $eleve = $inscription->getEleve();
        $reste = $inscription->getResteAPayer();
        if ($reste <= 0) {
            $this->addFlash('info', 'Cette inscription est entièrement réglée.');

            return $this->redirectToRoute('admin_eleve_show', ['id' => $eleve->getId(), '_fragment' => 'paiements']);
        }

        $paiement = (new Paiement())->setInscription($inscription)->setAgence($inscription->getAgence())
            ->setDatePaiement(new \DateTimeImmutable('today'))->setMode(ModePaiement::ESPECES);
        $form = $this->createForm(PaiementType::class, $paiement, ['reste' => $reste]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            // Le formulaire ne saisit que la date : on garde l'heure d'encaissement pour ordonner le journal.
            $maintenant = new \DateTimeImmutable();
            $paiement->setDatePaiement($paiement->getDatePaiement()->setTime((int) $maintenant->format('H'), (int) $maintenant->format('i'), (int) $maintenant->format('s')))
                ->setEncaissePar($this->utilisateur())
                ->setNumeroRecu($numeros->generer($inscription->getAgence(), $paiement->getDatePaiement()));
            $inscription->addPaiement($paiement);
            $this->em->persist($paiement);
            $this->em->flush();

            $this->addFlash('success', sprintf('Paiement de %s FCFA encaissé, reçu %s. Reste à payer : %s FCFA.',
                number_format($paiement->getMontant(), 0, ',', ' '), $paiement->getNumeroRecu(),
                number_format($inscription->getResteAPayer(), 0, ',', ' ')));

            return $this->redirectToRoute('admin_eleve_show', ['id' => $eleve->getId(), 'recu' => $paiement->getId(), '_fragment' => 'paiements']);
        }

        return $this->render('admin/paiement/new.html.twig', ['form' => $form, 'inscription' => $inscription, 'eleve' => $eleve]);
    }

    #[Route('/admin/paiements/{id}/recu', name: 'admin_paiement_recu', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function recu(Paiement $paiement, PdfGenerateur $pdf, StockageFichiers $stockage): Response
    {
        $this->contexte->verifierAcces($paiement->getAgence());

        return $pdf->reponse('admin/paiement/recu_pdf.html.twig', [
            'paiement' => $paiement,
            'inscription' => $paiement->getInscription(),
            'eleve' => $paiement->getInscription()->getEleve(),
            'agence' => $paiement->getAgence(),
            'logo' => $stockage->dataUri($paiement->getAgence()->getLogo()),
        ], sprintf('recu-%s.pdf', $paiement->getNumeroRecu()));
    }

    #[Route('/admin/paiements/{id}/annuler', name: 'admin_paiement_annuler', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function annuler(Request $request, Paiement $paiement): Response
    {
        $this->contexte->verifierAcces($paiement->getAgence());
        if (!$this->isCsrfTokenValid('paiement-'.$paiement->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }

        $motif = mb_substr(trim($request->request->getString('motif')), 0, 255);
        if ($paiement->isAnnule()) {
            $this->addFlash('info', 'Ce paiement est déjà annulé.');
        } elseif ('' === $motif) {
            $this->addFlash('danger', 'Indiquez le motif de l\'annulation.');
        } else {
            $paiement->annuler($motif, $this->utilisateur());
            $this->em->flush();
            $this->addFlash('warning', 'Reçu '.$paiement->getNumeroRecu().' annulé : il ne compte plus dans les encaissements.');
        }

        return $this->redirectToRoute('admin_eleve_show', ['id' => $paiement->getInscription()->getEleve()->getId(), '_fragment' => 'paiements']);
    }

    #[Route('/admin/paiements', name: 'admin_paiement_index', methods: ['GET'])]
    #[IsGranted(new Expression(self::CAISSE))]
    public function index(Request $request, PaiementRepository $repo): Response
    {
        [$du, $au, $mode] = $this->filtres($request);
        $agence = $this->contexte->getAgenceFiltre();
        $paiements = $repo->journal($agence, $du, $au, $mode);

        return $this->render('admin/paiement/index.html.twig', [
            'paiements' => $paiements,
            'totaux' => $repo->totaux($agence, $du, $au, $mode),
            'du' => $du,
            'au' => $au,
            'mode' => $mode,
            'tronque' => count($paiements) >= PaiementRepository::MAX_JOURNAL,
            'toutesAgences' => null === $agence,
        ]);
    }

    #[Route('/admin/paiements/export', name: 'admin_paiement_export', methods: ['GET'])]
    #[IsGranted(new Expression(self::CAISSE))]
    public function export(Request $request, PaiementRepository $repo): Response
    {
        [$du, $au, $mode] = $this->filtres($request);
        $paiements = $repo->journal($this->contexte->getAgenceFiltre(), $du, $au, $mode, null);

        $reponse = new StreamedResponse(function () use ($paiements): void {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\u{FEFF}"); // BOM : accents corrects à l'ouverture dans Excel
            $ecrire = fn (array $ligne) => fputcsv($sortie, array_map($this->celluleCsv(...), $ligne), ';', '"', '');
            $ecrire(['Date', 'Heure', 'N° reçu', 'Agence', 'Matricule', 'Élève', 'Forfait', 'Mode', 'Référence', 'Montant (FCFA)', 'Encaissé par', 'Annulé', 'Motif annulation']);
            foreach ($paiements as $p) {
                $i = $p->getInscription();
                $ecrire([
                    $p->getDatePaiement()->format('d/m/Y'), $p->getDatePaiement()->format('H:i'), $p->getNumeroRecu(),
                    $p->getAgence()->getCode(), $i->getEleve()->getMatricule(), $i->getEleve()->getNomComplet(),
                    $i->getForfait()->getLibelle(), $p->getMode()->label(), (string) $p->getReference(), $p->getMontant(),
                    $p->getEncaissePar()->getNomComplet(), $p->isAnnule() ? 'oui' : 'non', (string) $p->getMotifAnnulation(),
                ]);
            }
            fclose($sortie);
        });
        $reponse->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $reponse->headers->set('Content-Disposition', HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_ATTACHMENT, sprintf('journal-caisse-%s-%s.csv', $du->format('Ymd'), $au->format('Ymd'))
        ));

        return $reponse;
    }

    #[Route('/admin/paiements/impayes', name: 'admin_paiement_impayes', methods: ['GET'])]
    #[IsGranted(new Expression(self::CAISSE))]
    public function impayes(InscriptionRepository $repo): Response
    {
        $agence = $this->contexte->getAgenceFiltre();
        $inscriptions = $repo->soldesDus($agence);

        return $this->render('admin/paiement/impayes.html.twig', [
            'inscriptions' => $inscriptions,
            'total' => array_sum(array_map(fn (Inscription $i) => $i->getResteAPayer(), $inscriptions)),
            'toutesAgences' => null === $agence,
        ]);
    }

    /** @return array{\DateTimeImmutable, \DateTimeImmutable, ?ModePaiement} période (aujourd'hui par défaut) et mode */
    private function filtres(Request $request): array
    {
        $date = fn (string $cle) => \DateTimeImmutable::createFromFormat('!Y-m-d', $request->query->getString($cle)) ?: new \DateTimeImmutable('today');
        $du = $date('du');
        $au = $date('au');
        if ($du > $au) {
            [$du, $au] = [$au, $du];
        }

        return [$du, $au, ModePaiement::tryFrom($request->query->getString('mode'))];
    }

    /** Neutralise les formules (injection CSV) dans les cellules texte. */
    private function celluleCsv(string|int $valeur): string|int
    {
        return is_string($valeur) && preg_match('/^[=+\-@\t\r]/', $valeur) ? "'".$valeur : $valeur;
    }

    private function utilisateur(): Utilisateur
    {
        /** @var Utilisateur $u */
        $u = $this->getUser();

        return $u;
    }
}
