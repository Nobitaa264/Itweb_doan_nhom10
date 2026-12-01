<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TienIch extends Model
{
    protected $table = 'tien_ich';

    protected $fillable = [
        'ten',
        'bieu_tuong',
    ];

    public function sans(): BelongsToMany
    {
        return $this->belongsToMany(San::class, 'san_tien_ich', 'tien_ich_id', 'san_id');
    }
}
