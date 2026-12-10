<?php

namespace Tests\Feature;

use App\Models\Cabinet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocalizationRtlTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_switch_locale_to_arabic_and_receives_rtl_props(): void
    {
        $cabinet = Cabinet::factory()->create();
        $user = User::factory()->create([
            'cabinet_id' => $cabinet->id,
            'role' => 'dentist',
            'locale' => 'fr',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('lang="fr"', false)
            ->assertSee('dir="ltr"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'fr')
                ->where('is_rtl', false)
            );

        $this->actingAs($user)
            ->post(route('locale.update'), ['locale' => 'ar'])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'locale' => 'ar',
        ], 'central');

        $this->assertSame('ar', session('locale'));

        $this->actingAs($user->fresh())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'ar')
                ->where('is_rtl', true)
                ->where('auth.user.locale', 'ar')
                ->has('translations.Tableau de bord')
            );
    }

    public function test_guest_can_switch_locale_to_english_via_session(): void
    {
        $this->post(route('locale.update'), ['locale' => 'en'])
            ->assertRedirect();

        $this->assertSame('en', session('locale'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'en')
                ->where('is_rtl', false)
                ->has('translations.Connexion')
            );
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $response = $this->post(route('locale.update'), ['locale' => 'es']);

        $response->assertSessionHasErrors('locale');
    }

    public function test_translation_dictionaries_are_valid_json_with_identical_keys(): void
    {
        $dictionaries = [];

        foreach (['fr', 'ar', 'en'] as $locale) {
            $path = lang_path("{$locale}.json");
            $this->assertFileExists($path);

            $decoded = json_decode(file_get_contents($path), true);
            $this->assertSame(JSON_ERROR_NONE, json_last_error(), "JSON invalide pour lang/{$locale}.json");
            $this->assertIsArray($decoded);
            $this->assertNotEmpty($decoded);

            $dictionaries[$locale] = array_keys($decoded);
        }

        sort($dictionaries['fr']);
        sort($dictionaries['ar']);
        sort($dictionaries['en']);

        $this->assertSame($dictionaries['fr'], $dictionaries['ar'], 'Clés manquantes ou incohérentes entre fr.json et ar.json');
        $this->assertSame($dictionaries['fr'], $dictionaries['en'], 'Clés manquantes ou incohérentes entre fr.json et en.json');
    }
}
