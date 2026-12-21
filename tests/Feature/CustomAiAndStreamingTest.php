<?php

use App\Models\AiUsageLog;
use App\Models\User;
use App\Services\CustomAiClientService;
use App\Services\FinancialContextService;
use App\Services\OpenRouterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('user can save encrypted openai-compatible ai settings and reset to default', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($user)
        ->patch(route('profile.ai.update'), [
            'ai_base_url' => 'https://api.openai.com/v1/',
            'ai_model'    => 'gpt-4o-mini',
            'ai_api_key'  => 'sk-secret-test-key-123',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('ai_status');

    $user->refresh();
    expect($user->hasCustomAiConfig())->toBeTrue();
    expect($user->ai_base_url)->toBe('https://api.openai.com/v1');
    expect($user->ai_model)->toBe('gpt-4o-mini');
    expect($user->ai_api_key)->toBe('sk-secret-test-key-123');

    $rawKey = DB::table('users')->where('id', $user->id)->value('ai_api_key');
    expect($rawKey)->not->toBe('sk-secret-test-key-123');

    // Update model without re-entering API key preserves encrypted key
    $this->actingAs($user)
        ->patch(route('profile.ai.update'), [
            'ai_base_url' => 'https://api.groq.com/openai/v1',
            'ai_model'    => 'llama-3.3-70b-versatile',
            'ai_api_key'  => '',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('ai_status');

    $user->refresh();
    expect($user->ai_model)->toBe('llama-3.3-70b-versatile');
    expect($user->ai_api_key)->toBe('sk-secret-test-key-123');

    // Reset back to default OpenRouter
    $this->actingAs($user)
        ->delete(route('profile.ai.reset'))
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('ai_status');

    $user->refresh();
    expect($user->hasCustomAiConfig())->toBeFalse();
    expect($user->ai_base_url)->toBeNull();
    expect($user->ai_api_key)->toBeNull();
});

test('profile ai test endpoint validates and calls custom ai client', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($user)
        ->postJson(route('profile.ai.test'), [
            'ai_base_url' => '',
            'ai_api_key'  => '',
        ])
        ->assertStatus(422)
        ->assertJsonPath('ok', false);

    $mock = Mockery::mock(CustomAiClientService::class);
    $mock->shouldReceive('testConnection')
        ->once()
        ->with('https://api.openai.com/v1', 'sk-test', 'gpt-4o-mini')
        ->andReturn(['ok' => true, 'message' => 'Koneksi berhasil (model: gpt-4o-mini).']);
    $this->app->instance(CustomAiClientService::class, $mock);

    $this->actingAs($user)
        ->postJson(route('profile.ai.test'), [
            'ai_base_url' => 'https://api.openai.com/v1',
            'ai_model'    => 'gpt-4o-mini',
            'ai_api_key'  => 'sk-test',
        ])
        ->assertOk()
        ->assertJsonPath('ok', true);
});

test('byok user bypasses free quota and streams via custom python runner', function () {
    config()->set('saas.enforcement_enabled', true);
    config()->set('saas.plans.free.monthly_ai_limit', 2);
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'plan_tier'         => 'free',
        'role'              => 'user',
        'ai_base_url'       => 'https://api.openai.com/v1',
        'ai_api_key'        => 'sk-byok-key',
        'ai_model'          => 'gpt-4o-mini',
    ]);

    for ($i = 0; $i < 12; $i++) {
        AiUsageLog::create([
            'user_id'          => $user->id,
            'feature'          => 'chat',
            'model'            => 'test-model',
            'tokens_estimated' => 10,
        ]);
    }

    expect($user->canUseAi())->toBeTrue();

    $openRouterMock = Mockery::mock(OpenRouterService::class)->makePartial();
    $openRouterMock->shouldReceive('parseMessage')
        ->zeroOrMoreTimes()
        ->andReturn(['intent' => 'FINANCIAL_ADVISOR', 'data' => null]);
    $openRouterMock->shouldReceive('extractDynamicQueryParams')
        ->once()
        ->andReturn(null);
    $this->app->instance(OpenRouterService::class, $openRouterMock);

    $contextMock = Mockery::mock(FinancialContextService::class);
    $contextMock->shouldReceive('getUserSnapshot')->once()->andReturn(['saldo_total' => 1000000]);
    $this->app->instance(FinancialContextService::class, $contextMock);

    $customMock = Mockery::mock(CustomAiClientService::class);
    $customMock->shouldReceive('streamChatCompletion')
        ->once()
        ->andReturnUsing(function ($u, $messages, $onDelta) {
            $onDelta('Halo ');
            $onDelta('Finansia!');
            return ['ok' => true, 'content' => 'Halo Finansia!', 'error' => null];
        });
    $this->app->instance(CustomAiClientService::class, $customMock);

    $response = $this->actingAs($user)->post(route('ai.stream'), [
        'message' => 'Bagaimana kondisi keuanganku bulan ini?',
        'history' => [],
    ]);

    $response->assertOk();
    $body = $response->streamedContent();
    expect($body)->toContain('event: status');
    expect($body)->toContain('"provider":"custom"');
    expect($body)->toContain('event: delta');
    expect($body)->toContain('Halo ');
    expect($body)->toContain('Finansia!');
    expect($body)->toContain('event: done');
});

test('user without custom ai key falls back to openrouter and respects free quota', function () {
    config()->set('saas.enforcement_enabled', true);
    config()->set('saas.plans.free.monthly_ai_limit', 2);
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'plan_tier'         => 'free',
        'role'              => 'user',
    ]);

    $openRouterMock = Mockery::mock(OpenRouterService::class)->makePartial();
    $openRouterMock->shouldReceive('parseMessage')
        ->zeroOrMoreTimes()
        ->andReturn(['intent' => 'FINANCIAL_ADVISOR', 'data' => null]);
    $openRouterMock->shouldReceive('extractDynamicQueryParams')
        ->once()
        ->andReturn(null);
    $openRouterMock->shouldReceive('adviseUser')
        ->once()
        ->andReturn('Jawaban dari OpenRouter gratis.');
    $this->app->instance(OpenRouterService::class, $openRouterMock);

    $contextMock = Mockery::mock(FinancialContextService::class);
    $contextMock->shouldReceive('getUserSnapshot')->once()->andReturn(['saldo_total' => 500000]);
    $this->app->instance(FinancialContextService::class, $contextMock);

    $response = $this->actingAs($user)->post(route('ai.stream'), [
        'message' => 'Berapa sisa saldo saya sekarang?',
    ]);

    $response->assertOk();
    $body = $response->streamedContent();
    expect($body)->toContain('"provider":"openrouter"');
    expect($body)->toContain('Jawaban dari OpenRouter gratis.');

    // Exceed free quota (10)
    config()->set('saas.enforcement_enabled', true);
    for ($i = 0; $i < 10; $i++) {
        AiUsageLog::create([
            'user_id'          => $user->id,
            'feature'          => 'chat',
            'model'            => 'openrouter/free',
            'tokens_estimated' => 10,
        ]);
    }

    $this->actingAs($user)
        ->postJson(route('ai.stream'), ['message' => 'Halo'])
        ->assertStatus(429);
});

test('pdf bank statement ai parsing routes through custom ai when user has byok config', function () {
    config()->set('services.openrouter.api_key', '');

    $byokUser = User::factory()->create([
        'ai_base_url' => 'https://api.openai.com/v1',
        'ai_api_key'  => 'sk-byok-pdf',
        'ai_model'    => 'gpt-4o-mini',
    ]);

    $customMock = Mockery::mock(CustomAiClientService::class);
    $customMock->shouldReceive('chatCompletion')
        ->once()
        ->andReturn(json_encode([
            [
                'date'        => '2026-11-27',
                'raw_date'    => '27 Nov 2026',
                'description' => 'Transfer Masuk Gaji',
                'type'        => 'Cash In',
                'amount'      => 5000000,
                'balance'     => 10000000,
            ],
        ]));
    $this->app->instance(CustomAiClientService::class, $customMock);

    $service = app(OpenRouterService::class)->forUser($byokUser);
    $rows = $service->parseBankStatementWithAi('27/11/2026 TRF MASUK GAJI 5,000,000.00 CR');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['description'])->toBe('Transfer Masuk Gaji');
    expect($rows[0]['amount'])->toBe(5000000);
});

test('ai distinguishes budget setup, budget-linked transaction, and pure transaction', function () {
    config()->set('services.openrouter.api_key', '');

    $user = User::factory()->create(['email_verified_at' => now()]);
    $saving = \App\Models\Saving::create([
        'user_id'         => $user->id,
        'name'            => 'BCA',
        'account_number'  => '123456',
        'current_balance' => 1000000,
    ]);
    $cat = \App\Models\Category::create([
        'user_id' => $user->id,
        'name'    => 'Makanan & Minuman',
        'type'    => 'Cash Out',
    ]);
    $budget = \App\Models\Budget::create([
        'user_id' => $user->id,
        'month'   => (int) now()->month,
        'year'    => (int) now()->year,
    ]);
    $budgetItem = \App\Models\BudgetItem::create([
        'budget_id'   => $budget->id,
        'category_id' => $cat->id,
        'name'        => 'Makan',
        'amount'      => 1500000,
    ]);

    // 1. Setting Anggaran (RECORD_BUDGET)
    $this->actingAs($user)
        ->postJson(route('ai.parse'), ['message' => 'Atur anggaran jajan 500rb'])
        ->assertOk()
        ->assertJsonPath('intent', 'RECORD_BUDGET');

    // 2. Transaksi yang terkait dengan Anggaran (RECORD_TRANSACTION + budget_item_id terisi)
    $this->actingAs($user)
        ->postJson(route('ai.parse'), ['message' => 'Beli makan siang 50rb masuk anggaran makan pakai BCA'])
        ->assertOk()
        ->assertJsonPath('intent', 'RECORD_TRANSACTION')
        ->assertJsonPath('data.items.0.budget_item_id', $budgetItem->id);

    // 3. Pure Transaksi (RECORD_TRANSACTION + budget_item_id null)
    $this->actingAs($user)
        ->postJson(route('ai.parse'), ['message' => 'Beli makan siang 50rb pakai BCA'])
        ->assertOk()
        ->assertJsonPath('intent', 'RECORD_TRANSACTION')
        ->assertJsonPath('data.items.0.budget_item_id', null);

    // Save pure transaction with explicit null budget_item_id keeps it unlinked
    $this->actingAs($user)
        ->postJson(route('ai.save'), [
            'items' => [
                [
                    'savings_id'       => $saving->id,
                    'category_id'      => $cat->id,
                    'budget_item_id'   => null,
                    'type'             => 'Cash Out',
                    'amount'           => 50000,
                    'description'      => 'Makan Siang',
                    'transaction_date' => now()->format('Y-m-d'),
                ],
            ],
        ])
        ->assertOk();

    $tx = \App\Models\Transaction::where('user_id', $user->id)->first();
    expect($tx)->not->toBeNull();
    expect($tx->budget_item_id)->toBeNull();
});
