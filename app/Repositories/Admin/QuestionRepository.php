<?php

namespace App\Repositories\Admin;

use App\Models\Question;
use App\Models\Answer;
use App\Models\Language;
use Illuminate\Support\Facades\DB;

class QuestionRepository
{
    /**
     * Create question with translations, answers and image
     */
    public function createQuestion(array $data): Question
    {
        return DB::transaction(function () use ($data) {
            // Create question
            $question = Question::create([
                'subject_id' => $data['subject_id'],
                'topic_id' => $data['topic_id'],
                'image' => $data['image'] ?? null,
            ]);

            // Create question translation
            $question->translations()->create([
                'language_id' => $data['language_id'],
                'text' => $data['question_text'],
            ]);

            // Create answers with translations
            foreach ($data['answers'] as $answerData) {
                $answer = $question->answers()->create([
                    'is_correct' => $answerData['is_correct'],
                ]);

                $answer->translations()->create([
                    'language_id' => $data['language_id'],
                    'text' => $answerData['text'],
                ]);
            }

            return $question->load(['translations', 'answers.translations']);
        });
    }

    /**
     * Get question by ID with relations
     */
    public function findWithRelations(int $id): ?Question
    {
        return Question::with([
            'translations',
            'answers.translations',
            'subject',
            'topic'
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
            unlink(public_path('storage/questions/' . $question->image));
        }

        return $question->delete();
    }

    /**
     * Get questions with pagination
     */
    public function getPaginated(int $perPage = 20, array $filters = [])
    {
        $query = Question::with(['translations', 'subject', 'topic']);

        if (!empty($filters['subject_id'])) {
            $query->where('subject_id', $filters['subject_id']);
        }

        if (!empty($filters['topic_id'])) {
            $query->where('topic_id', $filters['topic_id']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function findQuestionWithAllTranslationsAndAnswers($id)
    {
        return Question::with([
            'translations.language',
            'answers' => function ($query) {
                $query->orderBy('created_at', 'asc');
            },
            'answers.translations.language'
        ])->find($id);
    }


    public function getAllLanguages()
    {
        return Language::all();
    }
}
