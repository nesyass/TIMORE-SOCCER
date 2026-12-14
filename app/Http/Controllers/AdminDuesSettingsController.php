<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Models\BillingFamily;
use App\Models\DuesSetting;
use App\Services\StudentDuesBilling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminDuesSettingsController extends Controller
{
    public function edit(Request $request)
    {
        if ($request->filled('registration')) {
            $registration = AdminRecord::where('section', 'registrations')->whereIn('status', AdminRecord::OPEN_REGISTRATION_STATUSES)
                ->whereNull('payload->verified_at')->findOrFail($request->integer('registration'));

            return view('admin.registration-discount', compact('registration'));
        }

        $settings = DuesSetting::find(1);
        return view('admin.dues-settings', compact('settings'));
    }

    public function monthly(Request $request)
    {
        $values = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'cash' => ['nullable', 'string', 'max:240'],
            'bank' => ['nullable', 'string', 'max:240'],
            'wallet' => ['nullable', 'string', 'max:240'],
        ]);
        StudentDuesBilling::ensureMonthly();
        $settings = [
            'amount' => $values['amount'], 'start_month' => today('Asia/Jayapura')->startOfMonth()->toDateString(),
            'automatic' => true, 'interval_months' => 1, 'issue_day' => 1, 'due_day' => 10,
            'cash' => $values['cash'] ?? null, 'bank' => $values['bank'] ?? null, 'wallet' => $values['wallet'] ?? null,
        ];
        DuesSetting::upsert([['id' => 1, ...$settings]], ['id'], array_keys($settings));

        return redirect()->route('admin.dues')->with('success', 'Pengaturan iuran disimpan.');
    }

    public function publish(Request $request)
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m', 'regex:/^[1-9][0-9]{3}-/'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:999999999999.99'],
            'publish_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-22'],
            'cash' => ['nullable', 'string', 'max:240'],
            'bank' => ['nullable', 'string', 'max:240'],
            'wallet' => ['nullable', 'string', 'max:240'],
        ]);
        $month = $data['month'].'-01';
        $today = today('Asia/Jayapura');
        $publishOn = max($data['publish_on'], $today->toDateString());

        $alreadyPublished = DB::transaction(function () use ($data, $month, $publishOn, $today) {
            $existing = DB::table('dues_publications')->where('billing_month', $month)->lockForUpdate()->first();
            if ($existing?->published_at && StudentDuesBilling::cents((string) $existing->amount) !== StudentDuesBilling::cents((string) $data['amount'])) {
                throw ValidationException::withMessages(['amount' => 'Tarif bulan ini sudah terbit dan tidak dapat diubah. Pilih bulan berikutnya untuk tarif baru.']);
            }
            if ($existing?->published_at) {
                DuesSetting::whereKey(1)->update([
                    'cash' => $data['cash'] ?? null, 'bank' => $data['bank'] ?? null, 'wallet' => $data['wallet'] ?? null,
                ]);
                return true;
            }
            $settings = [
                'amount' => $data['amount'], 'start_month' => $today->copy()->startOfMonth()->toDateString(),
                'interval_months' => 1, 'issue_day' => 1, 'due_day' => 10, 'automatic' => false,
                'cash' => $data['cash'] ?? null, 'bank' => $data['bank'] ?? null, 'wallet' => $data['wallet'] ?? null,
            ];
            DuesSetting::upsert([['id' => 1, ...$settings]], ['id'], array_keys($settings));

            DB::table('dues_publications')->upsert([[
                'billing_month' => $month, 'amount' => $data['amount'], 'publish_on' => $publishOn, 'published_at' => null,
            ]], ['billing_month'], ['amount', 'publish_on', 'published_at']);
            StudentDuesBilling::publish($month);
            return false;
        }, 3);

        if ($alreadyPublished) {
            return redirect()->route('admin.dues', ['month' => $data['month']])
                ->with('success', 'Instruksi pembayaran disimpan. Tagihan bulan ini sudah terbit.');
        }
        $scheduled = $publishOn > $today->toDateString();

        return redirect()->route('admin.dues', ['month' => $data['month']])->with('success', $scheduled
            ? 'Tagihan SPP dijadwalkan terbit pada '.Carbon::parse($publishOn)->locale('id')->translatedFormat('d F Y').'.'
            : 'Tagihan SPP diterbitkan dan pemberitahuan tersedia di portal.');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:999999999999.99'],
            'start_month' => ['required', 'date_format:Y-m', 'regex:/^[1-9][0-9]{3}-/'],
            'interval_months' => ['required', 'integer', 'between:1,12'],
            'issue_day' => ['required', 'integer', 'between:1,28', 'lte:due_day'],
            'due_day' => ['required', 'integer', 'between:1,28'],
            'automatic' => ['nullable', 'boolean'],
            'cash' => ['nullable', 'string', 'max:240'],
            'bank' => ['nullable', 'string', 'max:240'],
            'wallet' => ['nullable', 'string', 'max:240'],
        ]);
        $data['start_month'] .= '-01';
        $data['automatic'] = $request->boolean('automatic');
        DuesSetting::upsert([['id' => 1, ...$data]], ['id'], array_keys($data));

        return back()->with('success', 'Jadwal dan tarif iuran disimpan.');
    }

    public function family(Request $request)
    {
        BillingFamily::create($request->validate(['name' => ['required', 'string', 'max:120']]));

        return back()->with('success', 'Keluarga ditambahkan. Pilih anggotanya pada pengaturan siswa atau pendaftaran.');
    }

    public function adjustment(Request $request, string $section)
    {
        $student = $section === 'students';
        $data = $request->validate([
            'record_id' => ['required', 'integer', 'min:1'],
            'family_id' => ['nullable', 'integer', Rule::exists('billing_families', 'id')],
            'kind' => ['required', Rule::in(['none', 'fixed', 'percent'])],
            'value' => ['exclude_if:kind,none', 'required', 'numeric', 'decimal:0,2', 'min:0.01', $request->input('kind') === 'percent' ? 'max:100' : 'max:999999999999.99'],
            'reason' => ['exclude_if:kind,none', 'required', 'string', 'max:160'],
            'from' => $student ? ['exclude_if:kind,none', 'required', 'date_format:Y-m'] : ['exclude'],
            'until' => $student ? ['exclude_if:kind,none', 'nullable', 'date_format:Y-m', 'after_or_equal:from'] : ['exclude'],
        ]);
        DB::transaction(function () use ($section, $student, $data) {
            $record = AdminRecord::where('section', $section)->lockForUpdate()->findOrFail($data['record_id']);
            if (!$student && (!in_array($record->status, AdminRecord::OPEN_REGISTRATION_STATUSES, true) || data_get($record->payload, 'verified_at'))) {
                throw ValidationException::withMessages(['record_id' => 'Pembayaran pendaftaran ini sudah diproses.']);
            }
            $payload = $record->payload ?? [];
            if (array_key_exists('family_id', $data)) {
                $payload['billing_family_id'] = isset($data['family_id']) ? (int) $data['family_id'] : null;
            }
            $rule = $data['kind'] === 'none' ? null : ['kind' => $data['kind'], 'value' => $data['value'], 'reason' => $data['reason']];
            if ($student) {
                $payload['dues_discount'] = $rule ? [...$rule, 'from' => $data['from'], 'until' => $data['until'] ?? null] : null;
            } else {
                $previous = data_get($payload, 'registration_discount');
                if ($rule && (!$record->amount && !$previous)) {
                    throw ValidationException::withMessages(['value' => 'Isi biaya pendaftaran sebelum menetapkan potongan.']);
                }
                $base = $previous['base'] ?? $record->amount;
                $discount = $rule ? StudentDuesBilling::discount(StudentDuesBilling::cents($base), $rule['kind'], $rule['value']) : 0;
                $payload['registration_discount'] = $rule ? [...$rule, 'base' => $base, 'discount' => StudentDuesBilling::decimal($discount)] : null;
                $record->amount = $base === null ? null : StudentDuesBilling::decimal(StudentDuesBilling::cents($base) - $discount);
            }
            $record->update(['payload' => $payload]);
        });

        return back()->with('success', 'Keluarga dan potongan disimpan.');
    }
}
