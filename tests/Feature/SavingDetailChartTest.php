<?php

use App\Models\Category;
use App\Models\Saving;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('saving detail renders cash_in, cash_out, and comparison chart data synced with single period filter', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $saving = Saving::create([
        'user_id'         => $user->id,
        'name'            => 'BCA Utama',
        'account_number'  => '123456',
        'current_balance' => 5000000,
    ]);
    $catSalary = Category::create(['user_id' => $user->id, 'name' => 'Gaji', 'type' => 'Cash In']);
    $catBill = Category::create(['user_id' => $user->id, 'name' => 'Utilitas & Tagihan', 'type' => 'Cash Out']);

    Transaction::create([
        'user_id'          => $user->id,
        'savings_id'       => $saving->id,
        'category_id'      => $catSalary->id,
        'type'             => 'Cash In',
        'direction'        => 'in',
        'description'      => 'Gaji Nov 2026',
        'amount'           => 8000000,
        'transaction_date' => '2026-11-01',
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

    $response = $this->actingAs($user)->get(route('saving.detail', [
        'id'     => $saving->id,
        'period' => 'yearly',
        'year'   => 2026,
    ]));

    $response->assertOk()
        ->assertSee('outflowTrackingBarChart', false)
        ->assertSee('Cash In vs Out', false)
        ->assertDontSee('track-year-select', false);

    $chart = $response->viewData('outflowTrackingChart');
    expect($chart['cash_out']['labels'])->toHaveCount(12);
    expect($chart['cash_out']['datasets'][0]['label'])->toBe('Utilitas & Tagihan');
    expect($chart['cash_in']['datasets'][0]['label'])->toBe('Gaji');
    expect($chart['comparison']['datasets'])->toHaveCount(2);
});
