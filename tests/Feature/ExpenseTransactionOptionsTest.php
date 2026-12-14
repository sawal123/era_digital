<?php

use App\Models\Transaction;
use App\Models\User;

function makeExpenseOptionTransaction(array $attributes = []): Transaction
{
    $user = User::factory()->create();

    return Transaction::forceCreate(array_merge([
        'invoice_number' => 'TRX-'.fake()->unique()->numerify('#####'),
        'cashier_id' => $user->id,
        'customer_name' => 'Customer Test',
        'total_base_price' => 100000,
        'total_price' => 150000,
        'total_profit' => 50000,
        'payment_method' => 'cash',
        'payment_status' => 'paid',
        'created_at' => now(),
        'updated_at' => now(),
    ], $attributes));
}

it('menyediakan nota pelanggan dari semua periode pada halaman pengeluaran', function () {
    $this->actingAs(User::factory()->create());

    $oldTransaction = makeExpenseOptionTransaction([
        'invoice_number' => 'TRX-20250101-001',
        'customer_name' => 'Pelanggan Tahun Lalu',
        'created_at' => '2025-01-01 09:00:00',
        'updated_at' => '2025-01-01 09:00:00',
    ]);

    foreach (range(1, 201) as $minutesAgo) {
        makeExpenseOptionTransaction([
            'created_at' => now()->subMinutes($minutesAgo),
            'updated_at' => now()->subMinutes($minutesAgo),
        ]);
    }

    $this->get('/expenses')->assertOk()->assertInertia(function ($page) use ($oldTransaction) {
        $transactions = collect($page->toArray()['props']['transactions']);

        expect($transactions->contains(fn ($transaction) => $transaction['id'] === $oldTransaction->id))
            ->toBeTrue("Nota {$oldTransaction->invoice_number} dari periode lama tidak tersedia di dropdown alokasi.");

        return true;
    });
});
