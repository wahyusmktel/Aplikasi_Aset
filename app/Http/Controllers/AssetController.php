<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetUnitHandover;
use App\Models\Building;
use App\Models\Category;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\FundingSource;
use App\Models\Institution;
use App\Models\PersonInCharge;
use App\Models\Room;
use App\Models\AssetFunction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Imports\AssetsBatchImport;
use Maatwebsite\Excel\Validators\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ActiveAssetsExport;
use App\Exports\AssetImportTemplateExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use App\Models\Employee;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\SavedFilter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class AssetController extends Controller
{
    private function assertAllowedStatusChange(string $from = null, string $to): void
    {
        // definisi transisi yang diizinkan
        $map = [
            'Aktif'       => ['Dipinjam', 'Maintenance', 'Rusak', 'Disposed'],
            'Dipinjam'    => ['Aktif', 'Maintenance', 'Rusak'],
            'Maintenance' => ['Aktif', 'Rusak', 'Disposed'],
            'Rusak'       => ['Aktif', 'Maintenance', 'Disposed'],
            'Disposed'    => [], // final state
            null          => ['Aktif', 'Dipinjam', 'Maintenance', 'Rusak', 'Disposed'], // jaga-jaga
        ];

        $from = $from ?? 'Aktif';
        if (!isset($map[$from]) || !in_array($to, $map[$from], true)) {
            abort(422, "Transisi status tidak diizinkan: {$from} → {$to}");
        }
    }

    private function regenerateAssetCode(Asset $asset): void
    {
        // Ambil semua relasi yg dipakai dalam kode
        $asset->loadMissing([
            'institution',
            'category',
            'building',
            'room',
            'faculty',
            'department',
            'personInCharge',
            'assetFunction',
            'fundingSource'
        ]);

        $institution    = $asset->institution;
        $category       = $asset->category;
        $building       = $asset->building;
        $room           = $asset->room;
        $faculty        = $asset->faculty;
        $department     = $asset->department;
        $personInCharge = $asset->personInCharge;
        $assetFunction  = $asset->assetFunction;
        $fundingSource  = $asset->fundingSource;

        // Year diambil 2 digit terakhir dari purchase_year
        $year2 = $asset->purchase_year ? substr((string)$asset->purchase_year, -2) : '00';

        // Safety: jika ada relasi null, jangan fatal — pakai "XX" biar tetap unik
        $code = implode('.', [
            $institution->code    ?? 'XX',
            $year2,
            $category->code       ?? 'XX',
            $building->code       ?? 'XX',
            $room->code           ?? 'XX',
            $faculty->code        ?? 'XX',
            $department->code     ?? 'XX',
            $personInCharge->code ?? 'XX',
            $assetFunction->code  ?? 'XX',
            $fundingSource->code  ?? 'XX',
            $asset->sequence_number ?? '0000'
        ]);

        $asset->forceFill(['asset_code_ypt' => $code])->save();
    }

    /**
     * Menampilkan daftar semua aset.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        // Langkah 1: Ambil include & exclude sebagai array angka yang aman
        $categoryIdsRaw        = \Illuminate\Support\Arr::wrap($request->input('category_ids', []));
        $excludeCategoryIdsRaw = \Illuminate\Support\Arr::wrap($request->input('exclude_category_ids', []));
        $categoryIds = array_values(array_filter(array_map('intval', $categoryIdsRaw)));
        $excludeCategoryIds = array_values(array_filter(array_map('intval', $excludeCategoryIdsRaw)));

        $purchaseYear = $request->input('purchase_year');
        $fundingSourceId = $request->input('funding_source_id');

        // === REFACTOR: Logika Paginasi ===
        $allowedPerPages = [12, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, $allowedPerPages, true)) {
            $perPage = 12;
        }

        $assets = Asset::with(['category', 'institution', 'building', 'room', 'fundingSource'])
            ->whereNull('disposal_date')

            // Langkah 1: terapkan filter kategori (IN)
            ->when(!empty($categoryIds), function ($query) use ($categoryIds) {
                return $query->whereIn('category_id', $categoryIds);
            })

            // Langkah 1: terapkan pengecualian kategori (NOT IN)
            ->when(!empty($excludeCategoryIds), function ($query) use ($excludeCategoryIds) {
                return $query->whereNotIn('category_id', $excludeCategoryIds);
            })

            ->when($purchaseYear && $purchaseYear !== 'all', function ($query) use ($purchaseYear) {
                return $query->where('purchase_year', $purchaseYear);
            })

            ->when($fundingSourceId && $fundingSourceId !== 'all', function ($query) use ($fundingSourceId) {
                return $query->where('funding_source_id', $fundingSourceId);
            })

            // (Opsional) Rapikan pencarian agar orWhere tidak menabrak filter lain
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('asset_code_ypt', 'like', "%{$search}%");
                });
            })

            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();
        $years = Asset::whereNull('disposal_date')
            ->whereNotNull('purchase_year')
            ->select('purchase_year')
            ->distinct()
            ->orderBy('purchase_year', 'desc')
            ->pluck('purchase_year');

        $yearCounts = Asset::whereNull('disposal_date')
            ->whereNotNull('purchase_year')
            ->select('purchase_year', DB::raw('count(*) as total'))
            ->groupBy('purchase_year')
            ->pluck('total', 'purchase_year');

        $personsInCharge = PersonInCharge::orderBy('name')->get();   // Langkah 1
        $fundingSources  = FundingSource::orderBy('name')->get();    // Langkah 1
        $rooms           = Room::orderBy('name')->get();              // Langkah 1
        $departments     = Department::orderBy('name')->get();
        $employees       = Employee::orderBy('name')->get(['id', 'name', 'nip', 'position', 'is_sarpra_it_lab', 'is_headmaster']);
        $wakaSarpra      = Employee::where('is_sarpra_it_lab', true)->first();
        $headmaster      = Employee::where('is_headmaster', true)->first();

        $unitHandovers = AssetUnitHandover::with([
                'toPersonInCharge',
                'toDepartment',
                'fromEmployee',
                'toEmployee',
                'headmasterEmployee',
            ])
            ->withCount('assets')
            ->latest()
            ->take(30)
            ->get();

        $seqBast = AssetUnitHandover::whereYear('created_at', date('Y'))->count() + 1;
        do {
            $nextBastNumber = 'BAST-UNIT/' . date('Y') . '/' . str_pad($seqBast, 3, '0', STR_PAD_LEFT);
            $seqBast++;
        } while (AssetUnitHandover::where('document_number', $nextBastNumber)->exists());

        return view('assets.index', compact(
            'assets',
            'categories',
            'years',
            'yearCounts',
            'perPage',
            'allowedPerPages',
            'personsInCharge',
            'fundingSources',
            'rooms',
            'departments',
            'employees',
            'wakaSarpra',
            'headmaster',
            'unitHandovers',
            'nextBastNumber'
        ));
    }

    /**
     * Menampilkan form untuk membuat aset baru.
     */
    public function create()
    {
        // Ambil semua data master untuk dropdown
        $institutions = Institution::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $buildings = Building::orderBy('name')->get();
        $rooms = Room::orderBy('name')->get();
        $faculties = Faculty::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $personsInCharge = PersonInCharge::orderBy('name')->get();
        $assetFunctions = AssetFunction::orderBy('name')->get();
        $fundingSources = FundingSource::orderBy('name')->get();

        return view('assets.create', compact(
            'institutions',
            'categories',
            'buildings',
            'rooms',
            'faculties',
            'departments',
            'personsInCharge',
            'assetFunctions',
            'fundingSources'
        ));
    }

    /**
     * Menyimpan aset baru ke database.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'purchase_year' => 'required|digits:4|integer|min:1900',
            // 'sequence_number' => 'required|digits:4',
            'institution_id' => 'required|exists:institutions,id',
            'category_id' => 'required|exists:categories,id',
            'building_id' => 'required|exists:buildings,id',
            'room_id' => 'required|exists:rooms,id',
            'faculty_id' => 'required|exists:faculties,id',
            'department_id' => 'required|exists:departments,id',
            'person_in_charge_id' => 'required|exists:persons_in_charge,id',
            'asset_function_id' => 'required|exists:asset_functions,id',
            'funding_source_id' => 'required|exists:funding_sources,id',
            'purchase_cost' => 'required|numeric|min:0',
            'useful_life' => 'required|integer|min:1',
            'salvage_value' => 'required|numeric|min:0|lte:purchase_cost', // Nilai sisa <= Harga beli
            'spesifikasi' => 'nullable|array',
            'spesifikasi.nomor_polisi' => 'nullable|string|max:50',
        ]);

        $latestAsset = Asset::orderBy('id', 'desc')->first();
        $newSequenceNumber = $latestAsset ? intval($latestAsset->sequence_number) + 1 : 1;
        $formattedSequence = sprintf('%04d', $newSequenceNumber);

        $asset = Asset::create(array_merge($request->all(), [
            'sequence_number' => $formattedSequence // Tambahkan sequence number otomatis
        ]));

        // Logika Generate Kode Aset YPT (akan kita sempurnakan nanti)
        // Contoh: TL.25.101.G01.1101.SP.U01.P01.IK.1.0001
        $institution = Institution::find($request->institution_id);
        $year = substr($request->purchase_year, -2);
        $category = Category::find($request->category_id);
        $building = Building::find($request->building_id);
        $room = Room::find($request->room_id);
        $faculty = Faculty::find($request->faculty_id);
        $department = Department::find($request->department_id);
        $personInCharge = PersonInCharge::find($request->person_in_charge_id);
        $assetFunction = AssetFunction::find($request->asset_function_id);
        $fundingSource = FundingSource::find($request->funding_source_id);

        $asset_code_ypt = implode('.', [
            $institution->code,
            $year,
            $category->code,
            $building->code,
            $room->code,
            $faculty->code,
            $department->code,
            $personInCharge->code,
            $assetFunction->code,
            $fundingSource->code,
            $formattedSequence
        ]);

        $asset->update(['asset_code_ypt' => $asset_code_ypt, 'status' => 'Aktif']);


        alert()->success('Berhasil!', 'Data aset berhasil ditambahkan.');
        return redirect()->route('assets.index');
    }

    /**
     * Menampilkan form untuk mengedit aset.
     */
    public function edit(Asset $asset)
    {
        // Ambil semua data master untuk dropdown
        $institutions = Institution::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $buildings = Building::orderBy('name')->get();
        $rooms = Room::orderBy('name')->get();
        $faculties = Faculty::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $personsInCharge = PersonInCharge::orderBy('name')->get();
        $assetFunctions = AssetFunction::orderBy('name')->get();
        $fundingSources = FundingSource::orderBy('name')->get();

        return view('assets.edit', compact(
            'asset',
            'institutions',
            'categories',
            'buildings',
            'rooms',
            'faculties',
            'departments',
            'personsInCharge',
            'assetFunctions',
            'fundingSources'
        ));
    }

    /**
     * Memperbarui data aset di database.
     */
    public function update(Request $request, Asset $asset)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'purchase_year' => 'required|digits:4|integer|min:1900',
            // Pastikan sequence_number unik untuk kombinasi tertentu jika perlu
            // 'sequence_number' => ['required', 'digits:4'],
            'institution_id' => 'required|exists:institutions,id',
            'category_id' => 'required|exists:categories,id',
            'building_id' => 'required|exists:buildings,id',
            'room_id' => 'required|exists:rooms,id',
            'faculty_id' => 'required|exists:faculties,id',
            'department_id' => 'required|exists:departments,id',
            'person_in_charge_id' => 'required|exists:persons_in_charge,id',
            'asset_function_id' => 'required|exists:asset_functions,id',
            'funding_source_id' => 'required|exists:funding_sources,id',
            'purchase_cost' => 'required|numeric|min:0',
            'useful_life' => 'required|integer|min:1',
            'salvage_value' => 'required|numeric|min:0|lte:purchase_cost',
            'spesifikasi' => 'nullable|array',
            'spesifikasi.nomor_polisi' => 'nullable|string|max:50',
        ]);

        $asset->update($request->except('sequence_number'));

        // Regenerate Kode Aset YPT setelah update
        $institution = Institution::find($request->institution_id);
        $year = substr($request->purchase_year, -2);
        $category = Category::find($request->category_id);
        $building = Building::find($request->building_id);
        $room = Room::find($request->room_id);
        $faculty = Faculty::find($request->faculty_id);
        $department = Department::find($request->department_id);
        $personInCharge = PersonInCharge::find($request->person_in_charge_id);
        $assetFunction = AssetFunction::find($request->asset_function_id);
        $fundingSource = FundingSource::find($request->funding_source_id);

        $asset_code_ypt = implode('.', [
            $institution->code,
            $year,
            $category->code,
            $building->code,
            $room->code,
            $faculty->code,
            $department->code,
            $personInCharge->code,
            $assetFunction->code,
            $fundingSource->code,
            $asset->sequence_number
        ]);

        $asset->update(['asset_code_ypt' => $asset_code_ypt]);

        alert()->success('Berhasil!', 'Data aset berhasil diperbarui.');
        return redirect()->route('assets.index');
    }

    /**
     * Menghapus data aset dari database.
     */
    public function destroy(Asset $asset)
    {
        $asset->delete();
        alert()->success('Berhasil!', 'Data aset berhasil dihapus.');
        return redirect()->route('assets.index');
    }

    /**
     * Menampilkan detail satu aset spesifik.
     */
    public function show(Asset $asset)
    {
        // Load relasi agar data master bisa ditampilkan di view
        $asset->load('institution', 'category', 'building', 'room', 'faculty', 'department', 'personInCharge', 'assetFunction', 'fundingSource');

        // relasi 'assignedTo' dari dalam 'maintenanceSchedules'
        $asset->load(['maintenanceSchedules' => function ($query) {
            $query->orderBy('schedule_date', 'desc'); // Urutkan riwayat dari terbaru
        }, 'maintenanceSchedules.assignedTo']);

        return view('assets.show', compact('asset'));
    }

    /**
     * Mengunduh PDF profil detail aset.
     */
    public function printDetail(Asset $asset)
    {
        $asset->load(
            'institution', 'category', 'building', 'room',
            'faculty', 'department', 'personInCharge', 'assetFunction', 'fundingSource'
        );

        $assignments  = $asset->assignments()->with('employee')->latest()->take(5)->get();
        $maintenances = $asset->maintenances()->latest()->take(5)->get();
        $inspections  = $asset->inspections()->latest()->take(5)->get();

        // QR Code mengarah ke halaman publik aset
        $verificationUrl = route('public.assets.show', $asset->asset_code_ypt);
        $options = new \chillerlan\QRCode\QROptions([
            'outputType'  => \chillerlan\QRCode\QRCode::OUTPUT_IMAGE_PNG,
            'imageBase64' => true,
            'scale'       => 5,
        ]);
        $qrCode = (new \chillerlan\QRCode\QRCode($options))->render($verificationUrl);

        $headmaster = \App\Models\Employee::where('position', 'Kepala Sekolah')->first();
        $kaur       = \App\Models\Employee::where('position', 'Kaur Sarpras')->first();

        $pdf = Pdf::loadView('assets.detail-pdf', compact(
            'asset', 'assignments', 'maintenances', 'inspections',
            'qrCode', 'headmaster', 'kaur'
        ))->setPaper('a4', 'landscape');

        $safeCode = str_replace(['.', '/'], '-', $asset->asset_code_ypt);
        return $pdf->download("profil-aset-{$safeCode}.pdf");
    }

    /**
     * Menyiapkan data dan menampilkan halaman untuk mencetak label aset.
     */
    public function printLabels(Request $request)
    {
        $query = Asset::with('institution', 'building', 'room', 'fundingSource');

        // Cek apakah ada ID yang dikirim dari checkbox
        if ($request->has('ids')) {
            $ids = explode(',', $request->input('ids'));
            $query->whereIn('id', $ids);
        }

        $assets = $query->get();

        if ($assets->isEmpty()) {
            alert()->info('Info', 'Tidak ada data aset yang dipilih untuk dicetak.');
            return redirect()->route('assets.index');
        }

        return view('assets.print-labels', compact('assets'));
    }

    /**
     * Menampilkan form untuk batch entry aset.
     */
    public function batchCreate()
    {
        // Logikanya sama persis dengan method create()
        $institutions = Institution::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $buildings = Building::orderBy('name')->get();
        $rooms = Room::orderBy('name')->get();
        $faculties = Faculty::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $personsInCharge = PersonInCharge::orderBy('name')->get();
        $assetFunctions = AssetFunction::orderBy('name')->get();
        $fundingSources = FundingSource::orderBy('name')->get();

        return view('assets.batch-create', compact(
            'institutions',
            'categories',
            'buildings',
            'rooms',
            'faculties',
            'departments',
            'personsInCharge',
            'assetFunctions',
            'fundingSources'
        ));
    }

    /**
     * Menyimpan beberapa aset baru (batch) ke database.
     */
    public function batchStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'quantity' => 'required|integer|min:1', // Validasi untuk jumlah
            // 'start_sequence_number' => 'required|digits:4', // Validasi untuk nomor urut mulai
            'purchase_year' => 'required|digits:4|integer|min:1900',
            'institution_id' => 'required|exists:institutions,id',
            'category_id' => 'required|exists:categories,id',
            'building_id' => 'required|exists:buildings,id',
            'room_id' => 'required|exists:rooms,id',
            'faculty_id' => 'required|exists:faculties,id',
            'department_id' => 'required|exists:departments,id',
            'person_in_charge_id' => 'required|exists:persons_in_charge,id',
            'asset_function_id' => 'required|exists:asset_functions,id',
            'funding_source_id' => 'required|exists:funding_sources,id',
        ]);

        // Ambil data master sekali saja untuk efisiensi di dalam loop
        $institution = Institution::find($request->institution_id);
        $year = substr($request->purchase_year, -2);
        $category = Category::find($request->category_id);
        $building = Building::find($request->building_id);
        $room = Room::find($request->room_id);
        $faculty = Faculty::find($request->faculty_id);
        $department = Department::find($request->department_id);
        $personInCharge = PersonInCharge::find($request->person_in_charge_id);
        $assetFunction = AssetFunction::find($request->asset_function_id);
        $fundingSource = FundingSource::find($request->funding_source_id);

        $quantity = $request->quantity;
        $latestAsset = Asset::orderBy('id', 'desc')->first();
        $startSequence = $latestAsset ? intval($latestAsset->sequence_number) + 1 : 1;

        // Loop untuk membuat aset sebanyak quantity
        for ($i = 0; $i < $quantity; $i++) {
            $currentSequence = $startSequence + $i;
            $formattedSequence = sprintf('%04d', $currentSequence);

            // Buat aset baru
            $asset = Asset::create(array_merge($request->except(['quantity']), [
                'sequence_number' => $formattedSequence,
            ]));

            // Generate Kode Aset YPT unik untuk setiap aset
            $asset_code_ypt = implode('.', [
                $institution->code,
                $year,
                $category->code,
                $building->code,
                $room->code,
                $faculty->code,
                $department->code,
                $personInCharge->code,
                $assetFunction->code,
                $fundingSource->code,
                $formattedSequence
            ]);

            $asset->update(['asset_code_ypt' => $asset_code_ypt, 'status' => 'Aktif']);
        }

        alert()->success('Berhasil!', "{$quantity} data aset berhasil ditambahkan.");
        return redirect()->route('assets.index');
    }

    /**
     * Menangani proses impor data aset secara massal dari file Excel.
     */
    public function importBatch(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        try {
            Excel::import(new AssetsBatchImport, $request->file('file'));
            alert()->success('Berhasil!', 'Data aset massal berhasil diimpor.');
        } catch (ValidationException $e) {
            $failures = $e->failures();
            $errorMessages = [];
            foreach ($failures as $failure) {
                $errorMessages[] = "Baris " . $failure->row() . ": " . implode(', ', $failure->errors());
            }
            alert()->error('Impor Gagal!', 'Terdapat kesalahan pada data: <br>' . implode('<br>', $errorMessages));
        } catch (\Exception $e) {
            // Menangkap error umum lainnya
            alert()->error('Impor Gagal!', 'Terjadi kesalahan: ' . $e->getMessage());
        }

        return redirect()->route('assets.index');
    }

    /**
     * Mengunduh template Excel untuk impor massal aset.
     * Template berisi 3 baris data sampel yang menggunakan data master
     * yang sudah terdaftar di sistem.
     */
    public function downloadImportTemplate()
    {
        return Excel::download(new AssetImportTemplateExport, 'template-impor-aset.xlsx');
    }

    /**
     * Menangani ekspor semua aset aktif ke Excel.
     */
    public function exportActiveExcel(Request $request)
    {
        // Mendukung multi include & exclude kategori, tahun, dan pencarian
        $include = array_values(array_filter(array_map('intval', \Illuminate\Support\Arr::wrap($request->input('category_ids', [])))));
        $exclude = array_values(array_filter(array_map('intval', \Illuminate\Support\Arr::wrap($request->input('exclude_category_ids', [])))));
        $year    = $request->input('purchase_year');
        $fundingSourceId = $request->input('funding_source_id');
        $search  = $request->input('search');

        // Nama file dinamis informatif
        $fileName = 'daftar-aset-aktif';

        if (!empty($include)) {
            $names = Category::whereIn('id', $include)->pluck('name')->toArray();
            if ($names) $fileName .= '-inc-' . \Illuminate\Support\Str::slug(implode('-', $names));
        }
        if (!empty($exclude)) {
            $names = Category::whereIn('id', $exclude)->pluck('name')->toArray();
            if ($names) $fileName .= '-exc-' . \Illuminate\Support\Str::slug(implode('-', $names));
        }
        if ($fundingSourceId && $fundingSourceId !== 'all') {
            $fs = FundingSource::find($fundingSourceId);
            if ($fs) $fileName .= '-' . \Illuminate\Support\Str::slug($fs->name);
        }
        if ($year && $year !== 'all') $fileName .= "-{$year}";
        $fileName .= '-' . now()->format('Ymd') . '.xlsx';

        return Excel::download(
            new ActiveAssetsExport($include, $exclude, $year, $search, [], $fundingSourceId),
            $fileName
        );
    }

    /**
     * Menangani download laporan PDF semua aset aktif.
     */
    public function downloadActivePDF(Request $request)
    {
        // Langkah 4B: dukung banyak include & exclude
        $include = array_values(array_filter(array_map('intval', \Illuminate\Support\Arr::wrap($request->input('category_ids', [])))));
        $exclude = array_values(array_filter(array_map('intval', \Illuminate\Support\Arr::wrap($request->input('exclude_category_ids', [])))));
        $year    = $request->input('purchase_year');
        $fundingSourceId = $request->input('funding_source_id');

        $query = Asset::whereNull('disposal_date')
            ->with(['category', 'institution', 'building', 'room', 'department', 'personInCharge', 'assetFunction', 'fundingSource'])
            ->when(!empty($include), fn($q) => $q->whereIn('category_id', $include))
            ->when(empty($include) && !empty($exclude), fn($q) => $q->whereNotIn('category_id', $exclude))
            ->when($fundingSourceId && $fundingSourceId !== 'all', fn($q) => $q->where('funding_source_id', $fundingSourceId))
            ->when($year && $year !== 'all', fn($q) => $q->where('purchase_year', $year))
            ->orderBy('asset_code_ypt', 'asc');

        $activeAssets = $query->get();

        if ($activeAssets->isEmpty()) {
            alert()->info('Info', 'Tidak ada data aset aktif untuk dilaporkan.');
            return redirect()->route('assets.index');
        }

        // Hanya untuk judul: gabungkan nama kategori include/exclude
        $categoryName = null;
        if (!empty($include)) {
            $names = Category::whereIn('id', $include)->pluck('name')->toArray();
            $categoryName = 'Termasuk: ' . implode(', ', $names);
        } elseif (!empty($exclude)) {
            $names = Category::whereIn('id', $exclude)->pluck('name')->toArray();
            $categoryName = 'Kecuali: ' . implode(', ', $names);
        }

        $pj = Employee::where('position', 'Kaur Sarpras')->first();
        $ks = Employee::where('position', 'Kepala Sekolah')->first();
        $kota = "Bandar Lampung";

        $pdf = Pdf::loadView('assets.report-all-pdf', compact('activeAssets', 'pj', 'ks', 'kota', 'categoryName'))
            ->setPaper('a4', 'landscape');

        $fileName = 'laporan-daftar-aset-aktif';
        if ($categoryName) $fileName .= '-' . \Illuminate\Support\Str::slug($categoryName);
        if ($year && $year !== 'all') $fileName .= "-{$year}";
        $fileName .= '.pdf';

        return $pdf->download($fileName);
    }

    public function summary(\Illuminate\Http\Request $request)
    {
        $categoryId = $request->integer('category_id');
        $yearFilter = $request->input('year');
        $statuses   = array_filter((array) $request->input('status', []));
        $search     = trim((string) $request->get('q'));

        // Load preset by id (opsional)
        if ($presetId = $request->integer('preset_id')) {
            $preset = SavedFilter::where('user_id', Auth::id())
                ->where('scope', 'assets_summary')
                ->find($presetId);

            if ($preset) {
                // merge preset payload ke request
                $payload = $preset->payload ?: [];
                $categoryId = $payload['category_id'] ?? $categoryId;
                $yearFilter = $payload['year'] ?? $yearFilter;
                $statuses   = array_filter((array) ($payload['status'] ?? $statuses));
                $search     = $payload['q'] ?? $search;
            }
        }

        // Dropdown Tahun & Status (seperti sebelumnya)
        $years = \App\Models\Asset::query()
            ->select('purchase_year')->whereNotNull('purchase_year')
            ->distinct()->orderBy('purchase_year', 'desc')->pluck('purchase_year')->toArray();
        $allStatuses = ['Aktif', 'Dipinjam', 'Maintenance', 'Rusak', 'Disposed'];

        // Subquery base (tambahkan purchase_cost untuk agregasi total)
        $base = \App\Models\Asset::query()
            ->when($categoryId, fn($q) => $q->where('category_id', $categoryId))
            ->when($yearFilter !== null && $yearFilter !== '', fn($q) => $q->where('purchase_year', $yearFilter))
            ->when(!empty($statuses), fn($q) => $q->whereIn('status', $statuses))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($qq) use ($search) {
                    $qq->where('name', 'like', "%{$search}%")
                        ->orWhere('asset_code_ypt', 'like', "%{$search}%");
                    if (\Illuminate\Support\Facades\Schema::hasColumn('assets', 'description')) {
                        $qq->orWhere('description', 'like', "%{$search}%");
                    }
                });
            })
            ->selectRaw('
            name,
            COALESCE(purchase_year, 0) as yr,
            asset_code_ypt,
            status,
            COALESCE(purchase_cost,0) as purchase_cost
        ');

        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            $pdo = DB::connection()->getPdo();
            if (method_exists($pdo, 'sqliteCreateFunction')) {
                $pdo->sqliteCreateFunction('MD5', 'md5');
                $pdo->sqliteCreateFunction('CONCAT', fn(...$args) => implode('', $args));
            }
        }

        $wrapped = \Illuminate\Support\Facades\DB::query()->fromSub($base, 't');

        $groups = $wrapped
            ->selectRaw('
            name,
            yr,
            COUNT(*)                                 as qty,
            MIN(asset_code_ypt)                      as min_code,
            MAX(asset_code_ypt)                      as max_code,
            SUM(purchase_cost)                       as total_cost,
            CASE WHEN COUNT(DISTINCT status)=1
                 THEN MIN(status)
                 ELSE "Campuran"
            END                                      as status_label,
            MD5(CONCAT(name,"|",yr))                 as group_key
        ')
            ->groupBy('name', 'yr')
            ->orderBy('name')
            ->orderBy('yr')
            ->paginate(25)
            ->withQueryString();

        // Ambil semua preset user untuk dropdown
        $presets = SavedFilter::where('user_id', Auth::id())
            ->where('scope', 'assets_summary')
            ->orderBy('name')->get();

        return view('assets.summary', compact('groups', 'years', 'allStatuses', 'presets'));
    }
    public function summaryShow(string $group)
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            $pdo = DB::connection()->getPdo();
            if (method_exists($pdo, 'sqliteCreateFunction')) {
                $pdo->sqliteCreateFunction('MD5', 'md5');
                $pdo->sqliteCreateFunction('CONCAT', fn(...$args) => implode('', $args));
            }
        }

        $items = \App\Models\Asset::query()
            ->whereRaw('MD5(CONCAT(name,"|", COALESCE(purchase_year,0))) = ?', [$group])
            ->orderBy('sequence_number')
            ->orderBy('id')
            ->get();

        abort_if($items->isEmpty(), 404);

        $title = $items->first()->name;
        $yr    = $items->first()->purchase_year;

        return view('assets.summary_show', compact('items', 'title', 'yr'));
    }

    public function summaryExportExcel(\Illuminate\Http\Request $request)
    {
        $categoryId = $request->input('category_id');
        $yearFilter = $request->input('year');
        $statuses   = array_filter((array) $request->input('status', []));
        $search     = trim((string) $request->get('q'));

        $include = $categoryId ? [(int) $categoryId] : [];
        $file = 'export-ringkasan-aset-' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new ActiveAssetsExport($include, [], $yearFilter, $search, $statuses),
            $file
        );
    }

    public function summaryExportPdf(\Illuminate\Http\Request $request)
    {
        $categoryId = $request->input('category_id');
        $yearFilter = $request->input('year');
        $statuses   = array_filter((array) $request->input('status', []));
        $search     = trim((string) $request->get('q'));

        $query = \App\Models\Asset::query()
            ->with(['category', 'building', 'room', 'personInCharge'])
            ->when($categoryId, fn($q) => $q->where('category_id', $categoryId))
            ->when($yearFilter !== null && $yearFilter !== '', fn($q) => $q->where('purchase_year', $yearFilter))
            ->when(!empty($statuses), fn($q) => $q->whereIn('status', $statuses))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($qq) use ($search) {
                    $qq->where('name', 'like', "%{$search}%")
                        ->orWhere('asset_code_ypt', 'like', "%{$search}%");
                    if (\Illuminate\Support\Facades\Schema::hasColumn('assets', 'description')) {
                        $qq->orWhere('description', 'like', "%{$search}%");
                    }
                });
            })
            ->orderBy('asset_code_ypt', 'asc');

        $data = $query->get();

        // Reuse view PDF aktif kamu atau bikin ringkas:
        $pdf = Pdf::loadView('assets.report-all-pdf', [
            'activeAssets' => $data,
            'pj' => \App\Models\Employee::where('position', 'Kaur Sarpras')->first(),
            'ks' => \App\Models\Employee::where('position', 'Kepala Sekolah')->first(),
            'kota' => 'Bandar Lampung',
            'categoryName' => optional(\App\Models\Category::find($categoryId))->name,
        ])->setPaper('a4', 'landscape');

        $fileName = 'laporan-ringkasan-' . now()->format('Ymd_His') . '.pdf';
        return $pdf->download($fileName);
    }

    public function saveSummaryPreset(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
        ]);

        $payload = [
            'q' => $request->get('q'),
            'category_id' => $request->get('category_id'),
            'year' => $request->get('year'),
            'status' => (array) $request->get('status'),
        ];

        $preset = SavedFilter::create([
            'user_id' => \Illuminate\Support\Facades\Auth::id(),
            'scope'   => 'assets_summary',
            'name'    => $request->get('name'),
            'payload' => $payload,
        ]);

        return redirect()->route('assets.summary', ['preset_id' => $preset->id])
            ->with('success', 'Preset filter tersimpan.');
    }

    public function deleteSummaryPreset(SavedFilter $preset)
    {
        abort_unless($preset->user_id === \Illuminate\Support\Facades\Auth::id(), 403);
        $preset->delete();
        return redirect()->route('assets.summary')->with('success', 'Preset dihapus.');
    }

    // public function roomsByBuilding(\App\Models\Building $building)
    // {
    //     $rooms = \App\Models\Room::where('building_id', $building->id)
    //         ->orderBy('name')
    //         ->get(['id', 'name']);

    //     return response()->json([
    //         'building_id' => $building->id,
    //         'rooms' => $rooms,
    //     ]);
    // }
    public function bulkMove(Request $request)
    {
        $data = $request->validate([
            'ids'                 => 'required|string',
            'building_id'         => 'nullable|exists:buildings,id',
            'room_id'             => 'nullable|exists:rooms,id',
            'person_in_charge_id' => 'nullable|exists:persons_in_charge,id',
        ]);

        $ids = collect(explode(',', $data['ids']))->filter()->map('intval')->unique()->values();

        if ($ids->isEmpty()) return back()->with('error', 'Tidak ada aset yang dipilih.');
        if (empty($data['building_id']) && empty($data['room_id']) && empty($data['person_in_charge_id'])) {
            return back()->with('error', 'Pilih minimal salah satu: Gedung / Ruang / PIC.');
        }

        $assets = \App\Models\Asset::whereIn('id', $ids)->get();
        $moved = 0;
        $skipped = 0;

        DB::transaction(function () use ($assets, $data, &$moved, &$skipped) {
            foreach ($assets as $a) {
                // aturan: Disposed tidak boleh dipindah
                if (($a->status ?? '') === 'Disposed') {
                    $skipped++;
                    continue;
                }

                $before = [
                    'building_id' => $a->building_id,
                    'room_id'     => $a->room_id,
                    'pic_id'      => $a->person_in_charge_id,
                ];

                $payload = [];
                if (!empty($data['building_id']))         $payload['building_id'] = $data['building_id'];
                if (!empty($data['room_id']))             $payload['room_id'] = $data['room_id'];
                if (!empty($data['person_in_charge_id'])) $payload['person_in_charge_id'] = $data['person_in_charge_id'];

                // skip kalau tidak ada perubahan nyata
                $changed = array_filter($payload, fn($v, $k) => $a->{$k} != $v, ARRAY_FILTER_USE_BOTH);
                if (empty($changed)) {
                    $skipped++;
                    continue;
                }

                $a->update($payload);

                $after = [
                    'building_id' => $a->building_id,
                    'room_id'     => $a->room_id,
                    'pic_id'      => $a->person_in_charge_id,
                ];

                \App\Services\AuditLogger::log($a, 'bulk_move', $before, $after);
                $moved++;
            }
        });

        $msg = "Aset diproses: {$assets->count()}, berhasil: {$moved}, dilewati: {$skipped}.";
        return back()->with('success', "Pindah/Assign selesai. {$msg}");
    }
    public function bulkStatus(Request $request)
    {
        $data = $request->validate([
            'ids'    => 'required|string',
            'status' => 'required|string|in:Aktif,Dipinjam,Maintenance,Rusak,Disposed',
        ]);
        $ids = collect(explode(',', $data['ids']))->filter()->map('intval')->unique()->values();
        if ($ids->isEmpty()) return back()->with('error', 'Tidak ada aset yang dipilih.');

        $assets = \App\Models\Asset::whereIn('id', $ids)->get();
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($assets, $data, &$updated, &$skipped) {
            foreach ($assets as $a) {
                $from = $a->status ?? 'Aktif';
                $to   = $data['status'];

                // validasi transisi status
                try {
                    $this->assertAllowedStatusChange($from, $to);
                } catch (\Throwable $e) {
                    $skipped++;
                    continue;
                }

                if ($from === $to) {
                    $skipped++;
                    continue;
                }

                $before = ['status' => $from];
                $a->update(['status' => $to]);
                $after  = ['status' => $a->status];

                \App\Services\AuditLogger::log($a, 'bulk_status', $before, $after);
                $updated++;
            }
        });

        $msg = "Aset diproses: {$assets->count()}, berhasil: {$updated}, dilewati: {$skipped}.";
        return back()->with('success', "Update Status selesai. {$msg}");
    }

    public function auditsIndex(Request $request)
    {
        $ids = collect(explode(',', (string)$request->get('ids')))
            ->filter()->map('intval')->unique()->values();

        $logs = \App\Models\AssetAudit::with('asset:id,asset_code_ypt,name')
            ->when($ids->isNotEmpty(), fn($q) => $q->whereIn('asset_id', $ids))
            ->orderByDesc('created_at')
            ->paginate(50)
            ->withQueryString();

        return view('assets.audits-index', compact('logs', 'ids'));
    }

    public function bulkUpdateFields(Request $request)
    {
        Log::info('[bulkUpdateFields] incoming', [
            'raw' => $request->all()
        ]);

        $data = $request->validate([
            'ids'                   => 'required|string',
            'apply_name'            => 'nullable|boolean',
            'apply_funding'         => 'nullable|boolean',
            'apply_room'            => 'nullable|boolean',
            'apply_year'            => 'nullable|boolean',
            'apply_pic'             => 'nullable|boolean',

            'name'                  => 'nullable|string|max:255',
            'funding_source_id'     => 'nullable|exists:funding_sources,id',
            'room_id'               => 'nullable|exists:rooms,id',
            'purchase_year'         => 'nullable|digits:4|integer|min:1900',
            'person_in_charge_id'   => 'nullable|exists:persons_in_charges,id', // ⚠️ pastikan nama tabel benar
        ]);

        Log::debug('[bulkUpdateFields] after validate', ['data' => $data]);

        $ids = collect(explode(',', $data['ids']))->filter()->map('intval')->unique()->values();

        if ($ids->isEmpty()) {
            Log::warning('[bulkUpdateFields] empty ids');
            alert()->error('Gagal', 'Tidak ada aset yang dipilih.');
            return back();
        }

        $apply = [
            'name'                => (bool)($data['apply_name']   ?? false),
            'funding_source_id'   => (bool)($data['apply_funding'] ?? false),
            'room_id'             => (bool)($data['apply_room']   ?? false),
            'purchase_year'       => (bool)($data['apply_year']   ?? false),
            'person_in_charge_id' => (bool)($data['apply_pic']    ?? false),
        ];

        $target = array_filter([
            'name'                => $data['name']                ?? null,
            'funding_source_id'   => $data['funding_source_id']   ?? null,
            'room_id'             => $data['room_id']             ?? null,
            'purchase_year'       => $data['purchase_year']       ?? null,
            'person_in_charge_id' => $data['person_in_charge_id'] ?? null,
        ], fn($v) => !is_null($v));

        Log::debug('[bulkUpdateFields] parsed', [
            'ids'    => $ids->all(),
            'apply'  => $apply,
            'target' => $target,
        ]);

        if (!array_filter($apply)) {
            Log::warning('[bulkUpdateFields] no fields selected to apply');
            alert()->error('Gagal', 'Centang minimal satu field yang akan diubah.');
            return back();
        }

        foreach ($apply as $field => $flag) {
            if ($flag && !array_key_exists($field, $target)) {
                Log::warning('[bulkUpdateFields] field checked but missing value', compact('field'));
                alert()->error('Gagal', "Field '{$field}' dicentang tetapi nilainya kosong.");
                return back();
            }
        }

        $assets   = Asset::whereIn('id', $ids)->get();
        $updated  = 0;
        $skipped  = 0;

        DB::transaction(function () use ($assets, $apply, $target, &$updated, &$skipped) {
            foreach ($assets as $asset) {
                if (($asset->status ?? '') === 'Disposed') {
                    Log::info('[bulkUpdateFields] skip disposed', ['asset_id' => $asset->id]);
                    $skipped++;
                    continue;
                }

                $payload = [];
                foreach ($apply as $field => $flag) {
                    if ($flag) $payload[$field] = $target[$field];
                }

                $changed = array_filter($payload, fn($v, $k) => $asset->{$k} != $v, ARRAY_FILTER_USE_BOTH);

                if (empty($changed)) {
                    Log::info('[bulkUpdateFields] no-op change', ['asset_id' => $asset->id]);
                    $skipped++;
                    continue;
                }

                // SESUDAH — set atribut langsung (anti mass-assignment), plus log rinci
                $before = $asset->only(array_keys($changed));
                foreach ($changed as $kk => $vv) {
                    $asset->{$kk} = $vv;
                }
                $ok = $asset->save();
                Log::debug('[bulkUpdateFields] saved', [
                    'asset_id' => $asset->id,
                    'ok'       => $ok,
                    'after'    => $asset->only(array_keys($changed)),
                ]);

                $affectsCode = array_intersect(array_keys($changed), [
                    'purchase_year',
                    'room_id',
                    'person_in_charge_id',
                    'funding_source_id'
                ]);
                if (!empty($affectsCode)) {
                    Log::debug('[bulkUpdateFields] regenerating code', [
                        'asset_id' => $asset->id,
                        'fields'   => $affectsCode
                    ]);
                    $this->regenerateAssetCode($asset);
                }

                try {
                    \App\Services\AuditLogger::log($asset, 'bulk_update_fields', $before, $asset->only(array_keys($changed)));
                } catch (\Throwable $e) {
                    Log::error('[bulkUpdateFields] audit log error', ['e' => $e->getMessage()]);
                }

                $updated++;
            }
        });

        Log::info('[bulkUpdateFields] done', [
            'assets'  => $assets->count(),
            'updated' => $updated,
            'skipped' => $skipped,
        ]);

        alert()->success('Berhasil', "Bulk edit selesai. Diproses: {$assets->count()}, diupdate: {$updated}, dilewati: {$skipped}.");
        return back();
    }

    /**
     * Buat BAST Serah Terima ke Unit dari aset terpilih di halaman daftar aset.
     */
    public function storeUnitBast(Request $request)
    {
        $request->validate([
            'ids' => 'required|string',
            'handover_date' => 'required|date',
            'document_number' => 'required|string|max:255|unique:asset_unit_handovers,document_number',
            'from_employee_id' => 'nullable|exists:employees,id',
            'from_name' => 'required|string|max:255',
            'from_position' => 'nullable|string|max:255',
            'to_employee_id' => 'nullable|exists:employees,id',
            'to_name' => 'required|string|max:255',
            'to_position' => 'nullable|string|max:255',
            'to_person_in_charge_id' => 'nullable|exists:persons_in_charge,id',
            'to_department_id' => 'nullable|exists:departments,id',
            'headmaster_employee_id' => 'nullable|exists:employees,id',
            'headmaster_name' => 'nullable|string|max:255',
            'headmaster_position' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $assetIds = array_values(array_unique(array_filter(array_map('intval', explode(',', $request->input('ids', ''))))));
        if (empty($assetIds)) {
            alert()->warning('Peringatan!', 'Pilih minimal satu aset terlebih dahulu.');
            return back();
        }

        $validAssetIds = Asset::whereIn('id', $assetIds)->pluck('id')->all();
        if (empty($validAssetIds)) {
            alert()->error('Gagal!', 'Aset terpilih tidak ditemukan.');
            return back();
        }

        DB::beginTransaction();
        try {
            $handover = AssetUnitHandover::create([
                'document_number' => $request->document_number,
                'handover_date' => $request->handover_date,
                'from_user_id' => Auth::id(),
                'from_employee_id' => $request->from_employee_id ?: null,
                'from_name' => $request->from_name,
                'from_position' => $request->from_position,
                'to_employee_id' => $request->to_employee_id ?: null,
                'to_name' => $request->to_name,
                'to_position' => $request->to_position,
                'to_department_id' => $request->to_department_id ?: null,
                'to_person_in_charge_id' => $request->to_person_in_charge_id ?: null,
                'headmaster_employee_id' => $request->headmaster_employee_id ?: null,
                'headmaster_name' => $request->headmaster_name,
                'headmaster_position' => $request->headmaster_position,
                'notes' => $request->notes,
            ]);

            $handover->assets()->attach($validAssetIds);

            DB::commit();
            alert()->success('Berhasil!', 'BAST Unit ' . $handover->document_number . ' berhasil dibuat.');
            return redirect()->route('assets.index')->with('created_unit_bast_id', $handover->id);
        } catch (\Throwable $e) {
            DB::rollBack();
            alert()->error('Gagal!', 'Terjadi kesalahan: ' . $e->getMessage());
            return back()->withInput();
        }
    }

    /**
     * Perbarui data pihak dan informasi BAST Unit dari daftar aset.
     */
    public function updateUnitBast(Request $request, AssetUnitHandover $handover)
    {
        $request->validate([
            'handover_date' => 'required|date',
            'document_number' => 'required|string|max:255|unique:asset_unit_handovers,document_number,' . $handover->id,
            'from_employee_id' => 'nullable|exists:employees,id',
            'from_name' => 'required|string|max:255',
            'from_position' => 'nullable|string|max:255',
            'to_employee_id' => 'nullable|exists:employees,id',
            'to_name' => 'required|string|max:255',
            'to_position' => 'nullable|string|max:255',
            'to_person_in_charge_id' => 'nullable|exists:persons_in_charge,id',
            'to_department_id' => 'nullable|exists:departments,id',
            'headmaster_employee_id' => 'nullable|exists:employees,id',
            'headmaster_name' => 'nullable|string|max:255',
            'headmaster_position' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $handover->update([
                'document_number' => $request->document_number,
                'handover_date' => $request->handover_date,
                'from_employee_id' => $request->from_employee_id ?: null,
                'from_name' => $request->from_name,
                'from_position' => $request->from_position,
                'to_employee_id' => $request->to_employee_id ?: null,
                'to_name' => $request->to_name,
                'to_position' => $request->to_position,
                'to_department_id' => $request->to_department_id ?: null,
                'to_person_in_charge_id' => $request->to_person_in_charge_id ?: null,
                'headmaster_employee_id' => $request->headmaster_employee_id ?: null,
                'headmaster_name' => $request->headmaster_name,
                'headmaster_position' => $request->headmaster_position,
                'notes' => $request->notes,
            ]);

            DB::commit();
            alert()->success('Berhasil!', 'Data pihak dan informasi BAST Unit berhasil diperbarui.');
            return redirect()->route('assets.index')->with('created_unit_bast_id', $handover->id);
        } catch (\Throwable $e) {
            DB::rollBack();
            alert()->error('Gagal!', 'Terjadi kesalahan: ' . $e->getMessage());
            return back()->withInput();
        }
    }

    /**
     * Download PDF BAST Serah Terima ke Unit dari daftar aset.
     */
    public function downloadUnitBast(AssetUnitHandover $handover)
    {
        $handover->load([
            'assets.category',
            'toDepartment',
            'toPersonInCharge',
            'fromUser',
            'fromEmployee.user',
            'toEmployee.user',
            'headmasterEmployee.user',
        ]);

        $wakaSarpra = Employee::with('user')->where('is_sarpra_it_lab', true)->first();
        $headmaster = Employee::with('user')->where('is_headmaster', true)->first();

        $pdf = Pdf::loadView('assets.unit-bast-pdf', compact('handover', 'wakaSarpra', 'headmaster'))
            ->setPaper('a4', 'portrait');

        $fileName = 'BAST-' . str_replace('/', '-', $handover->document_number) . '.pdf';
        return $pdf->download($fileName);
    }

    /**
     * Hapus riwayat BAST Unit dari daftar aset.
     */
    public function destroyUnitBast(AssetUnitHandover $handover)
    {
        $docNum = $handover->document_number;
        $handover->delete();
        alert()->success('Berhasil!', "BAST {$docNum} berhasil dihapus.");
        return redirect()->route('assets.index');
    }

    /**
     * Download Laporan Inventaris Aset & Labeling Standar ISO (Cover + Ringkasan + Lampiran Landscape A4).
     */
    public function downloadInventoryReport(Request $request)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $year = $request->input('year', date('Y'));
        $excludeBooks = $request->boolean('exclude_books', false);

        $assets = Asset::whereNull('disposal_date')
            ->when($year && $year !== 'all', function ($query) use ($year) {
                return $query->where('purchase_year', $year);
            })
            ->when($excludeBooks, function ($query) {
                return $query->whereHas('category', function ($q) {
                    $q->whereRaw('LOWER(name) != ?', ['buku']);
                });
            })
            ->with([
                'category',
                'institution',
                'building',
                'room',
                'department',
                'personInCharge',
                'assetFunction',
                'fundingSource',
            ])
            ->orderBy('category_id')
            ->orderBy('sequence_number')
            ->orderBy('name')
            ->get();

        $totalAssets = $assets->count();
        $labeledCount = $assets->filter(fn($a) => !empty($a->asset_code_ypt))->count();
        $totalValue = (float) $assets->sum('purchase_cost');

        $statusSummary = $assets->groupBy(fn($a) => $a->current_status ?: 'Tersedia')
            ->map(fn($group) => $group->count())
            ->sortDesc();

        $categorySummary = $assets->groupBy(fn($a) => $a->category?->name ?? 'Tanpa Kategori')
            ->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'labeled' => $group->filter(fn($a) => !empty($a->asset_code_ypt))->count(),
                    'value' => (float) $group->sum('purchase_cost'),
                ];
            })
            ->sortByDesc('count');

        $buildingSummary = $assets->groupBy(fn($a) => $a->building?->name ?? 'Belum Ditentukan')
            ->map(fn($group) => $group->count())
            ->sortDesc();

        $periodLabel = ($year && $year !== 'all')
            ? "Periode Januari - Desember {$year}"
            : 'Seluruh Periode Tahun Pengadaan';

        $defaultDateStr = 'Pringsewu, ' . Carbon::now()->locale('id')->isoFormat('D MMMM Y');

        $signLocationDate = trim((string) $request->input('sign_location_date', '')) ?: $defaultDateStr;
        $leftEmployeeId   = $request->input('left_employee_id');
        $rightEmployeeId  = $request->input('right_employee_id');
        $leftEmployee     = $leftEmployeeId ? Employee::with('user')->find($leftEmployeeId) : null;
        $rightEmployee    = $rightEmployeeId ? Employee::with('user')->find($rightEmployeeId) : null;

        $leftTitle  = trim((string) $request->input('left_title', '')) ?: 'Kaur Sarpra';
        $leftName   = trim((string) $request->input('left_name', '')) ?: ($leftEmployee?->name ?? 'Arohman, S.Kom., Gr.');
        $leftNip    = trim((string) $request->input('left_nip', '')) ?: ($leftEmployee?->nip ?? '');

        $rightTitle = trim((string) $request->input('right_title', '')) ?: 'Kepala Sekolah';
        $rightName  = trim((string) $request->input('right_name', '')) ?: ($rightEmployee?->name ?? 'Dedi Eko Cahyono, S.Kom., Gr.');
        $rightNip   = trim((string) $request->input('right_nip', '')) ?: ($rightEmployee?->nip ?? '');

        $docNumber  = trim((string) $request->input('doc_number', '')) ?: ('SAR-FR-07-' . ($year && $year !== 'all' ? $year : date('Y')));

        $logo = \App\Models\Setting::get('app_logo');

        $reportTitle = "Laporan Inventarisasi & Labeling Aset ({$periodLabel})";
        $refId = (string) ($year && $year !== 'all' ? $year : 'ALL');
        $hashBase = ['LAP_INV_SARPRAS', $docNumber, $refId];

        $leftData = \App\Models\DigitalDocument::bastSignerData(
            $leftEmployee,
            'LAP_INV_SARPRAS_LEFT',
            $reportTitle,
            $docNumber,
            array_merge($hashBase, [$leftName, 'LEFT'])
        );

        $rightData = \App\Models\DigitalDocument::bastSignerData(
            $rightEmployee,
            'LAP_INV_SARPRAS_RIGHT',
            $reportTitle,
            $docNumber,
            array_merge($hashBase, [$rightName, 'RIGHT'])
        );

        $viewData = compact(
            'assets',
            'year',
            'periodLabel',
            'totalAssets',
            'labeledCount',
            'totalValue',
            'statusSummary',
            'categorySummary',
            'buildingSummary',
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
            'excludeBooks',
            'logo'
        );

        $frontPdf = Pdf::loadView('assets.inventory-report-front-pdf', $viewData)
            ->setPaper('a4', 'portrait')
            ->output();

        $appendixPdf = Pdf::loadView('assets.inventory-report-appendix-pdf', $viewData)
            ->setPaper('a4', 'landscape')
            ->output();

        $mergedPdf = \App\Services\SimplePdfMerger::merge([$frontPdf, $appendixPdf]);

        $yearSlug = ($year && $year !== 'all') ? $year : 'semua-tahun';
        $filename = "Laporan-Inventaris-Labeling-Sarpras-{$yearSlug}.pdf";
        $disposition = $request->boolean('preview') ? 'inline' : 'attachment';

        return response($mergedPdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
        ]);
    }
}
