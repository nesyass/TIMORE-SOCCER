<dialog id="profile-photo-editor" aria-labelledby="profile-photo-heading" class="m-auto max-h-[90dvh] w-11/12 max-w-md rounded-2xl border border-dark-border bg-dark-card p-5 text-white backdrop:bg-black/70">
    <h2 id="profile-photo-heading" class="font-display text-2xl font-extrabold">Atur Foto Profil</h2>
    <p id="profile-photo-help" class="mt-1 text-sm text-gray-400">Pilih foto, lalu geser atau gunakan tombol panah untuk mengatur posisi. Gunakan slider untuk memperbesar.</p>
    <label for="profile-photo-source" class="mt-4 block text-sm font-semibold">Pilih foto JPG, PNG, atau WebP hingga {{ \App\Support\UploadLimits::SOURCE_MB }} MB</label>
    <input id="profile-photo-source" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="profile-photo-help profile-photo-error profile-photo-status" data-source-mb="{{ \App\Support\UploadLimits::SOURCE_MB }}" class="mt-2 w-full rounded-lg border border-dark-border bg-dark-input p-2 text-sm text-gray-300">
    <p id="profile-photo-error" class="mt-2 text-sm text-red-400" role="alert" hidden></p>
    <p id="profile-photo-status" class="mt-2 text-sm text-gray-400" role="status"></p>
    <div id="profile-photo-controls" class="mt-4" hidden>
        <canvas id="profile-photo-canvas" width="512" height="512" tabindex="0" aria-label="Pratinjau potongan foto" aria-describedby="profile-photo-help" class="mx-auto block aspect-square w-full max-w-[280px] touch-none cursor-grab rounded-full border border-dark-border bg-dark-input active:cursor-grabbing"></canvas>
        <label for="profile-photo-zoom" class="mt-4 block text-sm">Perbesar foto</label>
        <input id="profile-photo-zoom" type="range" min="1" max="4" step="0.01" value="1" class="w-full accent-[#f6b926]">
    </div>
    <form method="POST" action="{{ route('portal.profile.update') }}" enctype="multipart/form-data" id="profile-photo-form" class="mt-4 flex flex-wrap justify-end gap-2">
        @csrf
        <input id="profile-photo-output" type="file" name="photo" hidden>
        <button id="profile-photo-cancel" type="button" class="rounded-lg border border-dark-border px-4 py-2 text-sm">Batal</button>
        <button id="profile-photo-save" type="submit" disabled class="rounded-lg bg-gold px-4 py-2 text-sm font-bold text-neutral-950 hover:bg-gold-hover disabled:opacity-50">Simpan foto</button>
    </form>
</dialog>
