<?php

namespace App\Models;

use App\Platform;
use Database\Factories\StreamingIncomeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StreamingIncome extends Model
{
    /** @use HasFactory<StreamingIncomeFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'platform',
        'external_id',
        'transaction_date',
        'donor_name',
        'gross_amount',
        'fee_amount',
        'amount',
        'currency',
        'note',
        'source_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'platform' => Platform::class,
            'transaction_date' => 'datetime',
            'gross_amount' => 'integer',
            'fee_amount' => 'integer',
            'amount' => 'integer',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePlatform(Builder $query, ?string $platform): Builder
    {
        if ($platform !== null && $platform !== '' && in_array($platform, Platform::values(), true)) {
            $query->where('platform', $platform);
        }

        return $query;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $trimmed = trim((string) $term);
        if ($trimmed === '') {
            return $query;
        }

        return $query->where(function (Builder $subQuery) use ($trimmed): void {
            $like = '%'.$trimmed.'%';
            $subQuery->where('donor_name', 'like', $like)
                ->orWhere('note', 'like', $like);
        });
    }
}
