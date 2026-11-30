<?php

use App\Models\Category;
use App\Models\Saving;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('saving detail renders yearly and monthly outflow tracking chart data', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $saving = Saving::create([
        'user_id'         => $user->id,
        'name'            => 'BCA Utama',
        'account_number'  => '123456',
        'current_balance' => 5000000,
    ]);
    $catFood = Category::create(['user_id' => $user->id, 'name' => 'Makanan & Minuman', 'type' => 'Cash Out']);
    $catBill = Category::create(['user_id' => $user->id, 'name' => 'Utilitas & Tagihan', 'type' => 'Cash Out']);

    Transaction::create([
        'user_id'          => $user->id,
        'savings_id'       => $saving->id,
        'category_id'      => $catFood->id,
        'type'             => 'Cash Out',
        'direction'        => 'out',
        'description'      => 'Makan 2025',
        'amount'           => 200000,
        'transaction_date' => '2025-05-10',
    ]);

    Transaction::create([
        'user_id'          => $user->id,
        'savings_id'       => $saving->id,
        'category_id'      => $catBill->id,
        'type'             => 'Cash Out',
        'direction'        => 'out',
        'description'      => 'Listrik 2026',
        'amount'           => 350000,
        'transaction_date' => '2026-11-15',
    ]);

    $response = $this->actingAs($user)->get(route('saving.detail', ['id' => $saving->id, 'year' => 2026]));

    $response->assertOk()
        ->assertSee('outflowTrackingBarChart', false)
        ->assertSee('Per Tahun (Semua)', false);

    $chart = $response->viewData('outflowTrackingChart');
    expect($chart['selected_year'])->toBe(2026);
    expect($chart['yearly']['labels'])->toContain('2025', '2026');
    expect($chart['yearly']['datasets'])->not->toBeEmpty();
    expect($chart['monthly']['labels'])->toHaveCount(12);
});
