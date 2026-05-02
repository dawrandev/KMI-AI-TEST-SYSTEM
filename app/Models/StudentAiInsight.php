<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentAiInsight extends Model
{
    protected $fillable = [
        'test_result_id',
        'analysis',
        'weak_topics',
        'strong_topics',
    ];

    protected $casts = [
        'weak_topics'   => 'array',
        'strong_topics' => 'array',
    ];

    public function testResult()
    {
        return $this->belongsTo(TestResult::class);
    }
}
