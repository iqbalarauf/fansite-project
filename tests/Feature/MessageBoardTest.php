<?php

namespace Tests\Feature;

use App\Models\MessageBoardMessage;
use App\Models\User;
use App\Support\SettingBag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class MessageBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_message_board_displays_sticky_notes_and_form(): void
    {
        MessageBoardMessage::factory()->create([
            'name' => 'Budi',
            'message' => "Semangat terus Oniel!\nKami selalu mendukung.",
            'color' => 'pink',
        ]);

        $this->get(route('message-board.index'))
            ->assertOk()
            ->assertSee('Message Board')
            ->assertSee('Sticky Notes Penggemar')
            ->assertSee('Budi')
            ->assertSee('Semangat terus Oniel!')
            ->assertSee('Kami selalu mendukung.')
            ->assertSee('Tulis Sticky Note')
            ->assertDontSee('Bagikan Dukunganmu')
            ->assertDontSee('Lihat Papan Pesan')
            ->assertDontSee('name="sort"', false)
            ->assertSee('data-message-board-open', false)
            ->assertSee('data-message-board-modal', false)
            ->assertSee('data-message-board-search', false)
            ->assertSee('data-message-board-scroll', false)
            ->assertSee('data-message-board-grid', false)
            ->assertSee('message-board-scroll', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="message"', false)
            ->assertSee('name="color"', false)
            ->assertSee('value="yellow"', false)
            ->assertSee('value="pink"', false)
            ->assertSee('name="website"', false);
    }

    public function test_public_can_submit_message_and_it_is_sanitized(): void
    {
        $this->post(route('message-board.store'), [
            'name' => '  <b>Budi</b>  ',
            'message' => "  Halo <strong>Oniel</strong>!\r\nTetap semangat.  ",
            'color' => 'blue',
        ])->assertRedirect(route('message-board.index'))
            ->assertSessionHas('success');

        $message = MessageBoardMessage::query()->firstOrFail();

        $this->assertSame('Budi', $message->name);
        $this->assertSame("Halo Oniel!\nTetap semangat.", $message->message);
        $this->assertSame('blue', $message->color);

        $this->get(route('message-board.index'))
            ->assertOk()
            ->assertSee('Budi')
            ->assertSee('Halo Oniel!')
            ->assertSee('Tetap semangat.')
            ->assertDontSee('<strong>Oniel</strong>', false);
    }

    public function test_message_board_validates_required_fields_color_and_honeypot(): void
    {
        $this->post(route('message-board.store'), [
            'name' => '',
            'message' => '',
            'color' => 'neon',
        ])->assertSessionHasErrors(['name', 'message', 'color']);

        $this->post(route('message-board.store'), [
            'name' => str_repeat('a', 61),
            'message' => str_repeat('b', 501),
            'color' => 'yellow',
        ])->assertSessionHasErrors(['name', 'message']);

        $this->post(route('message-board.store'), [
            'name' => 'Bot',
            'message' => 'Spam',
            'color' => 'yellow',
            'website' => 'https://spam.test',
        ])->assertSessionHasErrors('website');

        $this->assertDatabaseCount('message_board_messages', 0);
    }

    public function test_message_board_submission_is_rate_limited(): void
    {
        $payload = [
            'name' => 'Penggemar',
            'message' => 'Pesan yang baik',
            'color' => 'yellow',
        ];

        for ($i = 0; $i < 3; $i++) {
            $this->post(route('message-board.store'), array_merge($payload, [
                'message' => $payload['message'].' '.$i,
            ]))->assertRedirect(route('message-board.index'));
        }

        $this->assertDatabaseCount('message_board_messages', 3);

        $this->post(route('message-board.store'), $payload)->assertStatus(429);

        $this->assertDatabaseCount('message_board_messages', 3);
    }

    public function test_public_and_admin_message_board_routes_return_404_when_feature_disabled(): void
    {
        DB::table('app_settings')->updateOrInsert(
            ['key' => 'message_board_enabled'],
            ['value' => 'false', 'updated_at' => now()],
        );
        Cache::forget('app_settings');

        $this->get(route('message-board.index'))->assertNotFound();

        $this->post(route('message-board.store'), [
            'name' => 'Budi',
            'message' => 'Halo',
            'color' => 'yellow',
        ])->assertNotFound();

        $superAdmin = User::factory()->create();

        $this->actingAs($superAdmin)->get(route('content.message-board.index'))->assertNotFound();
        $this->actingAs($superAdmin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('content.message-board.index'), false);
        $this->actingAs($superAdmin)->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('message-board.index'), false);
        $this->actingAs($superAdmin)->getJson(route('admin.search', ['q' => 'Message Board']))
            ->assertOk()
            ->assertJsonMissing(['label' => 'Message Board']);
    }

    public function test_super_admin_can_view_and_delete_message_board_messages(): void
    {
        $message = MessageBoardMessage::factory()->create([
            'name' => 'Penggemar Setia',
            'message' => 'Pesan untuk dihapus',
            'color' => 'green',
        ]);

        $this->actingAs(User::factory()->create());

        $this->get(route('content.message-board.index'))
            ->assertOk()
            ->assertSee('Message Board')
            ->assertSee('Penggemar Setia')
            ->assertSee('Pesan untuk dihapus')
            ->assertSee('Hijau');

        $this->delete(route('content.message-board.destroy', $message))
            ->assertRedirect(route('content.message-board.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('message_board_messages', ['id' => $message->id]);

        $this->get(route('message-board.index'))
            ->assertOk()
            ->assertDontSee('Pesan untuk dihapus');
    }

    public function test_public_message_board_can_search_messages(): void
    {
        MessageBoardMessage::factory()->create([
            'name' => 'Alpha',
            'message' => 'Pesan pertama',
            'color' => 'yellow',
        ]);

        MessageBoardMessage::factory()->create([
            'name' => 'Beta',
            'message' => 'Pesan kedua',
            'color' => 'blue',
        ]);

        $this->get(route('message-board.index', ['q' => 'kedua']))
            ->assertOk()
            ->assertSee('Pesan kedua')
            ->assertDontSee('Pesan pertama');
    }

    public function test_non_super_admin_cannot_manage_message_board_messages(): void
    {
        $message = MessageBoardMessage::factory()->create();

        $viewOnly = User::factory()->viewOnly()->create();

        $this->actingAs($viewOnly)->get(route('content.message-board.index'))->assertForbidden();
        $this->actingAs($viewOnly)->delete(route('content.message-board.destroy', $message))->assertForbidden();

        $contentCreator = User::factory()->contentCreator()->create();

        $this->actingAs($contentCreator)->get(route('content.message-board.index'))->assertForbidden();
        $this->actingAs($contentCreator)->delete(route('content.message-board.destroy', $message))->assertForbidden();

        $this->assertDatabaseHas('message_board_messages', ['id' => $message->id]);
    }

    public function test_message_board_feature_toggle_can_be_saved_from_features_page(): void
    {
        $this->assertTrue(SettingBag::featureEnabled('message_board'));

        $this->actingAs(User::factory()->create());

        Livewire::test('pages::features.index')
            ->assertSet('messageBoardEnabled', true)
            ->set('messageBoardEnabled', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('false', DB::table('app_settings')->where('key', 'message_board_enabled')->value('value'));
        $this->assertFalse(SettingBag::featureEnabled('message_board'));
    }

    public function test_message_model_falls_back_to_valid_color_and_sanitizes_text(): void
    {
        $message = MessageBoardMessage::query()->create([
            'name' => "  <i>Oniel</i>\nFan  ",
            'message' => "  Halo  \r\n\r\n\r\n  <b>Semua</b>  ",
            'color' => 'tidak-valid',
        ]);

        $this->assertSame('Oniel Fan', $message->name);
        $this->assertSame("Halo\n\n  Semua", $message->message);
        $this->assertSame('yellow', $message->color);
    }

    public function test_message_board_created_at_and_updated_at_use_local_time(): void
    {
        DB::table('message_board_messages')->insert([
            'name' => 'Oniel Fan',
            'message' => 'Pesan waktu lokal',
            'color' => 'yellow',
            'created_at' => '2026-12-29 10:00:00',
            'updated_at' => '2026-12-29 10:05:00',
        ]);

        $message = MessageBoardMessage::query()->firstOrFail();

        $this->assertSame('Asia/Jakarta', $message->created_at?->timezoneName);
        $this->assertSame('2026-12-29 17:00:00', $message->created_at?->format('Y-m-d H:i:s'));
        $this->assertSame('Asia/Jakarta', $message->updated_at?->timezoneName);
        $this->assertSame('2026-12-29 17:05:00', $message->updated_at?->format('Y-m-d H:i:s'));

        // Penyimpanan database tetap UTC.
        $this->assertSame('2026-12-29 10:00:00', $message->getRawOriginal('created_at'));
        $this->assertSame('2026-12-29 10:05:00', $message->getRawOriginal('updated_at'));

        $this->actingAs(User::factory()->create());

        $this->get(route('content.message-board.index'))
            ->assertOk()
            ->assertSee('29 Desember 2026, 17:00');
    }
}
