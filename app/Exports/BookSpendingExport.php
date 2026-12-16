<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class BookSpendingExport implements WithMultipleSheets
{
    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function sheets(): array
    {
        return [
            new BookSpendingSummarySheet($this->data),
            new BooksExport(
                null,
                $this->data['year'] ?? null,
                null,
                null,
                null
            ),
        ];
    }
}

class BookSpendingSummarySheet implements FromArray, WithCustomStartCell, WithEvents, WithTitle
{
    protected array $data;
    protected int $summaryStartRow = 10;
    protected int $summaryHeaderRow = 9;
    protected int $titlesHeaderRow = 12;
    protected int $titlesDataStartRow = 13;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function title(): string
    {
        return 'Rekap Penyerapan Belanja';
    }

    public function startCell(): string
    {
        return 'A' . $this->summaryHeaderRow;
    }

    public function array(): array
    {
        $rows = [];

        // Section A header: Rekap Penyerapan per Tahun & Sumber Dana
        $rows[] = ['NO', 'TAHUN PENGADAAN', 'SUMBER DANA / ANGGARAN', 'JUMLAH JUDUL UNIK', 'TOTAL EKSEMPLAR (UNIT)', 'TOTAL PENYERAPAN (RP)', 'PROPORSI (%)', 'KETERANGAN'];

        $totalUnits = max(1, (int) ($this->data['totalUnits'] ?? 0));
        $byYearFunding = $this->data['byYearFunding'];
        $idx = 1;
        foreach ($byYearFunding as $item) {
            $pct = round(($item['units'] / $totalUnits) * 100, 1);
            $rows[] = [
                $idx++,
                (string) $item['year'],
                $item['funding_source'],
                (int) $item['unique_titles'],
                (int) $item['units'],
                (float) $item['total_cost'],
                $pct . '%',
                $item['total_cost'] > 0 ? 'Terealisasi (Bernilai)' : 'Harga satuan belum terisi / Hibah',
            ];
        }

        // Grand Total for Section A
        $sumStart = $this->summaryStartRow;
        $sumEnd = $sumStart + max(0, count($byYearFunding) - 1);
        $rows[] = [
            '',
            'TOTAL PENYERAPAN',
            '',
            count($byYearFunding) > 0 ? (int) $this->data['uniqueTitles'] : 0,
            count($byYearFunding) > 0 ? "=SUM(E{$sumStart}:E{$sumEnd})" : 0,
            count($byYearFunding) > 0 ? "=SUM(F{$sumStart}:F{$sumEnd})" : 0,
            '100%',
            '',
        ];

        // Spacer rows before Section B
        $rows[] = [''];
        $rows[] = ['REKAPITULASI PENYERAPAN BELANJA PER JUDUL BUKU'];

        $this->titlesHeaderRow = $this->summaryHeaderRow + count($rows);
        $this->titlesDataStartRow = $this->titlesHeaderRow + 1;

        $rows[] = ['NO', 'JUDUL BUKU / PUSTAKA', 'TAHUN BELI', 'SUMBER DANA', 'LOKASI RUANGAN', 'JUMLAH UNIT', 'HARGA SATUAN (RP)', 'TOTAL NILAI PENYERAPAN (RP)'];

        $groupedTitles = $this->data['groupedTitles'];
        $tIdx = 1;
        foreach ($groupedTitles as $titleRow) {
            $rows[] = [
                $tIdx++,
                $titleRow['name'],
                (string) $titleRow['year'],
                $titleRow['funding_source'],
                $titleRow['room'],
                (int) $titleRow['units'],
                (float) $titleRow['unit_cost'],
                (float) $titleRow['total_cost'],
            ];
        }

        $tStart = $this->titlesDataStartRow;
        $tEnd = $tStart + max(0, count($groupedTitles) - 1);
        $rows[] = [
            '',
            'GRAND TOTAL PENYERAPAN PER JUDUL',
            '',
            '',
            '',
            count($groupedTitles) > 0 ? "=SUM(F{$tStart}:F{$tEnd})" : 0,
            '',
            count($groupedTitles) > 0 ? "=SUM(H{$tStart}:H{$tEnd})" : 0,
        ];

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                Carbon::setLocale('id');

                // Banner Header
                $sheet->mergeCells('A1:H1');
                $sheet->setCellValue('A1', 'SMK TELKOM LAMPUNG — LAPORAN DATA PENYERAPAN BELANJA BUKU');
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['name' => 'Segoe UI', 'size' => 13, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '991B1B']],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(28);

                $sheet->mergeCells('A2:H2');
                $sheet->setCellValue('A2', strtoupper($this->data['periodLabel']) . '  |  SUMBER DANA: ' . strtoupper($this->data['fundingLabel']));
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['name' => 'Segoe UI', 'size' => 10, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '7F1D1D']],
                ]);
                $sheet->getRowDimension(2)->setRowHeight(21);

                $userName = Auth::check() ? Auth::user()->name : 'Administrator';
                $sheet->mergeCells('A3:H3');
                $sheet->setCellValue('A3', 'Tanggal Ekspor: ' . Carbon::now()->translatedFormat('d F Y, H:i') . ' WIB  |  Operator: ' . $userName);
                $sheet->getStyle('A3')->applyFromArray([
                    'font' => ['name' => 'Segoe UI', 'size' => 9, 'color' => ['rgb' => '475569']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                ]);
                $sheet->getRowDimension(3)->setRowHeight(19);
                $sheet->getRowDimension(4)->setRowHeight(8);

                // KPI Cards (Rows 5-7)
                $cards = [
                    ['A5:B5', 'A6:B7', 'TOTAL EKSEMPLAR BUKU', number_format($this->data['totalUnits']) . ' Unit'],
                    ['C5:D5', 'C6:D7', 'VARIASI JUDUL UNIK', number_format($this->data['uniqueTitles']) . ' Judul'],
                    ['E5:F5', 'E6:F7', 'TOTAL NILAI PENYERAPAN', 'Rp ' . number_format($this->data['totalSpent'], 0, ',', '.')],
                    ['G5:H5', 'G6:H7', 'SUMBER DANA TERDATA', number_format(count($this->data['byFunding'])) . ' Sumber'],
                ];
                foreach ($cards as [$hdr, $val, $label, $valStr]) {
                    $hdrStart = explode(':', $hdr)[0];
                    $valStart = explode(':', $val)[0];
                    $sheet->mergeCells($hdr);
                    $sheet->setCellValue($hdrStart, $label);
                    $sheet->getStyle($hdr)->applyFromArray([
                        'font' => ['name' => 'Segoe UI', 'size' => 8, 'bold' => true, 'color' => ['rgb' => '64748B']],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                    ]);
                    $sheet->mergeCells($val);
                    $sheet->setCellValue($valStart, $valStr);
                    $sheet->getStyle($val)->applyFromArray([
                        'font' => ['name' => 'Segoe UI', 'size' => 11, 'bold' => true, 'color' => ['rgb' => '0F172A']],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFFFF']],
                    ]);
                }
                foreach (['A5:B7', 'C5:D7', 'E5:F7', 'G5:H7'] as $box) {
                    $sheet->getStyle($box)->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
                }
                $sheet->getRowDimension(8)->setRowHeight(10);

                // Style Section A Table
                $sumCount = count($this->data['byYearFunding']);
                $sumTotalRow = $this->summaryStartRow + $sumCount;
                $sheet->getStyle("A{$this->summaryHeaderRow}:H{$this->summaryHeaderRow}")->applyFromArray([
                    'font' => ['name' => 'Segoe UI', 'size' => 9, 'bold' => true, 'color' => ['rgb' => '111827']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5E7EB']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '9CA3AF']]],
                ]);
                $sheet->getRowDimension($this->summaryHeaderRow)->setRowHeight(24);

                if ($sumCount > 0) {
                    $sheet->getStyle("A{$this->summaryStartRow}:H" . ($sumTotalRow - 1))->applyFromArray([
                        'font' => ['name' => 'Segoe UI', 'size' => 9],
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                    ]);
                    $sheet->getStyle("A{$this->summaryStartRow}:B" . ($sumTotalRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("D{$this->summaryStartRow}:E" . ($sumTotalRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("F{$this->summaryStartRow}:F" . ($sumTotalRow - 1))->getNumberFormat()->setFormatCode('"Rp "#,##0');
                    $sheet->getStyle("G{$this->summaryStartRow}:G" . ($sumTotalRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $sheet->getStyle("A{$sumTotalRow}:H{$sumTotalRow}")->applyFromArray([
                    'font' => ['name' => 'Segoe UI', 'size' => 9.5, 'bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '6B7280']]],
                ]);
                $sheet->getStyle("F{$sumTotalRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');

                // Style Section B Title & Header
                $titleBannerRow = $this->titlesHeaderRow - 1;
                $sheet->mergeCells("A{$titleBannerRow}:H{$titleBannerRow}");
                $sheet->getStyle("A{$titleBannerRow}")->applyFromArray([
                    'font' => ['name' => 'Segoe UI', 'size' => 10, 'bold' => true, 'color' => ['rgb' => '991B1B']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getRowDimension($titleBannerRow)->setRowHeight(22);

                $sheet->getStyle("A{$this->titlesHeaderRow}:H{$this->titlesHeaderRow}")->applyFromArray([
                    'font' => ['name' => 'Segoe UI', 'size' => 9, 'bold' => true, 'color' => ['rgb' => '111827']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5E7EB']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '9CA3AF']]],
                ]);
                $sheet->getRowDimension($this->titlesHeaderRow)->setRowHeight(24);

                $tCount = count($this->data['groupedTitles']);
                $tTotalRow = $this->titlesDataStartRow + $tCount;
                if ($tCount > 0) {
                    $sheet->getStyle("A{$this->titlesDataStartRow}:H" . ($tTotalRow - 1))->applyFromArray([
                        'font' => ['name' => 'Segoe UI', 'size' => 9],
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                    ]);
                    $sheet->getStyle("A{$this->titlesDataStartRow}:A" . ($tTotalRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("C{$this->titlesDataStartRow}:C" . ($tTotalRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("F{$this->titlesDataStartRow}:F" . ($tTotalRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("G{$this->titlesDataStartRow}:H" . ($tTotalRow - 1))->getNumberFormat()->setFormatCode('"Rp "#,##0');
                }

                $sheet->getStyle("A{$tTotalRow}:H{$tTotalRow}")->applyFromArray([
                    'font' => ['name' => 'Segoe UI', 'size' => 9.5, 'bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '6B7280']]],
                ]);
                $sheet->getStyle("H{$tTotalRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');

                $widths = [
                    'A' => 6,
                    'B' => 42,
                    'C' => 28,
                    'D' => 26,
                    'E' => 22,
                    'F' => 22,
                    'G' => 18,
                    'H' => 28,
                ];
                foreach ($widths as $col => $w) {
                    $sheet->getColumnDimension($col)->setWidth($w);
                }

                $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
                $sheet->getPageSetup()->setFitToPage(true);
                $sheet->getPageSetup()->setFitToWidth(1);
                $sheet->getPageSetup()->setFitToHeight(0);
            },
        ];
    }
}
