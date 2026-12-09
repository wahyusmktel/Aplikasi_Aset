<?php

namespace App\Exports;

use App\Models\Asset;
use App\Models\Category;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class BooksExport implements FromCollection, WithHeadings, WithMapping, WithCustomStartCell, WithColumnFormatting, WithEvents, WithTitle
{
    protected ?array $ids;
    protected ?string $year;
    protected ?string $search;
    protected ?string $status;
    protected ?string $roomId;

    protected $assets;
    protected int $rowNumber = 0;
    protected int $headerRow = 9;
    protected int $dataStartRow = 10;

    // Aggregates for summary cards
    protected int $totalCount = 0;
    protected float $totalValue = 0;
    protected int $goodConditionCount = 0;
    protected ?int $minYear = null;
    protected ?int $maxYear = null;

    public function __construct(
        ?array $ids = null,
        ?string $year = null,
        ?string $search = null,
        ?string $status = null,
        ?string $roomId = null
    ) {
        $this->ids = !empty($ids) ? array_values(array_filter(array_map('intval', $ids))) : null;
        $this->year = ($year && $year !== 'all') ? (string) $year : null;
        $this->search = $search ? trim($search) : null;
        $this->status = ($status && $status !== 'all') ? $status : null;
        $this->roomId = ($roomId && $roomId !== 'all') ? $roomId : null;

        $this->loadAssets();
    }

    protected function loadAssets(): void
    {
        $bookCategory = Category::where('name', 'Buku')->orWhere('name', 'BUKU')->first();
        $bookCategoryId = $bookCategory ? $bookCategory->id : -1;

        $query = Asset::where('category_id', $bookCategoryId)
            ->with([
                'institution',
                'category',
                'building',
                'room',
                'department',
                'personInCharge',
                'fundingSource',
            ]);

        if ($this->ids) {
            $query->whereIn('id', $this->ids);
        } else {
            if ($this->search) {
                $s = $this->search;
                $query->where(function ($q) use ($s) {
                    $q->where('name', 'like', "%{$s}%")
                      ->orWhere('asset_code_ypt', 'like', "%{$s}%");
                });
            }
            if ($this->year) {
                $query->where('purchase_year', $this->year);
            }
            if ($this->status) {
                $query->where('status', $this->status);
            }
            if ($this->roomId) {
                $query->where('room_id', $this->roomId);
            }
        }

        $this->assets = $query->orderBy('purchase_year', 'desc')
                              ->orderBy('name', 'asc')
                              ->get();

        // Calculate metrics
        $this->totalCount = $this->assets->count();
        $this->totalValue = (float) $this->assets->sum('purchase_cost');
        $this->goodConditionCount = $this->assets->filter(function ($a) {
            $st = strtolower($a->status ?? '');
            return $st === 'baik' || empty($st);
        })->count();

        $years = $this->assets->pluck('purchase_year')->filter()->map(fn($y) => (int)$y);
        $this->minYear = $years->min();
        $this->maxYear = $years->max();
    }

    public function title(): string
    {
        if ($this->year) {
            return 'Buku Th ' . $this->year;
        }
        return 'Inventaris Buku & Pustaka';
    }

    public function startCell(): string
    {
        return 'A' . $this->headerRow;
    }

    public function collection()
    {
        return $this->assets;
    }

    public function headings(): array
    {
        return [
            'NO',
            'KODE ASET YPT',
            'NAMA BUKU / JUDUL PUSTAKA',
            'KATEGORI',
            'THN BELI',
            'GEDUNG',
            'RUANGAN',
            'PENANGGUNG JAWAB (PIC)',
            'KONDISI FISIK',
            'STATUS OPERASIONAL',
            'HARGA SATUAN (RP)',
            'SUMBER DANA',
            'TANGGAL REGISTER',
        ];
    }

    public function map($asset): array
    {
        $this->rowNumber++;

        $purchaseCost = (float) ($asset->purchase_cost ?? 0);
        $registerDate = $asset->created_at ? $asset->created_at->format('d/m/Y') : '-';

        return [
            $this->rowNumber,
            $asset->asset_code_ypt ?? '-',
            $asset->name ?? '-',
            $asset->category->name ?? 'Buku',
            $asset->purchase_year ? (int) $asset->purchase_year : '-',
            $asset->building->name ?? '-',
            $asset->room->name ?? '-',
            $asset->personInCharge->name ?? '-',
            $asset->status ?? 'Baik',
            $asset->current_status ?? 'Tersedia',
            $purchaseCost,
            $asset->fundingSource->name ?? '-',
            $registerDate,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_NUMBER,
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
            'E' => NumberFormat::FORMAT_TEXT,
            'K' => '"Rp "#,##0;("Rp "#,##0);"-"',
            'M' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                Carbon::setLocale('id');

                $rowCount = $this->assets->count();
                $lastDataRow = ($rowCount > 0) ? ($this->dataStartRow + $rowCount - 1) : $this->dataStartRow;
                $grandTotalRow = $lastDataRow + 1;

                // --- 1. TITLE & BRANDING BLOCK (Rows 1-3) ---
                // Row 1: Header Brand Telkom
                $sheet->mergeCells('A1:M1');
                $sheet->setCellValue('A1', 'SMK TELKOM LAMPUNG — SISTEM MANAJEMEN ASET SARPRAS');
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['name' => 'Segoe UI', 'size' => 13, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '991B1B']], // Telkom Deep Maroon
                ]);
                $sheet->getRowDimension(1)->setRowHeight(28);

                // Row 2: Document Title
                $sheet->mergeCells('A2:M2');
                $docTitle = 'LAPORAN REKAPITULASI & INVENTARISASI ASET BUKU / PUSTAKA';
                if ($this->year) {
                    $docTitle .= ' — TAHUN PENGADAAN ' . $this->year;
                }
                $sheet->setCellValue('A2', $docTitle);
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['name' => 'Segoe UI', 'size' => 11, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '7F1D1D']],
                ]);
                $sheet->getRowDimension(2)->setRowHeight(22);

                // Row 3: Metadata bar (Unduh, User, Filter)
                $userName = Auth::check() ? Auth::user()->name : 'Administrator';
                $filterDesc = 'Semua Data';
                if ($this->ids) {
                    $filterDesc = count($this->ids) . ' Buku Terpilih';
                } elseif ($this->year) {
                    $filterDesc = "Pengadaan Tahun {$this->year}";
                }
                $metaText = 'Tanggal Ekspor: ' . Carbon::now()->translatedFormat('d F Y, H:i') . ' WIB  |  Operator: ' . $userName . '  |  Filter: ' . $filterDesc . '  |  Total: ' . number_format($this->totalCount) . ' Unit Buku';

                $sheet->mergeCells('A3:M3');
                $sheet->setCellValue('A3', $metaText);
                $sheet->getStyle('A3')->applyFromArray([
                    'font' => ['name' => 'Segoe UI', 'size' => 9, 'color' => ['rgb' => '475569']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                    'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                ]);
                $sheet->getRowDimension(3)->setRowHeight(20);

                // Row 4: Spacer
                $sheet->getRowDimension(4)->setRowHeight(8);

                // --- 2. EXECUTIVE KPI CARDS BLOCK (Rows 5-7) ---
                // Card 1: Total Unit Buku (A5:C7)
                $sheet->mergeCells('A5:C5');
                $sheet->setCellValue('A5', 'TOTAL UNIT BUKU');
                $sheet->mergeCells('A6:C7');
                $sheet->setCellValue('A6', number_format($this->totalCount) . ' Unit');

                // Card 2: Total Nilai Pengadaan (D5:F7)
                $sheet->mergeCells('D5:F5');
                $sheet->setCellValue('D5', 'TOTAL NILAI PENGADAAN');
                $sheet->mergeCells('D6:F7');
                $sheet->setCellValue('D6', 'Rp ' . number_format($this->totalValue, 0, ',', '.'));

                // Card 3: Kondisi Baik (G5:I7)
                $sheet->mergeCells('G5:I5');
                $sheet->setCellValue('G5', 'KONDISI PRIMA / BAIK');
                $pct = $this->totalCount > 0 ? round(($this->goodConditionCount / $this->totalCount) * 100, 1) : 0;
                $sheet->mergeCells('G6:I7');
                $sheet->setCellValue('G6', $pct . '% (' . number_format($this->goodConditionCount) . ' Unit)');

                // Card 4: Rentang Tahun Pengadaan (J5:M7)
                $sheet->mergeCells('J5:M5');
                $sheet->setCellValue('J5', 'RENTANG TAHUN PENGADAAN');
                $yearRange = ($this->minYear && $this->maxYear) ? ($this->minYear === $this->maxYear ? "{$this->minYear}" : "{$this->minYear} - {$this->maxYear}") : '-';
                $sheet->mergeCells('J6:M7');
                $sheet->setCellValue('J6', $yearRange);

                // Style KPI Card Headers (Row 5)
                foreach (['A5:C5', 'D5:F5', 'G5:I5', 'J5:M5'] as $range) {
                    $sheet->getStyle($range)->applyFromArray([
                        'font' => ['name' => 'Segoe UI', 'size' => 8, 'bold' => true, 'color' => ['rgb' => '64748B']],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                    ]);
                }

                // Style KPI Card Values (Rows 6-7)
                foreach (['A6:C7', 'D6:F7', 'G6:I7', 'J6:M7'] as $range) {
                    $sheet->getStyle($range)->applyFromArray([
                        'font' => ['name' => 'Segoe UI', 'size' => 13, 'bold' => true, 'color' => ['rgb' => '0F172A']],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFFFF']],
                    ]);
                }

                // Add card outer borders
                $cardBorders = [
                    'A5:C7', 'D5:F7', 'G5:I7', 'J5:M7'
                ];
                foreach ($cardBorders as $cb) {
                    $sheet->getStyle($cb)->applyFromArray([
                        'borders' => [
                            'outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                        ],
                    ]);
                }
                $sheet->getRowDimension(5)->setRowHeight(16);
                $sheet->getRowDimension(6)->setRowHeight(18);
                $sheet->getRowDimension(7)->setRowHeight(18);

                // Row 8: Spacer
                $sheet->getRowDimension(8)->setRowHeight(10);

                // --- 3. TABLE HEADERS (Row 9) ---
                $sheet->getStyle('A9:M9')->applyFromArray([
                    'font' => ['name' => 'Segoe UI', 'size' => 9, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']], // Dark Navy Slate
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '334155']],
                    ],
                ]);
                $sheet->getRowDimension(9)->setRowHeight(28);

                // --- 4. DATA ROWS FORMATTING & ZEBRA STRIPING ---
                if ($rowCount > 0) {
                    // Alignment & Font
                    $sheet->getStyle("A10:M{$lastDataRow}")->applyFromArray([
                        'font' => ['name' => 'Segoe UI', 'size' => 9],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                        'borders' => [
                            'allBorders' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'E2E8F0']],
                        ],
                    ]);

                    // Column-specific alignments
                    $sheet->getStyle("A10:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("B10:B{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("D10:E{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("I10:J{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("M10:M{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // Font Bold on Title and Code
                    $sheet->getStyle("B10:B{$lastDataRow}")->getFont()->setName('Consolas')->setSize(8.5);
                    $sheet->getStyle("C10:C{$lastDataRow}")->getFont()->setBold(true);

                    // Row Heights and Zebra striping + status highlight
                    for ($row = 10; $row <= $lastDataRow; $row++) {
                        $sheet->getRowDimension($row)->setRowHeight(21);

                        if ($row % 2 === 1) {
                            $sheet->getStyle("A{$row}:M{$row}")->getFill()->applyFromArray([
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'F8FAFC'],
                            ]);
                        }

                        // Highlight condition cell (Column I)
                        $condValue = trim(strtolower((string)$sheet->getCell("I{$row}")->getValue()));
                        if ($condValue === 'baik') {
                            $sheet->getStyle("I{$row}")->applyFromArray([
                                'font' => ['color' => ['rgb' => '15803D'], 'bold' => true],
                            ]);
                        } elseif (str_contains($condValue, 'rusak')) {
                            $sheet->getStyle("I{$row}")->applyFromArray([
                                'font' => ['color' => ['rgb' => 'B91C1C'], 'bold' => true],
                                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEE2E2']],
                            ]);
                        }
                    }
                }

                // --- 5. GRAND TOTAL / REKAPITULASI ROW ---
                $sheet->mergeCells("A{$grandTotalRow}:J{$grandTotalRow}");
                $sheet->setCellValue("A{$grandTotalRow}", 'TOTAL NILAI & REKAPITULASI BUKU');

                if ($rowCount > 0) {
                    $sheet->setCellValue("K{$grandTotalRow}", "=SUM(K10:K{$lastDataRow})");
                } else {
                    $sheet->setCellValue("K{$grandTotalRow}", 0);
                }
                $sheet->setCellValue("L{$grandTotalRow}", number_format($this->totalCount) . ' Unit');
                $sheet->setCellValue("M{$grandTotalRow}", '');

                $sheet->getStyle("A{$grandTotalRow}:M{$grandTotalRow}")->applyFromArray([
                    'font' => ['name' => 'Segoe UI', 'size' => 10, 'bold' => true, 'color' => ['rgb' => '0F172A']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                    'borders' => [
                        'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']],
                        'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '475569']],
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    ],
                ]);
                $sheet->getStyle("A{$grandTotalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("K{$grandTotalRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0;("Rp "#,##0);"-"');
                $sheet->getStyle("L{$grandTotalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getRowDimension($grandTotalRow)->setRowHeight(24);

                // --- 6. AUTO-FIT COLUMN WIDTHS & SETTINGS ---
                $columnWidths = [
                    'A' => 6,   // NO
                    'B' => 26,  // KODE ASET YPT
                    'C' => 38,  // NAMA BUKU / JUDUL
                    'D' => 14,  // KATEGORI
                    'E' => 12,  // THN BELI
                    'F' => 18,  // GEDUNG
                    'G' => 30,  // RUANGAN
                    'H' => 24,  // PIC
                    'I' => 16,  // KONDISI FISIK
                    'J' => 18,  // STATUS OPERASIONAL
                    'K' => 20,  // HARGA SATUAN (RP)
                    'L' => 26,  // SUMBER DANA
                    'M' => 18,  // TANGGAL REGISTER
                ];

                foreach ($columnWidths as $col => $w) {
                    $sheet->getColumnDimension($col)->setWidth($w);
                }

                // Freeze Panes at Data Rows (A10)
                $sheet->freezePane('A10');

                // Page setup for printing
                $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
                $sheet->getPageSetup()->setFitToPage(true);
                $sheet->getPageSetup()->setFitToWidth(1);
                $sheet->getPageSetup()->setFitToHeight(0);
                $sheet->setShowGridlines(true);
            },
        ];
    }
}
