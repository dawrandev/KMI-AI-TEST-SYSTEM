<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Question;
use App\Repositories\Admin\QuestionRepository;
use App\Services\Admin\QuestionImportService;
use Exception;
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

    /**
     * Display a listing of questions
     */
    public function index(Request $request)
    {
        $filters = [
            'language_id' => $request->get('language_id'),
            'subject_id'  => $request->get('subject_id'),
            'topic_id'    => $request->get('topic_id'),
            'search'      => $request->get('search'),
        ];

        $questions = $this->repository->getPaginated(20, $filters);

        if ($request->ajax()) {
            return view('partials.admin.questions.question_list', compact('questions'))->render();
        }

        return view('pages.admin.questions.index', compact('questions'));
    }


    /**
     * Show the form for creating a new question
     */
    public function create()
    {
        return view('pages.admin.questions.create');
    }

    /**
     * Store a newly created question (via file upload)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'language_id' => 'required|exists:languages,id',
            'subject_id' => 'required|exists:subjects,id',
            'topic_id' => 'required|exists:topics,id',
            'file' => 'required|file|mimes:docx|max:10240',
        ], [
            'language_id.required' => 'Til tanlanishi shart',
            'language_id.exists' => 'Noto\'g\'ri til tanlangan',
            'subject_id.required' => 'Fan tanlanishi shart',
            'subject_id.exists' => 'Noto\'g\'ri fan tanlangan',
            'topic_id.required' => 'Mavzu tanlanishi shart',
            'topic_id.exists' => 'Noto\'g\'ri mavzu tanlangan',
            'file.required' => 'Fayl yuklanishi shart',
            'file.mimes' => 'Faqat .docx formatdagi fayllar qabul qilinadi',
            'file.max' => 'Fayl hajmi 10MB dan oshmasligi kerak',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validatsiya xatosi',
                'errors' => $validator->errors()
            ], 422);
        }

        $tempPath = null;

        try {
            $file = $request->file('file');

            // Store file in Laravel storage (local disk)
            $tempPath = $file->store('temp', 'local');
            $fullPath = storage_path('app/' . $tempPath);

            // Check if file was saved
            if (!file_exists($fullPath)) {
                throw new \Exception('Faylni saqlashda xatolik');
            }

            // Import questions
            $result = $this->importService->importFromDocx($fullPath, [
                'language_id' => $request->language_id,
                'subject_id' => $request->subject_id,
                'topic_id' => $request->topic_id,
            ]);

            // Delete temporary file
            if ($tempPath) {
                Storage::disk('local')->delete($tempPath);
            }

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => 'Savollar muvaffaqiyatli yuklandi',
                    'uploaded_count' => $result['uploaded_count'],
                    'error_count' => $result['error_count'],
                    'errors' => $result['errors'],
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Faylni yuklashda xatolik',
                    'uploaded_count' => $result['uploaded_count'],
                    'error_count' => $result['error_count'],
                    'errors' => $result['errors'],
                ], 422);
            }
        } catch (\Exception $e) {
            // Clean up temp file on error
            if ($tempPath && Storage::disk('local')->exists($tempPath)) {
                Storage::disk('local')->delete($tempPath);
            }

            return response()->json([
                'success' => false,
                'message' => 'Server xatosi: ' . $e->getMessage()
            ], 500);
        }
    }
    /**
     * Display the specified question
     */
    public function show(string $id)
    {
        try {
            $question = $this->repository->findWithRelations($id);

            if (!$question) {
                return response()->json([
                    'success' => false,
                    'message' => 'Savol topilmadi'
                ], 404);
            }

            $formattedQuestion = [
                'id' => $question->id,
                'text' => $question->text,
                'image' => $question->image ?? 'medicaltest.png',
                'language' => $question->language->name ?? null,
                'answers' => $question->answers->map(function ($answer) {
                    return [
                        'id' => $answer->id,
                        'text' => $answer->text,
                        'is_correct' => $answer->is_correct,
                    ];
                })->values()
            ];

            return response()->json([
                'success' => true,
                'data' => $formattedQuestion
            ]);
        } catch (Exception $e) {
            Log::error('Question show error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Xatolik: ' . $e->getMessage()
            ], 500);
        }
    }


    /**
     * Show the form for editing the specified question
     */
    public function edit(string $id)
    {
        try {
            $question = $this->repository->findWithRelations($id);

            if (!$question) {
                return back()->with('error', 'Savol topilmadi');
            }

            $languages = $this->repository->getAllLanguages();

            return view('pages.admin.questions.edit', compact('question', 'languages'));
        } catch (Exception $e) {
            return back()->with('error', 'Xatolik: ' . $e->getMessage());
        }
    }




    public function update(Request $request, string $id)
    {
        try {
            // Validation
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

            // Question topish
            $question = Question::findOrFail($id);

            // Question text yangilash
            $question->text = $validated['text'];

            // Image bilan ishlash
            if ($request->hasFile('image')) {
                // Eski rasmni o'chirish
                if ($question->image) {
                    Storage::disk('public')->delete('questions/' . $question->image);
                }

                // Yangi rasmni saqlash
                $imageName = time() . '_' . uniqid() . '.' . $request->file('image')->extension();
                $request->file('image')->storeAs('questions', $imageName, 'public');
                $question->image = $imageName;
            } elseif ($request->input('remove_current_image') == '1') {
                // Rasmni o'chirish
                if ($question->image) {
                    Storage::disk('public')->delete('questions/' . $question->image);
                    $question->image = null;
                }
            }

            $question->save();

            // Mavjud answer ID larni yig'ish
            $incomingAnswerIds = collect($validated['answers'])
                ->pluck('id')
                ->filter()
                ->toArray();

            // O'chirilgan answerlarni topish va o'chirish
            Answer::where('question_id', $question->id)
                ->whereNotIn('id', $incomingAnswerIds)
                ->delete();

            // Answerlarni yangilash yoki yaratish
            $correctAnswerIndex = (int) $validated['correct_answer'];

            foreach ($validated['answers'] as $index => $answerData) {
                $isCorrect = ($index == $correctAnswerIndex);

                if (!empty($answerData['id'])) {
                    // Mavjud answerni yangilash
                    $answer = Answer::find($answerData['id']);
                    if ($answer && $answer->question_id == $question->id) {
                        $answer->text = $answerData['text'];
                        $answer->is_correct = $isCorrect;
                        $answer->save();
                    }
                } else {
                    // Yangi answer yaratish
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

    /**
     * Remove the specified question
     */
    public function destroy($id)
    {
        $deleted = $this->repository->delete($id);

        if ($deleted) {
            return response()->json([
                'success' => true,
                'message' => 'Savol o\'chirildi'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Savol topilmadi'
        ], 404);
    }
}
