<?php

namespace Tests\Feature;

use App\Models\HomeHero;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminHomeHeroTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_publish_hero_text_and_replace_or_restore_the_photo(): void
    {
        Storage::fake('local');
        $url = '/admin/hero-beranda';
        $this->get('/')->assertOk()->assertSee(HomeHero::DEFAULT_TITLE);
        $this->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create())->put($url, ['title' => 'Perubahan'])->assertForbidden();
        $version = $this->getJson('/live/version')->json('version');

        $this->actingAs(User::factory()->create(['is_admin' => true]))->get($url)->assertOk()->assertSee(HomeHero::DEFAULT_TITLE);
        $fields = ['title' => 'Latihan pagi di Timore', 'description' => 'Latihan terbuka untuk semua kelas.'];
        $this->put($url, $fields + ['photo' => UploadedFile::fake()->create('invalid.pdf', 20, 'application/pdf')])
            ->assertSessionHasErrors('photo');
        $this->put($url, $fields + ['photo' => UploadedFile::fake()->image('hero.jpg')])->assertRedirect($url);
        $firstPhoto = HomeHero::findOrFail(HomeHero::ID)->photo;
        Storage::disk('local')->assertExists($firstPhoto);
        $this->get('/')->assertOk()->assertSee($fields['title'])->assertSee($fields['description'])
            ->assertSee('/media/hero-beranda?v=');
        $this->assertNotSame($version, $this->getJson('/live/version')->json('version'));
        $image = $this->get('/media/hero-beranda')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('ETag')->assertHeaderMissing('Set-Cookie');
        $headers = ['If-None-Match' => $image->headers->get('ETag')];
        $this->get('/media/hero-beranda', $headers)->assertStatus(304);

        $this->put($url, ['title' => '<em>Timore</em>', 'description' => ''])->assertRedirect($url);
        $this->assertSame($firstPhoto, HomeHero::findOrFail(HomeHero::ID)->photo);
        $this->get('/')->assertSee('<em>Timore</em>')->assertDontSee('<em>Timore</em>', false)->assertDontSee($fields['description']);
        $this->put($url, $fields + ['photo' => UploadedFile::fake()->image('replacement.png')])->assertRedirect($url);
        $newPhoto = HomeHero::findOrFail(HomeHero::ID)->photo;
        Storage::disk('local')->assertMissing($firstPhoto)->assertExists($newPhoto);
        $this->get('/media/hero-beranda', $headers)->assertOk();

        $this->put($url, $fields + ['remove_photo' => '1'])->assertRedirect($url);
        Storage::disk('local')->assertMissing($newPhoto);
        $this->get('/media/hero-beranda')->assertNotFound();
        $this->get('/')->assertSee('images.unsplash.com')->assertSee($fields['title']);
    }
}
