<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'description',
        'backlink_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function backlink()
    {
        return $this->belongsTo(Backlink::class);
    }

    public static function createDebit($userId, $amount, $description, $backlinkId = null)
    {
        return self::create([
            'user_id' => $userId,
            'type' => 'debit',
            'amount' => $amount,
            'description' => $description,
            'backlink_id' => $backlinkId,
        ]);
    }

    public static function createCredit($userId, $amount, $description, $backlinkId = null)
    {
        return self::create([
            'user_id' => $userId,
            'type' => 'credit',
            'amount' => $amount,
            'description' => $description,
            'backlink_id' => $backlinkId,
        ]);
    }
}
