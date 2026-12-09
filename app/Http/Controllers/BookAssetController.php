<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\BooksExport;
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
}
