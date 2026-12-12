<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_shares_every_supported_language(): void
    {
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('locale', 'en')
            ->where('direction', 'ltr')
            ->has('translations.en.brand')
            ->has('translations.ar.brand'));
    }

    public function test_the_two_translation_trees_are_different(): void
    {
        $props = $this->get('/')->viewData('page')['props'];

        // The brand name stays Latin in both languages; the copy around it does not.
        $this->assertNotSame(
            $props['translations']['en']['brand_tagline'],
            $props['translations']['ar']['brand_tagline'],
        );
    }

    public function test_the_document_direction_follows_the_session(): void
    {
        $this->withSession(['locale' => 'ar'])
            ->get('/')
            ->assertOk()
            ->assertSee('dir="rtl"', false);

        $this->withSession(['locale' => 'en'])
            ->get('/')
            ->assertOk()
            ->assertSee('dir="ltr"', false);
    }

    public function test_switching_language_saves_the_choice_in_the_session(): void
    {
        $this->from('/')
            ->post(route('language.update', 'ar'))
            ->assertRedirect('/');

        $this->assertSame('ar', session('locale'));

        $this->get('/')->assertSee('dir="rtl"', false);
    }

    public function test_a_background_switch_answers_without_a_redirect(): void
    {
        $this->postJson(route('language.update', 'ar'))->assertNoContent();

        $this->assertSame('ar', session('locale'));
    }

    public function test_an_unsupported_locale_is_rejected(): void
    {
        $this->post(route('language.update', 'fr'))->assertNotFound();

        $this->assertNull(session('locale'));
    }
}
