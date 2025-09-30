<?php

namespace App\Repositories\Admin;

use App\Models\Question;
use App\Models\Answer;
use App\Models\Language;
use Illuminate\Support\Facades\DB;

class QuestionRepository
{
    /**
     * Create question with answers and image
     */
    public function createQuestion(array $data): Question
    {
        return DB::transaction(function () use ($data) {
            // Create question
            $question = Question::create([
                'subject_id' => $data['subject_id'],
                'topic_id'   => $data['topic_id'],
                'language_id' => $data['language_id'],
                'text'       => $data['question_text'],
                'image'      => $data['image'] ?? null,
            ]);

            // Create answers
            foreach ($data['answers'] as $answerData) {
                $question->answers()->create([
                    'language_id' => $data['language_id'],
                    'text'        => $answerData['text'],
                    'is_correct'  => $answerData['is_correct'],
                ]);
            }

            return $question->load(['answers']);
        });
    }

    /**
     * Get question by ID with relations
     */
    public function findWithRelations(int $id): ?Question
    {
        return Question::with([
            'answers',
            'subject',
            'topic',
            'language'
        ])->find($id);
    }

    /**
     * Delete question
     */
    public function delete(int $id): bool
    {
        $question = Question::find($id);

        if (!$question) {
            return false;
        }

        // Delete image if exists
        if ($question->image && file_exists(public_path('storage/questions/' . $question->image))) {
            @unlink(public_path('storage/questions/' . $question->image));
        }

        return $question->delete();
    }

    /**
     * Get questions with pagination
     */
    public function getPaginated($perPage = 20, $filters = [])
    {
        $query = Question::query()
            ->with(['answers', 'subject', 'topic', 'language']);

        if (!empty($filters['language_id'])) {
            $query->where('language_id', $filters['language_id']);
        }

        if (!empty($filters['subject_id'])) {
            $query->where('subject_id', $filters['subject_id']);
        }

        if (!empty($filters['topic_id'])) {
            $query->where('topic_id', $filters['topic_id']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where('text', 'LIKE', "%{$search}%");
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Get all languages
     */
    public function getAllLanguages()
    {
        return Language::all();
    }
}
