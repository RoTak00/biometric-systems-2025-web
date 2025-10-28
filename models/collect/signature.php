<?php

class CollectSignatureModel extends BaseModel
{
    public function renderSignaturePng(array $data, string $outPath, int $outW = 1024, int $outH = 512, int $pad = 20): void
    {
        if (!extension_loaded('gd')) {
            throw new RuntimeException('GD extension not available');
        }

        // Collect all points across all samples/strokes
        $strokes = [];
        if (!empty($data['samples']) && is_array($data['samples'])) {
            foreach ($data['samples'] as $sample) {
                if (empty($sample['strokes']) || !is_array($sample['strokes']))
                    continue;
                foreach ($sample['strokes'] as $s) {
                    if (empty($s['points']) || !is_array($s['points']))
                        continue;
                    $strokes[] = [
                        'points' => $s['points'],
                        'width' => isset($s['width']) ? (float) $s['width'] : 2.0
                    ];
                }
            }
        }

        // If nothing to draw, create a blank white canvas
        $img = imagecreatetruecolor($outW, $outH);
        if (!$img) {
            throw new RuntimeException('Failed to create image');
        }
        imagealphablending($img, true);
        imagesavealpha($img, false);

        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);

        // White background
        imagefilledrectangle($img, 0, 0, $outW, $outH, $white);

        if (empty($strokes)) {
            // Nothing to draw: just save blank
            if (!imagepng($img, $outPath)) {
                imagedestroy($img);
                throw new RuntimeException('Failed to write PNG');
            }
            imagedestroy($img);
            return;
        }

        // Compute bounds of all points to scale nicely into output canvas
        $minX = PHP_FLOAT_MAX;
        $minY = PHP_FLOAT_MAX;
        $maxX = -PHP_FLOAT_MAX;
        $maxY = -PHP_FLOAT_MAX;

        foreach ($strokes as $s) {
            foreach ($s['points'] as $p) {
                if (!isset($p['x'], $p['y']))
                    continue;
                $x = (float) $p['x'];
                $y = (float) $p['y'];
                if ($x < $minX)
                    $minX = $x;
                if ($y < $minY)
                    $minY = $y;
                if ($x > $maxX)
                    $maxX = $x;
                if ($y > $maxY)
                    $maxY = $y;
            }
        }

        // Handle degenerate cases
        if (!is_finite($minX) || !is_finite($minY) || !is_finite($maxX) || !is_finite($maxY)) {
            // No valid points, save blank
            if (!imagepng($img, $outPath)) {
                imagedestroy($img);
                throw new RuntimeException('Failed to write PNG');
            }
            imagedestroy($img);
            return;
        }

        $w = max(1.0, $maxX - $minX);
        $h = max(1.0, $maxY - $minY);

        $scaleX = ($outW - 2 * $pad) / $w;
        $scaleY = ($outH - 2 * $pad) / $h;
        $scale = max(1e-6, min($scaleX, $scaleY)); // uniform scale to preserve aspect

        $offsetX = $pad + (-$minX) * $scale + (($outW - 2 * $pad) - $w * $scale) / 2;
        $offsetY = $pad + (-$minY) * $scale + (($outH - 2 * $pad) - $h * $scale) / 2;

        // Draw each stroke as polyline (GD lacks quadratic curves, but line segments look good at this resolution)
        foreach ($strokes as $s) {
            $points = $s['points'];
            if (count($points) === 1) {
                $px = (int) round($points[0]['x'] * $scale + $offsetX);
                $py = (int) round($points[0]['y'] * $scale + $offsetY);
                $r = max(1, (int) round($s['width'] * $scale / 2)); // dot radius
                imagefilledellipse($img, $px, $py, 2 * $r, 2 * $r, $black);
                continue;
            }

            // Set thickness per stroke (scaled)
            $thick = max(1, (int) round(($s['width'] ?? 2.0) * $scale));
            imagesetthickness($img, $thick);

            for ($i = 1, $n = count($points); $i < $n; $i++) {
                $a = $points[$i - 1];
                $b = $points[$i];
                if (!isset($a['x'], $a['y'], $b['x'], $b['y']))
                    continue;

                $x1 = (int) round($a['x'] * $scale + $offsetX);
                $y1 = (int) round($a['y'] * $scale + $offsetY);
                $x2 = (int) round($b['x'] * $scale + $offsetX);
                $y2 = (int) round($b['y'] * $scale + $offsetY);

                imageline($img, $x1, $y1, $x2, $y2, $black);
            }
        }

        // Save
        if (!imagepng($img, $outPath)) {
            imagedestroy($img);
            throw new RuntimeException('Failed to write PNG');
        }
        imagedestroy($img);
    }

    public function isMobileUA(?string $ua = null): bool
    {
        $ua = $ua ?? ($_SERVER['HTTP_USER_AGENT'] ?? '');
        // Simple, conservative mobile check
        return (bool) preg_match('/Android|iPhone|iPad|iPod|Mobile|Silk|Kindle|Opera Mini|IEMobile/i', $ua);
    }

    public function makeMobileLink(string $guid, int $ttlSeconds = 3600): string
    {
        global $MOBILE_LINK_SECRET;

        $exp = time() + $ttlSeconds;
        $base = $guid . '|' . $exp;
        $sig = hash_hmac('sha256', $base, $MOBILE_LINK_SECRET);
        // Absolute URL to the same index route with unlock params
        $url = $this->url->link('collect/signature', 'guid=' . $guid . '&m=1&exp=' . $exp . '&sig=' . $sig);
        return $url;
    }

    public function isValidMobileUnlock(?string $guid, ?string $exp, ?string $sig): bool
    {
        global $MOBILE_LINK_SECRET;

        if (!$guid || !$exp || !$sig)
            return false;
        if (!preg_match('/^[a-f0-9]{32}$/i', $guid))
            return false;
        if (!ctype_digit($exp) || (int) $exp < time())
            return false;

        $expected = hash_hmac('sha256', $guid . '|' . $exp, $MOBILE_LINK_SECRET);
        // timing-safe compare
        return hash_equals($expected, $sig);
    }
}