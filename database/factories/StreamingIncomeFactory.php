<?php

namespace Database\Factories;

use App\Models\StreamingIncome;
use App\Platform;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StreamingIncome>
 */
class StreamingIncomeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $platform = fake()->randomElement(Platform::cases());
        $gross = fake()->randomElement([2000, 5000, 10000, 15000, 25000, 50000]);
        $fee = $platform === Platform::Saweria ? (int) round($gross * 0.067) : 0;

        return [
            'platform' => $platform->value,
            'external_id' => $platform === Platform::Saweria ? fake()->uuid() : null,
            'transaction_date' => fake()->dateTimeBetween('-30 days', 'now'),
            'donor_name' => fake()->firstName(),
            'gross_amount' => $gross,
            'fee_amount' => $fee,
            'amount' => $gross - $fee,
            'currency' => 'IDR',
            'note' => fake()->sentence(5),
            'source_hash' => hash('sha256', fake()->unique()->uuid()),
        ];
    }
}
