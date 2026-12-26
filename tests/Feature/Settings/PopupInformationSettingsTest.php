<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use App\Support\SettingBag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PopupInformationSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_popup_information_page_and_sidebar_menu_are_available_for_super_admin(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('popup-information.edit'))
            ->assertOk()
            ->assertSee('Pop-Up Information')
            ->assertSee('Tampilan Pop-Up')
            ->assertSee('Konten Pop-Up')
            ->assertSee('Custom Button')
            ->assertSee('Tampilkan Pop-Up')
            ->assertSee('Tampilkan Tombol')
            ->assertSee(route('popup-information.edit'), false)
            ->assertSee('data-flux-switch', false);
    }

    public function test_non_super_admin_cannot_access_popup_information_settings(): void
    {
        $this->actingAs(User::factory()->viewOnly()->create());

        $this->get(route('popup-information.edit'))->assertForbidden();
    }

    public function test_popup_is_not_rendered_on_public_pages_by_default(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-popup-information', false);

        $this->get(route('about.show'))
            ->assertOk()
            ->assertDontSee('data-popup-information', false);
    }

    public function test_popup_settings_can_be_saved_and_rendered_on_public_pages(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test('pages::popup-information.index')
            ->set('enabled', true)
            ->set('title', 'Informasi Penting')
            ->set('description', "Baris pertama\nBaris kedua")
            ->set('buttonEnabled', true)
            ->set('buttonLabel', 'Lihat Jadwal')
            ->set('buttonUrl', 'https://example.test/info')
            ->call('save')
            ->assertHasNoErrors();

        $settings = DB::table('app_settings')->pluck('value', 'key');

        $this->assertSame('true', $settings['popup_information_enabled']);
        $this->assertSame('Informasi Penting', $settings['popup_information_title']);
        $this->assertSame("Baris pertama\nBaris kedua", $settings['popup_information_description']);
        $this->assertSame('true', $settings['popup_information_button_enabled']);
        $this->assertSame('Lihat Jadwal', $settings['popup_information_button_label']);
        $this->assertSame('https://example.test/info', $settings['popup_information_button_url']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-popup-information', false)
            ->assertSee('data-popup-storage-key="fansite-popup-information-seen"', false)
            ->assertSee('Informasi Penting')
            ->assertSee('Baris pertama')
            ->assertSee('Baris kedua')
            ->assertSee('data-popup-information-button', false)
            ->assertSee('href="https://example.test/info"', false)
            ->assertSee('Lihat Jadwal')
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false);

        $this->get(route('about.show'))
            ->assertOk()
            ->assertSee('data-popup-information', false)
            ->assertSee('Informasi Penting');
    }

    public function test_popup_without_enabled_flag_is_not_rendered(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test('pages::popup-information.index')
            ->set('enabled', false)
            ->set('title', 'Judul Tersembunyi')
            ->set('description', 'Keterangan tersembunyi')
            ->set('buttonEnabled', true)
            ->set('buttonLabel', 'Tombol Tersembunyi')
            ->set('buttonUrl', '/schedule')
            ->call('save')
            ->assertHasNoErrors();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-popup-information', false)
            ->assertDontSee('Judul Tersembunyi')
            ->assertDontSee('Tombol Tersembunyi');
    }

    public function test_popup_custom_button_can_be_hidden_and_internal_link_is_not_external(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test('pages::popup-information.index')
            ->set('enabled', true)
            ->set('title', 'Info')
            ->set('description', 'Keterangan')
            ->set('buttonEnabled', false)
            ->set('buttonLabel', 'Tombol Disembunyikan')
            ->set('buttonUrl', 'https://example.test/hidden')
            ->call('save')
            ->assertHasNoErrors();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-popup-information', false)
            ->assertDontSee('data-popup-information-button', false)
            ->assertDontSee('Tombol Disembunyikan')
            ->assertDontSee('https://example.test/hidden');

        Livewire::test('pages::popup-information.index')
            ->set('buttonEnabled', true)
            ->set('buttonLabel', 'Buka Jadwal')
            ->set('buttonUrl', '/schedule')
            ->call('save')
            ->assertHasNoErrors();

        Cache::forget('app_settings');

        $popup = SettingBag::popupInformation();

        $this->assertTrue($popup['enabled']);
        $this->assertNotNull($popup['button']);
        $this->assertSame('Buka Jadwal', $popup['button']['label']);
        $this->assertSame('/schedule', $popup['button']['url']);
        $this->assertFalse($popup['button']['external']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="/schedule"', false)
            ->assertSee('Buka Jadwal')
            ->assertDontSee('rel="noopener noreferrer"', false);
    }

    public function test_popup_image_can_be_uploaded_and_replaced(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create());

        Livewire::test('pages::popup-information.index')
            ->set('enabled', true)
            ->set('title', 'Info Bergambar')
            ->set('description', 'Keterangan bergambar')
            ->set('imageUpload', UploadedFile::fake()->image('popup-pertama.jpg', 120, 80))
            ->call('save')
            ->assertHasNoErrors();

        $firstPath = DB::table('app_settings')->where('key', 'popup_information_image')->value('value');

        $this->assertIsString($firstPath);
        $this->assertStringStartsWith('app/popup-information/', $firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($firstPath), false);

        Livewire::test('pages::popup-information.index')
            ->set('imageUpload', UploadedFile::fake()->image('popup-kedua.png', 120, 80))
            ->call('save')
            ->assertHasNoErrors();

        $secondPath = DB::table('app_settings')->where('key', 'popup_information_image')->value('value');

        $this->assertIsString($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);
    }

    public function test_popup_fields_and_button_url_are_validated_when_enabled(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test('pages::popup-information.index')
            ->set('enabled', true)
            ->set('title', '')
            ->set('description', '')
            ->set('buttonEnabled', true)
            ->set('buttonLabel', '')
            ->set('buttonUrl', '')
            ->call('save')
            ->assertHasErrors(['title', 'description', 'buttonLabel', 'buttonUrl']);

        Livewire::test('pages::popup-information.index')
            ->set('enabled', true)
            ->set('title', 'Judul')
            ->set('description', 'Keterangan')
            ->set('buttonEnabled', true)
            ->set('buttonLabel', 'Klik')
            ->set('buttonUrl', 'javascript:alert(1)')
            ->call('save')
            ->assertHasErrors('buttonUrl');

        $this->assertDatabaseMissing('app_settings', [
            'key' => 'popup_information_enabled',
            'value' => 'true',
        ]);
    }
}
