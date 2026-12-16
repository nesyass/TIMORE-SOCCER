<?php

namespace App\Services;

use App\Models\AdminRecord;
use App\Models\DuesSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentDuesBilling
{
    public const DEFAULT_NOTICE = 'Tagihan SPP sudah terbit. Silakan cek nominal dan cara pembayaran di menu Pembayaran.';

    // Dipanggil dalam transaksi perubahan KK. Bukti yang masih diperiksa harus tetap di keluarga asal.
    public static function changeFamily(AdminRecord $student, ?string $previousKey): void
    {
        $open = self::bills()->where('student_id', $student->id)->where('status', 'unpaid');
        $months = (clone $open)->lockForUpdate()->pluck('billing_month');
        if ($months->isNotEmpty()) {
            $pending = self::bills()->where('status', 'unpaid')->whereIn('billing_month', $months)
                ->whereRaw(self::pendingReceiptSql('records'))
                ->whereHas('student', fn ($q) => $q->whereKey($student->id)
                    ->orWhereIn('kk_key', array_filter([$previousKey, $student->kk_key])));
            if ($pending->lockForUpdate()->first(['id'])) {
                throw ValidationException::withMessages(['nomor_kk' => 'Selesaikan validasi bukti SPP sebelum mengubah nomor KK.']);
            }
            // Salinan tunggakan sebelum siswa masuk tidak boleh berpindah ke KK baru.
            if ($student->date) {
                $open->whereNotNull('payload->family_source_id')
                    ->where('billing_month', '<', $student->date->copy()->startOfMonth()->toDateString())->delete();
            }
        }
        if ($student->kk_key) {
            self::reconcileFamily($student->kk_key);
            if ($student->status === 'active') self::syncFamilyHistory($student);
        }
    }

    public static function syncFamilyHistory(AdminRecord $student): void
    {
        if (!$student->kk_key || !self::familyBills($student->kk_key)
            ->whereIn('status', ['paid', 'unpaid'])
            ->whereNotIn('billing_month', self::bills()->where('student_id', $student->id)->select('billing_month'))
            ->where(fn ($q) => $q->where('status', 'unpaid')
                ->orWhere('billing_month', '>=', $student->date?->copy()->startOfMonth()->toDateString() ?? '1000-01-01'))
            ->exists()) return;

        DB::transaction(function () use ($student) {
            $student = AdminRecord::where('section', 'students')->lockForUpdate()->findOrFail($student->id);
            if (!$student->kk_key) return;
            $bills = self::familyBills($student->kk_key)->whereIn('status', ['paid', 'unpaid'])
                ->orderBy('id')->lockForUpdate()->get();
            foreach ($bills->groupBy(fn ($bill) => $bill->billing_month->toDateString()) as $month => $period) {
                if ($period->contains('student_id', $student->id)) continue;
                $paid = self::familyPayment($period, $student->kk_key);
                if ($paid && $student->date && $month < $student->date->copy()->startOfMonth()->toDateString()) continue;
                $source = $paid ?? $period->where('status', 'unpaid')->sortByDesc('amount')->first();
                if (!$source) continue;
                $payload = array_intersect_key($source->payload ?? [], array_flip(['base_amount', 'period_end', 'due_on']));
                $payload['family_source_id'] = $source->id;
                $bill = AdminRecord::create(['section' => 'dues', 'student_id' => $student->id, 'title' => $student->title,
                    'billing_month' => $month, 'date' => $month, 'status' => 'unpaid', 'amount' => $source->amount, 'payload' => $payload]);
                if ($paid) self::coverFamily(collect([$bill]), $paid);
            }
        }, 3);
    }

    public static function coverEnrollmentMonth(AdminRecord $student, AdminRecord $registration, array $payment): void
    {
        $month = $student->date->copy()->startOfMonth()->toDateString();
        $bill = self::bills()->where('student_id', $student->id)->where('billing_month', $month)->lockForUpdate()->first();
        if ($bill && $bill->status !== 'unpaid') return;

        $coversFamily = $student->kk_key && (float) $payment['amount'] > 0;
        if ($coversFamily && self::familyBills($student->kk_key)->where('billing_month', $month)
            ->where('status', 'unpaid')->whereRaw(self::pendingReceiptSql('records'))->lockForUpdate()->exists()) {
            throw ValidationException::withMessages(['payment' => 'Ada bukti SPP keluarga bulan ini yang menunggu validasi. Periksa bukti tersebut sebelum mengonfirmasi pendaftaran.']);
        }

        $values = [
            'status' => 'paid', 'amount' => '0.00',
            'payload' => [...($bill?->payload ?? []), 'enrollment_registration_id' => $registration->id,
                'paid_on' => $payment['date'], 'payment_method' => 'Termasuk biaya pendaftaran',
                ...($coversFamily ? ['paid_family_key' => $student->kk_key] : [])],
        ];
        if ($bill) {
            $bill->update($values);
        } else {
            AdminRecord::create([...$values, 'section' => 'dues', 'student_id' => $student->id,
                'billing_month' => $month, 'date' => $month, 'title' => $student->title]);
        }
        if ($coversFamily) self::reconcileFamily($student->kk_key, $month);
    }

    // Hanya tarif dasar yang dikunci, bukan nominal setelah potongan atau pelunasan keluarga.
    public static function publishedRate(string $month): ?string
    {
        return DB::table('dues_publications')->where('billing_month', $month)->whereNotNull('published_at')->value('amount')
            ?? self::bills()->where('billing_month', $month)->whereNotNull('payload->base_amount')
                ->oldest('id')->value('payload->base_amount');
    }

    public static function syncPublishedCurrentMonth(?int $studentId = null): void
    {
        $today = today('Asia/Jayapura');
        $month = $today->copy()->startOfMonth()->toDateString();
        $publication = DB::table('dues_publications')->where('billing_month', $month)->first();
        $settings = null;

        if ($publication) {
            if (!$publication->published_at || $publication->publish_on > $today->toDateString()) return;
            $amount = $publication->amount;
        } else {
            $settings = DuesSetting::find(1);
            $notices = DB::table('dues_notices')->where('published_at', '<=', now());
            if (!(clone $notices)->where('billing_month', $month)->exists()) {
                $period = $settings?->periodFor($today);
                if (!$period || !$notices->where('billing_month', $period->toDateString())->exists()) return;
                $month = $period->toDateString();
            }
        }

        $missing = AdminRecord::where('section', 'students')->where('status', 'active')
            ->when($studentId !== null, fn ($students) => $students->whereKey($studentId))
            ->whereNotIn('records.id', self::bills()->where('billing_month', $month)->select('student_id'));
        if (!$missing->exists()) return;

        if (!$publication) {
            $bill = self::bills()->where('billing_month', $month)->where('amount', '>', 0)->oldest('id')->first();
            $amount = self::publishedRate($month) ?? $bill?->amount ?? $settings?->amount ?? DuesSetting::DEFAULT_AMOUNT;
        }

        self::issue(substr($month, 0, 7), $amount, $studentId, $settings, $publication?->publish_on);
    }

    public static function income(Carbon $day): Builder
    {
        return AdminRecord::where('section', 'cashbook')->where('status', 'income')
            ->whereNotNull('cash_payment_source')
            ->whereBetween('date', [$day->copy()->startOfMonth()->toDateString(), $day->copy()->endOfMonth()->toDateString()]);
    }

    public static function ensureMonthly(): void
    {
        $month = today('Asia/Jayapura')->startOfMonth()->toDateString();
        $publication = DB::table('dues_publications')->where('billing_month', $month)->first();
        if ($publication?->published_at) return;
        if (!$publication) {
            DB::table('dues_publications')->insertOrIgnore([
                'billing_month' => $month,
                'amount' => self::publishedRate($month) ?? DuesSetting::find(1)?->amount ?? DuesSetting::DEFAULT_AMOUNT,
                'publish_on' => $month,
            ]);
        }
        self::publish($month);
    }

    public static function publishReady(): void
    {
        DB::table('dues_publications')->whereNull('published_at')
            ->where('publish_on', '<=', today('Asia/Jayapura')->toDateString())
            ->orderBy('billing_month')->pluck('billing_month')
            ->each(fn ($month) => self::publish($month));
    }

    public static function publish(string $month): void
    {
        DB::transaction(function () use ($month) {
            $publication = DB::table('dues_publications')->where('billing_month', $month)->lockForUpdate()->first();
            if (!$publication || $publication->published_at || $publication->publish_on > today('Asia/Jayapura')->toDateString()) return;

            self::issue(substr($month, 0, 7), $publication->amount, null, null, $publication->publish_on);
            DB::table('dues_notices')->insertOrIgnore([
                'billing_month' => $month, 'message' => self::DEFAULT_NOTICE, 'published_at' => now(),
            ]);
            DB::table('dues_publications')->where('billing_month', $month)->update(['published_at' => now()]);
        }, 3);
    }

    public static function issueScheduled(): void
    {
        $settings = DuesSetting::find(1);
        if (!$settings?->automatic) return;

        $today = today('Asia/Jayapura');
        $period = $settings->periodFor($today);
        if (!$period || $today->lt($period->copy()->day($settings->issue_day))) return;

        DB::transaction(function () use ($period, $settings) {
            $count = self::issue($period->format('Y-m'), self::publishedRate($period->toDateString()) ?? $settings->amount, null, $settings);
            if ($count) {
                DB::table('dues_notices')->insertOrIgnore([
                    'billing_month' => $period->toDateString(),
                    'message' => self::DEFAULT_NOTICE,
                    'published_at' => now(),
                ]);
            }
        }, 3);
    }

    public static function issue(string $month, string $amount, ?int $studentId, ?DuesSetting $settings, ?string $publishOn = null): int
    {
        $start = Carbon::createFromFormat('!Y-m', $month, 'Asia/Jayapura');
        $end = $start->copy()->addMonths(($settings?->interval_months ?? 1) - 1)->endOfMonth();
        $dueOn = $start->copy()->day($settings?->due_day ?? 10)->toDateString();
        if ($publishOn) {
            $dueOn = max($dueOn, Carbon::parse($publishOn)->addDays(9)->toDateString());
        }

        return DB::transaction(function () use ($start, $end, $dueOn, $amount, $studentId) {
            $lockedRate = self::publishedRate($start->toDateString());
            if ($lockedRate !== null && self::cents($lockedRate) !== self::cents($amount)) {
                throw ValidationException::withMessages(['amount' => 'Tarif periode ini sudah terkunci. Pilih bulan lain untuk mengubah tarif.']);
            }
            // Penerbitan manual per siswa juga mencakup saudara aktif dengan KK yang sama.
            $familyKey = $studentId ? AdminRecord::where('section', 'students')->whereKey($studentId)->value('kk_key') : null;
            $count = 0;
            $students = AdminRecord::where('section', 'students')->where('status', 'active')
                ->where(fn ($query) => $query->whereNull('date')->orWhere('date', '<=', $end->toDateString()))
                ->when($studentId, fn ($query) => $familyKey ? $query->where('kk_key', $familyKey) : $query->whereKey($studentId));
            $students->select(['id', 'title', 'payload'])->lockForUpdate()->chunkById(200, function ($batch) use ($start, $end, $dueOn, $amount, &$count) {
                $issued = AdminRecord::where('section', 'dues')->whereIn('student_id', $batch->modelKeys())
                    ->whereBetween('billing_month', [$start->copy()->subMonths(11)->toDateString(), $end->toDateString()])
                    ->lockForUpdate()->get(['student_id', 'billing_month', 'payload'])
                    ->filter(fn ($bill) => (data_get($bill->payload, 'period_end') ?? $bill->billing_month->copy()->endOfMonth()->toDateString()) >= $start->toDateString())
                    ->pluck('student_id')->flip();

                $now = now();
                $rows = $batch->reject(fn ($student) => $issued->has($student->id))->map(function ($student) use ($start, $end, $dueOn, $amount, $now) {
                    $base = self::cents($amount);
                    $rule = data_get($student->payload, 'dues_discount');
                    $month = $start->format('Y-m');
                    $discount = $rule && $rule['from'] <= $month && (!$rule['until'] || $rule['until'] >= $month)
                        ? self::discount($base, $rule['kind'], $rule['value']) : 0;
                    $net = $base - $discount;

                    return [
                        'section' => 'dues', 'student_id' => $student->id, 'billing_month' => $start->toDateString(),
                        'title' => $student->title, 'status' => $net === 0 ? 'waived' : 'unpaid',
                        'amount' => self::decimal($net), 'date' => $start->toDateString(),
                        'payload' => json_encode([
                            'base_amount' => self::decimal($base), 'discount_amount' => self::decimal($discount),
                            'discount_reason' => $discount ? $rule['reason'] : null,
                            'period_end' => $end->toDateString(), 'due_on' => $dueOn,
                        ], JSON_THROW_ON_ERROR),
                        'created_at' => $now, 'updated_at' => $now,
                    ];
                })->values()->all();
                if ($rows) AdminRecord::insert($rows);
                $count += count($rows);
            });

            if ($count) {
                $paidFamilies = self::bills()->join('records as students', 'students.id', '=', 'records.student_id')
                    ->where('records.billing_month', $start->toDateString())->where('records.status', 'paid')
                    ->whereNotNull('students.kk_key')->distinct()->pluck('students.kk_key');
                foreach ($paidFamilies as $key) {
                    self::reconcileFamily($key, $start->toDateString());
                }
            }

            return $count;
        }, 3);
    }

    public static function bills(): Builder
    {
        return AdminRecord::where('records.section', 'dues')->whereNotNull('records.student_id')->whereNotNull('records.billing_month');
    }

    public static function familyBills(string $key): Builder
    {
        return self::bills()->whereHas('student', fn ($students) => $students->where('kk_key', $key));
    }

    public static function paymentSet(AdminRecord $bill, ?string $key): Builder
    {
        return $key
            ? self::familyBills($key)->where('billing_month', $bill->billing_month)
            : self::bills()->whereKey($bill->id);
    }

    public static function pendingReceiptSql(string $table): string
    {
        return "JSON_TYPE(JSON_EXTRACT({$table}.payload, '$.payment_receipt')) = 'STRING'
            AND COALESCE(JSON_UNQUOTE(JSON_EXTRACT({$table}.payload, '$.receipt_review')), 'pending') = 'pending'";
    }

    public static function openFamilies(array $months, ?Collection $keys = null): QueryBuilder
    {
        $pending = self::pendingReceiptSql('records');

        return self::bills()->join('records as students', 'students.id', '=', 'records.student_id')
            ->whereNotNull('students.kk_key')->when($keys, fn ($query) => $query->whereIn('students.kk_key', $keys))
            ->whereIn('records.billing_month', $months)->where('records.status', 'unpaid')
            ->selectRaw("students.kk_key, records.billing_month, COUNT(*) AS member_count, MAX(records.amount) AS amount,
                MIN(CASE WHEN {$pending} THEN records.id END) AS pending_id,
                MAX(CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(records.payload, '$.receipt_review')) = 'rejected'
                    THEN records.id END) AS rejected_id")
            ->groupBy('students.kk_key', 'records.billing_month')->toBase();
    }

    // Resolve proof in batches, without copying private file paths into sibling records.
    public static function receiptSources(Collection $bills): Collection
    {
        $covered = $bills->pluck('payload.covered_by_due_id')->filter()->unique();
        $payments = $covered->isEmpty() ? collect() : self::bills()->whereKey($covered->all())
            ->where('status', 'paid')->with('student')->get()->keyBy('id');
        $sources = $bills->keyBy('id')->map(function ($bill) use ($payments) {
            $id = data_get($bill->payload, 'covered_by_due_id');
            if (!$id) return $bill;

            $source = $payments->get($id);
            $key = $bill->student?->kk_key;
            if (!$source || !$key || $bill->status !== 'paid'
                || $source->student?->kk_key !== $key
                || data_get($source->payload, 'paid_family_key') !== $key
                || !$source->billing_month->equalTo($bill->billing_month)) return null;

            return $source;
        })->filter();

        $ids = $sources->pluck('payload.enrollment_registration_id')->filter()->unique();
        $registrations = $ids->isEmpty() ? collect() : AdminRecord::where('section', 'registrations')
            ->whereKey($ids->all())->get()->keyBy('id');
        return $sources->map(function ($source) use ($registrations) {
            $id = data_get($source->payload, 'enrollment_registration_id');
            if ($id) {
                return $source->status === 'paid' && (int) data_get($source->student?->payload, 'registration_id') === (int) $id
                    ? $registrations->get($id) : null;
            }
            if ($source->status === 'paid' && $source->receiptReviewStatus() === 'rejected') return null;
            return $source;
        })->filter(fn ($record) => filled(data_get($record?->payload, 'payment_receipt')));
    }

    public static function familySummary(Collection $bills): Collection
    {
        $keys = $bills->pluck('student.kk_key')->filter()->unique();
        if ($keys->isEmpty()) return collect();

        $months = $bills->pluck('billing_month')->filter()->map->toDateString()->unique();

        return self::openFamilies($months->all(), $keys)->get()
            ->keyBy(fn ($row) => $row->kk_key.':'.$row->billing_month);
    }

    public static function reconcileFamily(string $key, ?string $month = null): void
    {
        $bills = self::familyBills($key)->when($month, fn ($query) => $query->where('billing_month', $month))
            ->whereIn('status', ['paid', 'unpaid'])->orderBy('id')->lockForUpdate()->get();

        foreach ($bills->groupBy(fn ($bill) => $bill->billing_month->toDateString()) as $period) {
            $paid = self::familyPayment($period, $key);
            if ($paid) {
                self::coverFamily($period->where('status', 'unpaid'), $paid);
            }
        }
    }

    public static function familyPayment(Collection $bills, string $key): ?AdminRecord
    {
        return $bills->first(fn ($bill) => $bill->status === 'paid'
            && !data_get($bill->payload, 'covered_by_due_id')
            && (!data_get($bill->payload, 'enrollment_registration_id') || data_get($bill->payload, 'paid_family_key'))
            && data_get($bill->payload, 'paid_family_key', $key) === $key);
    }

    public static function coverFamily(Collection $bills, AdminRecord $paid): void
    {
        $payment = array_intersect_key($paid->payload ?? [], array_flip(['paid_on', 'payment_method', 'cashbook_id', 'verified_at', 'verified_by']));
        foreach ($bills as $bill) {
            $bill->update(['status' => 'paid', 'amount' => 0, 'payload' => [
                ...($bill->payload ?? []), ...$payment,
                'covered_by_due_id' => $paid->id,
                'receipt_review' => $bill->receiptReviewStatus() === 'pending' ? 'covered' : $bill->receiptReviewStatus(),
            ]]);
        }
    }

    public static function cents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    public static function decimal(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    public static function discount(int $base, string $kind, string $value): int
    {
        $value = self::cents($value);

        return $kind === 'percent' ? intdiv($base * $value + 5000, 10000) : min($base, $value);
    }
}
