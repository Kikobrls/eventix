<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * Minimal QR Code encoder (byte mode, error correction level L, versions 1-9).
 * Pure PHP, no external dependency. Outputs SVG or PNG.
 */
final class QrCode
{
    private const DATA_CODEWORDS = [1 => 19, 2 => 34, 3 => 55, 4 => 80, 5 => 108, 6 => 136, 7 => 156, 8 => 194, 9 => 232];
    private const ECC_CODEWORDS = [1 => 7, 2 => 10, 3 => 15, 4 => 20, 5 => 26, 6 => 18, 7 => 20, 8 => 24, 9 => 30];
    private const ECC_BLOCKS = [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 2, 7 => 2, 8 => 2, 9 => 2];
    private const ALIGNMENT = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
    ];

    private int $version;
    private int $size;
    private array $modules = [];
    private array $isFunction = [];

    private function __construct(int $version)
    {
        $this->version = $version;
        $this->size = 17 + 4 * $version;
    }

    public static function render(string $text): self
    {
        $qr = new self(self::pickVersion($text));
        $qr->encode($text);
        return $qr;
    }

    private static function pickVersion(string $text): int
    {
        $length = strlen($text);
        foreach (self::DATA_CODEWORDS as $version => $codewords) {
            $header = 4 + ($version <= 9 ? 8 : 16);
            $capacityBits = $codewords * 8;
            if ($header + $length * 8 <= $capacityBits) {
                return $version;
            }
        }
        throw new RuntimeException('Data terlalu panjang untuk QR Code.');
    }

    private function encode(string $text): void
    {
        $data = $this->buildCodewords($text);

        for ($i = 0; $i < $this->size; $i++) {
            $this->modules[$i] = array_fill(0, $this->size, false);
            $this->isFunction[$i] = array_fill(0, $this->size, false);
        }

        $this->drawFunctionPatterns();
        $this->drawCodewords($data);

        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $this->applyMask($mask);
            $this->drawFormatBits($mask);
            $penalty = $this->penalty();
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
            }
            $this->applyMask($mask);
        }

        $this->applyMask($bestMask);
        $this->drawFormatBits($bestMask);
        if ($this->version >= 7) {
            $this->drawVersionBits();
        }
    }

    private function buildCodewords(string $text): array
    {
        $bits = [];
        $push = static function (int $value, int $length) use (&$bits): void {
            for ($i = $length - 1; $i >= 0; $i--) {
                $bits[] = ($value >> $i) & 1;
            }
        };

        $push(0b0100, 4);
        $push(strlen($text), 8);
        foreach (str_split($text) as $char) {
            $push(ord($char), 8);
        }

        $capacities = self::DATA_CODEWORDS[$this->version] * 8;
        $terminator = min(4, $capacities - count($bits));
        for ($i = 0; $i < $terminator; $i++) {
            $bits[] = 0;
        }
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $codewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) {
                $byte = ($byte << 1) | $bits[$i + $j];
            }
            $codewords[] = $byte;
        }

        $pads = [0xEC, 0x11];
        $index = 0;
        while (count($codewords) < self::DATA_CODEWORDS[$this->version]) {
            $codewords[] = $pads[$index % 2];
            $index++;
        }

        return $this->interleave($codewords);
    }

    private function interleave(array $dataCodewords): array
    {
        $blockCount = self::ECC_BLOCKS[$this->version];
        $eccLength = self::ECC_CODEWORDS[$this->version];
        $dataLength = intdiv(count($dataCodewords), $blockCount);

        $blocks = [];
        $eccBlocks = [];
        for ($b = 0; $b < $blockCount; $b++) {
            $block = array_slice($dataCodewords, $b * $dataLength, $dataLength);
            $blocks[] = $block;
            $eccBlocks[] = $this->reedSolomon($block, $eccLength);
        }

        $result = [];
        for ($i = 0; $i < $dataLength; $i++) {
            foreach ($blocks as $block) {
                $result[] = $block[$i];
            }
        }
        for ($i = 0; $i < $eccLength; $i++) {
            foreach ($eccBlocks as $block) {
                $result[] = $block[$i];
            }
        }

        return $result;
    }

    private function reedSolomon(array $data, int $eccLength): array
    {
        $generator = [1];
        for ($i = 0; $i < $eccLength; $i++) {
            $next = array_fill(0, count($generator) + 1, 0);
            foreach ($generator as $j => $coefficient) {
                $next[$j] ^= $coefficient;
                $next[$j + 1] ^= self::gfMultiply($coefficient, self::gfPow(2, $i));
            }
            $generator = $next;
        }

        $remainder = array_merge($data, array_fill(0, $eccLength, 0));
        for ($i = 0; $i < count($data); $i++) {
            $factor = $remainder[$i];
            if ($factor === 0) {
                continue;
            }
            for ($j = 0; $j < count($generator); $j++) {
                $remainder[$i + $j] ^= self::gfMultiply($generator[$j], $factor);
            }
        }

        return array_slice($remainder, count($data));
    }

    private static function gfPow(int $base, int $exponent): int
    {
        $result = 1;
        for ($i = 0; $i < $exponent; $i++) {
            $result = self::gfMultiply($result, $base);
        }
        return $result;
    }

    private static function gfMultiply(int $a, int $b): int
    {
        $result = 0;
        for ($i = 7; $i >= 0; $i--) {
            $result = ($result << 1) ^ (($result >> 7) * 0x11D);
            $result &= 0xFF;
            if ((($b >> $i) & 1) === 1) {
                $result ^= $a;
            }
        }
        return $result;
    }

    private function drawFunctionPatterns(): void
    {
        for ($i = 0; $i < $this->size; $i++) {
            $this->setFunction($i, 6, $i % 2 === 0);
            $this->setFunction(6, $i, $i % 2 === 0);
        }

        $this->drawFinder(0, 0);
        $this->drawFinder($this->size - 7, 0);
        $this->drawFinder(0, $this->size - 7);

        $positions = self::ALIGNMENT[$this->version];
        $max = count($positions) - 1;
        foreach ($positions as $rowIndex => $row) {
            foreach ($positions as $colIndex => $col) {
                $corner = ($rowIndex === 0 && $colIndex === 0)
                    || ($rowIndex === 0 && $colIndex === $max)
                    || ($rowIndex === $max && $colIndex === 0);
                if ($corner) {
                    continue;
                }
                $this->drawAlignment($row, $col);
            }
        }

        $this->drawFormatBits(0);
        if ($this->version >= 7) {
            $this->drawVersionBits();
        }
    }

    private function drawFinder(int $row, int $col): void
    {
        for ($r = -1; $r <= 7; $r++) {
            for ($c = -1; $c <= 7; $c++) {
                $rr = $row + $r;
                $cc = $col + $c;
                if ($rr < 0 || $rr >= $this->size || $cc < 0 || $cc >= $this->size) {
                    continue;
                }
                $dark = $r >= 0 && $r <= 6 && $c >= 0 && $c <= 6
                    && (($r === 0 || $r === 6 || $c === 0 || $c === 6) || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4));
                $this->setFunction($rr, $cc, $dark);
            }
        }
    }

    private function drawAlignment(int $row, int $col): void
    {
        for ($r = -2; $r <= 2; $r++) {
            for ($c = -2; $c <= 2; $c++) {
                $dark = max(abs($r), abs($c)) !== 1;
                $this->setFunction($row + $r, $col + $c, $dark);
            }
        }
    }

    private function drawFormatBits(int $mask): void
    {
        $data = (0b01 << 3) | $mask;
        $remainder = $data << 10;
        for ($i = 14; $i >= 10; $i--) {
            if ((($remainder >> $i) & 1) === 1) {
                $remainder ^= 0x537 << ($i - 10);
            }
        }
        $bits = (($data << 10) | $remainder) ^ 0x5412;

        $get = static fn (int $i): bool => (($bits >> $i) & 1) === 1;

        for ($i = 0; $i <= 5; $i++) {
            $this->setFunction($i, 8, $get($i));
        }
        $this->setFunction(7, 8, $get(6));
        $this->setFunction(8, 8, $get(7));
        $this->setFunction(8, 7, $get(8));
        for ($i = 9; $i < 15; $i++) {
            $this->setFunction(8, 14 - $i, $get($i));
        }

        for ($i = 0; $i < 8; $i++) {
            $this->setFunction(8, $this->size - 1 - $i, $get($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->setFunction($this->size - 15 + $i, 8, $get($i));
        }
        $this->setFunction($this->size - 8, 8, true);
    }

    private function drawVersionBits(): void
    {
        $remainder = $this->version;
        for ($i = 0; $i < 12; $i++) {
            $remainder = ($remainder << 1) ^ ((($remainder >> 11) & 1) * 0x1F25);
        }
        $bits = ($this->version << 12) | $remainder;

        for ($i = 0; $i < 18; $i++) {
            $bit = (($bits >> $i) & 1) === 1;
            $a = $this->size - 11 + ($i % 3);
            $b = intdiv($i, 3);
            $this->setFunction($b, $a, $bit);
            $this->setFunction($a, $b, $bit);
        }
    }

    private function drawCodewords(array $codewords): void
    {
        $dataBits = [];
        foreach ($codewords as $codeword) {
            for ($i = 7; $i >= 0; $i--) {
                $dataBits[] = (($codeword >> $i) & 1) === 1;
            }
        }

        $index = 0;
        $total = count($dataBits);
        for ($right = $this->size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $this->size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $col = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $row = $upward ? $this->size - 1 - $vert : $vert;
                    if (!$this->isFunction[$row][$col] && $index < $total) {
                        $this->modules[$row][$col] = $dataBits[$index];
                        $index++;
                    }
                }
            }
        }
    }

    private function applyMask(int $mask): void
    {
        for ($row = 0; $row < $this->size; $row++) {
            for ($col = 0; $col < $this->size; $col++) {
                if ($this->isFunction[$row][$col]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($row + $col) % 2 === 0,
                    1 => $row % 2 === 0,
                    2 => $col % 3 === 0,
                    3 => ($row + $col) % 3 === 0,
                    4 => (intdiv($row, 2) + intdiv($col, 3)) % 2 === 0,
                    5 => (($row * $col) % 2) + (($row * $col) % 3) === 0,
                    6 => ((($row * $col) % 2) + (($row * $col) % 3)) % 2 === 0,
                    7 => ((($row + $col) % 2) + (($row * $col) % 3)) % 2 === 0,
                };
                if ($invert) {
                    $this->modules[$row][$col] = !$this->modules[$row][$col];
                }
            }
        }
    }

    private function penalty(): int
    {
        $score = 0;
        for ($row = 0; $row < $this->size; $row++) {
            $run = 1;
            for ($col = 1; $col < $this->size; $col++) {
                if ($this->modules[$row][$col] === $this->modules[$row][$col - 1]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $score += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            if ($run >= 5) {
                $score += 3 + ($run - 5);
            }
        }
        for ($col = 0; $col < $this->size; $col++) {
            $run = 1;
            for ($row = 1; $row < $this->size; $row++) {
                if ($this->modules[$row][$col] === $this->modules[$row - 1][$col]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $score += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            if ($run >= 5) {
                $score += 3 + ($run - 5);
            }
        }
        for ($row = 0; $row < $this->size - 1; $row++) {
            for ($col = 0; $col < $this->size - 1; $col++) {
                $value = $this->modules[$row][$col];
                if ($value === $this->modules[$row][$col + 1]
                    && $value === $this->modules[$row + 1][$col]
                    && $value === $this->modules[$row + 1][$col + 1]) {
                    $score += 3;
                }
            }
        }
        $dark = 0;
        foreach ($this->modules as $row) {
            $dark += count(array_filter($row));
        }
        $total = $this->size * $this->size;
        $percent = ($dark * 100) / $total;
        $score += (int) (abs($percent - 50) / 5) * 10;

        return $score;
    }

    private function setFunction(int $row, int $col, bool $dark): void
    {
        if ($row < 0 || $row >= $this->size || $col < 0 || $col >= $this->size) {
            return;
        }
        $this->modules[$row][$col] = $dark;
        $this->isFunction[$row][$col] = true;
    }

    public function svg(int $scale = 6, int $quiet = 4): string
    {
        $dimension = $this->size + $quiet * 2;
        $width = $dimension * $scale;
        $paths = [];
        for ($row = 0; $row < $this->size; $row++) {
            for ($col = 0; $col < $this->size; $col++) {
                if ($this->modules[$row][$col]) {
                    $x = ($col + $quiet) * $scale;
                    $y = ($row + $quiet) * $scale;
                    $paths[] = 'M' . $x . ' ' . $y . 'h' . $scale . 'v' . $scale . 'h-' . $scale . 'z';
                }
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $width . '" viewBox="0 0 ' . $width . ' ' . $width . '" shape-rendering="crispEdges">'
            . '<rect width="100%" height="100%" fill="#ffffff"/>'
            . '<path d="' . implode('', $paths) . '" fill="#111111"/></svg>';
    }

    public function png(int $scale = 8, int $quiet = 4): string
    {
        $dimension = $this->size + $quiet * 2;
        $pixels = $dimension * $scale;
        $image = imagecreatetruecolor($pixels, $pixels);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 17, 17, 17);
        imagefilledrectangle($image, 0, 0, $pixels, $pixels, $white);
        for ($row = 0; $row < $this->size; $row++) {
            for ($col = 0; $col < $this->size; $col++) {
                if ($this->modules[$row][$col]) {
                    $x = ($col + $quiet) * $scale;
                    $y = ($row + $quiet) * $scale;
                    imagefilledrectangle($image, $x, $y, $x + $scale - 1, $y + $scale - 1, $black);
                }
            }
        }
        ob_start();
        imagepng($image);
        $data = (string) ob_get_clean();
        imagedestroy($image);
        return $data;
    }
}
