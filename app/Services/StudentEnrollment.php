<?php

namespace App\Services;

use App\Models\AdminRecord;
use App\Support\MediaStorage;
use App\Support\UploadLimits;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentEnrollment
{
    public static function nikKey(string $nik): string
    {
        return hash_hmac('sha256', 'student-nik:'.$nik, config('app.key'));
    }

    public const IDENTITY_FIELDS = [
        'nik' => 'NIK siswa', 'nomor_kk' => 'Nomor KK', 'nama_ayah' => 'Nama lengkap ayah',
        'nama_ibu' => 'Nama lengkap ibu', 'tempat_lahir' => 'Tempat lahir', 'alamat' => 'Alamat',
        'hubungan_wali' => 'Hubungan kontak WhatsApp dengan siswa', 'asal_sekolah' => 'Asal sekolah',
    ];

    public const DOCUMENTS = [
        'dokumen_kk' => 'Kartu keluarga', 'dokumen_akta' => 'Akta kelahiran', 'dokumen_ijazah' => 'Ijazah terakhir',
    ];

    public static function validate(Request $request, array $studentClasses, array $fieldNames = [], bool $requireReceipt = false): array
    {
        $rules = [
            'nama_siswa' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date_format:Y-m-d', 'after_or_equal:1995-01-01', 'before:'.today('Asia/Jayapura')->toDateString()],
            'program_usia' => ['required', 'string', Rule::in(array_keys($studentClasses))],
            'nama_wali' => ['required', 'string', 'max:120'],
            'no_whatsapp' => WhatsAppClickToChat::numberRules(),
            'catatan' => ['nullable', 'string', 'max:1000'],
            'nik' => ['bail', 'required', 'string', 'digits:16', 'different:nomor_kk',
                function ($attribute, $value, $fail) {
                    if (AdminRecord::where('nik_key', self::nikKey($value))->exists()) {
                        $fail('NIK siswa sudah terdaftar. Periksa nomor atau hubungi admin.');
                    }
                }],
            'nomor_kk' => ['required', 'digits:16'],
            'nama_ayah' => ['required', 'string', 'max:120'],
            'nama_ibu' => ['required', 'string', 'max:120'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:500'],
            'hubungan_wali' => ['required', Rule::in(['Ayah', 'Ibu', 'Wali lainnya'])],
            'asal_sekolah' => ['required', 'string', 'max:150'],
            'dokumen_kk' => UploadLimits::receipt(required: true),
            'dokumen_akta' => UploadLimits::receipt(required: true),
            'dokumen_ijazah' => UploadLimits::receipt(),
        ];
        // Pesan bawaan Laravel berbahasa Inggris; setiap kolom diberi pesan Indonesia yang jelas.
        $labels = [
            'nama_siswa' => 'nama lengkap siswa', 'tanggal_lahir' => 'tanggal lahir siswa', 'program_usia' => 'kelas usia',
            'nama_wali' => 'nama orang tua/wali', 'no_whatsapp' => 'nomor WhatsApp', 'catatan' => 'catatan',
            'nik' => 'NIK siswa', 'nomor_kk' => 'nomor KK', 'nama_ayah' => 'nama lengkap ayah', 'nama_ibu' => 'nama lengkap ibu',
            'tempat_lahir' => 'tempat lahir', 'alamat' => 'alamat domisili', 'hubungan_wali' => 'hubungan kontak WhatsApp dengan siswa',
            'asal_sekolah' => 'sekolah asal',
        ];
        $generic = [];
        foreach ($labels as $field => $label) {
            $generic["$field.required"] = 'Isi '.$label.'.';
            $generic["$field.string"] = ucfirst($label).' harus berupa teks.';
            $generic["$field.max"] = ucfirst($label).' terlalu panjang (maksimal :max karakter).';
            $generic["$field.in"] = 'Pilih '.$label.' yang tersedia.';
        }
        $fallbackMessages = [
            'program_usia.required' => 'Pilih kelas usia.',
            'hubungan_wali.required' => 'Pilih hubungan kontak WhatsApp dengan siswa.',
            'tanggal_lahir.date_format' => 'Isi tanggal lahir siswa dengan format tanggal yang benar.',
            'tanggal_lahir.after_or_equal' => 'Periksa kembali tahun lahir siswa.',
        ] + $generic;
        $messages = [
            'no_whatsapp.regex' => 'Masukkan nomor WhatsApp yang valid (contoh: 0812-3456-7890 atau +62812...).',
            'tanggal_lahir.before' => 'Tanggal lahir calon siswa harus sebelum hari ini.',
            'program_usia.in' => 'Pilih kelas usia yang tersedia.',
            'nik.digits' => 'NIK siswa harus terdiri dari 16 digit.',
            'nik.different' => 'NIK siswa harus berbeda dari nomor KK.',
            'nomor_kk.digits' => 'Nomor KK harus terdiri dari 16 digit.',
            'nama_ayah.required' => 'Isi nama lengkap ayah.',
            'nama_ibu.required' => 'Isi nama lengkap ibu.',
            'asal_sekolah.required' => 'Isi sekolah asal siswa.',
            'dokumen_kk.required' => 'Unggah kartu keluarga.',
            'dokumen_akta.required' => 'Unggah akta kelahiran.',
            'dokumen_*.max' => 'Ukuran setiap dokumen maksimal 2 MB.',
            'dokumen_*.uploaded' => 'Dokumen gagal diterima. Pilih file maksimal 2 MB dan coba lagi.',
            'dokumen_*.mimes' => 'Pilih dokumen dalam format PDF, JPG, PNG, atau WebP.',
        ] + $fallbackMessages;

        foreach ($fieldNames as $public => $name) {
            $rules[$name] = $rules[$public];
            unset($rules[$public]);
        }
        $messages = collect($messages)->mapWithKeys(function ($message, $key) use ($fieldNames) {
            [$field, $rule] = explode('.', $key, 2);
            return [($fieldNames[$field] ?? $field).'.'.$rule => $message];
        })->all();
        if ($requireReceipt) {
            $rules['receipt'] = UploadLimits::receipt(required: true);
            $messages += UploadLimits::receiptMessages();
        }
        $data = $request->validate($rules, $messages);
        foreach ($fieldNames as $public => $name) {
            $data[$public] = $data[$name];
        }

        return $data;
    }

    public static function identityFor(AdminRecord $record, ?AdminRecord $registration): array
    {
        $identity = [];
        foreach ([$registration, $record] as $source) {
            if ($encrypted = data_get($source?->payload, 'identity_details')) {
                $identity = array_replace($identity, Crypt::decrypt($encrypted));
            }
        }
        if ($record->section === 'students' && array_key_exists('address', $record->payload ?? [])) {
            $identity['alamat'] = $record->payload['address'];
        }

        return $identity;
    }

    public static function profile(array $data, array $documents): array
    {
        return [
            'group' => $data['program_usia'],
            'whatsapp' => $data['no_whatsapp'],
            'guardian_name' => $data['nama_wali'],
            'birth_date' => $data['tanggal_lahir'],
            'identity_details' => Crypt::encrypt(Arr::only($data, array_keys(self::IDENTITY_FIELDS))),
            'registration_documents' => $documents,
            'notes' => $data['catatan'],
        ];
    }

    public static function register(Request $request, bool $admin = false): void
    {
        $studentClasses = \App\Models\AdminStudentClass::activeOptions();
        $data = self::validate($request, $studentClasses, requireReceipt: $admin);
        $group = $data['program_usia'];
        self::withDocuments($request, function ($documents, $receipt) use ($data, $group, $studentClasses) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($data, $group, $studentClasses, $documents, $receipt) {
                if (!\App\Models\AdminStudentClass::whereNull('archived_at')->lockForUpdate()->find((int) substr($group, 2))) {
                    throw ValidationException::withMessages(['program_usia' => 'Pilih kelas usia yang tersedia.']);
                }
                $registration = new AdminRecord([
                    'section' => 'registrations', 'title' => $data['nama_siswa'], 'subtitle' => 'Kelas '.$studentClasses[$group],
                    'status' => 'new', 'amount' => 100000, 'date' => \Illuminate\Support\Carbon::today('Asia/Jayapura')->toDateString(),
                    'payload' => [...self::profile($data, $documents), 'registration_type' => 'Pendaftaran Siswa Reguler',
                        ...($receipt ? ['payment_receipt' => $receipt] : [])],
                ]);
                \App\Services\StudentFamily::applyRegistrationFee($registration);
                $registration->save();
            });
        }, $admin);
    }

    public static function withDocuments(Request $request, Closure $save, bool $includeReceipt = false): mixed
    {
        $disk = MediaStorage::disk();
        $diskName = MediaStorage::diskName();
        $documents = [];
        $receipt = null;
        try {
            foreach (array_keys(self::DOCUMENTS) as $field) {
                if (!$request->hasFile($field)) continue;
                $file = $request->file($field);
                $path = $file->storeAs('registration-documents', Str::uuid().'.'.$file->extension(), $diskName);
                if (!$path) throw ValidationException::withMessages([$field => 'Dokumen gagal disimpan. Coba unggah kembali.']);
                $documents[$field] = $path;
            }

            if ($includeReceipt) {
                $receipt = $request->file('receipt')->store('payment-receipts', $diskName);
                if (!$receipt) throw ValidationException::withMessages(['receipt' => 'Gagal menyimpan bukti bayar. Silakan coba lagi.']);
            }
            return $save($documents, $receipt);
        } catch (\Throwable $error) {
            if ($receipt) $disk->delete($receipt);
            $disk->delete(array_values($documents));
            if ($error instanceof \Illuminate\Database\UniqueConstraintViolationException
                && str_contains($error->getMessage(), 'records_nik_key_unique')) {
                throw ValidationException::withMessages(['nik' => 'NIK siswa sudah terdaftar. Periksa nomor atau hubungi admin.']);
            }
            throw $error;
        }
    }
}
