<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Generates a branded DINEA luxury QR Code (Model 2, Version 6-Q, 25% error correction)
 * with circular dot modules, concentric finder eyes, Yogyakarta Batik Kawung navy-and-gold
 * framing, and the DINEA logo centered inside a protected quiet cutout.
 */
class ReservationQrCode
{
    private const VERSION = 6;
    private const SIZE = 17 + (4 * self::VERSION); // 41x41
    private const TOTAL_DATA_CODEWORDS = 76;       // 4 blocks x 19 data codewords
    private const BLOCK_COUNT = 4;
    private const BLOCK_DATA_CODEWORDS = 19;
    private const BLOCK_ECC_CODEWORDS = 24;        // Level Q = 25% recovery (up to 12 errors/block)
    private const LOGO_CLEAR_HALF = 5;             // 11x11 module clear zone at center (20,20)

    private const BG_HEX = '#11182C';
    private const GOLD_HEX = '#F0C97A';
    private const BATIK_HEX = '#4C4332';

    private static ?string $cachedGoldLogoDataUri = null;

    public function svg(string $value): string
    {
        $matrix = $this->buildMatrix($value);
        $canvas = 440.0;
        $qrSide = 287.0; // 41 modules * 7.0 px/module
        $mod = $qrSide / self::SIZE;
        $qrOrigin = ($canvas - $qrSide) / 2.0; // 76.5
        $quietPad = $mod * 2.6;

        $out = [];
        $out[] = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %.0f %.0f" width="440" height="440" role="img" aria-label="DINEA Reservation QR Code">',
            $canvas,
            $canvas
        );

        // Background + Batik Kawung Yogyakarta motif (iconic DIY & YIA heritage)
        $out[] = '<defs>';
        $out[] = '<pattern id="dinea-kawung" width="73.333" height="73.333" patternUnits="userSpaceOnUse">';
        // 4 diagonal Kawung petals (klowong outer + inner contour) radiating from center (36.67, 36.67)
        $out[] = '<g fill="none" stroke="' . self::BATIK_HEX . '" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round">';
        // Top-left petal: (36.67,36.67) <-> (0,0)
        $out[] = '<path d="M36.67 36.67 Q6 30.5 0 0 Q30.5 6 36.67 36.67 Z"/>';
        $out[] = '<path d="M31.5 31.5 Q10.5 26 5.2 5.2 Q26 10.5 31.5 31.5 Z" stroke-width="0.9"/>';
        // Top-right petal: (36.67,36.67) <-> (73.33,0)
        $out[] = '<path d="M36.67 36.67 Q42.83 6 73.33 0 Q67.33 30.5 36.67 36.67 Z"/>';
        $out[] = '<path d="M41.83 31.5 Q47.33 10.5 68.13 5.2 Q62.83 26 41.83 31.5 Z" stroke-width="0.9"/>';
        // Bottom-right petal: (36.67,36.67) <-> (73.33,73.33)
        $out[] = '<path d="M36.67 36.67 Q67.33 42.83 73.33 73.33 Q42.83 67.33 36.67 36.67 Z"/>';
        $out[] = '<path d="M41.83 41.83 Q62.83 47.33 68.13 68.13 Q47.33 62.83 41.83 41.83 Z" stroke-width="0.9"/>';
        // Bottom-left petal: (36.67,36.67) <-> (0,73.33)
        $out[] = '<path d="M36.67 36.67 Q30.5 67.33 0 73.33 Q6 42.83 36.67 36.67 Z"/>';
        $out[] = '<path d="M31.5 41.83 Q26 62.83 5.2 68.13 Q10.5 47.33 31.5 41.83 Z" stroke-width="0.9"/>';
        // Central & corner belah ketupat (Jogja Kawung puser)
        $out[] = '<path d="M36.67 31.2 L42.14 36.67 L36.67 42.14 L31.2 36.67 Z" stroke-width="1.05"/>';
        $out[] = '<path d="M0 5.5 L5.5 0 M73.33 5.5 L67.83 0 M0 67.83 L5.5 73.33 M73.33 67.83 L67.83 73.33" stroke-width="1.05"/>';
        $out[] = '</g>';
        // Authentic Jogja isen-isen cecek dots inside each Kawung petal & center
        $out[] = '<g fill="' . self::BATIK_HEX . '">';
        $out[] = '<circle cx="36.67" cy="36.67" r="1.8"/>';
        $out[] = '<circle cx="15.5" cy="15.5" r="1.55"/><circle cx="21.5" cy="21.5" r="1.25"/>';
        $out[] = '<circle cx="57.83" cy="15.5" r="1.55"/><circle cx="51.83" cy="21.5" r="1.25"/>';
        $out[] = '<circle cx="57.83" cy="57.83" r="1.55"/><circle cx="51.83" cy="51.83" r="1.25"/>';
        $out[] = '<circle cx="15.5" cy="57.83" r="1.55"/><circle cx="21.5" cy="51.83" r="1.25"/>';
        // Subtle 4-dot cross accents at mid-edges (kawung picis rhythm)
        $out[] = '<circle cx="36.67" cy="6.5" r="1.15"/><circle cx="36.67" cy="66.83" r="1.15"/>';
        $out[] = '<circle cx="6.5" cy="36.67" r="1.15"/><circle cx="66.83" cy="36.67" r="1.15"/>';
        $out[] = '</g>';
        $out[] = '</pattern>';
        $out[] = '</defs>';

        $out[] = sprintf('<rect width="%.0f" height="%.0f" fill="%s"/>', $canvas, $canvas, self::BG_HEX);
        $out[] = sprintf('<rect width="%.0f" height="%.0f" fill="url(#dinea-kawung)"/>', $canvas, $canvas);

        // Clean solid quiet zone behind QR matrix
        $qzX = $qrOrigin - $quietPad;
        $qzSize = $qrSide + ($quietPad * 2.0);
        $out[] = sprintf(
            '<rect x="%.2f" y="%.2f" width="%.2f" height="%.2f" rx="6" fill="%s"/>',
            $qzX,
            $qzX,
            $qzSize,
            $qzSize,
            self::BG_HEX
        );

        // Corner L-brackets (top-right and bottom-left)
        $out[] = sprintf(
            '<path d="M314 38 H396 V120 M44 320 V402 H126" fill="none" stroke="%s" stroke-width="6.5" stroke-linecap="square" stroke-linejoin="miter"/>',
            self::GOLD_HEX
        );

        // Top & bottom geometric Art Deco labels ("SCAN TO CHECK-IN") — balanced clear of brackets
        $out[] = $this->svgStrokeText('SCAN TO CHECK-IN', 48.0, 29.0, 11.0, 19.0, 2.4);
        $out[] = $this->svgStrokeText('SCAN TO CHECK-IN', 158.0, 391.0, 11.0, 19.0, 2.4);

        // 3 Circular Finder Eyes (top-left, top-right, bottom-left)
        foreach ([[0, 0], [self::SIZE - 7, 0], [0, self::SIZE - 7]] as [$fx, $fy]) {
            $cx = $qrOrigin + ($fx + 3.5) * $mod;
            $cy = $qrOrigin + ($fy + 3.5) * $mod;
            $out[] = sprintf(
                '<circle cx="%.2f" cy="%.2f" r="%.2f" fill="none" stroke="%s" stroke-width="%.2f"/>',
                $cx,
                $cy,
                3.0 * $mod,
                self::GOLD_HEX,
                1.0 * $mod
            );
            $out[] = sprintf(
                '<circle cx="%.2f" cy="%.2f" r="%.2f" fill="%s"/>',
                $cx,
                $cy,
                1.5 * $mod,
                self::GOLD_HEX
            );
        }

        // Circular Alignment Eye at (34, 34) — keeps continuous ring for fast QR scanner lock
        $acx = $qrOrigin + 34.5 * $mod;
        $acy = $qrOrigin + 34.5 * $mod;
        $out[] = sprintf(
            '<circle cx="%.2f" cy="%.2f" r="%.2f" fill="none" stroke="%s" stroke-width="%.2f"/>',
            $acx,
            $acy,
            2.0 * $mod,
            self::GOLD_HEX,
            1.0 * $mod
        );
        $out[] = sprintf(
            '<circle cx="%.2f" cy="%.2f" r="%.2f" fill="%s"/>',
            $acx,
            $acy,
            0.55 * $mod,
            self::GOLD_HEX
        );

        // Data dots (excluding 3 finder zones, alignment eye, and protected center logo cutout)
        $dotR = $mod * 0.45;
        $dots = [];
        for ($y = 0; $y < self::SIZE; $y++) {
            for ($x = 0; $x < self::SIZE; $x++) {
                if (! $matrix[$y][$x] || $this->isFinderZone($x, $y) || $this->isAlignmentZone($x, $y) || $this->isLogoCutout($x, $y)) {
                    continue;
                }
                $cx = $qrOrigin + ($x + 0.5) * $mod;
                $cy = $qrOrigin + ($y + 0.5) * $mod;
                $dots[] = sprintf('<circle cx="%.2f" cy="%.2f" r="%.2f"/>', $cx, $cy, $dotR);
            }
        }
        $out[] = '<g fill="' . self::GOLD_HEX . '">' . implode('', $dots) . '</g>';

        // Center DINEA logo inside protected 11x11 cutout with clean breathing padding
        $logoBox = (self::LOGO_CLEAR_HALF * 2 - 1.0) * $mod;
        $logoX = ($canvas - $logoBox) / 2.0;
        $logoDataUri = $this->goldLogoDataUri();
        if ($logoDataUri !== null) {
            $out[] = sprintf(
                '<image x="%.2f" y="%.2f" width="%.2f" height="%.2f" href="%s" preserveAspectRatio="xMidYMid meet"/>',
                $logoX,
                $logoX,
                $logoBox,
                $logoBox,
                $logoDataUri
            );
        } else {
            $out[] = $this->svgStrokeText('DINEA', $logoX + 6, ($canvas / 2.0) - 7, 12.0, 14.0, 2.2);
        }

        $out[] = '</svg>';

        return implode('', $out);
    }

    public function png(string $value, int $scale = 12): string
    {
        $matrix = $this->buildMatrix($value);

        // High-res supersampled canvas (1000x1000) scaled cleanly from $scale
        $canvas = max(640, (int) round(1000 * ($scale / 12)));
        $qrSide = $canvas * 0.652;
        $mod = $qrSide / self::SIZE;
        $qrOrigin = ($canvas - $qrSide) / 2.0;
        $quietPad = $mod * 2.6;

        $im = imagecreatetruecolor($canvas, $canvas);
        imagealphablending($im, true);
        imagesavealpha($im, true);
        if (function_exists('imageantialias')) {
            @imageantialias($im, true);
        }

        $bg = imagecolorallocate($im, 17, 24, 44);         // #11182C
        $gold = imagecolorallocate($im, 240, 201, 122);    // #F0C97A
        $batik = imagecolorallocate($im, 76, 67, 50);      // #4C4332

        imagefilledrectangle($im, 0, 0, $canvas, $canvas, $bg);

        // Batik Kawung Yogyakarta heritage pattern across background
        $this->drawGdKawungPattern($im, $canvas, $batik);

        // Clean solid quiet zone behind QR matrix
        $qzStart = (int) floor($qrOrigin - $quietPad);
        $qzEnd = (int) ceil($qrOrigin + $qrSide + $quietPad);
        imagefilledrectangle($im, $qzStart, $qzStart, $qzEnd, $qzEnd, $bg);

        // Corner L-brackets (top-right and bottom-left)
        $s = $canvas / 440.0;
        $bt = max(4, (int) round(6.5 * $s));
        // Top-right L
        imagefilledrectangle($im, (int) round(314 * $s), (int) round(35 * $s), (int) round(399 * $s), (int) round(35 * $s) + $bt, $gold);
        imagefilledrectangle($im, (int) round(399 * $s) - $bt, (int) round(35 * $s), (int) round(399 * $s), (int) round(120 * $s), $gold);
        // Bottom-left L
        imagefilledrectangle($im, (int) round(41 * $s), (int) round(320 * $s), (int) round(41 * $s) + $bt, (int) round(405 * $s), $gold);
        imagefilledrectangle($im, (int) round(41 * $s), (int) round(405 * $s) - $bt, (int) round(126 * $s), (int) round(405 * $s), $gold);

        // Top & bottom "SCAN TO CHECK-IN" geometric lettering — cleanly clear of brackets
        $this->drawGdStrokeText($im, 'SCAN TO CHECK-IN', 48.0 * $s, 29.0 * $s, 11.0 * $s, 19.0 * $s, max(2, (int) round(2.6 * $s)), $gold);
        $this->drawGdStrokeText($im, 'SCAN TO CHECK-IN', 158.0 * $s, 391.0 * $s, 11.0 * $s, 19.0 * $s, max(2, (int) round(2.6 * $s)), $gold);

        // 3 Circular Finder Eyes
        foreach ([[0, 0], [self::SIZE - 7, 0], [0, self::SIZE - 7]] as [$fx, $fy]) {
            $cx = (int) round($qrOrigin + ($fx + 3.5) * $mod);
            $cy = (int) round($qrOrigin + ($fy + 3.5) * $mod);
            $outerD = (int) round(7.0 * $mod);
            $midD = (int) round(5.0 * $mod);
            $innerD = (int) round(3.0 * $mod);

            imagefilledellipse($im, $cx, $cy, $outerD, $outerD, $gold);
            imagefilledellipse($im, $cx, $cy, $midD, $midD, $bg);
            imagefilledellipse($im, $cx, $cy, $innerD, $innerD, $gold);
        }

        // Circular Alignment Eye at (34, 34)
        $acx = (int) round($qrOrigin + 34.5 * $mod);
        $acy = (int) round($qrOrigin + 34.5 * $mod);
        imagefilledellipse($im, $acx, $acy, (int) round(5.0 * $mod), (int) round(5.0 * $mod), $gold);
        imagefilledellipse($im, $acx, $acy, (int) round(3.0 * $mod), (int) round(3.0 * $mod), $bg);
        imagefilledellipse($im, $acx, $acy, max(3, (int) round(1.1 * $mod)), max(3, (int) round(1.1 * $mod)), $gold);

        // Circular data dots (skipping finder zones, alignment eye, and protected center logo cutout)
        $dotD = max(3, (int) round($mod * 0.90));
        for ($y = 0; $y < self::SIZE; $y++) {
            for ($x = 0; $x < self::SIZE; $x++) {
                if (! $matrix[$y][$x] || $this->isFinderZone($x, $y) || $this->isAlignmentZone($x, $y) || $this->isLogoCutout($x, $y)) {
                    continue;
                }
                $cx = (int) round($qrOrigin + ($x + 0.5) * $mod);
                $cy = (int) round($qrOrigin + ($y + 0.5) * $mod);
                imagefilledellipse($im, $cx, $cy, $dotD, $dotD, $gold);
            }
        }

        // Centered gold DINEA logo inside protected 11x11 cutout with breathing padding
        $logoIm = $this->createGoldLogoGd();
        $logoBox = (int) round((self::LOGO_CLEAR_HALF * 2 - 1.0) * $mod);
        if ($logoIm !== null) {
            $lw = imagesx($logoIm);
            $lh = imagesy($logoIm);
            $fit = min($logoBox / max(1, $lw), $logoBox / max(1, $lh));
            $dw = max(1, (int) round($lw * $fit));
            $dh = max(1, (int) round($lh * $fit));
            $dx = (int) round(($canvas - $dw) / 2.0);
            $dy = (int) round(($canvas - $dh) / 2.0);

            imagecopyresampled($im, $logoIm, $dx, $dy, 0, 0, $dw, $dh, $lw, $lh);
            imagedestroy($logoIm);
        } else {
            $this->drawGdStrokeText($im, 'DINEA', ($canvas - $logoBox) / 2.0 + 10, ($canvas / 2.0) - (10 * $s), 12.0 * $s, 18.0 * $s, max(2, (int) round(2.2 * $s)), $gold);
        }

        ob_start();
        imagepng($im, null, 6);
        $binary = (string) ob_get_clean();
        imagedestroy($im);

        return $binary;
    }

    public function dataUri(string $value): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode($this->svg($value));
    }

    private function isFinderZone(int $x, int $y): bool
    {
        return ($x < 7 && $y < 7)
            || ($x >= self::SIZE - 7 && $y < 7)
            || ($x < 7 && $y >= self::SIZE - 7);
    }

    private function isAlignmentZone(int $x, int $y): bool
    {
        return abs($x - 34) <= 2 && abs($y - 34) <= 2;
    }

    private function isLogoCutout(int $x, int $y): bool
    {
        $center = intdiv(self::SIZE, 2); // 20

        return abs($x - $center) <= self::LOGO_CLEAR_HALF
            && abs($y - $center) <= self::LOGO_CLEAR_HALF;
    }

    private function logoSourcePath(): ?string
    {
        foreach (['images/dinea-logo.png', 'images/dinea-favicon.png'] as $rel) {
            $path = public_path($rel);
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Loads the DINEA logo and recolors its navy foreground cleanly into champagne gold
     * on a transparent background for crisp placement over the dark navy QR center.
     *
     * @return \GdImage|null
     */
    private function createGoldLogoGd()
    {
        $path = $this->logoSourcePath();
        if ($path === null || ! function_exists('imagecreatefrompng')) {
            return null;
        }

        $src = @imagecreatefrompng($path);
        if (! $src) {
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);

        // Trim transparent/white outer margins so the logo fills its center badge generously
        $minX = $w;
        $minY = $h;
        $maxX = 0;
        $maxY = 0;
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgba = imagecolorat($src, $x, $y);
                $a = ($rgba >> 24) & 0x7F;
                if ($a >= 120) {
                    continue;
                }
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;
                $lum = (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
                if ($lum < 215) {
                    if ($x < $minX) {
                        $minX = $x;
                    }
                    if ($x > $maxX) {
                        $maxX = $x;
                    }
                    if ($y < $minY) {
                        $minY = $y;
                    }
                    if ($y > $maxY) {
                        $maxY = $y;
                    }
                }
            }
        }

        if ($maxX < $minX || $maxY < $minY) {
            imagedestroy($src);

            return null;
        }

        $cw = $maxX - $minX + 1;
        $ch = $maxY - $minY + 1;
        $out = imagecreatetruecolor($cw, $ch);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        $transparent = imagecolorallocatealpha($out, 0, 0, 0, 127);
        imagefill($out, 0, 0, $transparent);

        for ($y = 0; $y < $ch; $y++) {
            for ($x = 0; $x < $cw; $x++) {
                $rgba = imagecolorat($src, $minX + $x, $minY + $y);
                $srcAlpha = ($rgba >> 24) & 0x7F; // 0 = opaque, 127 = transparent
                if ($srcAlpha >= 125) {
                    continue;
                }
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;
                $lum = (0.299 * $r) + (0.587 * $g) + (0.114 * $b);

                // Dark pixels (logo ink) become opaque champagne gold; white background becomes transparent
                $inkStrength = max(0.0, min(1.0, (240.0 - $lum) / 180.0));
                $alphaFactor = (127.0 - $srcAlpha) / 127.0;
                $finalOpacity = $inkStrength * $alphaFactor;

                if ($finalOpacity <= 0.02) {
                    continue;
                }

                $gdAlpha = (int) round(127 * (1.0 - $finalOpacity));
                $col = imagecolorallocatealpha($out, 240, 201, 122, max(0, min(127, $gdAlpha)));
                imagesetpixel($out, $x, $y, $col);
            }
        }

        imagedestroy($src);

        return $out;
    }

    private function goldLogoDataUri(): ?string
    {
        if (self::$cachedGoldLogoDataUri !== null) {
            return self::$cachedGoldLogoDataUri;
        }

        $logo = $this->createGoldLogoGd();
        if ($logo === null) {
            return null;
        }

        // Downscale to crisp 160px max side for compact SVG data URI
        $lw = imagesx($logo);
        $lh = imagesy($logo);
        $target = 160;
        if ($lw > $target || $lh > $target) {
            $ratio = min($target / $lw, $target / $lh);
            $nw = max(1, (int) round($lw * $ratio));
            $nh = max(1, (int) round($lh * $ratio));
            $resized = imagecreatetruecolor($nw, $nh);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $t = imagecolorallocatealpha($resized, 0, 0, 0, 127);
            imagefill($resized, 0, 0, $t);
            imagecopyresampled($resized, $logo, 0, 0, 0, 0, $nw, $nh, $lw, $lh);
            imagedestroy($logo);
            $logo = $resized;
        }

        ob_start();
        imagepng($logo, null, 9);
        $png = (string) ob_get_clean();
        imagedestroy($logo);

        self::$cachedGoldLogoDataUri = 'data:image/png;base64,' . base64_encode($png);

        return self::$cachedGoldLogoDataUri;
    }

    /**
     * Renders iconic Yogyakarta Batik Kawung motif (4 diagonal lotus petals with inner klowong,
     * belah ketupat puser, and cecek isen-isen dots) across the background canvas.
     *
     * @param \GdImage $im
     */
    private function drawGdKawungPattern($im, int $canvas, int $color): void
    {
        $tiles = 6;
        $t = $canvas / $tiles;
        $outerStroke = max(1.1, $canvas / 420.0);
        $innerStroke = max(0.8, $canvas / 620.0);
        $dotBig = max(3, (int) round($t * 0.044));
        $dotMed = max(2, (int) round($t * 0.036));
        $dotSmall = max(2, (int) round($t * 0.032));

        for ($row = 0; $row < $tiles; $row++) {
            for ($col = 0; $col < $tiles; $col++) {
                $ox = $col * $t;
                $oy = $row * $t;
                $cx = $ox + ($t * 0.5);
                $cy = $oy + ($t * 0.5);

                // 4 diagonal Kawung petals from center (0.5, 0.5) toward each corner
                foreach ([[-1, -1], [1, -1], [1, 1], [-1, 1]] as [$sx, $sy]) {
                    $tipX = $cx + ($sx * $t * 0.5);
                    $tipY = $cy + ($sy * $t * 0.5);

                    // Outer klowong petal (2 symmetric quadratic curves)
                    $c1x = $cx + ($sx * $t * 0.418);
                    $c1y = $cy + ($sy * $t * 0.084);
                    $c2x = $cx + ($sx * $t * 0.084);
                    $c2y = $cy + ($sy * $t * 0.418);
                    $this->drawGdQuadBezier($im, $cx, $cy, $c1x, $c1y, $tipX, $tipY, $outerStroke, $color);
                    $this->drawGdQuadBezier($im, $cx, $cy, $c2x, $c2y, $tipX, $tipY, $outerStroke, $color);

                    // Inner contour petal (double-line Jogja Kawung detail)
                    $inStartX = $cx + ($sx * $t * 0.070);
                    $inStartY = $cy + ($sy * $t * 0.070);
                    $inTipX = $cx + ($sx * $t * 0.430);
                    $inTipY = $cy + ($sy * $t * 0.430);
                    $ic1x = $cx + ($sx * $t * 0.355);
                    $ic1y = $cy + ($sy * $t * 0.145);
                    $ic2x = $cx + ($sx * $t * 0.145);
                    $ic2y = $cy + ($sy * $t * 0.355);
                    $this->drawGdQuadBezier($im, $inStartX, $inStartY, $ic1x, $ic1y, $inTipX, $inTipY, $innerStroke, $color);
                    $this->drawGdQuadBezier($im, $inStartX, $inStartY, $ic2x, $ic2y, $inTipX, $inTipY, $innerStroke, $color);

                    // Authentic Jogja cecek (isen-isen dots) along each petal axis
                    imagefilledellipse(
                        $im,
                        (int) round($cx + ($sx * $t * 0.288)),
                        (int) round($cy + ($sy * $t * 0.288)),
                        $dotBig,
                        $dotBig,
                        $color
                    );
                    imagefilledellipse(
                        $im,
                        (int) round($cx + ($sx * $t * 0.207)),
                        (int) round($cy + ($sy * $t * 0.207)),
                        $dotMed,
                        $dotMed,
                        $color
                    );
                }

                // Central belah ketupat (puser) + dot
                $p = $t * 0.075;
                $this->drawGdThickSegment($im, $cx, $cy - $p, $cx + $p, $cy, $innerStroke * 0.55, $color);
                $this->drawGdThickSegment($im, $cx + $p, $cy, $cx, $cy + $p, $innerStroke * 0.55, $color);
                $this->drawGdThickSegment($im, $cx, $cy + $p, $cx - $p, $cy, $innerStroke * 0.55, $color);
                $this->drawGdThickSegment($im, $cx - $p, $cy, $cx, $cy - $p, $innerStroke * 0.55, $color);
                imagefilledellipse($im, (int) round($cx), (int) round($cy), $dotBig + 1, $dotBig + 1, $color);

                // Subtle 4-point edge cecek rhythm (Kawung Picis)
                $edge = $t * 0.088;
                imagefilledellipse($im, (int) round($cx), (int) round($oy + $edge), $dotSmall, $dotSmall, $color);
                imagefilledellipse($im, (int) round($cx), (int) round($oy + $t - $edge), $dotSmall, $dotSmall, $color);
                imagefilledellipse($im, (int) round($ox + $edge), (int) round($cy), $dotSmall, $dotSmall, $color);
                imagefilledellipse($im, (int) round($ox + $t - $edge), (int) round($cy), $dotSmall, $dotSmall, $color);
            }
        }
    }

    /** @param \GdImage $im */
    private function drawGdQuadBezier($im, float $x0, float $y0, float $cx, float $cy, float $x1, float $y1, float $strokeW, int $color): void
    {
        $steps = 14;
        $radius = max(0.55, $strokeW / 2.0);
        $px = $x0;
        $py = $y0;
        for ($i = 1; $i <= $steps; $i++) {
            $u = $i / $steps;
            $inv = 1.0 - $u;
            $nx = ($inv * $inv * $x0) + (2.0 * $inv * $u * $cx) + ($u * $u * $x1);
            $ny = ($inv * $inv * $y0) + (2.0 * $inv * $u * $cy) + ($u * $u * $y1);
            $this->drawGdThickSegment($im, $px, $py, $nx, $ny, $radius, $color);
            $px = $nx;
            $py = $ny;
        }
    }

    /**
     * Minimal geometric Art Deco sans-serif strokes (0..1 normalized coordinates)
     * so lettering renders identically across Windows and Linux without external font files.
     *
     * @return array<string, list<list<array{0:float,1:float}>>>
     */
    private function strokeGlyphs(): array
    {
        return [
            'A' => [[[0.0, 1.0], [0.5, 0.0], [1.0, 1.0]], [[0.2, 0.66], [0.8, 0.66]]],
            'C' => [[[0.92, 0.18], [0.68, 0.02], [0.32, 0.02], [0.08, 0.25], [0.08, 0.75], [0.32, 0.98], [0.68, 0.98], [0.92, 0.82]]],
            'D' => [[[0.08, 0.0], [0.08, 1.0]], [[0.08, 0.0], [0.55, 0.0], [0.88, 0.22], [0.94, 0.5], [0.88, 0.78], [0.55, 1.0], [0.08, 1.0]]],
            'E' => [[[0.9, 0.0], [0.1, 0.0], [0.1, 1.0], [0.9, 1.0]], [[0.1, 0.5], [0.76, 0.5]]],
            'H' => [[[0.1, 0.0], [0.1, 1.0]], [[0.9, 0.0], [0.9, 1.0]], [[0.1, 0.5], [0.9, 0.5]]],
            'I' => [[[0.5, 0.0], [0.5, 1.0]]],
            'K' => [[[0.1, 0.0], [0.1, 1.0]], [[0.9, 0.0], [0.14, 0.54], [0.92, 1.0]]],
            'N' => [[[0.1, 1.0], [0.1, 0.0], [0.9, 1.0], [0.9, 0.0]]],
            'O' => [[[0.5, 0.02], [0.82, 0.12], [0.96, 0.5], [0.82, 0.88], [0.5, 0.98], [0.18, 0.88], [0.04, 0.5], [0.18, 0.12], [0.5, 0.02]]],
            'S' => [[[0.88, 0.16], [0.65, 0.02], [0.32, 0.02], [0.12, 0.18], [0.14, 0.38], [0.5, 0.5], [0.86, 0.62], [0.88, 0.82], [0.68, 0.98], [0.32, 0.98], [0.1, 0.84]]],
            'T' => [[[0.04, 0.0], [0.96, 0.0]], [[0.5, 0.0], [0.5, 1.0]]],
            '-' => [[[0.2, 0.52], [0.8, 0.52]]],
        ];
    }

    private function svgStrokeText(string $text, float $x, float $y, float $charW, float $charH, float $strokeW): string
    {
        $glyphs = $this->strokeGlyphs();
        $paths = [];
        $cursor = $x;
        $gap = $charW * 0.42;

        foreach (str_split(strtoupper($text)) as $ch) {
            if ($ch === ' ') {
                $cursor += $charW * 0.72;
                continue;
            }
            $w = $ch === 'I' ? $charW * 0.55 : $charW;
            if (isset($glyphs[$ch])) {
                foreach ($glyphs[$ch] as $poly) {
                    $cmds = [];
                    foreach ($poly as $idx => [$px, $py]) {
                        $cmds[] = sprintf('%s%.2f %.2f', $idx === 0 ? 'M' : 'L', $cursor + ($px * $w), $y + ($py * $charH));
                    }
                    $paths[] = implode(' ', $cmds);
                }
            }
            $cursor += $w + $gap;
        }

        return sprintf(
            '<path d="%s" fill="none" stroke="%s" stroke-width="%.2f" stroke-linecap="round" stroke-linejoin="round"/>',
            implode(' ', $paths),
            self::GOLD_HEX,
            $strokeW
        );
    }

    /** @param \GdImage $im */
    private function drawGdStrokeText($im, string $text, float $x, float $y, float $charW, float $charH, int $thickness, int $color): void
    {
        $glyphs = $this->strokeGlyphs();
        $cursor = $x;
        $gap = $charW * 0.42;
        $radius = max(1.0, $thickness / 2.0);

        foreach (str_split(strtoupper($text)) as $ch) {
            if ($ch === ' ') {
                $cursor += $charW * 0.72;
                continue;
            }
            $w = $ch === 'I' ? $charW * 0.55 : $charW;
            if (isset($glyphs[$ch])) {
                foreach ($glyphs[$ch] as $poly) {
                    for ($i = 1; $i < count($poly); $i++) {
                        $x1 = $cursor + ($poly[$i - 1][0] * $w);
                        $y1 = $y + ($poly[$i - 1][1] * $charH);
                        $x2 = $cursor + ($poly[$i][0] * $w);
                        $y2 = $y + ($poly[$i][1] * $charH);
                        $this->drawGdThickSegment($im, $x1, $y1, $x2, $y2, $radius, $color);
                    }
                }
            }
            $cursor += $w + $gap;
        }
    }

    /** @param \GdImage $im */
    private function drawGdThickSegment($im, float $x1, float $y1, float $x2, float $y2, float $radius, int $color): void
    {
        $dx = $x2 - $x1;
        $dy = $y2 - $y1;
        $len = hypot($dx, $dy);
        $d = max(2, (int) round($radius * 2.0));

        imagefilledellipse($im, (int) round($x1), (int) round($y1), $d, $d, $color);
        imagefilledellipse($im, (int) round($x2), (int) round($y2), $d, $d, $color);

        if ($len < 0.001) {
            return;
        }

        $nx = (-$dy / $len) * $radius;
        $ny = ($dx / $len) * $radius;

        imagefilledpolygon($im, [
            (int) round($x1 + $nx), (int) round($y1 + $ny),
            (int) round($x2 + $nx), (int) round($y2 + $ny),
            (int) round($x2 - $nx), (int) round($y2 - $ny),
            (int) round($x1 - $nx), (int) round($y1 - $ny),
        ], $color);
    }

    // ---------------------------------------------------------------- ISO/IEC 18004 QR Version 6-Q Matrix Engine

    /** @return array<int, array<int, int|null>> */
    private function buildMatrix(string $value): array
    {
        $bytes = array_values(unpack('C*', $value) ?: []);
        if ($bytes === [] || count($bytes) > 74) {
            throw new InvalidArgumentException('Reservation QR data must contain between 1 and 74 bytes.');
        }

        $dataCodewords = $this->encodeData($bytes);

        // Version 6-Q: 4 interleaved blocks of 19 data + 24 ECC codewords
        $dataBlocks = array_chunk($dataCodewords, self::BLOCK_DATA_CODEWORDS);
        $eccBlocks = [];
        foreach ($dataBlocks as $block) {
            $eccBlocks[] = $this->reedSolomonRemainder($block, self::BLOCK_ECC_CODEWORDS);
        }

        $interleaved = [];
        for ($i = 0; $i < self::BLOCK_DATA_CODEWORDS; $i++) {
            for ($b = 0; $b < self::BLOCK_COUNT; $b++) {
                $interleaved[] = $dataBlocks[$b][$i];
            }
        }
        for ($i = 0; $i < self::BLOCK_ECC_CODEWORDS; $i++) {
            for ($b = 0; $b < self::BLOCK_COUNT; $b++) {
                $interleaved[] = $eccBlocks[$b][$i];
            }
        }

        $dataBits = [];
        foreach ($interleaved as $codeword) {
            $this->appendBits($dataBits, $codeword, 8);
        }
        // Version 6 has 7 remainder zero bits
        $this->appendBits($dataBits, 0, 7);

        // Pick best mask pattern (0..7) with lowest ISO penalty score
        $bestMatrix = null;
        $bestScore = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $matrix = array_fill(0, self::SIZE, array_fill(0, self::SIZE, null));
            $function = array_fill(0, self::SIZE, array_fill(0, self::SIZE, false));
            $this->drawFunctionPatterns($matrix, $function, $mask);
            $this->placeData($matrix, $function, $dataBits, $mask);
            $this->drawFormatBits($matrix, $function, $mask);
            $score = $this->penaltyScore($matrix);
            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMatrix = $matrix;
            }
        }

        return $bestMatrix;
    }

    /** @param list<int> $bytes @return list<int> */
    private function encodeData(array $bytes): array
    {
        $bits = [];
        $this->appendBits($bits, 0b0100, 4); // Byte mode
        $this->appendBits($bits, count($bytes), 8);
        foreach ($bytes as $byte) {
            $this->appendBits($bits, $byte, 8);
        }

        $capacity = self::TOTAL_DATA_CODEWORDS * 8;
        $this->appendBits($bits, 0, min(4, $capacity - count($bits)));
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $codewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $value = 0;
            for ($j = 0; $j < 8; $j++) {
                $value = ($value << 1) | $bits[$i + $j];
            }
            $codewords[] = $value;
        }

        $pad = 0xEC;
        while (count($codewords) < self::TOTAL_DATA_CODEWORDS) {
            $codewords[] = $pad;
            $pad = $pad === 0xEC ? 0x11 : 0xEC;
        }

        return $codewords;
    }

    /** @param list<int> $bits */
    private function appendBits(array &$bits, int $value, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    /** @param list<int> $data @return list<int> */
    private function reedSolomonRemainder(array $data, int $degree): array
    {
        $divisor = array_fill(0, $degree, 0);
        $divisor[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $divisor[$j] = $this->gfMultiply($divisor[$j], $root);
                if ($j + 1 < $degree) {
                    $divisor[$j] ^= $divisor[$j + 1];
                }
            }
            $root = $this->gfMultiply($root, 2);
        }

        $remainder = array_fill(0, $degree, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ $remainder[0];
            array_shift($remainder);
            $remainder[] = 0;
            for ($i = 0; $i < $degree; $i++) {
                $remainder[$i] ^= $this->gfMultiply($divisor[$i], $factor);
            }
        }

        return $remainder;
    }

    private function gfMultiply(int $x, int $y): int
    {
        $result = 0;
        for ($i = 7; $i >= 0; $i--) {
            $result = (($result << 1) ^ (($result >> 7) * 0x11D)) & 0xFF;
            $result ^= (($y >> $i) & 1) * $x;
        }

        return $result;
    }

    /** @param array<int, array<int, int|null>> $matrix @param array<int, array<int, bool>> $function */
    private function drawFunctionPatterns(array &$matrix, array &$function, int $mask): void
    {
        $this->drawFinderPattern($matrix, $function, 0, 0);
        $this->drawFinderPattern($matrix, $function, self::SIZE - 7, 0);
        $this->drawFinderPattern($matrix, $function, 0, self::SIZE - 7);

        for ($i = 8; $i < self::SIZE - 8; $i++) {
            $this->setFunctionModule($matrix, $function, $i, 6, $i % 2 === 0);
            $this->setFunctionModule($matrix, $function, 6, $i, $i % 2 === 0);
        }

        // Version 6 has one alignment pattern at (34, 34), keeping the center (20, 20) free for the logo.
        $this->drawAlignmentPattern($matrix, $function, 34, 34);
        $this->drawFormatBits($matrix, $function, $mask);
    }

    /** @param array<int, array<int, int|null>> $matrix @param array<int, array<int, bool>> $function */
    private function drawFinderPattern(array &$matrix, array &$function, int $left, int $top): void
    {
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $x = $left + $dx;
                $y = $top + $dy;
                if ($x < 0 || $x >= self::SIZE || $y < 0 || $y >= self::SIZE) {
                    continue;
                }
                $distance = max(abs($dx - 3), abs($dy - 3));
                $dark = $distance !== 2 && $distance !== 4;
                if ($dx === -1 || $dx === 7 || $dy === -1 || $dy === 7) {
                    $dark = false;
                }
                $this->setFunctionModule($matrix, $function, $x, $y, $dark);
            }
        }
    }

    /** @param array<int, array<int, int|null>> $matrix @param array<int, array<int, bool>> $function */
    private function drawAlignmentPattern(array &$matrix, array &$function, int $centerX, int $centerY): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $dark = max(abs($dx), abs($dy)) !== 1;
                $this->setFunctionModule($matrix, $function, $centerX + $dx, $centerY + $dy, $dark);
            }
        }
    }

    /** @param array<int, array<int, int|null>> $matrix @param array<int, array<int, bool>> $function */
    private function drawFormatBits(array &$matrix, array &$function, int $mask): void
    {
        // Error correction level Q is encoded as 11 (3) in the format information.
        $data = (0b11 << 3) | $mask;
        $remainder = $data;
        for ($i = 0; $i < 10; $i++) {
            $remainder = ($remainder << 1) ^ ((($remainder >> 9) & 1) * 0x537);
        }
        $format = (($data << 10) | $remainder) ^ 0x5412;
        $bit = fn (int $i): bool => (($format >> $i) & 1) !== 0;

        for ($i = 0; $i <= 5; $i++) {
            $this->setFunctionModule($matrix, $function, 8, $i, $bit($i));
        }
        $this->setFunctionModule($matrix, $function, 8, 7, $bit(6));
        $this->setFunctionModule($matrix, $function, 8, 8, $bit(7));
        $this->setFunctionModule($matrix, $function, 7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->setFunctionModule($matrix, $function, 14 - $i, 8, $bit($i));
        }

        for ($i = 0; $i < 8; $i++) {
            $this->setFunctionModule($matrix, $function, self::SIZE - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->setFunctionModule($matrix, $function, 8, self::SIZE - 15 + $i, $bit($i));
        }
        $this->setFunctionModule($matrix, $function, 8, self::SIZE - 8, true);
    }

    /** @param list<int> $bits @param array<int, array<int, int|null>> $matrix @param array<int, array<int, bool>> $function */
    private function placeData(array &$matrix, array $function, array $bits, int $mask): void
    {
        $bitIndex = 0;
        for ($right = self::SIZE - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vertical = 0; $vertical < self::SIZE; $vertical++) {
                $upward = (($right + 1) & 2) === 0;
                $y = $upward ? self::SIZE - 1 - $vertical : $vertical;
                for ($offset = 0; $offset < 2; $offset++) {
                    $x = $right - $offset;
                    if ($function[$y][$x]) {
                        continue;
                    }
                    $value = $bitIndex < count($bits) ? $bits[$bitIndex] : 0;
                    $bitIndex++;
                    if ($this->maskBit($mask, $x, $y)) {
                        $value ^= 1;
                    }
                    $matrix[$y][$x] = $value;
                }
            }
        }
    }

    private function maskBit(int $mask, int $x, int $y): bool
    {
        return match ($mask) {
            0 => (($y + $x) % 2) === 0,
            1 => ($y % 2) === 0,
            2 => ($x % 3) === 0,
            3 => (($y + $x) % 3) === 0,
            4 => ((intdiv($y, 2) + intdiv($x, 3)) % 2) === 0,
            5 => (($y * $x) % 2 + ($y * $x) % 3) === 0,
            6 => ((($y * $x) % 2 + ($y * $x) % 3) % 2) === 0,
            default => ((($y + $x) % 2 + ($y * $x) % 3) % 2) === 0,
        };
    }

    /** @param array<int, array<int, int|null>> $matrix */
    private function penaltyScore(array $matrix): int
    {
        $score = 0;
        $darkCount = 0;

        for ($y = 0; $y < self::SIZE; $y++) {
            $runRow = 1;
            $runCol = 1;
            for ($x = 0; $x < self::SIZE; $x++) {
                if ($matrix[$y][$x]) {
                    $darkCount++;
                }
                if ($x > 0) {
                    if ($matrix[$y][$x] === $matrix[$y][$x - 1]) {
                        $runRow++;
                        if ($runRow === 5) {
                            $score += 3;
                        } elseif ($runRow > 5) {
                            $score++;
                        }
                    } else {
                        $runRow = 1;
                    }
                    if ($matrix[$x][$y] === $matrix[$x - 1][$y]) {
                        $runCol++;
                        if ($runCol === 5) {
                            $score += 3;
                        } elseif ($runCol > 5) {
                            $score++;
                        }
                    } else {
                        $runCol = 1;
                    }
                }
                if ($x < self::SIZE - 1 && $y < self::SIZE - 1) {
                    $c = $matrix[$y][$x];
                    if ($c === $matrix[$y][$x + 1] && $c === $matrix[$y + 1][$x] && $c === $matrix[$y + 1][$x + 1]) {
                        $score += 3;
                    }
                }
            }
        }

        $total = self::SIZE * self::SIZE;
        $percent = ($darkCount * 100) / $total;
        $score += (int) (abs($percent - 50) / 5) * 10;

        return $score;
    }

    /** @param array<int, array<int, int|null>> $matrix @param array<int, array<int, bool>> $function */
    private function setFunctionModule(array &$matrix, array &$function, int $x, int $y, bool $dark): void
    {
        $matrix[$y][$x] = $dark ? 1 : 0;
        $function[$y][$x] = true;
    }
}
