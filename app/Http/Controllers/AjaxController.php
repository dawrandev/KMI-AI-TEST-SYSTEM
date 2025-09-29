<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Http\Request;

class AjaxController extends Controller
{
    public function getSubjectsByLanguage($languageId)
    {
        $subjects = Subject::with(['translations' => function ($q) use ($languageId) {
            $q->where('language_id', $languageId);
        }])->get();

        return response()->json($subjects);
    }

    public function getTopicsBySubjectAndLanguage($subjectId, $languageId)
    {
        $topics = Topic::where('subject_id', $subjectId)
            ->with(['translations' => function ($q) use ($languageId) {
                $q->where('language_id', $languageId);
            }])->get();

        return response()->json($topics);
    }
}
