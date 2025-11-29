<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Site extends Model
{
    use HasFactory;

    protected $fillable = [
        'domain',
        'status',
        'last_ping_at',
    ];

    protected function casts(): array
    {
        return [
            'last_ping_at' => 'datetime',
        ];
    }

    public function backlinks()
    {
        return $this->hasMany(Backlink::class);
    }

    public function activeBacklinks()
    {
        return $this->hasMany(Backlink::class)->where('status', 'active');
    }

    public function isActive()
    {
        return $this->status === 'active' &&
               $this->last_ping_at &&
               $this->last_ping_at->greaterThan(now()->subDays(2));
    }

    public function updatePing()
    {
        $this->update([
            'last_ping_at' => now(),
            'status' => 'active',
        ]);
    }
}
