<?php

namespace App\Service\Photo;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Normalise les photos envoyées (scans, articles, avatars) : réduction, conversion en JPEG,
 * enregistrement sous public/uploads, encodage en base64 pour l'IA.
 */
final class TraitementPhoto
{
    public const COTE_MAXIMUM = 1024;
    public const TAILLE_MAXIMUM = 10 * 1024 * 1024;
    private const QUALITE_JPEG = 82;
    private const DOSSIERS = ['scans', 'articles', 'avatars'];
    private const FORMAT_CHEMIN = '#^/uploads/(scans|articles|avatars)/[a-f0-9]{32}\.jpg$#';

    public function __construct(
        #[Autowire('%kernel.project_dir%/public')] private readonly string $dossierPublic,
    ) {
    }

    /**
     * Réduit l'image à COTE_MAXIMUM pixels sur son plus grand côté, la convertit en JPEG et l'enregistre.
     *
     * @param string $dossier scans, articles ou avatars
     *
     * @return string chemin public de la photo, ex. /uploads/scans/3f2a….jpg
     *
     * @throws PhotoInvalideException si le fichier n'est pas une image lisible ou est trop lourd
     */
    public function enregistrer(UploadedFile $fichier, string $dossier = 'scans', int $coteMaximum = self::COTE_MAXIMUM): string
    {
        if (!\in_array($dossier, self::DOSSIERS, true)) {
            throw new \InvalidArgumentException(\sprintf('Dossier de photos inconnu : %s.', $dossier));
        }
        $image = $this->reduire($this->lire($fichier), $coteMaximum);

        $absolu = $this->dossierPublic.'/uploads/'.$dossier;
        if (!is_dir($absolu) && !mkdir($absolu, 0775, true) && !is_dir($absolu)) {
            throw new \RuntimeException(\sprintf('Impossible de créer le dossier %s.', $absolu));
        }

        $chemin = '/uploads/'.$dossier.'/'.bin2hex(random_bytes(16)).'.jpg';
        imagejpeg($image, $this->dossierPublic.$chemin, self::QUALITE_JPEG);

        return $chemin;
    }

    /**
     * Copie une photo enregistrée (image d'un scan) vers un autre dossier : l'article garde sa photo
     * même quand la tâche de scan est nettoyée.
     */
    public function copier(string $chemin, string $dossier): string
    {
        $nouveau = '/uploads/'.$dossier.'/'.bin2hex(random_bytes(16)).'.jpg';
        $absolu = $this->dossierPublic.'/uploads/'.$dossier;
        if (!is_dir($absolu)) {
            mkdir($absolu, 0775, true);
        }
        copy($this->dossierPublic.$chemin, $this->dossierPublic.$nouveau);

        return $nouveau;
    }

    /**
     * Data URL base64 de la photo, prête à être envoyée à un modèle d'IA.
     */
    public function enBase64(string $chemin): string
    {
        return 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($this->dossierPublic.$chemin));
    }

    /**
     * Indique si le chemin désigne une photo enregistrée par ce service.
     */
    public function existe(?string $chemin): bool
    {
        return null !== $chemin && 1 === preg_match(self::FORMAT_CHEMIN, $chemin) && is_file($this->dossierPublic.$chemin);
    }

    public function supprimer(?string $chemin): void
    {
        if ($this->existe($chemin)) {
            @unlink($this->dossierPublic.$chemin);
        }
    }

    /**
     * @throws PhotoInvalideException
     */
    private function lire(UploadedFile $fichier): \GdImage
    {
        if ($fichier->isValid() && $fichier->getSize() > self::TAILLE_MAXIMUM) {
            throw new PhotoInvalideException('Cette image est trop lourde (10 Mo au maximum).');
        }
        $contenu = $fichier->isValid() ? @file_get_contents($fichier->getPathname()) : false;
        $source = false === $contenu ? false : @imagecreatefromstring($contenu);
        if (false === $source) {
            throw new PhotoInvalideException('Ce fichier n\'est pas une image lisible (JPEG, PNG ou WebP).');
        }

        return $source;
    }

    private function reduire(\GdImage $source, int $coteMaximum): \GdImage
    {
        $largeur = imagesx($source);
        $hauteur = imagesy($source);
        $ratio = min(1, $coteMaximum / max($largeur, $hauteur));
        $nouvelleLargeur = max(1, (int) round($largeur * $ratio));
        $nouvelleHauteur = max(1, (int) round($hauteur * $ratio));

        // Fond blanc : le JPEG ne gère pas la transparence (PNG, WebP)
        $image = imagecreatetruecolor($nouvelleLargeur, $nouvelleHauteur);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $nouvelleLargeur, $nouvelleHauteur, $largeur, $hauteur);

        return $image;
    }
}
