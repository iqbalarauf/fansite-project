<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\CustomPage;
use App\Models\GalleryPhoto;
use App\Models\GalleryVideo;
use App\Models\Magazine;
use App\Models\NewsPost;
use App\Models\Timeline;
use App\Models\Trivia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ContentPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_only_can_read_but_cannot_manage_content(): void
    {
        $author = User::factory()->contentCreator()->create();

        $this->actingAs($author);
        $post = NewsPost::query()->create([
            'title' => 'Berita',
            'slug' => 'berita',
            'status' => 'draft',
        ]);

        $viewer = User::factory()->viewOnly()->create();

        $this->assertTrue(Gate::forUser($viewer)->allows('view', $post));
        $this->assertFalse(Gate::forUser($viewer)->allows('create', NewsPost::class));
        $this->assertFalse(Gate::forUser($viewer)->allows('update', $post));
        $this->assertFalse(Gate::forUser($viewer)->allows('delete', $post));
    }

    public function test_bank_data_admin_cannot_access_content_policies(): void
    {
        $post = $this->unclaimedPost();
        $bankDataAdmin = User::factory()->bankDataAdmin()->create();

        $this->assertFalse(Gate::forUser($bankDataAdmin)->allows('view', $post));
        $this->assertFalse(Gate::forUser($bankDataAdmin)->allows('create', NewsPost::class));
        $this->assertFalse(Gate::forUser($bankDataAdmin)->allows('update', $post));
    }

    public function test_super_admin_can_manage_any_content(): void
    {
        $owner = User::factory()->contentCreator()->create();

        $this->actingAs($owner);
        $post = NewsPost::query()->create([
            'title' => 'Berita',
            'slug' => 'berita',
            'status' => 'draft',
        ]);

        $admin = User::factory()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('update', $post));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $post));
        $this->assertTrue(Gate::forUser($admin)->allows('forceDelete', $post));
    }

    public function test_content_creator_can_only_modify_own_or_unclaimed_blog_content(): void
    {
        $creator = User::factory()->contentCreator()->create();
        $otherCreator = User::factory()->contentCreator()->create();

        $this->actingAs($creator);
        $post = BlogPost::query()->create([
            'title' => 'Catatan',
            'slug' => 'catatan',
            'status' => 'draft',
        ]);

        $this->assertSame($creator->id, $post->created_by);

        $this->assertTrue(Gate::forUser($creator)->allows('create', BlogPost::class));
        $this->assertTrue(Gate::forUser($creator)->allows('update', $post));
        $this->assertFalse(Gate::forUser($creator)->allows('create', NewsPost::class));
        $this->assertFalse(Gate::forUser($otherCreator)->allows('update', $post));
        $this->assertFalse(Gate::forUser($otherCreator)->allows('delete', $post));
        $this->assertFalse(Gate::forUser($creator)->allows('viewAny', NewsPost::class));
        $this->assertTrue(Gate::forUser($otherCreator)->allows('update', new BlogPost([
            'title' => 'Tanpa Pemilik',
            'slug' => 'tanpa-pemilik',
            'status' => 'draft',
        ])));
    }

    public function test_only_super_admin_can_restore_or_force_delete_content(): void
    {
        $post = $this->unclaimedPost();
        $creator = User::factory()->contentCreator()->create();

        $this->assertFalse(Gate::forUser($creator)->allows('restore', $post));
        $this->assertFalse(Gate::forUser($creator)->allows('forceDelete', $post));
        $this->assertTrue(Gate::forUser(User::factory()->create())->allows('restore', $post));
    }

    public function test_magazine_controller_blocks_content_creator_from_modifying_others_magazine(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner);
        $magazine = Magazine::query()->create([
            'title' => 'Majalah',
            'slug' => 'majalah',
            'file_path' => 'magazines/files/majalah.pdf',
            'original_name' => 'majalah.pdf',
        ]);

        $creator = User::factory()->contentCreator()->create();

        $this->actingAs($creator)
            ->put(route('magazines.update', $magazine), ['slug' => 'majalah-baru'])
            ->assertForbidden();

        $this->actingAs($creator)
            ->delete(route('magazines.destroy', $magazine))
            ->assertForbidden();
    }

    public function test_magazine_controller_blocks_creator_from_modifying_own_magazine(): void
    {
        $creator = User::factory()->contentCreator()->create();

        $this->actingAs($creator);
        $magazine = Magazine::query()->create([
            'title' => 'Majalah',
            'slug' => 'majalah',
            'file_path' => 'magazines/files/majalah.pdf',
            'original_name' => 'majalah.pdf',
        ]);

        $this->actingAs($creator)
            ->put(route('magazines.update', $magazine), ['slug' => 'majalah-baru'])
            ->assertForbidden();

        $this->assertSame('majalah', $magazine->fresh()->slug);
    }

    public function test_custom_page_controller_blocks_content_creator_from_deleting_others_page(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner);
        $page = CustomPage::query()->create([
            'title' => 'Halaman',
            'slug' => 'halaman',
            'blocks' => [],
        ]);

        $creator = User::factory()->contentCreator()->create();

        $this->actingAs($creator)
            ->delete(route('pages.destroy', $page))
            ->assertForbidden();

        $this->assertNotSoftDeleted($page);
    }

    public function test_content_creator_can_manage_gallery_but_not_timeline_or_trivia(): void
    {
        $creator = User::factory()->contentCreator()->create();
        $viewer = User::factory()->viewOnly()->create();

        foreach ([GalleryPhoto::class, GalleryVideo::class] as $model) {
            $this->assertTrue(Gate::forUser($creator)->allows('create', $model), $model);
            $this->assertFalse(Gate::forUser($viewer)->allows('create', $model), $model);
        }

        foreach ([Timeline::class, Trivia::class] as $model) {
            $this->assertFalse(Gate::forUser($creator)->allows('create', $model), $model);
            $this->assertFalse(Gate::forUser($creator)->allows('viewAny', $model), $model);
        }
    }

    public function test_timeline_controller_blocks_content_creator_and_view_only(): void
    {
        $creator = User::factory()->contentCreator()->create();

        $this->actingAs($creator);
        $timeline = Timeline::query()->create([
            'date' => '2026-01-01',
            'description' => 'Peristiwa',
        ]);

        $this->actingAs($creator)
            ->delete(route('content.timeline.destroy', $timeline))
            ->assertForbidden();

        $this->assertNotSoftDeleted($timeline);

        $viewer = User::factory()->viewOnly()->create();
        $other = Timeline::query()->create([
            'date' => '2026-02-01',
            'description' => 'Peristiwa lain',
        ]);

        $this->actingAs($viewer)
            ->delete(route('content.timeline.destroy', $other))
            ->assertForbidden();
    }

    private function unclaimedPost(): NewsPost
    {
        return new NewsPost([
            'title' => 'Tanpa Pemilik',
            'slug' => 'tanpa-pemilik',
            'status' => 'draft',
        ]);
    }
}
