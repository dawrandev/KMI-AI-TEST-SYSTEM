<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Question;
use App\Models\Subject;
use App\Repositories\Admin\QuestionRepository;
use App\Services\Admin\QuestionImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class QuestionController extends Controller
{
    protected $importService;
    protected $repository;

    public function __construct(
        QuestionImportService $importService,
        QuestionRepository $repository
    ) {
        $this->importService = $importService;
        $this->repository = $repository;
    }

    public function index(Request $request)
    {
        if (!$request->has('subject_id') || empty($request->get('subject_id'))) {
            $subjects = Subject::with(['translations' => function ($query) use ($request) {
                if ($request->has('language_id') && !empty($request->get('language_id'))) {
                    $query->where('language_id', $request->get('language_id'));
                }
            }])
                ->withCount('questions')
                ->get();

            return view('pages.admin.questions.index', [
                'subjects' => $subjects,
                'questions' => null,
                'showSubjects' => true
            ]);
        }

        $filters = [
            'language_id' => $request->get('language_id'),
            'subject_id'  => $request->get('subject_id'),
            'topic_id'    => $request->get('topic_id'),
            'search'      => $request->get('search'),
        ];

        $questions = $this->repository->getPaginated(40, $filters);
        // return $questions;
        if ($request->ajax()) {
            return view('partials.admin.questions.question_list', compact('questions'))->render();
        }

        return view('pages.admin.questions.index', [
            'questions' => $questions,
            'subjects' => null,
            'showSubjects' => false
        ]);
    }
    public function getSubjectsByLanguage(Request $request)
    {
        $languageId = $request->get('language_id');

        $subjects = Subject::with(['translations' => function ($query) use ($languageId) {
            if ($languageId) {
                $query->where('language_id', $languageId);
            }
        }])
            ->get()
            ->map(function ($subject) {
                return [
                    'id' => $subject->id,
                    'name' => $subject->translations->first()->name ?? 'No name',
                    'questions_count' => $subject->questions()->count()
                ];
            });

        return response()->json($subjects);
    }

    public function create()
    {
        return view('pages.admin.questions.create');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'language_id' => 'required|exists:languages,id',
            'subject_id' => 'required|exists:subjects,id',
            'topic_id' => 'required|exists:topics,id',
            'file' => 'required|file|mimes:docx,html|max:10240',
        ], [
            'language_id.required' => __('Language is required'),
            'language_id.exists' => __('Invalid language selected'),
            'subject_id.required' => __('Subject is required'),
            'subject_id.exists' => __('Invalid subject selected'),
            'topic_id.required' => __('Topic is required'),
            'topic_id.exists' => __('Invalid topic selected'),
            'file.required' => __('File upload is required'),
            'file.mimes' => __('Only .docx files are accepted'),
            'file.max' => __('File size must not exceed 10MB'),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => __('Validation error'),
                'errors' => $validator->errors()
            ], 422);
        }

        $tempPath = null;

        try {
            $file = $request->file('file');

            $tempPath = $file->store('temp', 'local');
            $fullPath = storage_path('app/' . $tempPath);

            if (!file_exists($fullPath)) {
                throw new \Exception(__('Error saving file'));
            }

            $result = $this->importService->importFromDocx($fullPath, [
                'language_id' => $request->language_id,
                'subject_id' => $request->subject_id,
                'topic_id' => $request->topic_id,
            ]);

            if ($tempPath) {
                Storage::disk('local')->delete($tempPath);
            }

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => __('Questions uploaded successfully'),
                    'uploaded_count' => $result['uploaded_count'],
                    'error_count' => $result['error_count'],
                    'errors' => $result['errors'],
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => __('Error uploading file'),
                    'uploaded_count' => $result['uploaded_count'],
                    'error_count' => $result['error_count'],
                    'errors' => $result['errors'],
                ], 422);
            }
        } catch (\Exception $e) {
            if ($tempPath && Storage::disk('local')->exists($tempPath)) {
                Storage::disk('local')->delete($tempPath);
            }

            return response()->json([
                'success' => false,
                'message' => __('Server error') . ': ' . $e->getMessage()
            ], 500);
        }
    }

    public function show(string $id)
    {
        try {
            $question = $this->repository->findWithRelations($id);

            if (!$question) {
                return response()->json([
                    'success' => false,
                    'message' => __('Question not found')
                ], 404);
            }

            // Base question data
            $formattedQuestion = [
                'id' => $question->id,
                'type' => $question->type,
                'text' => $question->text,
                'image' => $question->image ?? 'medicaltest.png',
                'language' => $question->language->name ?? null,
                'subject' => $question->subject->translations->first()?->name ?? 'N/A',
                'topic' => $question->topic->translations->first()?->name ?? 'N/A',
            ];

            switch ($question->type) {
                case Question::TYPE_SINGLE_CHOICE:
                    // Oddiy savollar
                    $formattedQuestion['answers'] = $question->answers->map(function ($answer) {
                        return [
                            'id' => $answer->id,
                            'text' => $answer->text,
                            'is_correct' => $answer->is_correct,
                        ];
                    })->values()->toArray();
                    break;

                case Question::TYPE_MATCHING:
                    // ✅ Sarlavhalarni qo'shamiz
                    $formattedQuestion['left_items_title'] = $question->left_items_title;
                    $formattedQuestion['right_items_title'] = $question->right_items_title;

                    // Chap tomon elementlari
                    $formattedQuestion['left_items'] = $question->matchingPairs()
                        ->where('side', 'left')
                        ->orderBy('order')
                        ->get()
                        ->map(function ($item) {
                            return [
                                'key' => $item->key,
                                'text' => $item->text,
                            ];
                        })
                        ->toArray();

                    // O'ng tomon elementlari
                    $formattedQuestion['right_items'] = $question->matchingPairs()
                        ->where('side', 'right')
                        ->orderBy('order')
                        ->get()
                        ->map(function ($item) {
                            return [
                                'key' => $item->key,
                                'text' => $item->text,
                            ];
                        })
                        ->toArray();

                    // Javob variantlari (А-2, Б-1 formatida)
                    $formattedQuestion['answer_variants'] = $question->answers->map(function ($answer) {
                        return [
                            'text' => $answer->text,
                            'is_correct' => $answer->is_correct,
                        ];
                    })->toArray();
                    break;

                case Question::TYPE_SEQUENCE:
                    // Ketma-ketlik elementlari
                    $formattedQuestion['sequence_items'] = $question->answers()
                        ->orderBy('id')
                        ->get()
                        ->map(function ($answer, $index) {
                            return [
                                'order' => $answer->order,
                                'text' => $answer->text,
                                'display_number' => $index + 1,
                            ];
                        })
                        ->toArray();

                    // To'g'ri ketma-ketlik
                    $formattedQuestion['correct_sequence'] = $question->answers()
                        ->orderBy('id')
                        ->pluck('order')
                        ->toArray();
                    break;
            }

            return response()->json([
                'success' => true,
                'data' => $formattedQuestion
            ]);
        } catch (Exception $e) {
            Log::error('Question show error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('Error') . ': ' . $e->getMessage()
            ], 500);
        }
    }

    public function edit(string $id)
    {
        try {
            $question = $this->repository->findWithRelations($id);

            if (!$question) {
                return back()->with('error', __('Question not found'));
            }

            $languages = $this->repository->getAllLanguages();

            return view('pages.admin.questions.edit', compact('question', 'languages'));
        } catch (Exception $e) {
            return back()->with('error', __('Error') . ': ' . $e->getMessage());
        }
    }

    public function update(Request $request, string $id)
    {
        try {
            $validated = $request->validate([
                'text' => 'required|string|max:1000',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'remove_current_image' => 'nullable|in:0,1',
                'answers' => 'required|array|min:2',
                'answers.*.text' => 'required|string|max:500',
                'answers.*.id' => 'nullable|exists:answers,id',
                'correct_answer' => 'required|integer|min:0',
            ]);

            DB::beginTransaction();

            $question = Question::findOrFail($id);
            $question->text = $validated['text'];

            if ($request->hasFile('image')) {
                if ($question->image) {
                    Storage::disk('public')->delete('questions/' . $question->image);
                }

                $imageName = time() . '_' . uniqid() . '.' . $request->file('image')->extension();
                $request->file('image')->storeAs('questions', $imageName, 'public');
                $question->image = $imageName;
            } elseif ($request->input('remove_current_image') == '1') {
                if ($question->image) {
                    Storage::disk('public')->delete('questions/' . $question->image);
                    $question->image = null;
                }
            }

            $question->save();

            $incomingAnswerIds = collect($validated['answers'])
                ->pluck('id')
                ->filter()
                ->toArray();

            Answer::where('question_id', $question->id)
                ->whereNotIn('id', $incomingAnswerIds)
                ->delete();

            $correctAnswerIndex = (int) $validated['correct_answer'];

            foreach ($validated['answers'] as $index => $answerData) {
                $isCorrect = ($index == $correctAnswerIndex);

                if (!empty($answerData['id'])) {
                    $answer = Answer::find($answerData['id']);
                    if ($answer && $answer->question_id == $question->id) {
                        $answer->text = $answerData['text'];
                        $answer->is_correct = $isCorrect;
                        $answer->save();
                    }
                } else {
                    Answer::create([
                        'question_id' => $question->id,
                        'text' => $answerData['text'],
                        'is_correct' => $isCorrect,
                    ]);
                }
            }

            DB::commit();

            return redirect()
                ->route('admin.questions.index')
                ->with('success', __('Question updated successfully'));
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return redirect()
                ->back()
                ->withErrors($e->validator)
                ->withInput();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Question update error: ' . $e->getMessage());

            return redirect()
                ->back()
                ->with('error', __('An error occurred while updating the question'))
                ->withInput();
        }
    }

    public function destroy($id)
    {
        $deleted = $this->repository->delete($id);

        if ($deleted) {
            return response()->json([
                'success' => true,
                'message' => __('Question deleted successfully')
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => __('Question not found')
        ], 404);
    }
}
