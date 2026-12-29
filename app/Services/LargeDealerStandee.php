<?php

namespace App\Services;

use App\Models\Dealer;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

final class LargeDealerStandee
{
    private const FONT_DPI = 300;

    public function template(string $size, array $paper): ?array
    {
        $template = config('dealer-standee.templates.'.$size);
        $background = $template['background'] ?? '';
        if (! is_string($background) || ! preg_match('/^[a-z0-9_-]+\.jpe?g$/iD', $background)) {
            return null;
        }

        $path = resource_path('standee/templates/'.$background);
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }
        $image = @getimagesize($path);
        if (! $image || $image[2] !== IMAGETYPE_JPEG || ($image['channels'] ?? null) !== 3 || ($image['bits'] ?? null) !== 8
            || abs($image[0] - $image[1] * $paper['width_mm'] / $paper['height_mm']) > 1
            || $image[0] < ceil($paper['width_mm'] * $paper['min_dpi'] / 25.4)
            || $image[1] < ceil($paper['height_mm'] * $paper['min_dpi'] / 25.4)) {
            return null;
        }

        $slots = [];
        foreach (['qr', 'dealer_name', 'registration_url'] as $field) {
            $slot = $this->slot($template[$field] ?? null, $paper, $field === 'qr');
            if ($slot === null) {
                return null;
            }
            foreach ($slots as $existing) {
                if ($slot[0] < $existing[0] + $existing[2] && $existing[0] < $slot[0] + $slot[2]
                    && $slot[1] < $existing[1] + $existing[3] && $existing[1] < $slot[1] + $slot[3]) {
                    return null;
                }
            }
            $slots[$field] = $slot;
        }

        return ['path' => $path, 'pixels' => [$image[0], $image[1]], ...$slots];
    }

    public function pdf(Dealer $dealer, string $url, array $paper, array $template): string
    {
        $width = $this->points($paper['width_mm']);
        $height = $this->points($paper['height_mm']);
        $background = @file_get_contents($template['path']);
        abort_if($background === false || ! str_ends_with($background, "\xff\xd9"), 409, 'Chờ cập nhật mẫu in.');
        [$pixelsWide, $pixelsHigh] = $template['pixels'];
        $name = $this->label($dealer->name, $template['dealer_name'], $height, 'DealerName');
        $link = $this->label($url, $template['registration_url'], $height, 'RegistrationUrl');
        $content = sprintf("q %.3F 0 0 %.3F 0 0 cm /Background Do Q\n", $width, $height)
            .$name['content'].$link['content'].$this->qr($url, $template['qr'], $height);
        [$x, $y, $w, $h] = $this->rectangle($template['registration_url'], $height);
        $linkRect = sprintf('%.3F %.3F %.3F %.3F', $x, $y, $x + $w, $y + $h);

        return StandeePdf::build([
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.3F %.3F] ', $width, $height)
                .'/Resources << /XObject << /Background 4 0 R /DealerName 7 0 R /RegistrationUrl 8 0 R >> >> /Contents 5 0 R /Annots [6 0 R] >>',
            $this->stream($background, "/Type /XObject /Subtype /Image /Width $pixelsWide /Height $pixelsHigh /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode "),
            $this->stream($content),
            '<< /Type /Annot /Subtype /Link /Rect ['.$linkRect.'] /Border [0 0 0] /A << /S /URI /URI <'.bin2hex($url).'> >> >>',
            $name['object'],
            $link['object'],
        ]);
    }

    private function slot(mixed $slot, array $paper, bool $qr): ?array
    {
        if (! is_array($slot) || ! array_is_list($slot) || count($slot) !== ($qr ? 4 : 5)) {
            return null;
        }
        foreach ($slot as $value) {
            if (! (is_int($value) || is_float($value)) || ! is_finite($value)) {
                return null;
            }
        }
        [$x, $y, $w, $h] = $slot;
        if (min($x, $y) < 0 || min($w, $h) <= 0 || $x + $w > $paper['width_mm'] || $y + $h > $paper['height_mm']
            || ($qr && ((float) $w !== (float) $h || $w < 30)) || (! $qr && ($slot[4] < 1 || $slot[4] > 200))) {
            return null;
        }

        return $slot;
    }

    private function qr(string $url, array $slot, float $height): string
    {
        $matrix = Encoder::encode($url, ErrorCorrectionLevel::L())->getMatrix();
        $quiet = 4;
        $modules = $matrix->getWidth() + 2 * $quiet;
        [$x, $y, $side] = $this->rectangle($slot, $height);
        $module = $side / $modules;

        $content = sprintf("q %.6F 0 0 %.6F %.3F %.3F cm 1 g 0 0 %d %d re f 0 g\n", $module, $module, $x, $y, $modules, $modules);
        for ($row = 0; $row < $matrix->getHeight(); $row++) {
            for ($col = 0; $col < $matrix->getWidth(); $col++) {
                if ($matrix->get($col, $row) === 1) {
                    $content .= ($col + $quiet).' '.($modules - $quiet - $row - 1)." 1 1 re\n";
                }
            }
        }

        return $content."f Q\n";
    }

    private function label(string $text, array $slot, float $height, string $resource): array
    {
        [$x, $y, $w, $h] = $this->rectangle($slot, $height);
        $scale = self::FONT_DPI / 72;
        $font = resource_path('fonts/standee/Roboto-Light.ttf');
        $text = preg_replace('/[\x00-\x1f\x7f]/u', ' ', $text);
        // Fit the full value in its approved box, using the A4 font with Vietnamese glyphs.
        $size = $slot[4] * $scale * 0.75;
        $box = imagettfbbox($size, 0, $font, $text);
        $size *= min(1, $w * $scale / max(1, $box[2] - $box[0] + 2), $h * $scale / max(1, $box[1] - $box[7] + 2));
        $box = imagettfbbox($size, 0, $font, $text);
        $pixelsWide = max(1, $box[2] - $box[0] + 2);
        $pixelsHigh = max(1, $box[1] - $box[7] + 2);
        $image = imagecreatetruecolor($pixelsWide, $pixelsHigh);
        imagefill($image, 0, 0, 0xFFFFFF);
        imagettftext($image, $size, 0, 1 - $box[0], 1 - $box[7], 0, $font, $text);

        // A monochrome PDF stencil lets the approved artwork show through around the text.
        $bitmap = '';
        for ($row = 0; $row < $pixelsHigh; $row++) {
            for ($col = 0; $col < $pixelsWide; $col += 8) {
                $byte = 0;
                for ($bit = 0; $bit < 8 && $col + $bit < $pixelsWide; $bit++) {
                    if ((imagecolorat($image, $col + $bit, $row) & 255) < 128) {
                        $byte |= 128 >> $bit;
                    }
                }
                $bitmap .= chr($byte);
            }
        }

        $labelWidth = $pixelsWide / $scale;
        $labelHeight = $pixelsHigh / $scale;

        return [
            'object' => $this->stream(gzcompress($bitmap), "/Type /XObject /Subtype /Image /Width $pixelsWide /Height $pixelsHigh /ImageMask true /BitsPerComponent 1 /Decode [1 0] /Filter /FlateDecode "),
            'content' => sprintf("q 0 g %.3F 0 0 %.3F %.3F %.3F cm /%s Do Q\n", $labelWidth, $labelHeight,
                $x + ($w - $labelWidth) / 2, $y + ($h - $labelHeight) / 2, $resource),
        ];
    }

    private function rectangle(array $slot, float $height): array
    {
        [$x, $y, $w, $h] = array_map($this->points(...), $slot);

        return [$x, $height - $y - $h, $w, $h];
    }

    private function points(float $mm): float
    {
        return $mm * 72 / 25.4;
    }

    private function stream(string $content, string $dictionary = ''): string
    {
        return '<< '.$dictionary.'/Length '.strlen($content).">>\nstream\n".$content."\nendstream";
    }
}
