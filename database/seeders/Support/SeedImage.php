<?php

namespace Database\Seeders\Support;

use RuntimeException;

/**
 * Draws placeholder JPEG/PNG images with GD at the sizes the admin forms
 * recommend (product 600x600 / thumb 300x300, category 200x200 / icon 32x32,
 * brand 120x80, flash deal 1920x500, blog 1300x650, shop banner 1500x450, ...).
 * Each image shows its label on a colour picked from the label, so the same
 * seed always produces the same picture.
 */
class SeedImage
{
    public const DIRECTORY = 'uploads/all/seed';

    private static ?string $font = null;

    /** Renders the image into public/uploads/all/seed and returns its size in bytes. */
    /** With $withText false the label only picks the colour (for backgrounds that get their own text). */
    public static function render(string $relativePath, int $width, int $height, string $label, string $caption = '', bool $withText = true): int
    {
        if (!function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('The PHP GD extension is required to generate seed images.');
        }

        $absolute = public_path($relativePath);
        if (!is_dir(dirname($absolute))) {
            mkdir(dirname($absolute), 0775, true);
        }

        $image = imagecreatetruecolor($width, $height);
        [$r, $g, $b] = self::colorFor($label);

        // Vertical gradient from the base colour to a lighter tint.
        for ($y = 0; $y < $height; $y++) {
            $t = $y / max(1, $height - 1);
            $line = imagecolorallocate(
                $image,
                (int) ($r + (255 - $r) * 0.45 * $t),
                (int) ($g + (255 - $g) * 0.45 * $t),
                (int) ($b + (255 - $b) * 0.45 * $t)
            );
            imageline($image, 0, $y, $width, $y, $line);
        }

        // Soft decorative circles so the images do not look flat.
        $overlay = imagecolorallocatealpha($image, 255, 255, 255, 105);
        imagefilledellipse($image, (int) ($width * 0.85), (int) ($height * 0.15), (int) ($width * 0.6), (int) ($width * 0.6), $overlay);
        imagefilledellipse($image, (int) ($width * 0.1), (int) ($height * 0.95), (int) ($width * 0.45), (int) ($width * 0.45), $overlay);

        if (!$withText) {
            // Background only.
        } elseif ($width >= 64 && $height >= 48) {
            self::drawText($image, $width, $height, $label, $caption);
        } else {
            // Icons (32x32) are too small for words: draw the initial only.
            $white = imagecolorallocate($image, 255, 255, 255);
            imagestring($image, 3, (int) ($width / 2 - 4), (int) ($height / 2 - 7), strtoupper(mb_substr($label, 0, 1)), $white);
        }

        $ok = str_ends_with($relativePath, '.png') ? imagepng($image, $absolute, 6) : imagejpeg($image, $absolute, 82);
        imagedestroy($image);

        if (!$ok) {
            throw new RuntimeException("Could not write seed image {$absolute}");
        }

        clearstatcache(true, $absolute);
        return (int) filesize($absolute);
    }

    private static function drawText($image, int $width, int $height, string $label, string $caption): void
    {
        $white = imagecolorallocate($image, 255, 255, 255);
        $shadow = imagecolorallocatealpha($image, 0, 0, 0, 90);
        $font = self::font();

        if (!$font) {
            imagestring($image, 5, 10, (int) ($height / 2 - 8), mb_substr($label, 0, (int) ($width / 9)), $white);
            return;
        }

        // Fit the label into at most three lines across ~80% of the width.
        $size = max(8, min($height * 0.16, $width * 0.075));
        $lines = self::wrap($label, $font, $size, $width * 0.8);
        while (count($lines) > 3 && $size > 8) {
            $size *= 0.85;
            $lines = self::wrap($label, $font, $size, $width * 0.8);
        }
        $lines = array_slice($lines, 0, 3);

        $lineHeight = $size * 1.35;
        $captionSize = $caption !== '' ? max(7, $size * 0.45) : 0;
        $blockHeight = count($lines) * $lineHeight + ($captionSize ? $captionSize * 2 : 0);
        $y = ($height - $blockHeight) / 2 + $size;

        foreach ($lines as $line) {
            $box = imagettfbbox($size, 0, $font, $line);
            $x = ($width - ($box[2] - $box[0])) / 2;
            imagettftext($image, $size, 0, (int) $x + 2, (int) $y + 2, $shadow, $font, $line);
            imagettftext($image, $size, 0, (int) $x, (int) $y, $white, $font, $line);
            $y += $lineHeight;
        }

        if ($captionSize) {
            $box = imagettfbbox($captionSize, 0, $font, $caption);
            $x = ($width - ($box[2] - $box[0])) / 2;
            imagettftext($image, $captionSize, 0, (int) $x, (int) ($y + $captionSize * 0.4), $white, $font, $caption);
        }
    }

    private static function wrap(string $text, string $font, float $size, float $maxWidth): array
    {
        $lines = [];
        $current = '';
        foreach (preg_split('/\s+/', trim($text)) as $word) {
            $candidate = $current === '' ? $word : "$current $word";
            $box = imagettfbbox($size, 0, $font, $candidate);
            if ($current !== '' && ($box[2] - $box[0]) > $maxWidth) {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }
        return $lines;
    }

    // DejaVu ships with dompdf, which this project already requires.
    private static function font(): ?string
    {
        if (self::$font === null) {
            $path = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
            self::$font = (function_exists('imagettftext') && is_file($path)) ? $path : '';
        }
        return self::$font ?: null;
    }

    /** A saturated colour derived from the text, from a palette that keeps white text readable. */
    private static function colorFor(string $text): array
    {
        $palette = [
            [241, 103, 34], [220, 38, 38], [217, 70, 120], [147, 51, 234], [79, 70, 229],
            [37, 99, 235], [2, 132, 199], [13, 148, 136], [22, 163, 74], [101, 163, 13],
            [202, 138, 4], [234, 88, 12], [87, 83, 78], [51, 65, 85], [190, 18, 60],
        ];
        return $palette[crc32($text) % count($palette)];
    }
}
