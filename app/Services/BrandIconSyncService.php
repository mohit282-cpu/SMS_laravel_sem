<?php

namespace App\Services;

class BrandIconSyncService
{
    /**
     * Regenerate only browser favicons from an uploaded Site Favicon file, leaving PWA app icons untouched.
     * Fails gracefully (returns false) when GD is unavailable so settings saves never break.
     */
    public function syncFaviconFromFile(string $sourcePath): bool
    {
        if (!is_file($sourcePath) || !function_exists('imagecreatefromstring')) {
            return false;
        }

        $raw = @file_get_contents($sourcePath);
        if ($raw === false || $raw === '') {
            return false;
        }

        $src = @imagecreatefromstring($raw);
        if (!$src) {
            return false;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);
            return false;
        }

        try {
            $this->writeResizedPng($src, $srcW, $srcH, 192, 0.02, public_path('landing_assets/icons/icon-192.png'));
            $this->writeResizedPng($src, $srcW, $srcH, 64, 0.0, public_path('global_assets/images/favicon.png'));
            $this->writeIco($src, $srcW, $srcH, public_path('favicon.ico'));
        } finally {
            imagedestroy($src);
        }

        return true;
    }

    /**
     * Regenerate static favicons and PWA icon sets from an uploaded or active school logo file.
     * Fails gracefully (returns false) when GD is unavailable so settings saves never break.
     */
    public function syncFromFile(string $sourcePath): bool
    {
        if (!is_file($sourcePath) || !function_exists('imagecreatefromstring')) {
            return false;
        }

        $raw = @file_get_contents($sourcePath);
        if ($raw === false || $raw === '') {
            return false;
        }

        $src = @imagecreatefromstring($raw);
        if (!$src) {
            return false;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);
            return false;
        }

        try {
            foreach ([72, 96, 128, 144, 152, 192, 384, 512] as $size) {
                $this->writeResizedPng($src, $srcW, $srcH, $size, 0.02, public_path("assets/images/icons/icon-{$size}x{$size}.png"));
            }

            $this->writeResizedPng($src, $srcW, $srcH, 192, 0.12, public_path('assets/images/icons/icon-maskable-192x192.png'));
            $this->writeResizedPng($src, $srcW, $srcH, 512, 0.12, public_path('assets/images/icons/icon-maskable-512x512.png'));
            $this->writeResizedPng($src, $srcW, $srcH, 180, 0.06, public_path('assets/images/icons/apple-touch-icon.png'));
            $this->writeResizedPng($src, $srcW, $srcH, 192, 0.02, public_path('landing_assets/icons/icon-192.png'));
            $this->writeResizedPng($src, $srcW, $srcH, 64, 0.0, public_path('global_assets/images/favicon.png'));

            $this->writeIco($src, $srcW, $srcH, public_path('favicon.ico'));
        } finally {
            imagedestroy($src);
        }

        return true;
    }

    /**
     * Resolve a stored setting path (e.g. "storage/uploads/logo.png" or "landing_assets/...") to a filesystem path.
     */
    public function resolveLogoFilesystemPath(?string $settingValue): ?string
    {
        if (empty($settingValue)) {
            $fallback = public_path('landing_assets/images/logo.png');
            return is_file($fallback) ? $fallback : null;
        }

        if (str_contains($settingValue, 'storage/')) {
            $subPath = substr($settingValue, strpos($settingValue, 'storage/') + 8);
            $storageCandidate = storage_path('app/public/' . ltrim($subPath, '/'));
            if (is_file($storageCandidate)) {
                return $storageCandidate;
            }
        }

        $publicCandidate = public_path(ltrim($settingValue, '/'));
        if (is_file($publicCandidate)) {
            return $publicCandidate;
        }

        return null;
    }

    protected function renderSquare($src, int $srcW, int $srcH, int $size, float $paddingRatio)
    {
        $dst = imagecreatetruecolor($size, $size);
        imagealphablending($dst, true);
        imagesavealpha($dst, true);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $size, $size, $white);

        $pad = (int) round($size * $paddingRatio);
        $inner = max(1, $size - ($pad * 2));
        $scale = min($inner / $srcW, $inner / $srcH);
        $drawW = max(1, (int) round($srcW * $scale));
        $drawH = max(1, (int) round($srcH * $scale));
        $x = (int) floor(($size - $drawW) / 2);
        $y = (int) floor(($size - $drawH) / 2);

        imagecopyresampled($dst, $src, $x, $y, 0, 0, $drawW, $drawH, $srcW, $srcH);

        return $dst;
    }

    protected function writeResizedPng($src, int $srcW, int $srcH, int $size, float $paddingRatio, string $destPath): void
    {
        $dir = dirname($destPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $dst = $this->renderSquare($src, $srcW, $srcH, $size, $paddingRatio);
        @imagepng($dst, $destPath, 6);
        imagedestroy($dst);
    }

    protected function writeIco($src, int $srcW, int $srcH, string $destPath): void
    {
        $sizes = [32, 16];
        $blobs = [];

        foreach ($sizes as $sz) {
            $dst = $this->renderSquare($src, $srcW, $srcH, $sz, 0.0);
            ob_start();
            imagepng($dst, null, 6);
            $blobs[] = (string) ob_get_clean();
            imagedestroy($dst);
        }

        $count = count($sizes);
        $header = pack('vvv', 0, 1, $count);
        $offset = 6 + (16 * $count);
        $directory = '';

        foreach ($sizes as $idx => $sz) {
            $blob = $blobs[$idx];
            $dim = $sz >= 256 ? 0 : $sz;
            $directory .= pack('CCCCvvVV', $dim, $dim, 0, 0, 1, 32, strlen($blob), $offset);
            $offset += strlen($blob);
        }

        @file_put_contents($destPath, $header . $directory . implode('', $blobs));
    }
}
