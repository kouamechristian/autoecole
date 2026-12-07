<?php

namespace App\Service;

use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

/**
 * Génère un PDF A4 à partir d'un gabarit Twig avec Dompdf.
 */
class PdfGenerateur
{
    public function __construct(private readonly Environment $twig)
    {
    }

    /** @param array<string, mixed> $contexte */
    public function reponse(string $gabarit, array $contexte, string $nomFichier, bool $telecharger = false): Response
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->setChroot([dirname(__DIR__, 2).'/var']);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->twig->render($gabarit, $contexte), 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return new Response((string) $dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(
                $telecharger ? HeaderUtils::DISPOSITION_ATTACHMENT : HeaderUtils::DISPOSITION_INLINE,
                $nomFichier,
            ),
        ]);
    }
}
