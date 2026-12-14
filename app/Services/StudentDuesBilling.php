<?php

namespace App\Services;

use App\Models\AdminRecord;
use App\Models\DuesSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StudentDuesBilling
{
    public const DEFAULT_NOTICE = 'Tagihan SPP sudah terbit. Silakan cek nominal, jatuh tempo, dan cara pembayaran di menu Pembayaran.';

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
            $bill = self::bills()->where('billing_month', $month)->oldest('id')->first();
            $amount = data_get($bill?->payload, 'base_amount') ?? $bill?->amount ?? $settings?->amount ?? DuesSetting::DEFAULT_AMOUNT;
        }

        self::issue(substr($month, 0, 7), $amount, $studentId, $settings, $publication?->publish_on);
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
            $count = self::issue($period->format('Y-m'), $settings->amount, null, $settings);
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
            // Penerbitan manual per siswa juga mencakup saudara aktif dengan KK yang sama.
            $familyKey = $studentId ? AdminRecord::where('section', 'students')->whereKey($studentId)->value('kk_key') : null;
            $count = 0;
            $students = AdminRecord::where('section', 'students')->where('status', 'active')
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
