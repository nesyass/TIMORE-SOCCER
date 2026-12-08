<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Models\AdminStudentClass;
use App\Services\AdminManualPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminDuesController extends \App\Http\Controllers\Controller
{
    public function index(Request $request)
    {
        $default = Carbon::now('Asia/Jayapura')->format('Y-m');
        $month = $request->query('month');
        $month = $this->validMonth($month) ? $month : $default;
        $query = AdminRecord::where('section', 'dues')->whereNotNull('student_id')->where('billing_month', $month.'-01');
        $totals = (clone $query)->selectRaw(
            'COUNT(*) as issued, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as paid, SUM(CASE WHEN status = ? THEN amount ELSE 0 END) as outstanding',
            ['paid', 'unpaid'],
        )->toBase()->first();
        $stats = [
            'issued' => (int) $totals->issued,
            'paid' => (int) $totals->paid,
            'outstanding' => $totals->outstanding ?? 0,
        ];
        $status = $request->query('status');
        $term = $request->query('q');
        $studentClasses = AdminStudentClass::activeOptions();
        $class = $request->query('class');
        $selectedClass = is_string($class) && isset($studentClasses[$class]) ? $class : null;
        if ($selectedClass !== null) {
            $query->whereHas('student', fn ($students) => $students->whereIn('payload->group', [$selectedClass, $studentClasses[$selectedClass]]));
        }
        if (in_array($status, ['paid', 'unpaid'], true)) {
            $query->where('status', $status);
        }
        if (is_string($term) && trim($term) !== '') {
            $query->whereHas('student', fn ($students) => $students->where('title', 'like', '%'.trim($term).'%'));
        }
        $dues = $query->with('student')->orderBy('status', 'desc')->orderBy('title')->orderBy('id')->paginate(20)->withQueryString();
        $legacy = AdminRecord::where('section', 'dues')->whereNull('student_id')->orderByDesc('id')->paginate(12, ['*'], 'legacy_page')->withQueryString();
        $unbilled = AdminRecord::where('section', 'students')->where('status', 'active')
            ->whereNotIn('id', AdminRecord::where('section', 'dues')->where('billing_month', $month.'-01')->whereNotNull('student_id')->select('student_id'))
            ->orderBy('title')->get(['id', 'title', 'payload']);
        $unbilledCount = $unbilled->count();

        return view('admin.dues', compact('month', 'dues', 'stats', 'legacy', 'unbilled', 'unbilledCount', 'studentClasses', 'selectedClass'));
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m', 'regex:/^[1-9][0-9]{3}-/'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:999999999999.99'],
            'student_id' => ['nullable', 'integer', Rule::exists('records', 'id')->where('section', 'students')->where('status', 'active')],
        ]);
        $month = $data['month'].'-01';
        $count = DB::transaction(function () use ($data, $month) {
            $count = 0;
            $students = AdminRecord::where('section', 'students')->where('status', 'active');
            if (isset($data['student_id'])) {
                $students->whereKey($data['student_id']);
            }
            $students->select(['id', 'title'])->lockForUpdate()->chunkById(200, function ($batch) use ($data, $month, &$count) {
                $issued = AdminRecord::where('section', 'dues')->where('billing_month', $month)
                    ->whereIn('student_id', $batch->modelKeys())->lockForUpdate()->pluck('student_id')->flip();
                $now = now();
                $rows = $batch->reject(fn ($student) => $issued->has($student->id))->map(fn ($student) => [
                    'section' => 'dues', 'student_id' => $student->id, 'billing_month' => $month,
                    'title' => $student->title, 'status' => 'unpaid', 'amount' => $data['amount'], 'date' => $month,
                    'created_at' => $now, 'updated_at' => $now,
                ])->values()->all();
                if (!$rows) return;

                AdminRecord::insert($rows);
                $count += count($rows);
            });

            return $count;
        }, 3);

        return redirect()->route('admin.dues', ['month' => $data['month']])->with('success', $count
            ? "{$count} tagihan iuran berhasil dibuat."
            : 'Semua siswa yang dipilih sudah punya tagihan untuk bulan ini.');
    }

    public function pay(Request $request, int $id)
    {
        $paidOn = $request->validate(['paid_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:'.Carbon::today('Asia/Jayapura')->toDateString()]])['paid_on'];
        $changed = false;
        $month = DB::transaction(function () use ($id, $paidOn, $request, &$changed) {
            $due = AdminRecord::where('section', 'dues')->whereNotNull('student_id')->whereNotNull('billing_month')->lockForUpdate()->findOrFail($id);
            if ($due->status === 'paid') {
                return $due->billing_month->format('Y-m');
            }
            abort_unless($due->status === 'unpaid' && (float) $due->amount > 0, 409);
            AdminRecord::create([
                'section' => 'cashbook', 'title' => Str::substr('Iuran '.$due->title, 0, 255), 'subtitle' => 'IURAN-'.$due->id,
                'status' => 'income', 'amount' => $due->amount, 'date' => $paidOn, 'payload' => ['dues_id' => $due->id],
            ]);
            $due->update(['status' => 'paid', 'payload' => [
                ...($due->payload ?? []),
                'paid_on' => $paidOn,
                'verified_at' => now()->toIso8601String(),
                'verified_by' => $request->user('web')->id,
            ]]);
            $changed = true;
            return $due->billing_month->format('Y-m');
        });

        $returnFilters = array_filter($request->only(['q', 'status', 'class']), 'is_string');
        return redirect()->route('admin.dues', ['month' => $month, ...$returnFilters])
            ->with('success', $changed ? 'Pembayaran iuran tercatat di Buku Kas.' : 'Pembayaran ini sudah tercatat.');
    }

    public function receipt(int $id)
    {
        $due = AdminRecord::where('section', 'dues')->findOrFail($id);

        return AdminManualPayment::download($due, 'IURAN');
    }

    private function validMonth(mixed $month): bool
    {
        return is_string($month) && preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $month) === 1;
    }
}
