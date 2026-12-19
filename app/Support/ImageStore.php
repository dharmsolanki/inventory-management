<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ImageStore
{
    /** Photo ko max side 600px karke JPEG me save karta hai. Path return karta hai. */
    public static function saveProductImage(UploadedFile $file, int $max = 600): string
    {
        $path = $file->getRealPath();
        $info = @getimagesize($path);

        if (! $info) {
            throw new RuntimeException('Not an image');
        }

        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG  => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default        => false,
        };

        if (! $src) {
            throw new RuntimeException('Cannot read image');
        }

        // phone photo ki rotation
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif        = @exif_read_data($path);
            $orientation = $exif['Orientation'] ?? 1;

            $rotated = match ($orientation) {
                3       => imagerotate($src, 180, 0),
                6       => imagerotate($src, -90, 0),
                8       => imagerotate($src, 90, 0),
                default => $src,
            };

            if ($rotated) {
                $src = $rotated;
            }
        }

        $w     = imagesx($src);
        $h     = imagesy($src);
        $scale = min(1, $max / max($w, $h));
        $nw    = max(1, (int) round($w * $scale));
        $nh    = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // PNG transparency => white
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagejpeg($dst, null, 82);
        $bytes = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        $name = 'products/' . Str::uuid() . '.jpg';
        Storage::disk('public')->put($name, $bytes);

        return $name;
    }
}