<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\Admin\QuestionRepository;
use App\Services\Admin\QuestionImportService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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
        $questions = $this->repository->getPaginated(20, $request->only(['subject_id', 'topic_id']));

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
            'file' => 'required|file|mimes:docx|max:10240', // 10MB max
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

        try {
            $file = $request->file('file');
            $filePath = $file->getRealPath();

            $result = $this->importService->importFromDocx($filePath, [
                'language_id' => $request->language_id,
                'subject_id' => $request->subject_id,
                'topic_id' => $request->topic_id,
            ]);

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
            return response()->json([
                'success' => false,
                'message' => 'Server xatosi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified question
     */
    public function show(string $id, Request $request)
    {
        try {
            $languageId = $request->get('language_id');

            $question = $this->repository->findQuestionWithAllTranslationsAndAnswers($id);

            if (!$question) {
                return response()->json([
                    'success' => false,
                    'message' => __('Question not found')
                ], 404);
            }

            $filteredQuestion = [
                'id' => $question->id,
                'image' => $question->image ?? 'medicaltest.png',
                'translation' => $question->translations->where('language_id', $languageId)->first(),
                'answers' => $question->answers->map(function ($answer) use ($languageId) {
                    return [
                        'id' => $answer->id,
                        'is_correct' => $answer->is_correct,
                        'translation' => $answer->translations->where('language_id', $languageId)->first()
                    ];
                })->filter(function ($answer) {
                    return $answer['translation'] !== null;
                })->values()
            ];

            return response()->json([
                'success' => true,
                'data' => $filteredQuestion
            ]);
        } catch (Exception $e) {
            Log::error('Question show error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('An error occurred: ') . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show the form for editing the specified question
     */
    public function edit(string $id)
    {
        try {
            $question = $this->repository->findQuestionWithAllTranslationsAndAnswers($id);
            if (!$question) {
                return back()->with('error', 'Question not found');
            }

            $languages = $this->repository->getAllLanguages();

            return view('pages.admin.questions.edit', compact('question', 'languages'));
        } catch (Exception $e) {
            return back()->with('error', 'An error occurred: ' . $e->getMessage());
        }
    }

    /**
     * Update the specified question
     */
    public function update(Request $request, $id)
    {
        // TODO: Implement update logic if needed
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
