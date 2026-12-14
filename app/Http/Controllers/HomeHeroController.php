<?php

namespace App\Http\Controllers;

use App\Models\AdminStudentClass;
use App\Models\HomeHero;
use Illuminate\Http\Request;
use App\Support\UploadLimits;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class HomeHeroController extends Controller
{
    public function edit()
    {
        $hero = HomeHero::findOrFail(HomeHero::ID)->content(AdminStudentClass::activeOptions());

        return view('admin.home-hero', compact('hero'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'photo' => UploadLimits::photo(UploadLimits::HERO_EDGE),
            'remove_photo' => ['sometimes', 'boolean'],
        ], UploadLimits::photoMessages('photo', UploadLimits::HERO_EDGE));
        $disk = Storage::disk('local');
        $removePhoto = $request->boolean('remove_photo');
        $photo = null;
        if ($request->hasFile('photo')) {
            $photo = $request->file('photo')->store('home-hero', 'local');
            if ($photo === false) throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan.']);
        }

        try {
            $oldPhoto = DB::transaction(function () use ($data, $photo, $removePhoto) {
                $hero = HomeHero::lockForUpdate()->findOrFail(HomeHero::ID);
                $previous = $hero->photo;
                $next = $photo ?? ($removePhoto ? null : $previous);
                $hero->update(['title' => $data['title'], 'description' => $data['description'] ?? '', 'photo' => $next]);

                return $next !== $previous ? $previous : null;
            });
        } catch (\Throwable $exception) {
            if ($photo) $disk->delete($photo);
            throw $exception;
        }

        if ($oldPhoto) $disk->delete($oldPhoto);

        return redirect()->route('admin.home-hero.edit')->with('success', 'Hero beranda berhasil diperbarui.');
    }

    public function photo()
    {
        $photo = HomeHero::findOrFail(HomeHero::ID)->photo;
        $disk = Storage::disk('local');
        abort_unless(is_string($photo) && str_starts_with($photo, 'home-hero/') && $disk->exists($photo), 404);

        return $disk->response($photo, headers: [
            'Cache-Control' => 'public, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
