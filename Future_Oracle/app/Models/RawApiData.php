<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RawApiData extends Model
{
    protected $guarded = [];

    protected $casts = [
        'request_params' => 'array',
        'response_json' => 'array',
        'fetched_at' => 'datetime',
    ];

    public function source()
    {
        return $this->belongsTo(Source::class);
    }
}
