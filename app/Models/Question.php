<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = [
        'language_id',
        'subject_id',
        'topic_id',
        'text',
        'image'
    ];

    public function language()
    {
        return $this->belongsTo(Language::class);
    }

    public function answers()
    {
        return $this->hasMany(Answer::class);
    }

    public function testSessions()
    {
        return $this->belongsToMany(TestSession::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function topic()
    {
        return $this->belongsTo(Topic::class);
    }

    public function studentAnswers()
    {
        return $this->hasMany(StudentAnswer::class);
    }
}
