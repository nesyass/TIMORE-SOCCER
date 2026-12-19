<?php

namespace App\Http\Controllers;

use App\Models\HomeHero;
use App\Services\PublicImage;
use Illuminate\Http\Request;
use App\Support\MediaStorage;
use App\Support\UploadLimits;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class HomeHeroController extends Controller
{
    public function edit()
    {
        $hero = HomeHero::findOrFail(HomeHero::ID)->content();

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
        $disk = MediaStorage::disk();
        $removePhoto = $request->boolean('remove_photo');
        $photo = null;
        if ($request->hasFile('photo')) {
            $photo = $request->file('photo')->store('home-hero', MediaStorage::diskName());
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
        $photo = HomeHero::findOrFail(HomeHero::ID, ['photo'])->photo;
        abort_unless(is_string($photo) && str_starts_with($photo, 'home-hero/'), 404);

        return PublicImage::serve($photo);
    }
}
