<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = [
        'subject_id',
        'topic_id',
        'image'
    ];

    public function translations()
    {
        return $this->hasMany(QuestionTranslation::class);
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
}
