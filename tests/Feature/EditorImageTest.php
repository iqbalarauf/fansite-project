<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EditorImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_upload_editor_image(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create());

        $response = $this->post(route('content.editor.image'), [
            'image' => UploadedFile::fake()->image('inline.jpg'),
        ]);

        $response->assertOk()->assertJsonStructure(['url']);

        $this->assertStringContainsString('/storage/content/editor/', (string) $response->json('url'));
    }

    public function test_content_creator_can_upload_editor_image(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->contentCreator()->create());

        $this->post(route('content.editor.image'), [
            'image' => UploadedFile::fake()->image('inline.png'),
        ])->assertOk()->assertJsonStructure(['url']);
    }

    public function test_editor_image_upload_rejects_non_image(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create());

        $this->postJson(route('content.editor.image'), [
            'image' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
        ])->assertStatus(422)->assertJsonValidationErrors('image');
    }

    public function test_view_only_cannot_upload_editor_image(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->viewOnly()->create());

        $this->post(route('content.editor.image'), [
            'image' => UploadedFile::fake()->image('inline.jpg'),
        ])->assertForbidden();
    }

    public function test_super_admin_can_import_editor_image_from_remote_url(): void
    {
        Storage::fake('public');

        $image = UploadedFile::fake()->image('remote.jpg', 32, 32);
        $bytes = file_get_contents($image->getRealPath());

        Http::fake([
            'https://93.184.216.34/remote.jpg' => Http::response($bytes, 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $this->actingAs(User::factory()->create());

        $response = $this->postJson(route('content.editor.image.remote'), [
            'image_url' => 'https://93.184.216.34/remote.jpg',
        ]);

        $response->assertOk()->assertJsonStructure(['url']);

        $url = (string) $response->json('url');
        $this->assertStringContainsString('/storage/content/editor/', $url);

        $path = ltrim((string) parse_url($url, PHP_URL_PATH), '/');
        $path = (string) preg_replace('#^storage/#', '', $path);

        Storage::disk('public')->assertExists($path);
        Http::assertSentCount(1);
    }

    public function test_remote_image_import_rejects_internal_hosts_and_does_not_send_request(): void
    {
        Storage::fake('public');
        Http::fake();

        $this->actingAs(User::factory()->create());

        foreach ([
            'http://127.0.0.1/secret.jpg',
            'http://10.0.0.1/secret.jpg',
            'http://169.254.169.254/latest/meta-data/',
            'http://100.64.0.1/secret.jpg',
        ] as $url) {
            $this->postJson(route('content.editor.image.remote'), [
                'image_url' => $url,
            ])->assertStatus(422)->assertJsonValidationErrors('image_url');
        }

        Http::assertNothingSent();
    }

    public function test_remote_image_import_rejects_non_image_content(): void
    {
        Storage::fake('public');

        Http::fake([
            'https://93.184.216.34/file.txt' => Http::response('bukan gambar', 200, ['Content-Type' => 'text/plain']),
        ]);

        $this->actingAs(User::factory()->create());

        $this->postJson(route('content.editor.image.remote'), [
            'image_url' => 'https://93.184.216.34/file.txt',
        ])->assertStatus(422)->assertJsonValidationErrors('image_url');

        Http::assertSentCount(1);
    }

    public function test_remote_image_import_rejects_oversized_content(): void
    {
        Storage::fake('public');

        Http::fake([
            'https://93.184.216.34/huge.jpg' => Http::response('x', 200, [
                'Content-Type' => 'image/jpeg',
                'Content-Length' => (string) (5 * 1024 * 1024 + 1),
            ]),
        ]);

        $this->actingAs(User::factory()->create());

        $this->postJson(route('content.editor.image.remote'), [
            'image_url' => 'https://93.184.216.34/huge.jpg',
        ])->assertStatus(422)->assertJsonValidationErrors('image_url');
    }

    public function test_remote_image_import_rejects_redirect_to_private_host(): void
    {
        Storage::fake('public');

        Http::fake([
            'https://93.184.216.34/redirect.jpg' => Http::response('', 302, [
                'Location' => 'http://127.0.0.1/secret.jpg',
            ]),
        ]);

        $this->actingAs(User::factory()->create());

        $this->postJson(route('content.editor.image.remote'), [
            'image_url' => 'https://93.184.216.34/redirect.jpg',
        ])->assertStatus(422)->assertJsonValidationErrors('image_url');

        Http::assertSentCount(1);
    }

    public function test_view_only_cannot_import_editor_image_from_remote_url(): void
    {
        Storage::fake('public');
        Http::fake();

        $this->actingAs(User::factory()->viewOnly()->create());

        $this->postJson(route('content.editor.image.remote'), [
            'image_url' => 'https://93.184.216.34/remote.jpg',
        ])->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_public_disk_url_is_relative_when_app_url_is_unset(): void
    {
        config(['app.url' => null, 'filesystems.disks.public.url' => '/storage']);

        $this->assertSame('/storage/content/editor/foto.webp', Storage::disk('public')->url('content/editor/foto.webp'));
    }

    public function test_editor_image_upload_returns_a_usable_relative_url(): void
    {
        Storage::fake('public');

        config(['filesystems.disks.public.url' => '/storage']);

        $this->actingAs(User::factory()->create());

        $response = $this->post(route('content.editor.image'), [
            'image' => UploadedFile::fake()->image('inline.jpg'),
        ]);

        $response->assertOk();

        $url = (string) $response->json('url');

        // Relative URL follows the request host instead of a hardcoded APP_URL.
        $this->assertStringStartsWith('/storage/content/editor/', $url);
    }

    public function test_uploaded_editor_image_actually_exists_on_disk(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create());

        $response = $this->post(route('content.editor.image'), [
            'image' => UploadedFile::fake()->image('inline.jpg'),
        ]);

        $response->assertOk();

        $path = str_replace('/storage/', '', (string) $response->json('url'));

        Storage::disk('public')->assertExists($path);
    }

    public function test_upload_fails_with_500_when_storage_cannot_be_written(): void
    {
        // Force the write to fail regardless of platform by pointing the disk root at a file.
        $blockingFile = tempnam(sys_get_temp_dir(), 'diskroot');
        file_put_contents($blockingFile, 'not-a-directory');

        config([
            'filesystems.disks.public.root' => $blockingFile,
            'filesystems.disks.public.throw' => true,
        ]);

        $this->actingAs(User::factory()->create());

        $response = $this->postJson(route('content.editor.image'), [
            'image' => UploadedFile::fake()->image('inline.jpg'),
        ]);

        @unlink($blockingFile);

        $response->assertStatus(500)->assertJsonStructure(['message']);
    }
}
