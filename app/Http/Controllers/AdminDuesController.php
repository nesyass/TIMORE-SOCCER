<?php

namespace App\Http\Controllers;

use App\Support\LiteralSearch;

use App\Models\AdminRecord;
use App\Models\AdminStudentClass;
use App\Models\DuesSetting;
use App\Services\AdminManualPayment;
use App\Services\FinanceReportExporter;
use App\Services\StudentDuesBilling;
use App\Support\MediaStorage;
use App\Support\UploadLimits;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminDuesController extends \App\Http\Controllers\Controller
{
    public function history(int $studentId)
    {
        $student = AdminRecord::where('section', 'students')->findOrFail($studentId);
        if ($student->status === 'active') StudentDuesBilling::syncFamilyHistory($student);
        $history = StudentDuesBilling::bills()->where('student_id', $studentId)
            ->orderByDesc('billing_month')->paginate(24)->withQueryString();
        $history->getCollection()->each(fn ($bill) => $bill->setRelation('student', $student));
        $familySummary = StudentDuesBilling::familySummary($history->getCollection());

        $receiptIds = StudentDuesBilling::receiptSources($history->getCollection())->keys()->flip();
        return view('admin.dues-history', compact('student', 'history', 'familySummary', 'receiptIds'));
    }

    public function index(Request $request)
    {
        $report = $this->buildReportQuery($request);
        $dues = $report['roster']->byClassAndName()->paginate(20)->withQueryString();
        $items = $dues->getCollection();
        $relatedIds = $items->pluck('due_id')->merge($items->pluck('pending_id'))->merge($items->pluck('rejected_id'))->filter()->unique();
        $monthlyBills = StudentDuesBilling::bills()->whereKey($relatedIds->all())->with('student')->get()->keyBy('id');
        $familySummary = StudentDuesBilling::familySummary($monthlyBills);
        $reviews = $items->where('payment_status', 'review')->map(function ($student) use ($monthlyBills) {
            $own = $monthlyBills->get($student->due_id);
            return $own?->receiptReviewStatus() === 'pending' ? $own : $monthlyBills->get($student->pending_id);
        })->filter()->unique('id');

        $scheduled = DB::table('dues_publications')->where('billing_month', $report['start'])->whereNull('published_at')->first();

        return view('admin.dues', [
            'income' => $report['income'],
            'scheduled' => $scheduled,
            'month' => $report['month'],
            'dues' => $dues,
            'stats' => $report['stats'],
            'studentClasses' => $report['studentClasses'],
            'selectedClass' => $report['selectedClass'],
            'monthlyBills' => $monthlyBills,
            'familySummary' => $familySummary,
            'reviews' => $reviews,
        ]);
    }

    public function export(Request $request)
    {
        $format = $request->query('format', 'xlsx');
        if (!is_string($format) || !in_array($format, ['xlsx', 'csv', 'print'], true)) {
            abort(422, 'Format ekspor tidak didukung.');
        }

        $report = $this->buildReportQuery($request);
        $students = $report['roster']->byClassAndName()->get();
        $relatedIds = $students->pluck('due_id')->merge($students->pluck('pending_id'))->merge($students->pluck('rejected_id'))->filter()->unique();
        $monthlyBills = StudentDuesBilling::bills()->whereKey($relatedIds->all())->with('student')->get()->keyBy('id');
        $familySummary = StudentDuesBilling::familySummary($monthlyBills);
        $cashbook = StudentDuesBilling::income(Carbon::parse($report['start']))
            ->orderBy('date')
            ->orderBy('id')
            ->get(['id', 'date', 'title', 'subtitle', 'amount', 'cash_payment_source']);

        $dataset = FinanceReportExporter::buildDataset([
            ...$report,
            'students' => $students,
            'monthlyBills' => $monthlyBills,
            'familySummary' => $familySummary,
            'cashbook' => $cashbook,
        ]);

        $filename = 'laporan-keuangan-timore-'.$report['month'];
        $securityHeaders = [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($format === 'print') {
            return response()->view('admin.dues-report-print', ['dataset' => $dataset])
                ->withHeaders($securityHeaders);
        }

        if ($format === 'csv') {
            return response(FinanceReportExporter::toCsv($dataset), 200, [
                ...$securityHeaders,
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'.csv"',
            ]);
        }

        return response(FinanceReportExporter::toXlsx($dataset), 200, [
            ...$securityHeaders,
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.xlsx"',
        ]);
    }

    private function buildReportQuery(Request $request): array
    {
        $current = Carbon::now('Asia/Jayapura');
        $month = $request->query('month');
        $status = $request->query('status');
        if (!$this->validMonth($month)) {
            $month = $current->format('Y-m');
            if ($status === 'review') {
                $latest = StudentDuesBilling::bills()->where('status', 'unpaid')
                    ->whereRaw(StudentDuesBilling::pendingReceiptSql('records'))->max('billing_month');
                if ($latest) $month = substr($latest, 0, 7);
            }
        }

        $start = $month.'-01';
        if ($month === $current->format('Y-m')) {
            StudentDuesBilling::syncPublishedCurrentMonth();
        }
        $bills = StudentDuesBilling::bills()->where('records.billing_month', $start);
        $open = (clone $bills)->join('records as students', 'students.id', '=', 'records.student_id')
            ->where('records.status', 'unpaid')
            ->groupByRaw('COALESCE(students.kk_key, CAST(records.id AS CHAR))')
            ->selectRaw('MAX(records.amount) AS amount');

        $pending = StudentDuesBilling::pendingReceiptSql('bill');
        $roster = AdminRecord::query()->where('records.section', 'students')
            ->where(fn ($query) => $query->where('records.status', 'active')->orWhereNotNull('bill.id'))
            ->where(fn ($query) => $query->whereNull('records.date')->orWhere('records.date', '<=', Carbon::parse($start)->endOfMonth()->toDateString())
                ->orWhereNotNull('bill.id'))
            ->leftJoinSub((clone $bills)->select(['id', 'student_id', 'status', 'amount', 'payload']), 'bill', 'bill.student_id', '=', 'records.id')
            ->leftJoinSub(StudentDuesBilling::openFamilies([$start]), 'family', 'family.kk_key', '=', 'records.kk_key')
            ->select('records.*', 'bill.id as due_id', 'family.pending_id', 'family.rejected_id')
            ->selectRaw("CASE
                WHEN bill.status IN ('paid', 'waived') THEN 'paid'
                WHEN bill.status = 'unpaid' AND (({$pending}) OR family.pending_id IS NOT NULL) THEN 'review'
                ELSE 'unpaid'
            END AS payment_status");

        $counts = (clone $roster)->select([])->selectRaw(
            "COUNT(*) AS total, SUM(bill.status IN ('paid', 'waived')) AS paid"
        )->toBase()->first();
        $stats = [
            'paid' => (int) $counts->paid,
            'unpaid' => (int) $counts->total - (int) $counts->paid,
            'received' => (clone $bills)->where('status', 'paid')->sum('amount'),
            'outstanding' => DB::query()->fromSub($open, 'open_dues')->sum('amount'),
        ];

        $studentClasses = AdminStudentClass::activeOptions();
        $class = $request->query('class');
        $selectedClass = is_string($class) && isset($studentClasses[$class]) ? $class : null;
        if ($selectedClass !== null) {
            $roster->whereIn('records.payload->group', [$selectedClass, $studentClasses[$selectedClass]]);
        }
        $selectedStatus = is_string($status) && in_array($status, ['unpaid', 'review', 'paid'], true) ? $status : null;
        if ($selectedStatus === 'review') {
            $roster->where('bill.status', 'unpaid')->whereRaw("(({$pending}) OR family.pending_id IS NOT NULL)");
        } elseif ($selectedStatus === 'paid') {
            $roster->whereIn('bill.status', ['paid', 'waived']);
        } elseif ($selectedStatus === 'unpaid') {
            $roster->whereRaw("(bill.id IS NULL OR (bill.status = 'unpaid'
                AND NOT COALESCE(({$pending}), FALSE) AND family.pending_id IS NULL))");
        }
        $term = $request->query('q');
        $searchTerm = is_string($term) && trim($term) !== '' ? trim($term) : null;
        if ($searchTerm !== null) {
            LiteralSearch::contains($roster, 'records.title', $searchTerm);
        }

        $income = StudentDuesBilling::income(Carbon::parse($start))
            ->selectRaw("SUBSTRING_INDEX(cash_payment_source, '-', 1) as source, SUM(amount) as total")
            ->groupBy('source')->pluck('total', 'source');

        return compact('month', 'start', 'roster', 'stats', 'studentClasses', 'selectedClass', 'selectedStatus', 'searchTerm', 'income');
    }

    public function readNotice(Request $request)
    {
        $month = $request->validate(['month' => ['required', 'date_format:Y-m']])['month'];
        $date = $month.'-01';

        DB::transaction(function () use ($request, $date) {
            abort_unless(DB::table('dues_notices')->where('billing_month', $date)->lockForUpdate()->first(), 404);
            DB::table('dues_notice_reads')->insertOrIgnore([
                'user_id' => $request->user('web')->id, 'billing_month' => $date, 'read_at' => now(),
            ]);
        }, 3);

        return redirect()->route('admin.dues', ['month' => $month]);
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m', 'regex:/^[1-9][0-9]{3}-/'],
            'amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:1', 'max:999999999999.99'],
            'notice' => ['nullable', 'string', 'max:500'],
            'student_id' => ['nullable', 'integer', Rule::exists('records', 'id')->where('section', 'students')->where('status', 'active')],
        ]);
        $settings = DuesSetting::find(1);
        if ($settings && $settings->periodFor(Carbon::parse($data['month'].'-01'))?->format('Y-m') !== $data['month']) {
            throw ValidationException::withMessages(['month' => 'Pilih bulan awal periode sesuai pengaturan jadwal SPP.']);
        }
        $amount = $data['amount'] ?? StudentDuesBilling::publishedRate($data['month'].'-01') ?? $settings?->amount ?? DuesSetting::DEFAULT_AMOUNT;
        $count = DB::transaction(function () use ($data, $amount, $settings) {
            $count = StudentDuesBilling::issue($data['month'], $amount, $data['student_id'] ?? null, $settings);
            if (empty($data['student_id'])) {
                DB::table('dues_notices')->upsert([[
                    'billing_month' => $data['month'].'-01',
                    'message' => $data['notice'] ?? StudentDuesBilling::DEFAULT_NOTICE,
                    'published_at' => now(),
                ]], ['billing_month'], ['message', 'published_at']);
            }

            return $count;
        }, 3);

        return redirect()->route('admin.dues', ['month' => $data['month']])->with('success', $count
            ? "{$count} tagihan SPP berhasil dibuat."
            : 'Tidak ada tagihan baru. Pemberitahuan periode ini sudah diperbarui.');
    }

    public function pay(Request $request, int $id)
    {
        $request->validate([
            'amount_received' => ['required_without:receipt_version', 'nullable', 'numeric', 'decimal:0,2', 'min:1', 'max:999999999999.99'],
            'receipt' => [Rule::prohibitedIf($request->filled('receipt_version')), ...UploadLimits::receipt()],
        ], [
            'amount_received.required_without' => 'Isi nominal yang diterima.',
            ...UploadLimits::receiptMessages(),
        ]);

        $receiptPath = null;
        $changed = false;
        try {
            if ($request->hasFile('receipt')) {
                $receiptPath = $request->file('receipt')->store('payment-receipts', MediaStorage::diskName());
                if (!$receiptPath) {
                    throw ValidationException::withMessages(['receipt' => 'Bukti pembayaran gagal disimpan. Silakan unggah ulang.']);
                }
            }
            [$month, $changed] = $this->settle($request, [$id], $id, receiptPath: $receiptPath);
        } finally {
            if ($receiptPath && !$changed) MediaStorage::disk()->delete($receiptPath);
        }

        $returnFilters = array_filter($request->only(['q', 'status', 'class']), 'is_string');
        return redirect()->route('admin.dues', ['month' => $month, ...$returnFilters])
            ->with('success', $changed ? 'Pembayaran SPP tercatat di Buku Kas.' : 'Pembayaran ini sudah tercatat.');
    }

    public function group(int $id)
    {
        $anchor = $this->billQuery()->with('student')->findOrFail($id);
        abort_if($anchor->student?->kk_key, 404);
        $family = data_get($anchor->student->payload, 'billing_family_id');
        $bills = $this->billQuery()->where('status', 'unpaid')->where(function ($query) use ($anchor, $family) {
            $query->where('student_id', $anchor->student_id);
            if ($family) $query->orWhereHas('student', fn ($students) => $students->where('payload->billing_family_id', $family));
        })->with('student')->orderBy('billing_month')->orderBy('id')->get()
            ->sortBy(fn ($bill) => [
                \App\Services\StudentClassHistory::classAge(data_get($bill->student->payload, 'group')) ?? PHP_INT_MAX,
                mb_strtolower(trim($bill->student->title)), $bill->billing_month->toDateString(),
            ]);

        return view('admin.dues-payment-group', compact('anchor', 'bills'));
    }

    public function payGroup(Request $request, int $id)
    {
        $data = $request->validate([
            'bills' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'bills.*' => ['required', 'integer', 'distinct', 'min:1'],
            'amount_received' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:999999999999.99'],
        ]);
        [$month, $changed] = $this->settle($request, $data['bills'], $id, $data['amount_received']);

        return redirect()->route('admin.dues', ['month' => $month])
            ->with('success', $changed ? 'Pembayaran dicatat sekali di Buku Kas dan tagihan pilihan dilunasi.' : 'Pembayaran ini sudah tercatat.');
    }

    private function settle(Request $request, array $ids, int $anchorId, ?string $received = null, ?string $receiptPath = null): array
    {
        $data = $request->validate([
            'paid_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:'.Carbon::today('Asia/Jayapura')->toDateString()],
            'payment_method' => ['nullable', Rule::in(['Tunai', 'Transfer Bank', 'E-Wallet'])],
            'receipt_version' => ['nullable', 'string', 'size:64'],
        ]);

        $data['paid_on'] ??= today('Asia/Jayapura')->toDateString();

        $submittedAmount = $received ?? $request->input('amount_received');

        return DB::transaction(function () use ($request, $ids, $anchorId, $received, $submittedAmount, $receiptPath, $data) {
            $anchor = $this->billQuery()->findOrFail($anchorId);
            $student = $anchor->student()->lockForUpdate()->first();
            $key = $student?->kk_key;
            $familyPayment = $key && $received === null;
            $bills = ($familyPayment ? StudentDuesBilling::paymentSet($anchor, $key) : $this->billQuery()->whereKey($ids))
                ->with('student')->orderBy('id')->lockForUpdate()->get();
            $target = $bills->find($anchorId);
            $month = $anchor->billing_month->format('Y-m');
            $family = data_get($student?->payload, 'billing_family_id');

            if (!$familyPayment && ($key || $bills->count() !== count($ids) || $bills->contains(fn ($bill) => $bill->student?->kk_key
                || ($bill->student_id !== $anchor->student_id
                    && (!$family || data_get($bill->student->payload, 'billing_family_id') !== $family))))) {
                throw ValidationException::withMessages(['bills' => 'Pilih tagihan untuk siswa atau keluarga yang sama.']);
            }

            if ($familyPayment) {
                $paid = StudentDuesBilling::familyPayment($bills, $key);
                if ($paid) {
                    StudentDuesBilling::coverFamily($bills->where('status', 'unpaid'), $paid);

                    return [$month, false];
                }
                $bills = $bills->where('status', 'unpaid');
            }

            if ($bills->every(fn ($bill) => $bill->status === 'paid')) return [$month, false];
            $first = $familyPayment ? $target : $bills->first();
            if (!$first || $first->status !== 'unpaid' || $bills->contains(fn ($bill) => $bill->status !== 'unpaid' || (float) $bill->amount <= 0)) {
                throw ValidationException::withMessages(['bills' => 'Daftar tagihan sudah berubah. Pilih tagihan yang belum lunas.']);
            }
            if ($received !== null && $bills->contains(fn ($bill) => $bill->receiptReviewStatus() === 'pending')) {
                throw ValidationException::withMessages(['bills' => 'Validasi bukti pembayaran terlebih dahulu.']);
            }
            if (isset($data['receipt_version']) || ($received === null && $first->receiptReviewStatus() === 'pending')) {
                $this->checkReceipt($first, $data['receipt_version'] ?? '');
                if ($first->receiptReviewStatus() !== 'pending') {
                    throw ValidationException::withMessages(['receipt_version' => 'Bukti pembayaran ini sudah diproses.']);
                }
            }
            if ($familyPayment && $bills->contains(fn ($bill) => $bill->id !== $first->id && $bill->receiptReviewStatus() === 'pending')
                && $first->receiptReviewStatus() !== 'pending') {
                throw ValidationException::withMessages(['bills' => 'Ada bukti pembayaran keluarga yang menunggu validasi. Tinjau bukti tersebut untuk melunasi SPP.']);
            }
            $amounts = $bills->map(fn ($bill) => StudentDuesBilling::cents($bill->amount));
            $total = $familyPayment ? $amounts->max() : $amounts->sum();
            if ($submittedAmount !== null && StudentDuesBilling::cents($submittedAmount) !== $total) {
                throw ValidationException::withMessages(['amount_received' => 'Nominal yang diterima harus sama dengan total tagihan.']);
            }
            $ledger = AdminRecord::create([
                'section' => 'cashbook', 'title' => Str::substr($familyPayment ? 'SPP keluarga: '.$first->title : ($bills->count() > 1 ? 'Pembayaran '.$bills->count().' tagihan SPP' : 'SPP '.$first->title), 0, 255),
                'subtitle' => 'IURAN-'.$first->id, 'status' => 'income', 'amount' => StudentDuesBilling::decimal($total), 'date' => $data['paid_on'],
                'payload' => ['dues_id' => $first->id, 'dues_ids' => $bills->modelKeys()],
            ]);
            $paidBills = $familyPayment ? collect([$first]) : $bills;
            foreach ($paidBills as $bill) {
                $receipt = $receiptPath && $bill->is($first) ? [
                    'payment_receipt' => $receiptPath,
                    'receipt_uploaded_at' => now()->toIso8601String(),
                    'receipt_rejection_reason' => null,
                ] : [];
                $bill->update(['status' => 'paid', 'amount' => $familyPayment ? StudentDuesBilling::decimal($total) : $bill->amount, 'payload' => [...($bill->payload ?? []), 'paid_on' => $data['paid_on'],
                    'payment_method' => $data['payment_method'] ?? data_get($bill->payload, 'payment_method'),
                    ...($familyPayment ? ['paid_family_key' => $key] : []),
                    ...$receipt,
                    'receipt_review' => $receipt || $bill->receiptReviewStatus() === 'pending' ? 'accepted' : $bill->receiptReviewStatus(),
                    'cashbook_id' => $ledger->id, 'verified_at' => now()->toIso8601String(), 'verified_by' => $request->user('web')->id]]);
            }

            if ($familyPayment) {
                StudentDuesBilling::coverFamily($bills->where('id', '!=', $first->id), $first);
            }

            return [$month, true];
        }, 3);
    }

    private function billQuery()
    {
        return StudentDuesBilling::bills();
    }

    public function waive(Request $request, int $studentId)
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m', 'regex:/^[1-9][0-9]{3}-/'],
            'reason' => ['required', 'string', 'max:240'],
        ]);
        DB::transaction(function () use ($request, $studentId, $data) {
            $student = AdminRecord::where('section', 'students')->lockForUpdate()->findOrFail($studentId);
            $month = $data['month'].'-01';
            $due = StudentDuesBilling::bills()->where('student_id', $student->id)
                ->where('billing_month', $month)->lockForUpdate()->first();
            if ($due?->status === 'waived') return;
            $pending = $due && StudentDuesBilling::paymentSet($due, $student->kk_key)->where('status', 'unpaid')
                ->whereRaw(StudentDuesBilling::pendingReceiptSql('records'))->orderBy('id')->lockForUpdate()->get(['id'])->isNotEmpty();
            if (($due && $due->status !== 'unpaid') || $pending) {
                throw ValidationException::withMessages(['reason' => 'Tinjau bukti atau status pembayaran siswa sebelum membebaskan SPP.']);
            }

            $due ??= new AdminRecord([
                'section' => 'dues', 'student_id' => $student->id, 'title' => $student->title,
                'billing_month' => $month, 'date' => $month,
            ]);
            $due->fill([
                'status' => 'waived',
                'amount' => 0,
                'payload' => [...($due->payload ?? []), 'waiver_reason' => $data['reason'],
                    'waived_at' => now()->toIso8601String(), 'waived_by' => $request->user('web')->id],
            ])->save();
        }, 3);

        return back()->with('success', 'SPP siswa untuk bulan ini sudah dibebaskan.');
    }

    public function receipt(Request $request, int $id)
    {
        $due = AdminRecord::where('section', 'dues')->findOrFail($id);

        $source = StudentDuesBilling::receiptSources(collect([$due]))->get($due->id);
        abort_unless($source, 404);
        return AdminManualPayment::download($source, 'SPP', $request->boolean('preview'));
    }

    public function reject(Request $request, int $id)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:240'], 'receipt_version' => ['required', 'string', 'size:64']]);
        DB::transaction(function () use ($request, $id, $data) {
            $due = AdminRecord::where('section', 'dues')->lockForUpdate()->findOrFail($id);
            $this->checkReceipt($due, $data['receipt_version']);
            if ($due->status !== 'unpaid' || $due->receiptReviewStatus() !== 'pending') {
                throw ValidationException::withMessages(['reason' => 'Bukti pembayaran ini sudah diproses.']);
            }
            $due->update(['payload' => [...$due->payload, 'receipt_review' => 'rejected', 'receipt_rejection_reason' => $data['reason'],
                'receipt_reviewed_at' => now()->toIso8601String(), 'receipt_reviewed_by' => $request->user('web')->id]]);
        });

        return back()->with('success', 'Bukti ditolak. Wali bisa mengunggah bukti yang baru.');
    }

    private function checkReceipt(AdminRecord $due, string $version): void
    {
        if ($version !== hash('sha256', (string) data_get($due->payload, 'payment_receipt'))) {
            throw ValidationException::withMessages(['receipt_version' => 'Bukti pembayaran sudah berubah. Buka dan periksa bukti yang terbaru.']);
        }
    }

    private function validMonth(mixed $month): bool
    {
        return is_string($month) && preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $month) === 1;
    }
}
