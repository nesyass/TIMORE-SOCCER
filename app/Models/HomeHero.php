<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeHero extends Model
{
    public const ID = 1;
    public const DEFAULT_TITLE = 'MEMBINA TALENTA MUDA SEPAKBOLA, MENCETAK GENERASI JUARA';
    private const DEFAULT_PHOTO = 'https://images.unsplash.com/photo-1517466787929-bc90951d0974?auto=format&fit=crop&w=1920&q=80';

    protected $table = 'home_hero';
    protected $fillable = ['title', 'description', 'photo'];

    public function content(array $studentClasses): array
    {
        $ageGroups = $studentClasses ? ' ('.implode(', ', $studentClasses).')' : '';

        return [
            'title' => $this->title ?? self::DEFAULT_TITLE,
            'description' => $this->description ?? 'Akademi pembinaan sepak bola usia dini dan remaja'.$ageGroups
                .' berstandar federasi dengan kurikulum berjenjang, pelatih berlisensi resmi AFC/PSSI, serta fasilitas lapangan sintetis standar FIFA.',
            'photo_url' => $this->photo ? route('public.hero.photo', ['v' => hash('sha256', $this->photo)]) : self::DEFAULT_PHOTO,
            'has_custom_photo' => $this->photo !== null,
        ];
    }
}
