<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DrawExclusion extends Model
{
    protected $fillable = ['event_id', 'member_id', 'reason'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}
