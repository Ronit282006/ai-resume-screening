<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Resume extends Model
{
    protected $fillable = [
        'user_id',
        'file_path',
        'original_name',
        'extracted_text',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
