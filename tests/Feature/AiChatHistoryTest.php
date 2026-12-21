<?php

use App\Models\AiChatMessage;
use App\Models\AiChatSession;
use App\Models\User;
use App\Services\FinancialContextService;
use App\Services\OpenRouterService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('ai chat persists session messages across requests and restores them on reload', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);

    $openRouterMock = Mockery::mock(OpenRouterService::class)->makePartial();
    $openRouterMock->shouldReceive('parseMessage')
        ->andReturn(['intent' => 'FINANCIAL_ADVISOR', 'data' => null]);
    $openRouterMock->shouldReceive('extractDynamicQueryParams')
        ->andReturn(null);
    $openRouterMock->shouldReceive('adviseUser')
        ->andReturn('Sulfah dicatat sebagai investasi emas 5 gram.');
    $this->app->instance(OpenRouterService::class, $openRouterMock);

    $res = $this->actingAs($user)->postJson(route('ai.parse'), [
        'message' => 'Sulfah itu pembelian emas 5 gram ya',
    ])->assertOk();

    $sessionId = $res->json('session_id');
    expect($sessionId)->not->toBeNull();
    expect(AiChatMessage::where('session_id', $sessionId)->count())->toBe(2);

    // Reload sessions endpoint restores messages
    $this->actingAs($user)
        ->getJson(route('ai.sessions.index'))
        ->assertOk()
        ->assertJsonPath('active_session_id', $sessionId)
        ->assertJsonCount(2, 'messages');

    // Create new session & delete old session
    $newSessionRes = $this->actingAs($user)
        ->postJson(route('ai.sessions.store'))
        ->assertOk();
    $newId = $newSessionRes->json('session.id');
    expect($newId)->not->toBe($sessionId);

    $this->actingAs($user)
        ->deleteJson(route('ai.sessions.destroy', ['session' => $sessionId]))
        ->assertOk();
    expect(AiChatSession::find($sessionId))->toBeNull();
});

test('user context memories are saved, injected into financial snapshot, and deletable', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);

    $memRes = $this->actingAs($user)
        ->postJson(route('ai.memories.store'), [
            'fact' => 'Sulfah adalah investasi emas 5 gram bukan pengeluaran konsumtif',
        ])
        ->assertOk();

    $memId = $memRes->json('memory.id');
    expect($memId)->not->toBeNull();

    $snapshot = app(FinancialContextService::class)->getUserSnapshot($user);
    expect($snapshot['catatan_konteks_user'])->toContain('Sulfah adalah investasi emas 5 gram bukan pengeluaran konsumtif');

    $this->actingAs($user)
        ->deleteJson(route('ai.memories.destroy', ['memory' => $memId]))
        ->assertOk();

    $snapshotAfter = app(FinancialContextService::class)->getUserSnapshot($user);
    expect($snapshotAfter['catatan_konteks_user'])->toBeEmpty();
});
