<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminScheduleStatusController extends Controller
{
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => ['required', 'in:regular,holiday'],
            'session_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today('Asia/Jayapura')->toDateString(), 'before_or_equal:9999-12-31'],
            'reason' => ['required_if:status,holiday', 'nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($id, $data): void {
            $schedule = AdminRecord::where('section', 'schedules')->lockForUpdate()->findOrFail($id);
            if ($data['status'] === 'holiday') {
                $sessionDate = Carbon::parse($data['session_date'], 'Asia/Jayapura');
                if (data_get($schedule->payload, 'start_time') && $schedule->date
                    && ($data['session_date'] < $schedule->date->toDateString() || $sessionDate->dayOfWeekIso !== $schedule->date->dayOfWeekIso)) {
                    throw ValidationException::withMessages(['session_date' => 'Pilih tanggal yang mengikuti hari latihan rutin dan tidak mendahului sesi pertama.']);
                }
                $schedule->scheduleHolidays()->updateOrCreate(
                    ['session_date' => $data['session_date']],
                    ['reason' => $data['reason']],
                );
            } else {
                $schedule->scheduleHolidays()->where('session_date', $data['session_date'])->delete();
            }
        });

        return back()->with('success', $data['status'] === 'holiday'
            ? 'Libur latihan disimpan untuk tanggal yang dipilih.'
            : 'Sesi pada tanggal yang dipilih kembali mengikuti jadwal rutin.');
    }
}
