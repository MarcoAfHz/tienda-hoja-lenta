<?php

namespace App\Tienda;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Guarda las fotos de producto en public/uploads/productos con un nombre seguro y único.
 */
class SubidaImagenes
{
    public function __construct(
        private readonly SluggerInterface $slugger,
        private readonly string $directorioImagenes,
        private readonly Filesystem $filesystem = new Filesystem(),
    ) {
    }

    public function guardar(UploadedFile $fichero, ?string $anterior = null): string
    {
        // Nunca se usa el nombre original tal cual: puede traer rutas o caracteres raros.
        $base = $this->slugger->slug(pathinfo($fichero->getClientOriginalName(), PATHINFO_FILENAME))->lower()->truncate(60);
        $nombre = sprintf('%s-%s.%s', $base, bin2hex(random_bytes(4)), $fichero->guessExtension() ?? 'jpg');

        $fichero->move($this->directorioImagenes, $nombre);

        if ($anterior !== null) {
            $this->filesystem->remove($this->directorioImagenes.'/'.basename($anterior));
        }

        return $nombre;
    }
}
