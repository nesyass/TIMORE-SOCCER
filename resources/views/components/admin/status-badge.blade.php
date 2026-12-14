@props(['status'])
@php
    $tone = match ($status) {
        'active', 'published', 'paid', 'completed', 'income', 'regular', 'present' => 'success',
        'pending', 'waiting_payment', 'unpaid', 'postponed', 'holiday', 'excused' => 'warning',
        'cancelled', 'expired', 'rejected', 'expense', 'absent' => 'danger',
        'new', 'payment_review', 'scheduled' => 'info',
        default => 'neutral',
    };
    $label = match ($status) {
        'active' => 'Aktif', 'inactive' => 'Nonaktif', 'published' => 'Terbit', 'draft' => 'Draf',
        'regular' => 'Sesuai jadwal', 'holiday' => 'Libur',
        'paid' => 'Lunas', 'unpaid' => 'Belum lunas', 'waived' => 'Dibebaskan', 'completed' => 'Selesai',
        'present' => 'Hadir', 'excused' => 'Izin', 'absent' => 'Alpa', 'sick' => 'Sakit',
        'income' => 'Pemasukan', 'expense' => 'Pengeluaran', 'pending' => 'Menunggu',
        'new' => 'Pendaftaran baru', 'waiting_payment' => 'Menunggu pembayaran', 'payment_review' => 'Perlu verifikasi',
        'postponed' => 'Ditunda', 'cancelled' => 'Dibatalkan', 'expired' => 'Kedaluwarsa',
        'rejected' => 'Ditolak', 'scheduled' => 'Terjadwal', 'posted' => 'Tercatat', 'archived' => 'Arsip',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
@endphp
<span {{ $attributes->class(['pill', 'pill-'.$tone]) }}>{{ $label }}</span>
