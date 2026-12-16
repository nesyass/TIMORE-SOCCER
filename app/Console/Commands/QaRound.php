<?php

namespace App\Console\Commands;

use App\Models\AdminRecord as Record;
use App\Models\AdminStudentAccount;
use App\Models\AdminStudentClass;
use App\Services\AdminManualPayment;
use App\Services\StudentDuesBilling as Billing;
use App\Services\StudentEnrollment;
use App\Services\StudentFamily;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class QaRound extends Command
{
    protected $signature = 'qa:round {round=1 : Nomor putaran 1-999}';
    protected $description = 'Tambahkan satu putaran data QA lokal tanpa menimpa hasil uji sebelumnya';
    private array $files = [];
    private array $report = [];
    private int $round;
    private int $admin;
    private Carbon $today;

    public function handle(): int
    {
        if (!app()->environment('local', 'testing') || !in_array(DB::connection()->getConfig('host'), ['localhost', '127.0.0.1', '::1'])) {
            $this->error('Khusus database lokal.');
            return self::FAILURE;
        }
        if (!preg_match('/^[1-9][0-9]{0,2}$/D', $this->argument('round'))) return self::FAILURE;
        $this->round = (int) $this->argument('round');
        $this->today = today('Asia/Jayapura');
        $this->files = [];
        $this->report = ["Nama\tKelas\tSkenario awal\tUsername\tSandi sementara"];
        $file = "qa/putaran-{$this->round}.txt";
        try {
            DB::transaction(function () use ($file) {
                $this->admin = (int) DB::table('users')->where('is_admin', true)->orderBy('id')->lockForUpdate()->value('id');
                if (!$this->admin) throw new \RuntimeException('Buat admin terlebih dahulu.');
                if (Storage::disk('local')->exists($file) || Record::whereSection('registrations')->where('payload->qa_round', $this->round)->exists()) {
                    $this->warn('Putaran sudah ada. Tidak ada perubahan. Gunakan nomor lain untuk data baru.');
                    return;
                }
                $groups = array_keys(AdminStudentClass::activeOptions(true));
                if (!$groups) throw new \RuntimeException('Aktifkan kelas terlebih dahulu.');
                $this->students($groups);
                $this->teams($groups);
                $this->write($file, implode(PHP_EOL, $this->report));
            });
        } catch (\Throwable $e) {
            if ($this->files) Storage::disk('local')->delete($this->files);
            throw $e;
        }
        $this->info(Storage::disk('local')->path($file));
        return self::SUCCESS;
    }

    private function write(string $path, string $contents): void
    {
        if (!Storage::disk('local')->put($path, $contents)) throw new \RuntimeException('Gagal menyimpan berkas QA.');
        $this->files[] = $path;
    }

    private function document(string $label, string $name, bool $receipt = false): string
    {
        $path = ($receipt ? 'payment-receipts/' : 'registration-documents/').Str::uuid().'.png';
        $image = imagecreatetruecolor(800, 240);
        imagefill($image, 0, 0, imagecolorallocate($image, 245, 247, 250));
        $ink = imagecolorallocate($image, 21, 43, 72);
        foreach (['TIMORE SOCCER SCHOOL   /   SIMULASI QA', $label, $name, 'Data fiktif. Tidak berlaku sebagai dokumen resmi.'] as $i => $line) {
            imagestring($image, 5, 30, 26 + $i * 52, $line, $ink);
        }
        ob_start();
        imagepng($image);
        $this->write($path, ob_get_clean());
        return $path;
    }

    private function students(array $groups): void
    {
        $names = [
            'Aditya Saputra','Bianca Lestari','Cakra Utama','Dewi Ananda','Evan Maulana','Farah Putri',
            'Gavin Prakoso','Hana Maharani','Ilham Ramadhan','Jasmine Kirana','Kevin Wijaya','Laras Pertiwi',
            'Marcel Kurnia','Nadia Permata','Oscar Wenda','Putra Mandala','Qila Azzahra','Reno Sanjaya',
            'Salma Zahra','Tio Laksono','Utari Indah','Vino Pradana','Wulan Kusuma','Yusuf Bahari',
            'Zahra Amalia','Ardi Setiawan','Bintang Siregar','Citra Saputra','Daffa Lestari','Elsa Utama',
        ];
        $past = Record::whereSection('attendances')->where('date', '<', $this->today->toDateString())
            ->where('date', '>=', $this->today->copy()->subWeeks(3)->toDateString())
            ->get()->groupBy('attendance_class_age');
        foreach ($names as $i => $base) {
            $name = $base.' QA'.$this->round;
            $family = $i >= 27 ? $i - 27 : $i;
            $group = $groups[($i + (int) ($i >= 27)) % count($groups)];
            $age = (int) substr($group, 2);
            $kk = sprintf('99070000%04d%04d', $this->round, $family);
            $mother = ['Sinta','Maya','Diana','Intan','Lina','Rini'][$family % 6].' '.Str::after($names[$family], ' ');
            $docs = [];
            foreach (StudentEnrollment::DOCUMENTS as $key => $label) {
                if ($key === 'dokumen_ijazah' && $i % 2) continue;
                $docs[$key] = $this->document($label, $name);
            }
            $profile = StudentEnrollment::profile([
                'nama_wali' => $mother, 'nama_ibu' => $mother,
                'nama_ayah' => ['Arif','Rudi','David','Fajar','Ari'][$family % 5].' '.Str::after($names[$family], ' '),
                'program_usia' => $group, 'no_whatsapp' => sprintf('080000%03d%03d', $this->round, $family),
                'nik' => sprintf('98070000%04d%04d', $this->round, $i), 'nomor_kk' => $kk,
                'tanggal_lahir' => sprintf('%04d-%02d-%02d', $this->today->year - $age + 1, 1 + $i % 12, 1 + $i % 27),
                'tempat_lahir' => 'Jayapura', 'alamat' => 'Jl. Tunas Muda No. '.($family + 1).', Jayapura',
                'hubungan_wali' => 'Ibu', 'asal_sekolah' => ['SD Pelita','SD Harapan','SD Nusantara'][$family % 3],
                'catatan' => ['Ingin berlatih menjadi kiper.', 'Pernah ikut futsal sekolah.', 'Dijemput oleh orang tua.'][$i % 3],
            ], $docs) + ['qa_round' => $this->round];
            $status = match (true) {
                $i < 15 => 'active', $i < 18 => 'waiting_payment', $i < 21 => 'new',
                $i < 24 => 'waiting_payment', $i < 27 => 'expired', default => 'new',
            };
            $joined = match (true) {
                $i < 12 => $this->today->copy()->startOfMonth()->subMonths($i >= 9 ? 2 : 1),
                $i < 15 => $this->today->copy()->startOfMonth()->subMonth(),
                $status === 'expired' => $this->today->copy()->subDays(9 + $i % 3),
                default => $this->today->copy(),
            };
            $stamp = $joined->toIso8601String();
            $reg = new Record(['section'=>'registrations', 'title'=>$name, 'subtitle'=>'Kelas U'.$age,
                'status'=>$status, 'amount'=>100000, 'date'=>$joined, 'payload'=>$profile + [
                    'payment_instructions_sent_at' => $status === 'new' ? null : $stamp,
                ]]);
            StudentFamily::applyRegistrationFee($reg);
            $reg->created_at = $joined->copy()->utc();
            $reg->save();
            if ($i >= 18) {
                $scenario = $i >= 27 ? 'Saudara satu KK, bebas pendaftaran' : $status;
                $this->report[] = "$name\t$group\t$scenario";
                continue;
            }
            $inactive = $i >= 12 && $i < 15;
            $student = Record::create(['section'=>'students','title'=>$name,'subtitle'=>'REG-'.$reg->id,
                'status'=>$inactive ? 'inactive' : 'active','date'=>$joined,'kk_key'=>StudentFamily::key($kk),
                'payload'=>$profile + ['registration_id'=>$reg->id]]);
            $assignment = ['student_id'=>$student->id, 'class_age'=>$age];
            DB::table('student_class_assignments')->insert($assignment + ['active'=>1,'effective_on'=>$joined->toDateString()]);
            if ($inactive) DB::table('student_class_assignments')->insert($assignment + ['active'=>0,'effective_on'=>$this->today->copy()->startOfMonth()->toDateString()]);
            $access = $i >= 15 ? AdminStudentAccount::issuePendingAccess($student) : ['access_sent_at'=>$stamp];
            $reg->update(['payload'=>$reg->payload + $access + ['verified_at'=>$stamp,'verified_by'=>$this->admin,
                'paid_at'=>$stamp,'payment_method'=>'cash','student_id'=>$student->id]]);
            $payment = ['amount'=>$reg->amount,'date'=>$joined->toDateString()];
            AdminManualPayment::postIncome($reg, $payment);
            Billing::coverEnrollmentMonth($student, $reg, $payment);
            if ($i >= 15) {
                $this->report[] = "$name\t$group\tPembayaran terverifikasi, akses belum dikirim";
                continue;
            }
            $credentials = AdminStudentAccount::issueFor($student);
            $scenario = $inactive ? 'Nonaktif' : $this->dues($student, $i);
            $this->report[] = implode("\t", [$name, $group, $scenario, $credentials['username'], $credentials['password']]);
            if ($inactive) continue;
            foreach ($past->get($age, collect())->unique(fn ($r) => $r->date->toDateString()) as $k => $mark) {
                if ($mark->date->toDateString() < $joined->toDateString()) continue;
                Record::create(['section'=>'attendances','title'=>'Latihan U'.$age,'student_id'=>$student->id,
                    'date'=>$mark->date,'attendance_class_age'=>$age,
                    'status'=>['present','present','excused','present','sick','absent','present'][($i + $mark->date->day) % 7],
                    'payload'=>['daily'=>true,'group'=>$group,'recorded_by'=>$this->admin]]);
            }
        }
    }

    private function dues(Record $student, int $i): string
    {
        $month = $this->today->copy()->startOfMonth();
        foreach ($i >= 9 ? [1, 0] : [0] as $offset) {
            $period = $month->copy()->subMonths($offset);
            $rate = Billing::publishedRate($period->toDateString()) ?? '50000.00';
            Billing::issue($period->format('Y-m'), $rate, $student->id, null);
        }
        $bill = Billing::bills()->whereStudentId($student->id)->whereBillingMonth($month->toDateString())->sole();
        $stamp = now()->toIso8601String();
        if ($i < 6) {
            $pending = $i < 3;
            $label = 'SPP '.$month->format('m/Y').' - Rp '.number_format($bill->amount, 0, ',', '.');
            $bill->update(['payload'=>[...$bill->payload, 'payment_method'=>'Transfer Bank',
                'receipt_uploaded_at'=>$stamp, 'payment_receipt'=>$this->document($label, $student->title, true),
                'receipt_review'=>$pending ? 'pending' : 'rejected',
                'receipt_rejection_reason'=>$pending ? null : 'Tanggal transaksi belum terlihat. Mohon unggah ulang bukti yang lengkap.']]);
            return $pending ? 'Perlu validasi' : 'Bukti ditolak, bisa unggah ulang';
        }
        if ($i < 9) {
            $bill->update(['status'=>'waived','amount'=>0,'payload'=>[...$bill->payload,
                'waiver_reason'=>'Beasiswa pembinaan bulan ini','waived_by'=>$this->admin,'waived_at'=>$stamp]]);
            return 'SPP dibebaskan';
        }
        return 'Tunggakan dua bulan';
    }

    private function teams(array $groups): void
    {
        $event = Record::whereSection('tournaments')->whereStatus('published')->get()
            ->first(fn ($r) => $r->canOpenTeamRegistration() && (float) data_get($r->payload, 'content.entry_fee') > 0);
        if (!$event) {
            $event = Record::create(['section'=>'tournaments','title'=>'Festival Tunas Muda QA'.$this->round,
                'date'=>$this->today->copy()->addWeeks(3),'status'=>'published','payload'=>['content'=>[
                    'categories'=>implode(', ', $groups), 'event_status'=>'ongoing','entry_fee'=>250000,
                    'opens_on'=>$this->today->copy()->subWeeks(2)->toDateString(),
                    'closes_on'=>$this->today->copy()->addWeeks(2)->toDateString(),
                    'address'=>'Lapangan Timore, Jayapura','organizer'=>'Timore Soccer School',
                    'summary'=>'Festival pembinaan antarsekolah sepak bola.','rules'=>'Siapkan daftar pemain dan bukti usia.']]]); 
        }
        $this->report[] = PHP_EOL.'Turnamen: '.$event->title;
        $categories = $event->tournamentCategories();
        $clubs = ['Bintang Timur','Merpati','Rajawali Biru','Mutiara Selatan','Tunas Hijau','Pelita Muda',
            'Sinar Pagi','Garuda Putih','Tunas Merah','Ombak Utara','Cakrawala','Bintang Laut'];
        foreach ($clubs as $i => $base) {
            $name = $base.' QA'.$this->round;
            $club = 'SSB '.$base;
            $category = $categories[$i % count($categories)];
            $status = ['new','waiting_payment','active','expired'][intdiv($i, 3)];
            $date = $status === 'expired' ? $this->today->copy()->subDays(9) : $this->today;
            $stamp = $date->toIso8601String();
            $team = $event->teamEntries()->make(['section'=>'team-registrations','title'=>$name,'subtitle'=>$club,
                'team_entry_key'=>$event->teamEntryKey($club, $name, $category),'status'=>$status,'date'=>$date,
                'amount'=>$event->payload['content']['entry_fee'],'payload'=>[
                    'category'=>$category,'contact_name'=>['Rico','Damar','Daniel','Andi'][$i % 4].' Pratama',
                    'whatsapp'=>sprintf('080000%03d%03d', $this->round, 100 + $i),
                    ...($status !== 'new' ? ['payment_instructions_sent_at'=>$stamp] : []),
                    ...($status === 'active' ? ['verified_at'=>$stamp,'verified_by'=>$this->admin,'paid_at'=>$stamp,
                        'payment_receipt'=>$this->document('Pembayaran turnamen', $name, true)] : []),
                ]]);
            $team->created_at = $date->copy()->utc();
            $team->save();
            if ($status === 'active') AdminManualPayment::postIncome($team, ['amount'=>$team->amount,'date'=>$date->toDateString()]);
            $this->report[] = "$name\t$category\t$status";
        }
    }
}
