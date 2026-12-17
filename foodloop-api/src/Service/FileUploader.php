<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** Téléversement validé (type + taille, §7.1). */
class FileUploader
{
    private const IMAGES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const DOCS = self::IMAGES + ['application/pdf' => 'pdf'];
    private const MAX_BYTES = 5 * 1024 * 1024;

    public function __construct(
        #[Autowire('%app.upload_dir%')] private readonly string $publicDir,
        #[Autowire('%app.private_upload_dir%')] private readonly string $privateDir,
    ) {
    }

    /** @return string chemin relatif public, ex. /uploads/offres/abc.jpg */
    public function uploadImagePublique(?UploadedFile $file, string $sousDossier): string
    {
        $ext = $this->valider($file, self::IMAGES);
        $nom = bin2hex(random_bytes(12)).'.'.$ext;
        $file->move($this->publicDir.'/'.$sousDossier, $nom);

        return '/uploads/'.$sousDossier.'/'.$nom;
    }

    /** @return string chemin relatif au dossier privé */
    public function uploadDocumentPrive(?UploadedFile $file, string $sousDossier): string
    {
        $ext = $this->valider($file, self::DOCS);
        $nom = bin2hex(random_bytes(12)).'.'.$ext;
        $file->move($this->privateDir.'/'.$sousDossier, $nom);

        return $sousDossier.'/'.$nom;
    }

    public function cheminPrive(string $relatif): string
    {
        $chemin = realpath($this->privateDir.'/'.$relatif);
        if (!$chemin || !str_starts_with($chemin, realpath($this->privateDir))) {
            throw new \RuntimeException('Chemin invalide.');
        }

        return $chemin;
    }

    /** @param array<string,string> $autorises */
    private function valider(?UploadedFile $file, array $autorises): string
    {
        if (!$file || !$file->isValid()) {
            throw new UnprocessableEntityHttpException('Fichier manquant ou invalide.');
        }
        if ($file->getSize() > self::MAX_BYTES) {
            throw new UnprocessableEntityHttpException('Fichier trop volumineux (5 Mo maximum).');
        }
        $mime = $file->getMimeType();
        if (!isset($autorises[$mime])) {
            throw new UnprocessableEntityHttpException('Type de fichier non autorisé.');
        }

        return $autorises[$mime];
    }
}
