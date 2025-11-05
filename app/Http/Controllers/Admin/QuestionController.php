<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Question;
use App\Models\QuestionMatchingPair;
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


    // QuestionController.php dagi update va helper metodlar

    public function update(Request $request, string $id)
    {
        try {
            // Base validation
            $baseRules = [
                'text' => 'required|string|max:2000',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'remove_current_image' => 'nullable|in:0,1',
                'type' => 'required|in:single_choice,multiple_choice,matching,sequence',
            ];

            // Type-specific validation
            $typeSpecificRules = [];

            switch ($request->input('type')) {
                case 'single_choice':
                    $typeSpecificRules = [
                        'answers' => 'required|array|min:2',
                        'answers.*.text' => 'required|string|max:1000',
                        'answers.*.id' => 'nullable|exists:answers,id',
                        'correct_answer' => 'required|integer|min:0',
                    ];
                    break;

                case 'multiple_choice':
                    $typeSpecificRules = [
                        'answers' => 'required|array|min:2',
                        'answers.*.text' => 'required|string|max:1000',
                        'answers.*.id' => 'nullable|exists:answers,id',
                        'correct_answers' => 'required|array|min:1',
                        'correct_answers.*' => 'integer|min:0',
                    ];
                    break;


                case 'matching':
                    $typeSpecificRules = [
                        'left_items_title' => 'required|string|max:200',
                        'right_items_title' => 'required|string|max:200',
                        'left_items' => 'required|array|min:1',
                        'left_items.*.text' => 'required|string|max:1000',
                        'left_items.*.key' => 'required|string|max:10',
                        'left_items.*.id' => 'nullable|integer',
                        'right_items' => 'required|array|min:1',
                        'right_items.*.text' => 'required|string|max:1000',
                        'right_items.*.key' => 'required|string|max:10',
                        'right_items.*.id' => 'nullable|integer',
                        'answer_variants' => 'required|array|min:1',
                        'answer_variants.*.text' => 'required|string|max:200',
                        'answer_variants.*.id' => 'nullable|exists:answers,id',
                        // FIXED: Bu endi string (radio button value), array emas
                        'correct_variants' => 'required|integer|min:0',
                    ];
                    break;

                case 'sequence':
                    $typeSpecificRules = [
                        'sequence_items' => 'required|array|min:2',
                        'sequence_items.*.text' => 'required|string|max:1000',
                        'sequence_items.*.order' => 'required|integer|min:1',
                        'sequence_items.*.id' => 'nullable|exists:answers,id',
                    ];
                    break;
            }

            $validated = $request->validate(array_merge($baseRules, $typeSpecificRules));

            DB::beginTransaction();

            $question = Question::findOrFail($id);
            $question->text = $validated['text'];

            // Handle image upload/removal
            if ($request->hasFile('image')) {
                // Delete old image
                if ($question->image && $question->image !== 'medicaltest.png') {
                    Storage::disk('public')->delete('questions/' . $question->image);
                }

                // Upload new image
                $imageName = time() . '_' . uniqid() . '.' . $request->file('image')->extension();
                $request->file('image')->storeAs('questions', $imageName, 'public');
                $question->image = $imageName;
            } elseif ($request->input('remove_current_image') == '1') {
                // Remove current image and set default
                if ($question->image && $question->image !== 'medicaltest.png') {
                    Storage::disk('public')->delete('questions/' . $question->image);
                }
                $question->image = 'medicaltest.png';
            }

            $question->save();

            // Type-specific updates
            switch ($question->type) {
                case 'single_choice':
                    $this->updateSingleChoice($question, $validated);
                    break;

                case 'multiple_choice':
                    $this->updateMultipleChoice($question, $validated);
                    break;

                case 'matching':
                    $this->updateMatching($question, $validated);
                    break;

                case 'sequence':
                    $this->updateSequence($question, $validated);
                    break;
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

    private function updateSingleChoice($question, $validated)
    {
        $incomingAnswerIds = collect($validated['answers'])
            ->pluck('id')
            ->filter()
            ->toArray();

        // Delete answers not in the incoming list
        Answer::where('question_id', $question->id)
            ->whereNotIn('id', $incomingAnswerIds)
            ->delete();

        $correctAnswerIndex = (int) $validated['correct_answer'];

        foreach ($validated['answers'] as $index => $answerData) {
            $isCorrect = ($index == $correctAnswerIndex);

            if (!empty($answerData['id'])) {
                // Update existing answer
                $answer = Answer::find($answerData['id']);
                if ($answer && $answer->question_id == $question->id) {
                    $answer->text = $answerData['text'];
                    $answer->is_correct = $isCorrect;
                    $answer->save();
                }
            } else {
                // Create new answer WITH language_id
                Answer::create([
                    'question_id' => $question->id,
                    'language_id' => $question->language_id, // MUHIM!
                    'text' => $answerData['text'],
                    'is_correct' => $isCorrect,
                ]);
            }
        }
    }

    /**
     * Update Multiple Choice Question - WITH LANGUAGE_ID
     */
    private function updateMultipleChoice($question, $validated)
    {
        $incomingAnswerIds = collect($validated['answers'])
            ->pluck('id')
            ->filter()
            ->toArray();

        // Delete answers not in the incoming list
        Answer::where('question_id', $question->id)
            ->whereNotIn('id', $incomingAnswerIds)
            ->delete();

        $correctAnswers = $validated['correct_answers'] ?? [];

        foreach ($validated['answers'] as $index => $answerData) {
            $isCorrect = in_array($index, $correctAnswers);

            if (!empty($answerData['id'])) {
                // Update existing answer
                $answer = Answer::find($answerData['id']);
                if ($answer && $answer->question_id == $question->id) {
                    $answer->text = $answerData['text'];
                    $answer->is_correct = $isCorrect;
                    $answer->save();
                }
            } else {
                // Create new answer WITH language_id
                Answer::create([
                    'question_id' => $question->id,
                    'language_id' => $question->language_id, // MUHIM!
                    'text' => $answerData['text'],
                    'is_correct' => $isCorrect,
                ]);
            }
        }
    }

    /**
     * Update Matching Question - WITH LANGUAGE_ID
     */
    private function updateMatching($question, $validated)
    {
        // Update titles
        $question->left_items_title = $validated['left_items_title'];
        $question->right_items_title = $validated['right_items_title'];
        $question->save();

        // Update left items
        $incomingLeftIds = collect($validated['left_items'])
            ->pluck('id')
            ->filter()
            ->toArray();

        QuestionMatchingPair::where('question_id', $question->id)
            ->where('side', 'left')
            ->whereNotIn('id', $incomingLeftIds)
            ->delete();

        foreach ($validated['left_items'] as $index => $itemData) {
            if (!empty($itemData['id'])) {
                $item = QuestionMatchingPair::find($itemData['id']);
                if ($item && $item->question_id == $question->id) {
                    $item->update([
                        'text' => $itemData['text'],
                        'key' => $itemData['key'],
                        'order' => $itemData['order'] ?? $index,
                    ]);
                }
            } else {
                QuestionMatchingPair::create([
                    'question_id' => $question->id,
                    'side' => 'left',
                    'text' => $itemData['text'],
                    'key' => $itemData['key'],
                    'order' => $itemData['order'] ?? $index,
                ]);
            }
        }

        // Update right items
        $incomingRightIds = collect($validated['right_items'])
            ->pluck('id')
            ->filter()
            ->toArray();

        QuestionMatchingPair::where('question_id', $question->id)
            ->where('side', 'right')
            ->whereNotIn('id', $incomingRightIds)
            ->delete();

        foreach ($validated['right_items'] as $index => $itemData) {
            if (!empty($itemData['id'])) {
                $item = QuestionMatchingPair::find($itemData['id']);
                if ($item && $item->question_id == $question->id) {
                    $item->update([
                        'text' => $itemData['text'],
                        'key' => $itemData['key'],
                        'order' => $itemData['order'] ?? $index,
                    ]);
                }
            } else {
                QuestionMatchingPair::create([
                    'question_id' => $question->id,
                    'side' => 'right',
                    'text' => $itemData['text'],
                    'key' => $itemData['key'],
                    'order' => $itemData['order'] ?? $index,
                ]);
            }
        }

        // Update answer variants WITH language_id
        $incomingVariantIds = collect($validated['answer_variants'])
            ->pluck('id')
            ->filter()
            ->toArray();

        Answer::where('question_id', $question->id)
            ->whereNotIn('id', $incomingVariantIds)
            ->delete();

        $correctVariantIndex = $validated['correct_variants'] ?? null;

        foreach ($validated['answer_variants'] as $index => $variantData) {
            $isCorrect = ($index == $correctVariantIndex);

            if (!empty($variantData['id'])) {
                $answer = Answer::find($variantData['id']);
                if ($answer && $answer->question_id == $question->id) {
                    $answer->text = $variantData['text'];
                    $answer->is_correct = $isCorrect;
                    $answer->save();
                }
            } else {
                // Create new variant WITH language_id
                Answer::create([
                    'question_id' => $question->id,
                    'language_id' => $question->language_id, // MUHIM!
                    'text' => $variantData['text'],
                    'is_correct' => $isCorrect,
                ]);
            }
        }
    }

    /**
     * Update Sequence Question - WITH LANGUAGE_ID
     */
    private function updateSequence($question, $validated)
    {
        $incomingItemIds = collect($validated['sequence_items'])
            ->pluck('id')
            ->filter()
            ->toArray();

        Answer::where('question_id', $question->id)
            ->whereNotIn('id', $incomingItemIds)
            ->delete();

        foreach ($validated['sequence_items'] as $index => $itemData) {
            if (!empty($itemData['id'])) {
                $answer = Answer::find($itemData['id']);
                if ($answer && $answer->question_id == $question->id) {
                    $answer->text = $itemData['text'];
                    $answer->order = $itemData['order'];
                    $answer->is_correct = true;
                    $answer->save();
                }
            } else {
                // Create new item WITH language_id
                Answer::create([
                    'question_id' => $question->id,
                    'language_id' => $question->language_id, // MUHIM!
                    'text' => $itemData['text'],
                    'order' => $itemData['order'],
                    'is_correct' => true,
                ]);
            }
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


    public function deleteForm()
    {
        return view('pages.admin.questions.delete');
    }

    public function getQuestionsCount(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'delete_type' => 'required|in:subject,topic',
                'language_id' => 'required|exists:languages,id',
                'subject_id' => 'required|exists:subjects,id',
                'topic_id' => 'required_if:delete_type,topic|nullable|exists:topics,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => __('Validation error'),
                    'errors' => $validator->errors()
                ], 422);
            }

            $query = Question::where('language_id', $request->language_id)
                ->where('subject_id', $request->subject_id);

            if ($request->delete_type === 'topic' && $request->topic_id) {
                $query->where('topic_id', $request->topic_id);
            }

            $count = $query->count();

            return response()->json([
                'success' => true,
                'count' => $count
            ]);
        } catch (Exception $e) {
            Log::error('Get questions count error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('Error') . ': ' . $e->getMessage()
            ], 500);
        }
    }

    public function massDelete(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'delete_type' => 'required|in:subject,topic',
                'language_id' => 'required|exists:languages,id',
                'subject_id' => 'required|exists:subjects,id',
                'topic_id' => 'required_if:delete_type,topic|nullable|exists:topics,id',
            ]);

            if ($validator->fails()) {
                return back()->with('error', __('Validation error: ') . $validator->errors()->first());
            }

            DB::beginTransaction();

            $query = Question::where('language_id', $request->language_id)
                ->where('subject_id', $request->subject_id);

            if ($request->delete_type === 'topic' && $request->topic_id) {
                $query->where('topic_id', $request->topic_id);
            }

            $deletedCount = $query->delete();

            DB::commit();

            if ($deletedCount > 0) {
                $message = $request->delete_type === 'subject'
                    ? __(':count questions deleted from subject successfully', ['count' => $deletedCount])
                    : __(':count questions deleted from topic successfully', ['count' => $deletedCount]);

                return back()->with('success', $message);
            } else {
                return back()->with('warning', __('No questions found to delete'));
            }
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Mass delete questions error: ' . $e->getMessage());
            return back()->with('error', __('Error deleting questions') . ': ' . $e->getMessage());
        }
    }

    public function updateViaFile(Request $request)
    {
        Log::info('!!! UPDATE VIA FILE METHOD CALLED !!!');
        Log::info('Request all:', $request->all());
        try {
            Log::info('=== UPDATE VIA FILE STARTED ===');
            Log::info('Request data: ', $request->all());

            $validated = $request->validate([
                'question_id' => 'required|exists:questions,id',
                'file' => 'required|file|mimes:docx|max:5120',
            ]);

            $questionId = $validated['question_id'];
            $file = $request->file('file');

            Log::info("Processing question ID: {$questionId}");
            Log::info("File uploaded: " . $file->getClientOriginalName());

            // Load old question
            $oldQuestion = Question::with(['answers', 'matchingPairs'])->findOrFail($questionId);
            Log::info("Old question type: {$oldQuestion->type}");

            DB::beginTransaction();

            try {
                // Save temp file
                $tempPath = $file->store('temp', 'local');
                $fullPath = storage_path('app/' . $tempPath);
                Log::info("Temp file saved: {$fullPath}");

                // Parse using service
                $metadata = [
                    'language_id' => $oldQuestion->language_id,
                    'subject_id' => $oldQuestion->subject_id,
                    'topic_id' => $oldQuestion->topic_id,
                    'type' => $oldQuestion->type,
                ];

                Log::info('Parsing question from file...');
                $newQuestionData = $this->importService->parseSingleQuestionFromDocx($fullPath, $metadata);
                Log::info('Parsed question data: ', $newQuestionData);

                // Delete temp file
                Storage::disk('local')->delete($tempPath);
                Log::info('Temp file deleted');

                // Delete old data
                Log::info('Deleting old question data...');
                $this->deleteOldQuestionData($oldQuestion);

                // Update question
                Log::info('Updating question with new data...');
                $this->updateQuestionFromFile($oldQuestion, $newQuestionData);

                DB::commit();
                Log::info('=== UPDATE VIA FILE COMPLETED ===');

                return response()->json([
                    'success' => true,
                    'message' => __('Question updated successfully'),
                    'question_id' => $questionId,
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Update via file transaction error: ' . $e->getMessage());
                Log::error('Stack trace: ' . $e->getTraceAsString());
                throw $e;
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation error: ', $e->errors());
            return response()->json([
                'success' => false,
                'message' => __('Validation error'),
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Update via file error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete old question data before update
     */
    private function deleteOldQuestionData(Question $question)
    {
        Log::info("Deleting answers for question ID: {$question->id}");
        $deletedAnswers = Answer::where('question_id', $question->id)->delete();
        Log::info("Deleted {$deletedAnswers} answers");

        // Delete matching pairs if matching
        if ($question->type === 'matching') {
            Log::info("Deleting matching pairs for question ID: {$question->id}");
            $deletedPairs = QuestionMatchingPair::where('question_id', $question->id)->delete();
            Log::info("Deleted {$deletedPairs} matching pairs");
        }
    }

    /**
     * Update question with data from file
     */
    private function updateQuestionFromFile(Question $question, array $newData)
    {
        Log::info("Updating question text and image...");
        Log::info("RAW question text from parser: " . substr($newData['text'], 0, 500));

        // Update text - PRESERVE math formulas, only remove img tags
        $questionText = $newData['text'];

        // Count math tags before cleaning
        $mathCount = substr_count($questionText, '<math');
        Log::info("Math tags found in question: {$mathCount}");

        // Remove only img tags with data-image attribute (our custom format)
        $questionText = preg_replace('/<img[^>]*data-image="[^"]*"[^>]*>/i', '', $questionText);

        $question->text = trim($questionText);
        Log::info("New question text length: " . strlen($question->text));
        Log::info("Final question text preview: " . substr($question->text, 0, 500));

        // Update image
        if (!empty($newData['image'])) {
            Log::info("New image found: {$newData['image']}");

            // Delete old image if exists and not default
            if ($question->image && $question->image !== 'medicaltest.png') {
                $oldImagePath = 'questions/' . $question->image;
                if (Storage::disk('public')->exists($oldImagePath)) {
                    Storage::disk('public')->delete($oldImagePath);
                    Log::info("Deleted old image: {$oldImagePath}");
                }
            }

            $question->image = $newData['image'];
        } elseif (empty($question->image)) {
            $question->image = 'medicaltest.png';
            Log::info("Set default image");
        }

        $question->save();
        Log::info("Question saved with ID: {$question->id}");

        // Insert new data based on type
        switch ($question->type) {
            case 'single_choice':
            case 'multiple_choice':
                Log::info("Inserting {$question->type} answers...");
                $this->insertAnswersFromFile($question->id, $question->language_id, $newData['answers']);
                break;

            case 'matching':
                Log::info("Inserting matching data...");
                $this->insertMatchingDataFromFile($question, $newData);
                break;

            case 'sequence':
                Log::info("Inserting sequence answers...");
                $this->insertSequenceAnswersFromFile($question->id, $question->language_id, $newData['answers']);
                break;
        }
    }

    /**
     * Insert answers from file data
     */
    private function insertAnswersFromFile($questionId, $languageId, array $answers)
    {
        foreach ($answers as $index => $answer) {
            // Remove only img tags with data-image, preserve math
            $text = preg_replace('/<img[^>]*data-image="[^"]*"[^>]*>/i', '', $answer['text']);

            $answerData = [
                'question_id' => $questionId,
                'language_id' => $languageId,
                'text' => trim($text),
                'is_correct' => $answer['is_correct'],
            ];

            Log::info("Creating answer {$index}: text length = " . strlen($text));
            Answer::create($answerData);
        }

        Log::info("Total answers created: " . count($answers));
    }

    /**
     * Insert matching data from file
     */
    private function insertMatchingDataFromFile(Question $question, array $data)
    {
        Log::info("Processing matching question data");

        // Left items
        $leftItems = $data['left_items'] ?? [];
        Log::info("Left items count: " . count($leftItems));

        foreach ($leftItems as $index => $item) {
            $pairData = [
                'question_id' => $question->id,
                'side' => 'left',
                'key' => $item['key'],
                'text' => trim($item['text']), // Keep as is, no cleaning
                'order' => $index,
            ];

            Log::info("Creating left pair {$index}: key={$item['key']}");
            QuestionMatchingPair::create($pairData);
        }

        // Right items
        $rightItems = $data['right_items'] ?? [];
        Log::info("Right items count: " . count($rightItems));

        foreach ($rightItems as $index => $item) {
            $pairData = [
                'question_id' => $question->id,
                'side' => 'right',
                'key' => $item['key'],
                'text' => trim($item['text']), // Keep as is, no cleaning
                'order' => $index,
            ];

            Log::info("Creating right pair {$index}: key={$item['key']}");
            QuestionMatchingPair::create($pairData);
        }

        // Answer variants - preserve math
        $answers = $data['answers'] ?? [];
        Log::info("Answer variants count: " . count($answers));

        foreach ($answers as $index => $variant) {
            // Only remove custom img tags, preserve math
            $text = preg_replace('/<img[^>]*data-image="[^"]*"[^>]*>/i', '', $variant['text']);

            $answerData = [
                'question_id' => $question->id,
                'language_id' => $question->language_id,
                'text' => trim($text),
                'is_correct' => $variant['is_correct'],
            ];

            Log::info("Creating variant {$index}");
            Answer::create($answerData);
        }

        // Update titles
        $question->left_items_title = $data['left_items_title'] ?? 'Chap tomon';
        $question->right_items_title = $data['right_items_title'] ?? "O'ng tomon";
        $question->save();

        Log::info("Matching question titles updated");
    }

    /**
     * Insert sequence answers from file
     */
    private function insertSequenceAnswersFromFile($questionId, $languageId, array $answers)
    {
        foreach ($answers as $index => $answer) {
            // Only remove custom img tags, preserve math
            $text = preg_replace('/<img[^>]*data-image="[^"]*"[^>]*>/i', '', $answer['text']);

            $answerData = [
                'question_id' => $questionId,
                'language_id' => $languageId,
                'text' => trim($text),
                'order' => $answer['order'],
                'is_correct' => true,
            ];

            Log::info("Creating sequence answer {$index}: order={$answer['order']}");
            Answer::create($answerData);
        }

        Log::info("Total sequence answers created: " . count($answers));
    }
}
