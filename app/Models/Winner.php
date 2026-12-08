<?php

namespace App\Models;

use App\Models\Prize;
use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Winner extends Model
{
    use HasFactory;

    protected $fillable = ['member_id', 'prize_id', 'forfeited_at'];

    protected $casts = [
        'forfeited_at' => 'datetime',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function prize()
    {
        return $this->belongsTo(Prize::class);
    }

    /** Winners who kept their prize (not marked absent). */
    public function scopeValid(Builder $query): Builder
    {
        return $query->whereNull('forfeited_at');
    }

    public function scopeForEvent(Builder $query, $eventId): Builder
    {
        return $query->whereHas('prize', fn (Builder $q) => $q->where('event_id', $eventId));
    }
}
