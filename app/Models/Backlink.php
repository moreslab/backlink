<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Backlink extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'site_id',
        'target_url',
        'anchor_text',
        'status',
        'price',
        'started_at',
        'expires_at',
        'auto_renew',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'auto_renew' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function site()
    {
        return $this->belongsTo(Site::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function isExpired()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function isActive()
    {
        return $this->status === 'active' && !$this->isExpired();
    }

    public function getDaysUsed()
    {
        if (!$this->started_at) {
            return 0;
        }

        $endDate = $this->status === 'active' ? now() : $this->updated_at;
        return $this->started_at->diffInDays($endDate);
    }

    public function calculateRefund()
    {
        if (!$this->started_at || !$this->expires_at) {
            return 0;
        }

        $totalDays = $this->started_at->diffInDays($this->expires_at);
        $daysUsed = $this->getDaysUsed();
        $daysRemaining = max(0, $totalDays - $daysUsed);

        $dailyPrice = $this->price / $totalDays;
        return round($dailyPrice * $daysRemaining, 2);
    }
}
