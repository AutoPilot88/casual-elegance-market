<?php

namespace Tests\Feature;

use App\Filament\Resources\TelegramRecipients\Pages\CreateTelegramRecipient;
use App\Filament\Resources\TelegramRecipients\Pages\ListTelegramRecipients;
use App\Models\TelegramRecipient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class TelegramRecipientsAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        config(['shop.telegram.token' => 'T']);
    }

    public function test_create_validates_chat_id(): void
    {
        Livewire::test(CreateTelegramRecipient::class)
            ->fillForm(['name' => 'Айгуль', 'chat_id' => 'abc'])
            ->call('create')
            ->assertHasFormErrors(['chat_id']);

        Livewire::test(CreateTelegramRecipient::class)
            ->fillForm(['name' => 'Группа', 'chat_id' => '-100123'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(TelegramRecipient::where('chat_id', '-100123')->value('is_active'));
    }

    public function test_discover_adds_chats_that_wrote_to_bot(): void
    {
        TelegramRecipient::create(['name' => 'Уже есть', 'chat_id' => '111']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => [
            ['update_id' => 1, 'message' => ['chat' => ['id' => 111, 'first_name' => 'Уже есть']]],
            ['update_id' => 2, 'message' => ['chat' => ['id' => 222, 'first_name' => 'Мерген', 'last_name' => 'А.', 'username' => 'mergen']]],
            ['update_id' => 3, 'message' => ['chat' => ['id' => 333, 'first_name' => 'Чужой']]],
        ]])]);

        Livewire::test(ListTelegramRecipients::class)
            ->mountAction('discover')
            ->assertSet('foundChats', ['222' => ['name' => 'Мерген А.', 'username' => 'mergen'], '333' => ['name' => 'Чужой', 'username' => null]])
            ->setActionData(['chats' => ['222']])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('telegram_recipients', ['chat_id' => '222', 'name' => 'Мерген А.', 'username' => 'mergen', 'is_active' => true]);
        $this->assertDatabaseMissing('telegram_recipients', ['chat_id' => '333']);
    }

    public function test_test_message_marks_error(): void
    {
        $r = TelegramRecipient::create(['name' => 'A', 'chat_id' => '5']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Bad Request: chat not found'], 400)]);

        Livewire::test(ListTelegramRecipients::class)->callTableAction('test', $r);

        $this->assertSame('Bad Request: chat not found', $r->fresh()->last_error);
    }
}
