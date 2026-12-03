<section class="stats students-stats" aria-label="Ringkasan siswa dan akun">
    @foreach ([
        ['users', 'Siswa aktif', 'active'],
        ['check', 'Siswa aktif dengan akun', 'with_account'],
        ['clock', 'Siswa aktif tanpa akun', 'without_account'],
    ] as [$icon, $label, $key])
        <div class="stat">
            <span class="stat-label"><span class="stat-icon"><x-admin.icon :name="$icon" /></span>{{ $label }}</span><strong>{{ $studentStats[$key] }}</strong>
        </div>
    @endforeach
</section>
