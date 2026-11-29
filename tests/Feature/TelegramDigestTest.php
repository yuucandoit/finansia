<?php

use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\Category;
use App\Models\Saving;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TelegramDigestService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config()->set('services.telegram.webhook_secret', '');
});

test('telegram bot exports e-statement csv document via /export command', function () {
    config()->set('services.telegram.bot_token', 'test-token-123');
    Http::fake([
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $user = User::factory()->create([
        'telegram_chat_id'               => '99887766',
        'telegram_notifications_enabled' => true,
    ]);
    $saving = Saving::create([
        'user_id'         => $user->id,
        'name'            => 'BCA',
        'account_number'  => '112233',
        'current_balance' => 2500000,
    ]);
    $cat = Category::create([
        'user_id' => $user->id,
        'name'    => 'Makanan & Minuman',
        'type'    => 'Cash Out',
    ]);
    Transaction::create([
        'user_id'          => $user->id,
        'savings_id'       => $saving->id,
        'category_id'      => $cat->id,
        'type'             => 'Cash Out',
        'direction'        => 'out',
        'description'      => 'Kopi Pagi',
        'amount'           => 25000,
        'transaction_date' => now()->format('Y-m-d'),
        'is_manual'        => true,
    ]);

    $this->postJson(route('api.telegram.webhook'), [
        'message' => [
            'chat' => ['id' => 99887766],
            'text' => '/export',
        ],
    ])
        ->assertOk()
        ->assertJsonPath('result.action', 'export_estatement')
        ->assertJsonPath('result.count', 1);

    Http::assertSent(fn ($req) => str_contains($req->url(), '/sendDocument'));
});

test('telegram bot sets up next month budget via /anggaran salin and custom items', function () {
    config()->set('services.telegram.bot_token', 'test-token-123');
    config()->set('services.openrouter.api_key', '');
    Http::fake([
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $user = User::factory()->create([
        'telegram_chat_id'               => '55443322',
        'telegram_notifications_enabled' => true,
    ]);
    Category::create(['user_id' => $user->id, 'name' => 'Makanan & Minuman', 'type' => 'Cash Out']);
    Category::create(['user_id' => $user->id, 'name' => 'Utilitas & Tagihan', 'type' => 'Cash Out']);

    $this->postJson(route('api.telegram.webhook'), [
        'message' => [
            'chat' => ['id' => 55443322],
            'text' => '/anggaran makan 1.5jt, listrik 300rb',
        ],
    ])
        ->assertOk()
        ->assertJsonPath('result.action', 'budget_setup')
        ->assertJsonPath('result.mode', 'custom');

    $nextDate = now()->copy()->addMonthNoOverflow();
    $nextBudget = Budget::where('user_id', $user->id)
        ->where('month', (int) $nextDate->month)
        ->where('year', (int) $nextDate->year)
        ->first();

    expect($nextBudget)->not->toBeNull();
    expect(BudgetItem::where('budget_id', $nextBudget->id)->count())->toBe(2);
});

test('telegram bot provides financial advice with disclaimer on /analisa and free-text questions', function () {
    config()->set('services.telegram.bot_token', 'test-token-123');
    config()->set('services.openrouter.api_key', '');
    Http::fake([
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $user = User::factory()->create([
        'telegram_chat_id'               => '77665544',
        'telegram_notifications_enabled' => true,
    ]);

    $res = $this->postJson(route('api.telegram.webhook'), [
        'message' => [
            'chat' => ['id' => 77665544],
            'text' => '/analisa',
        ],
    ])
        ->assertOk()
        ->assertJsonPath('result.action', 'financial_advice');

    expect($res->json('result.reply'))->toContain('Disclaimer:');

    $resFree = $this->postJson(route('api.telegram.webhook'), [
        'message' => [
            'chat' => ['id' => 77665544],
            'text' => 'kondisi keuanganku bulan ini gimana ya?',
        ],
    ])
        ->assertOk()
        ->assertJsonPath('result.action', 'financial_advice');

    expect($resFree->json('result.reply'))->toContain('Disclaimer:');
});

test('month-end digest command checks end-of-month window and sends complete digest with disclaimer', function () {
    config()->set('services.telegram.bot_token', 'test-token-123');
    config()->set('services.openrouter.api_key', '');
    Http::fake([
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $digestService = app(TelegramDigestService::class);
    expect($digestService->isMonthEndWindow(Carbon::create(2026, 11, 15)))->toBeFalse();
    expect($digestService->isMonthEndWindow(Carbon::create(2026, 11, 29)))->toBeTrue();
    expect($digestService->isMonthEndWindow(Carbon::create(2026, 11, 30)))->toBeTrue();

    $user = User::factory()->create([
        'telegram_chat_id'               => '11223344',
        'telegram_notifications_enabled' => true,
    ]);

    $this->artisan('telegram:send-month-end-digest', ['--force' => true])
        ->assertExitCode(0);

    Http::assertSent(function ($req) {
        if (!str_contains($req->url(), '/sendMessage')) {
            return false;
        }
        $text = (string) ($req['text'] ?? '');
        return str_contains($text, 'Daily Digest Akhir Bulan')
            && str_contains($text, 'e-statement')
            && str_contains($text, 'anggaran')
            && str_contains($text, 'Disclaimer:');
    });
});

test('user can setup telegram chat id in profile and send test message', function () {
    config()->set('services.telegram.bot_token', 'test-token-123');
    Http::fake([
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($user)
        ->patch(route('profile.telegram.chat-id'), ['telegram_chat_id' => 'abc'])
        ->assertSessionHasErrors('telegram_chat_id');

    $this->actingAs($user)
        ->patch(route('profile.telegram.chat-id'), ['telegram_chat_id' => '123456789'])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('telegram_status');

    $user->refresh();
    expect($user->telegram_chat_id)->toBe('123456789');
    expect((bool) $user->telegram_notifications_enabled)->toBeTrue();

    $this->actingAs($user)
        ->post(route('profile.telegram.test'))
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('telegram_status');

    Http::assertSent(fn ($req) => str_contains($req->url(), '/sendMessage') && $req['chat_id'] === '123456789');
});

test('telegram /start deep-link code links account and profile renders redirect link to bot', function () {
    config()->set('services.telegram.bot_token', 'test-token-123');
    config()->set('services.telegram.bot_username', 'finansia_finance_bot');
    config()->set('services.telegram.webhook_secret', 'sec-123');

    Http::fake([
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $user = User::factory()->create([
        'email_verified_at'  => now(),
        'telegram_link_code' => 'FIN-DEEP99',
    ]);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('https://t.me/finansia_finance_bot?start=FIN-DEEP99', false);

    $this->postJson(route('api.telegram.webhook'), [
        'message' => [
            'chat' => ['id' => 44556677],
            'text' => '/start FIN-DEEP99',
        ],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'sec-123'])
        ->assertOk()
        ->assertJsonPath('result.action', 'linked');

    expect($user->fresh()->telegram_chat_id)->toBe('44556677');

    $this->artisan('telegram:set-webhook', ['url' => 'https://finansia.example.com'])
        ->assertExitCode(0);

    Http::assertSent(function ($req) {
        return str_contains($req->url(), '/setWebhook')
            && $req['url'] === 'https://finansia.example.com/api/telegram/webhook'
            && $req['secret_token'] === 'sec-123';
    });
});

test('telegram bot responds naturally to greetings and conversational messages instead of nominal error', function () {
    config()->set('services.telegram.bot_token', 'test-token-123');
    config()->set('services.openrouter.api_key', '');
    Http::fake([
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $user = User::factory()->create([
        'telegram_chat_id'               => '1127507979',
        'telegram_notifications_enabled' => true,
    ]);

    $this->postJson(route('api.telegram.webhook'), [
        'message' => [
            'chat' => ['id' => 1127507979],
            'text' => 'halo',
        ],
    ])
        ->assertOk()
        ->assertJsonPath('result.action', 'general_chat');

    $this->postJson(route('api.telegram.webhook'), [
        'message' => [
            'chat' => ['id' => 1127507979],
            'text' => 'menurutmu kondisi keuanganku gimana?',
        ],
    ])
        ->assertOk()
        ->assertJsonPath('result.action', 'financial_advice');

    $this->postJson(route('api.telegram.webhook'), [
        'message' => [
            'chat' => ['id' => 1127507979],
            'text' => 'tolong kirim e-statement bulan ini dong',
        ],
    ])
        ->assertOk()
        ->assertJsonPath('result.action', 'export_empty');
});
