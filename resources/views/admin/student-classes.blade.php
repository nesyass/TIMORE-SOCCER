@extends('admin.layouts.admin')
@section('title', 'Kelola kelas')
@section('header-return')
    <a class="btn page-return-button" href="{{ route('admin.index', 'students') }}" aria-label="Kembali ke Daftar Siswa" title="Kembali ke Daftar Siswa"><x-admin.icon name="arrow-left" /></a>
@endsection
@section('content')
    <section class="panel" aria-labelledby="student-classes-heading">
        <div class="panel-head"><h2 id="student-classes-heading">Kelas usia</h2></div>
        <form method="POST" action="{{ route('admin.students.classes.store') }}" class="filters data-form">
            @csrf
            <div class="field">
                <label for="class-age">Usia pada nama kelas</label>
                <input type="number" id="class-age" name="age" min="1" max="65535" step="1" required placeholder="Contoh: 13 untuk U13" value="{{ old('age') }}"
                    @error('age') aria-invalid="true" aria-describedby="class-age-error" @enderror>
                @error('age') <small class="field-error" id="class-age-error">{{ $message }}</small> @enderror
            </div>
            <button class="btn primary" type="submit">Tambah kelas</button>
        </form>
        <div class="table-wrap">
            <table class="records-table" aria-labelledby="student-classes-heading">
                <thead><tr><th scope="col">Kelas</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead>
                <tbody>
                    @foreach($classes as $class)
                        <tr>
                            <td class="record-name"><strong>{{ $class->label() }}</strong></td>
                            <td data-label="Status"><x-admin.status-badge :status="$class->archived_at ? 'archived' : 'active'" /></td>
                            <td class="record-actions">
                                <form method="POST" action="{{ route($class->archived_at ? 'admin.students.classes.restore' : 'admin.students.classes.archive', $class->age) }}" class="data-form">
                                    @csrf
                                    <button class="btn mini" type="submit">{{ $class->archived_at ? 'Aktifkan kembali' : 'Arsipkan' }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
