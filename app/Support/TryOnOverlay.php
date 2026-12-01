<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Builds a Virtual Try-On overlay from a product's main photo when the admin
 * enabled try-on but did not upload one: the plain background around the
 * frame is removed (flood fill from the edges), clear lens areas become
 * see-through glass, and the result is cropped to the frame.
 */
class TryOnOverlay
{
    public static function ensure(Product $product): void
    {
        if (! $product->tryon_enabled || $product->tryon_overlay) {
            return;
        }
        $img = $product->images()->first();
        if (! $img || Str::startsWith($img->path, ['http://', 'https://']) || ! is_file(public_path($img->path))) {
            return;
        }
        $path = self::fromImage(public_path($img->path));
        if ($path) {
            $product->forceFill(['tryon_overlay' => $path])->saveQuietly();
        }
    }

    public static function fromImage(string $file): ?string
    {
        $src = @imagecreatefromstring((string) file_get_contents($file));
        if (! $src) {
            return null;
        }
        $w0 = imagesx($src);
        $h0 = imagesy($src);
        $scale = min(1, 900 / max($w0, $h0));
        $w = max(1, (int) round($w0 * $scale));
        $h = max(1, (int) round($h0 * $scale));
        $im = imagecreatetruecolor($w, $h);
        imagealphablending($im, false);
        imagesavealpha($im, true);
        imagefill($im, 0, 0, imagecolorallocatealpha($im, 255, 255, 255, 0));
        imagealphablending($im, true);
        imagecopyresampled($im, $src, 0, 0, 0, 0, $w, $h, $w0, $h0);
        imagedestroy($src);

        // Background colour = median of the border pixels.
        $rgb = fn ($x, $y) => imagecolorat($im, $x, $y) & 0xFFFFFF;
        $border = [];
        for ($x = 0; $x < $w; $x += 4) { $border[] = $rgb($x, 0); $border[] = $rgb($x, $h - 1); }
        for ($y = 0; $y < $h; $y += 4) { $border[] = $rgb(0, $y); $border[] = $rgb($w - 1, $y); }
        $chan = fn ($c, $s) => ($c >> $s) & 255;
        $med = function (int $s) use ($border, $chan) {
            $v = array_map(fn ($c) => $chan($c, $s), $border);
            sort($v);

            return $v[intdiv(count($v), 2)];
        };
        [$br, $bg, $bb] = [$med(16), $med(8), $med(0)];
        $near = function (int $c, int $tol) use ($br, $bg, $bb, $chan) {
            return abs($chan($c, 16) - $br) + abs($chan($c, 8) - $bg) + abs($chan($c, 0) - $bb) <= $tol;
        };

        // Flood fill the background from every edge pixel.
        $bgMask = array_fill(0, $w * $h, false);
        $stack = [];
        for ($x = 0; $x < $w; $x++) { $stack[] = $x; $stack[] = ($h - 1) * $w + $x; }
        for ($y = 0; $y < $h; $y++) { $stack[] = $y * $w; $stack[] = $y * $w + $w - 1; }
        while ($stack) {
            $i = array_pop($stack);
            if ($bgMask[$i]) {
                continue;
            }
            $x = $i % $w;
            $y = intdiv($i, $w);
            if (! $near($rgb($x, $y), 60)) {
                continue;
            }
            $bgMask[$i] = true;
            if ($x > 0) $stack[] = $i - 1;
            if ($x < $w - 1) $stack[] = $i + 1;
            if ($y > 0) $stack[] = $i - $w;
            if ($y < $h - 1) $stack[] = $i + $w;
        }

        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        $minX = $w; $minY = $h; $maxX = -1; $maxY = -1;
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $i = $y * $w + $x;
                $c = $rgb($x, $y);
                $r = $chan($c, 16); $g = $chan($c, 8); $b = $chan($c, 0);
                if ($bgMask[$i]) {
                    $alpha = 127;
                } elseif ($near($c, 45) || (min($r, $g, $b) > 215 && max($r, $g, $b) - min($r, $g, $b) < 25)) {
                    $alpha = 118; // enclosed background = lens: faint glass
                } else {
                    $alpha = 0;
                    $minX = min($minX, $x); $maxX = max($maxX, $x);
                    $minY = min($minY, $y); $maxY = max($maxY, $y);
                }
                imagesetpixel($out, $x, $y, ($alpha << 24) | $c);
            }
        }
        imagedestroy($im);
        if ($maxX < 0 || ($maxX - $minX) < $w * 0.2) {
            imagedestroy($out);

            return null; // could not find a frame
        }
        $pad = 4;
        $minX = max(0, $minX - $pad); $minY = max(0, $minY - $pad);
        $cw = min($w, $maxX + $pad + 1) - $minX;
        $chh = min($h, $maxY + $pad + 1) - $minY;
        $crop = imagecreatetruecolor($cw, $chh);
        imagealphablending($crop, false);
        imagesavealpha($crop, true);
        imagecopy($crop, $out, 0, 0, $minX, $minY, $cw, $chh);
        imagedestroy($out);

        $dir = 'uploads/tryon/auto';
        File::ensureDirectoryExists(public_path($dir));
        $path = $dir.'/'.Str::random(24).'.png';
        imagepng($crop, public_path($path), 6);
        imagedestroy($crop);

        return $path;
    }
}
