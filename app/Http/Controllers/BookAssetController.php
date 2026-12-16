<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Category;
use App\Models\DigitalDocument;
use App\Models\Employee;
use App\Models\FundingSource;
use App\Models\Room;
use App\Services\SimplePdfMerger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\BooksExport;
use App\Exports\BookSpendingExport;
use Barryvdh\DomPDF\Facade\Pdf;

class BookAssetController extends Controller
{
    /**
     * Display the book asset management dashboard.
     */
    public function index(Request $request)
    {
        // Find the 'Buku' category ID. Handle case insensitivity.
        $bookCategory = Category::where('name', 'Buku')->orWhere('name', 'BUKU')->first();
        $bookCategoryId = $bookCategory ? $bookCategory->id : -1;

        // Base query for all book assets
        $baseQuery = Asset::where('category_id', $bookCategoryId);

        // Filters
        $search = trim($request->input('search', ''));
        $year = $request->input('year');
        $status = $request->input('status');
        $roomId = $request->input('room_id');

        // 1. KPI WIDGETS
        $totalBooks = (clone $baseQuery)->count();
        $uniqueTitles = (clone $baseQuery)->distinct('name')->count('name');

        $latestYear = (clone $baseQuery)->max('purchase_year') ?? date('Y');
        $latestYearCount = (clone $baseQuery)->where('purchase_year', $latestYear)->count();

        $conditionGoodCount = (clone $baseQuery)->where(function ($q) {
            $q->where('status', 'Baik')
              ->orWhere('status', 'baik')
              ->orWhereNull('status');
        })->count();

        $totalEstimatedValue = (float) (clone $baseQuery)->sum('purchase_cost');

        // 2. WIDGET: Books by acquisition year for breakdown & dropdown
        $booksByYear = (clone $baseQuery)
            ->whereNotNull('purchase_year')
            ->where('purchase_year', '!=', '')
            ->select('purchase_year', DB::raw('count(*) as total'))
            ->groupBy('purchase_year')
            ->orderBy('purchase_year', 'desc')
            ->get();

        // 3. CHART: Line/Area chart data
        $chartData = (clone $baseQuery)
            ->select('purchase_year', DB::raw('count(*) as total'))
            ->groupBy('purchase_year')
            ->orderBy('purchase_year', 'asc')
            ->pluck('total', 'purchase_year');

        $chartLabels = $chartData->keys();
        $chartValues = $chartData->values();

        // 4. FILTER OPTIONS: Years & Rooms
        $availableYears = (clone $baseQuery)
            ->whereNotNull('purchase_year')
            ->distinct()
            ->orderBy('purchase_year', 'desc')
            ->pluck('purchase_year');

        $roomIds = (clone $baseQuery)->whereNotNull('room_id')->distinct()->pluck('room_id');
        $rooms = Room::whereIn('id', $roomIds)->orderBy('name')->get();

        $fundingIds = (clone $baseQuery)->whereNotNull('funding_source_id')->distinct()->pluck('funding_source_id');
        $fundingSources = FundingSource::whereIn('id', $fundingIds)->orderBy('name')->get();
        $employees = Employee::orderBy('name')->get(['id', 'name', 'nip', 'position', 'is_sarpra_it_lab', 'is_headmaster']);

        // 5. TABLE: Paginated list of books with multi-filter
        $books = (clone $baseQuery)
            ->with(['institution', 'building', 'room', 'personInCharge', 'fundingSource'])
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('asset_code_ypt', 'like', "%{$search}%");
                });
            })
            ->when($year && $year !== 'all', function ($query) use ($year) {
                return $query->where('purchase_year', $year);
            })
            ->when($status && $status !== 'all', function ($query) use ($status) {
                return $query->where('status', $status);
            })
            ->when($roomId && $roomId !== 'all', function ($query) use ($roomId) {
                return $query->where('room_id', $roomId);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('assets.books.index', compact(
            'totalBooks',
            'uniqueTitles',
            'latestYear',
            'latestYearCount',
            'conditionGoodCount',
            'totalEstimatedValue',
            'booksByYear',
            'chartLabels',
            'chartValues',
            'availableYears',
            'rooms',
            'fundingSources',
            'employees',
            'books',
            'search',
            'year',
            'status',
            'roomId'
        ));
    }

    /**
     * Handle the export of book assets to an Excel file with active filters support.
     */
    public function exportExcel(Request $request)
    {
        $ids = $request->input('ids') ? explode(',', $request->input('ids')) : null;
        $year = $request->input('year');
        $search = $request->input('search');
        $status = $request->input('status');
        $roomId = $request->input('room_id');

        $yearSuffix = ($year && $year !== 'all') ? '-tahun-' . $year : '';
        $filename = 'laporan-aset-buku' . $yearSuffix . '-' . date('Ymd-His') . '.xlsx';
        return Excel::download(new BooksExport($ids, $year, $search, $status, $roomId), $filename);
    }

    /**
     * Handle the download of a book asset report as a PDF file.
     */
    public function downloadPDF(Request $request)
    {
        $bookCategory = Category::where('name', 'Buku')->orWhere('name', 'BUKU')->first();
        $query = Asset::where('category_id', $bookCategory ? $bookCategory->id : -1)
            ->with(['institution', 'category', 'building', 'room', 'faculty', 'department', 'personInCharge', 'assetFunction', 'fundingSource']);

        if ($request->has('ids') && !empty($request->input('ids'))) {
            $ids = explode(',', $request->input('ids'));
            $query->whereIn('id', $ids);
        } else {
            if ($request->filled('search')) {
                $s = $request->input('search');
                $query->where(function ($q) use ($s) {
                    $q->where('name', 'like', "%{$s}%")
                      ->orWhere('asset_code_ypt', 'like', "%{$s}%");
                });
            }
            if ($request->filled('year') && $request->input('year') !== 'all') {
                $query->where('purchase_year', $request->input('year'));
            }
            if ($request->filled('status') && $request->input('status') !== 'all') {
                $query->where('status', $request->input('status'));
            }
            if ($request->filled('room_id') && $request->input('room_id') !== 'all') {
                $query->where('room_id', $request->input('room_id'));
            }
        }

        $books = $query->orderBy('purchase_year', 'desc')->orderBy('name', 'asc')->get();
        $title = $request->has('ids') ? 'Laporan Aset Buku Terpilih' : 'Laporan Keseluruhan Aset Buku';

        if ($books->isEmpty()) {
            alert()->info('Info', 'Tidak ada data buku untuk dilaporkan.');
            return redirect()->route('books.index');
        }

        $pdf = Pdf::loadView('assets.books.report-pdf', [
            'books' => $books,
            'title' => $title
        ])->setPaper('a4', 'landscape');

        return $pdf->download('laporan-aset-buku-' . date('Ymd-His') . '.pdf');
    }

    /**
     * Build aggregated spending/absorption data for book assets.
     */
    private function buildSpendingData(Request $request): array
    {
        $bookCategory = Category::where('name', 'Buku')->orWhere('name', 'BUKU')->first();
        $bookCategoryId = $bookCategory ? $bookCategory->id : -1;

        $year = $request->input('year', 'all');
        $fundingSourceId = $request->input('funding_source_id', 'all');

        $query = Asset::where('category_id', $bookCategoryId)
            ->whereNull('disposal_date')
            ->when($year && $year !== 'all', fn($q) => $q->where('purchase_year', $year))
            ->when($fundingSourceId && $fundingSourceId !== 'all', fn($q) => $q->where('funding_source_id', $fundingSourceId))
            ->with(['fundingSource', 'room', 'building']);

        $books = $query->orderBy('purchase_year', 'desc')
            ->orderBy('name', 'asc')
            ->get();

        $totalUnits = $books->count();
        $uniqueTitles = $books->pluck('name')->filter()->unique()->count();
        $totalSpent = (float) $books->sum('purchase_cost');

        // 1. Breakdown per Tahun & Sumber Dana
        $byYearFunding = $books->groupBy(fn($b) => ($b->purchase_year ?: '-') . '|' . ($b->fundingSource?->name ?? 'Tanpa Sumber Dana'))
            ->map(function ($group) {
                $first = $group->first();
                return [
                    'year' => $first->purchase_year ?: '-',
                    'funding_source' => $first->fundingSource?->name ?? 'Tanpa Sumber Dana',
                    'unique_titles' => $group->pluck('name')->filter()->unique()->count(),
                    'units' => $group->count(),
                    'total_cost' => (float) $group->sum('purchase_cost'),
                ];
            })
            ->sortByDesc(fn($row) => $row['year'] . '-' . str_pad((string) $row['units'], 6, '0', STR_PAD_LEFT))
            ->values();

        // 2. Breakdown per Sumber Dana
        $byFunding = $books->groupBy(fn($b) => $b->fundingSource?->name ?? 'Tanpa Sumber Dana')
            ->map(function ($group, $fundingName) {
                return [
                    'funding_source' => $fundingName,
                    'unique_titles' => $group->pluck('name')->filter()->unique()->count(),
                    'units' => $group->count(),
                    'total_cost' => (float) $group->sum('purchase_cost'),
                ];
            })
            ->sortByDesc('units')
            ->values();

        // 3. Breakdown per Ruangan
        $byRoom = $books->groupBy(fn($b) => $b->room?->name ?? 'Belum Ditentukan')
            ->map(function ($group, $roomName) {
                return [
                    'room' => $roomName,
                    'units' => $group->count(),
                    'total_cost' => (float) $group->sum('purchase_cost'),
                ];
            })
            ->sortByDesc('units')
            ->values();

        // 4. Rekapitulasi per Judul Buku, Tahun, Sumber Dana, Ruangan (untuk lampiran ringkas)
        $groupedTitles = $books->groupBy(function ($b) {
            return implode('|', [
                $b->name ?? '-',
                $b->purchase_year ?? '-',
                $b->funding_source_id ?? '0',
                $b->room_id ?? '0',
                (float) ($b->purchase_cost ?? 0),
            ]);
        })->map(function ($group) {
            $first = $group->first();
            $unitCost = (float) ($first->purchase_cost ?? 0);
            $qty = $group->count();
            return [
                'name' => $first->name ?? '-',
                'year' => $first->purchase_year ?? '-',
                'funding_source' => $first->fundingSource?->name ?? 'Tanpa Sumber Dana',
                'room' => $first->room?->name ?? '-',
                'units' => $qty,
                'unit_cost' => $unitCost,
                'total_cost' => (float) $group->sum('purchase_cost'),
            ];
        })->sortByDesc(fn($r) => ($r['year'] === '-' ? '0000' : $r['year']) . '|' . $r['name'])
          ->values();

        $fundingLabel = 'Semua Sumber Dana';
        if ($fundingSourceId && $fundingSourceId !== 'all') {
            $fs = FundingSource::find($fundingSourceId);
            if ($fs) {
                $fundingLabel = $fs->name;
            }
        }

        $periodLabel = ($year && $year !== 'all')
            ? "Periode Januari - Desember {$year}"
            : 'Seluruh Periode Tahun Pengadaan';

        return compact(
            'books',
            'year',
            'fundingSourceId',
            'fundingLabel',
            'periodLabel',
            'totalUnits',
            'uniqueTitles',
            'totalSpent',
            'byYearFunding',
            'byFunding',
            'byRoom',
            'groupedTitles'
        );
    }

    /**
     * Download PDF Laporan Data Penyerapan Belanja Buku (Standar ISO Portrait + Lampiran Landscape A4).
     */
    public function downloadSpendingReportPDF(Request $request)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $data = $this->buildSpendingData($request);
        $year = $data['year'];
        $periodLabel = $data['periodLabel'];

        $defaultDateStr = 'Pringsewu, ' . Carbon::now()->locale('id')->isoFormat('D MMMM Y');
        $signLocationDate = trim((string) $request->input('sign_location_date', '')) ?: $defaultDateStr;

        $leftEmployeeId = $request->input('left_employee_id');
        $rightEmployeeId = $request->input('right_employee_id');
        $leftEmployee = $leftEmployeeId ? Employee::with('user')->find($leftEmployeeId) : null;
        $rightEmployee = $rightEmployeeId ? Employee::with('user')->find($rightEmployeeId) : null;

        $leftTitle = trim((string) $request->input('left_title', '')) ?: 'Kaur Sarpra';
        $leftName = trim((string) $request->input('left_name', '')) ?: ($leftEmployee?->name ?? 'Arohman, S.Kom., Gr.');
        $leftNip = trim((string) $request->input('left_nip', '')) ?: ($leftEmployee?->nip ?? '');

        $rightTitle = trim((string) $request->input('right_title', '')) ?: 'Kepala Sekolah';
        $rightName = trim((string) $request->input('right_name', '')) ?: ($rightEmployee?->name ?? 'Dedi Eko Cahyono, S.Kom., Gr.');
        $rightNip = trim((string) $request->input('right_nip', '')) ?: ($rightEmployee?->nip ?? '');

        $docNumber = trim((string) $request->input('doc_number', '')) ?: ('SAR-BUKU-' . ($year && $year !== 'all' ? $year : date('Y')));
        $logo = \App\Models\Setting::get('app_logo');

        $reportTitle = "Laporan Data Penyerapan Belanja Buku ({$periodLabel})";
        $refId = (string) ($year && $year !== 'all' ? $year : 'ALL');
        $hashBase = ['LAP_BELANJA_BUKU', $docNumber, $refId];

        $leftData = DigitalDocument::bastSignerData(
            $leftEmployee,
            'LAP_BELANJA_BUKU_LEFT',
            $reportTitle,
            $docNumber,
            array_merge($hashBase, [$leftName, 'LEFT'])
        );

        $rightData = DigitalDocument::bastSignerData(
            $rightEmployee,
            'LAP_BELANJA_BUKU_RIGHT',
            $reportTitle,
            $docNumber,
            array_merge($hashBase, [$rightName, 'RIGHT'])
        );

        $viewData = array_merge($data, compact(
            'signLocationDate',
            'leftTitle',
            'leftName',
            'leftNip',
            'leftData',
            'rightTitle',
            'rightName',
            'rightNip',
            'rightData',
            'docNumber',
            'logo'
        ));

        $frontPdf = Pdf::loadView('assets.books.spending-report-front-pdf', $viewData)
            ->setPaper('a4', 'portrait')
            ->output();

        $appendixPdf = Pdf::loadView('assets.books.spending-report-appendix-pdf', $viewData)
            ->setPaper('a4', 'landscape')
            ->output();

        $mergedPdf = SimplePdfMerger::merge([$frontPdf, $appendixPdf]);

        $yearSlug = ($year && $year !== 'all') ? $year : 'semua-tahun';
        $filename = "Laporan-Penyerapan-Belanja-Buku-{$yearSlug}.pdf";
        $disposition = $request->boolean('preview') ? 'inline' : 'attachment';

        return response($mergedPdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Export Excel Laporan Data Penyerapan Belanja Buku (Rekap & Rincian).
     */
    public function exportSpendingReportExcel(Request $request)
    {
        $data = $this->buildSpendingData($request);
        $yearSlug = ($data['year'] && $data['year'] !== 'all') ? $data['year'] : 'semua-tahun';
        $filename = "Laporan-Penyerapan-Belanja-Buku-{$yearSlug}-" . date('Ymd-His') . '.xlsx';

        return Excel::download(new BookSpendingExport($data), $filename);
    }
}
