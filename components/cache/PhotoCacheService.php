<?php

namespace app\components\cache;

use Yii;

/**
 * Télécharge une image depuis une URL CDN, la redimensionne et la met en cache
 * dans @runtime/cache-images-photo/ pour usage par WeasyPrint (chemins file://).
 *
 * L'image n'est téléchargée et redimensionnée qu'une seule fois ; les appels
 * suivants retournent immédiatement le chemin du fichier en cache.
 */
class PhotoCacheService
{
    private const MAX_WIDTH  = 1600;
    private const MAX_HEIGHT = 1200;
    private const JPEG_QUALITY = 82;
    private const DOWNLOAD_TIMEOUT = 15;

    private string $cacheDir;

    public function __construct()
    {
        $this->cacheDir = Yii::getAlias(Yii::$app->params['pathCachePhoto'] ?? '@runtime/cache-images-photo');
    }

    /**
     * Retourne le chemin local (filesystem) d'une image CDN redimensionnée.
     * Retourne null si le téléchargement ou le redimensionnement échoue.
     */
    public function getLocalPath(string $url): ?string
    {
        if (!$url) {
            return null;
        }

        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0775, true);
        }

        $cacheFile = $this->cacheDir . '/' . md5($url) . '.jpg';

        if (file_exists($cacheFile)) {
            return $cacheFile;
        }

        $bytes = $this->download($url);
        if ($bytes === null) {
            return null;
        }

        $resized = $this->resize($bytes);
        if ($resized === null) {
            return null;
        }

        file_put_contents($cacheFile, $resized);
        return $cacheFile;
    }

    private function download(string $url): ?string
    {
        $ctx = stream_context_create([
            'http' => [
                'timeout'          => self::DOWNLOAD_TIMEOUT,
                'follow_location'  => true,
                'max_redirects'    => 3,
                'user_agent'       => 'TopoguideBot/1.0',
                'ignore_errors'    => true,
            ],
            'ssl'  => ['verify_peer' => true],
        ]);

        $bytes = @file_get_contents($url, false, $ctx);
        return ($bytes !== false && strlen($bytes) > 0) ? $bytes : null;
    }

    private function resize(string $bytes): ?string
    {
        $src = @imagecreatefromstring($bytes);
        if ($src === false) {
            return null;
        }

        $origW = imagesx($src);
        $origH = imagesy($src);

        // Calculer les dimensions cibles en conservant le ratio
        $ratio  = min(self::MAX_WIDTH / $origW, self::MAX_HEIGHT / $origH, 1.0);
        $destW  = (int) round($origW * $ratio);
        $destH  = (int) round($origH * $ratio);

        $dst = imagecreatetruecolor($destW, $destH);

        // Fond blanc (pour les PNG/GIF transparents convertis en JPEG)
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $destW, $destH, $origW, $origH);
        imagedestroy($src);

        ob_start();
        imagejpeg($dst, null, self::JPEG_QUALITY);
        imagedestroy($dst);
        return ob_get_clean() ?: null;
    }
}
