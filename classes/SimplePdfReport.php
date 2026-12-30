<?php
declare(strict_types=1);

class SimplePdfReport
{
    private array $pages = [];
    private float $pageWidth = 595.28;  // A4 width (pt)
    private float $pageHeight = 841.89; // A4 height (pt)

    private function escapeText(string $text): string
    {
        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            $converted = preg_replace('/[^\x20-\x7E]/', ' ', $text);
        }
        $converted = str_replace('\\', '\\\\', $converted);
        $converted = str_replace('(', '\\(', $converted);
        $converted = str_replace(')', '\\)', $converted);
        return $converted;
    }

    private function truncate(string $text, int $maxLen): string
    {
        $text = preg_replace('/\s+/', ' ', trim($text));
        if (strlen($text) <= $maxLen) {
            return $text;
        }
        return substr($text, 0, $maxLen - 3) . '...';
    }

    private function cmdText(float $x, float $y, string $text, string $font = 'F1', float $size = 10, string $rgb = '0.06 0.09 0.16'): string
    {
        return sprintf(
            "q %s rg BT /%s %.1f Tf %.2f %.2f Td (%s) Tj ET Q
",
            $rgb,
            $font,
            $size,
            $x,
            $y,
            $this->escapeText($text)
        );
    }

    private function cmdRect(float $x, float $y, float $w, float $h, string $rgb): string
    {
        return sprintf("q %s rg %.2f %.2f %.2f %.2f re f Q
", $rgb, $x, $y, $w, $h);
    }

    private function cmdLine(float $x1, float $y1, float $x2, float $y2, string $rgb = '0.88 0.91 0.94', float $lw = 0.7): string
    {
        return sprintf("q %s RG %.2f w %.2f %.2f m %.2f %.2f l S Q
", $rgb, $lw, $x1, $y1, $x2, $y2);
    }

    public function buildMonthlyReport(array $user, int $bulan, int $tahun, array $laporan): string
    {
        $namaBulan = NAMA_BULAN[$bulan] ?? (string)$bulan;
        $ringkasan = $laporan['ringkasan'];
        $transaksi = $laporan['transaksi'];

        $margin = 40.0;
        $contentW = $this->pageWidth - ($margin * 2);
        $stream = '';
        $y = $this->pageHeight - 40.0;

        // Header banner
        $stream .= $this->cmdRect($margin, $y - 62, $contentW, 62, '0.06 0.46 0.43');
        $stream .= $this->cmdText($margin + 18, $y - 28, 'FINARA - Laporan Keuangan Bulanan', 'F2', 16, '1 1 1');
        $stream .= $this->cmdText(
            $margin + 18,
            $y - 47,
            'Periode: ' . $namaBulan . ' ' . $tahun . '  |  Nama: ' . $user['nama'] . ' (' . label_profil($user['profil']) . ')',
            'F1',
            9.5,
            '0.85 0.96 0.95'
        );
        $y -= 82;

        // 3 Kotak Ringkasan
        $boxW = ($contentW - 16) / 3;
        $boxes = [
            ['Total Pemasukan', rupiah($ringkasan['total_pemasukan']), '0.02 0.47 0.34'],
            ['Total Pengeluaran', rupiah($ringkasan['total_pengeluaran']), '0.73 0.11 0.11'],
            ['Sisa Saldo', rupiah($ringkasan['sisa_saldo']), '0.06 0.46 0.43'],
        ];
        foreach ($boxes as $idx => $b) {
            $bx = $margin + ($idx * ($boxW + 8));
            $stream .= $this->cmdRect($bx, $y - 48, $boxW, 48, '0.96 0.97 0.98');
            $stream .= $this->cmdLine($bx, $y - 48, $bx + $boxW, $y - 48, '0.85 0.89 0.93', 0.8);
            $stream .= $this->cmdText($bx + 12, $y - 18, $b[0], 'F1', 8.5, '0.28 0.33 0.41');
            $stream .= $this->cmdText($bx + 12, $y - 36, $b[1], 'F2', 12.5, $b[2]);
        }
        $y -= 70;

        // Judul tabel transaksi
        $stream .= $this->cmdText($margin, $y, 'Rincian Transaksi (' . count($transaksi) . ' item)', 'F2', 11, '0.06 0.09 0.16');
        $y -= 16;

        $drawHeader = function () use (&$stream, $margin, &$y, $contentW): void {
            $stream .= $this->cmdRect($margin, $y - 18, $contentW, 20, '0.92 0.94 0.96');
            $stream .= $this->cmdText($margin + 6, $y - 12, 'Tanggal', 'F2', 8.5, '0.20 0.25 0.33');
            $stream .= $this->cmdText($margin + 78, $y - 12, 'Kategori', 'F2', 8.5, '0.20 0.25 0.33');
            $stream .= $this->cmdText($margin + 190, $y - 12, 'Jenis', 'F2', 8.5, '0.20 0.25 0.33');
            $stream .= $this->cmdText($margin + 266, $y - 12, 'Catatan', 'F2', 8.5, '0.20 0.25 0.33');
            $stream .= $this->cmdText($margin + 426, $y - 12, 'Nominal', 'F2', 8.5, '0.20 0.25 0.33');
            $y -= 24;
        };

        $drawHeader();

        if (empty($transaksi)) {
            $stream .= $this->cmdText($margin + 6, $y - 8, 'Belum ada transaksi tercatat pada periode ini.', 'F1', 9, '0.39 0.45 0.55');
        } else {
            foreach ($transaksi as $i => $row) {
                if ($y < 60) {
                    $stream .= $this->cmdText($margin, 28, 'Dicetak dari FINARA pada ' . date('d/m/Y H:i') . ' WIB', 'F1', 8, '0.45 0.50 0.58');
                    $this->pages[] = $stream;
                    $stream = '';
                    $y = $this->pageHeight - 50;
                    $drawHeader();
                }

                if ($i % 2 === 1) {
                    $stream .= $this->cmdRect($margin, $y - 11, $contentW, 18, '0.98 0.99 1.00');
                }
                $jenisColor = $row['jenis'] === 'PEMASUKAN' ? '0.02 0.47 0.34' : '0.73 0.11 0.11';
                $sign = $row['jenis'] === 'PEMASUKAN' ? '+ ' : '- ';
                $stream .= $this->cmdText($margin + 6, $y - 6, date('d/m/Y', strtotime($row['tanggal'])), 'F1', 8.3);
                $stream .= $this->cmdText($margin + 78, $y - 6, $this->truncate($row['nama_kategori'], 21), 'F1', 8.3);
                $stream .= $this->cmdText($margin + 190, $y - 6, $row['jenis'], 'F2', 7.8, $jenisColor);
                $stream .= $this->cmdText($margin + 266, $y - 6, $this->truncate((string)($row['catatan'] ?? '-'), 30), 'F1', 8.2, '0.28 0.33 0.41');
                $stream .= $this->cmdText($margin + 426, $y - 6, $sign . rupiah((float)$row['jumlah']), 'F2', 8.3, $jenisColor);
                $stream .= $this->cmdLine($margin, $y - 11, $margin + $contentW, $y - 11, '0.91 0.93 0.96', 0.4);
                $y -= 18;
            }
        }

        $stream .= $this->cmdText($margin, 28, 'Dicetak dari FINARA (' . APP_FULL_NAME . ') - ' . date('d/m/Y H:i') . ' WIB', 'F1', 7.8, '0.45 0.50 0.58');
        $this->pages[] = $stream;

        return $this->compile();
    }

    private function compile(): string
    {
        $objects = [];
        $addObj = function (string $body) use (&$objects): int {
            $objects[] = $body;
            return count($objects);
        };

        $catalogId = $addObj('');
        $pagesId = $addObj('');
        $font1Id = $addObj('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>');
        $font2Id = $addObj('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>');

        $pageIds = [];
        foreach ($this->pages as $stream) {
            $contentId = $addObj("<< /Length " . strlen($stream) . " >>
stream
" . $stream . "endstream");
            $pageId = $addObj(sprintf(
                '<< /Type /Page /Parent %d 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 %d 0 R /F2 %d 0 R >> >> /Contents %d 0 R >>',
                $pagesId,
                $this->pageWidth,
                $this->pageHeight,
                $font1Id,
                $font2Id,
                $contentId
            ));
            $pageIds[] = $pageId;
        }

        $kids = implode(' ', array_map(fn($id) => $id . ' 0 R', $pageIds));
        $objects[$pagesId - 1] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', $kids, count($pageIds));
        $objects[$catalogId - 1] = sprintf('<< /Type /Catalog /Pages %d 0 R >>', $pagesId);

        $pdf = "%PDF-1.4
";
        $offsets = [0];
        foreach ($objects as $index => $body) {
            $offsets[] = strlen($pdf);
            $objNum = $index + 1;
            $pdf .= $objNum . " 0 obj
" . $body . "
endobj
";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref
0 " . (count($objects) + 1) . "
";
        $pdf .= "0000000000 65535 f 
";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n 
", $offsets[$i]);
        }
        $pdf .= "trailer
<< /Size " . (count($objects) + 1) . " /Root {$catalogId} 0 R >>
";
        $pdf .= "startxref
{$xrefOffset}
%%EOF";

        return $pdf;
    }
}
