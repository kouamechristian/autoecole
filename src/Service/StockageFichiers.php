<?php

namespace App\Service;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Stocke les fichiers uploadés hors du dossier public (var/uploads).
 * Les chemins enregistrés en base sont relatifs à ce dossier.
 */
class StockageFichiers
{
    public function __construct(
        private readonly string $dossierUploads,
        private readonly SluggerInterface $slugger,
        private readonly Filesystem $filesystem = new Filesystem(),
    ) {
    }

    public function enregistrer(UploadedFile $fichier, string $sousDossier): string
    {
        $nom = $this->slugger->slug(pathinfo($fichier->getClientOriginalName(), PATHINFO_FILENAME))->lower()->truncate(40);
        $extension = $fichier->guessExtension() ?: 'bin';
        $nomFinal = sprintf('%s-%s.%s', $nom ?: 'fichier', bin2hex(random_bytes(6)), $extension);

        $dossier = $this->dossierUploads.'/'.trim($sousDossier, '/');
        $fichier->move($dossier, $nomFinal);

        return trim($sousDossier, '/').'/'.$nomFinal;
    }

    public function cheminAbsolu(string $cheminRelatif): string
    {
        $chemin = $this->dossierUploads.'/'.ltrim($cheminRelatif, '/');
        if (str_contains($cheminRelatif, '..')) {
            throw new \InvalidArgumentException('Chemin de fichier invalide.');
        }

        return $chemin;
    }

    public function existe(?string $cheminRelatif): bool
    {
        return null !== $cheminRelatif && is_file($this->cheminAbsolu($cheminRelatif));
    }

    public function supprimer(?string $cheminRelatif): void
    {
        if ($this->existe($cheminRelatif)) {
            $this->filesystem->remove($this->cheminAbsolu($cheminRelatif));
        }
    }

    /** Contenu encodé en data URI (pour intégrer une image dans un PDF). */
    public function dataUri(?string $cheminRelatif): ?string
    {
        if (!$this->existe($cheminRelatif)) {
            return null;
        }
        $chemin = $this->cheminAbsolu($cheminRelatif);
        $mime = mime_content_type($chemin) ?: 'application/octet-stream';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($chemin));
    }
}
