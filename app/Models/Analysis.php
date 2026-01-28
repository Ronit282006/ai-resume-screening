<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Analysis extends Model
{
    protected $fillable = [
        'resume_id',
        'job_role',
        'job_description',
        'ai_response_json',
        'overall_score',
    ];

    protected $casts = [
        'ai_response_json' => 'array',
    ];

    public function resume()
    {
        return $this->belongsTo(Resume::class);
    }
}
