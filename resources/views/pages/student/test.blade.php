@extends('layouts.student.main')
@vite(['resources/css/student/test.css'])

@push('styles')
<style>
    /* MathJax formulalar uchun */
    .MathJax {
        font-size: 1.1em !important;
    }

    .question-text .MathJax,
    .answer-text .MathJax {
        display: inline-block;
        margin: 0 2px;
    }

    /* MathML elementlarini yashirish (render bo'lguncha) */
    math {
        display: none;
    }

    .MathJax math {
        display: inline-block !important;
    }
</style>
@endpush

@section('content')
<section class="section-space cuba-demo-section layout pt-5" id="layout">
    <div class="container mt-5">
        <div class="row">
            <div class="col-sm-12 wow pulse">
                <div class="cuba-demo-content">
                    <div class="couting">
                        <!-- Test Header with Timer -->
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="card mb-4">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-6">
                                                <div class="d-flex align-items-center">
                                                    <div>
                                                        <h5 class="mb-0">{{ __('Test') }}</h5>
                                                        <small class="fw-bold text-primary d-block">{{ Auth::user()->full_name }}</small>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-3">
                                                <div class="text-center">
                                                    <small class="text-muted d-block">{{ __('Question') }}</small>
                                                    <span class="h6 mb-0">
                                                        <span id="currentQuestion">1</span> / {{ count($questions) }}
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="timer-container">
                                                    <div class="timer-circle">
                                                        <svg class="timer-progress" viewBox="0 0 80 80">
                                                            <circle cx="40" cy="40" r="35" stroke="#e2e8f0" stroke-width="6" fill="none" />
                                                            <circle cx="40" cy="40" r="35" stroke="#3b82f6" stroke-width="6" fill="none"
                                                                id="progressCircle" stroke-dasharray="220" stroke-dashoffset="0" />
                                                        </svg>
                                                        <div class="timer-text">
                                                            <span id="timerDisplay">{{ floor($remainingSeconds / 60) }}:{{ str_pad($remainingSeconds % 60, 2, '0', STR_PAD_LEFT) }}</span>
                                                            <small>{{ __('Remaining') }}</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Questions Container -->
                        <div class="container-fluid">
                            @foreach($questions as $index => $question)
                            @php
                            $questionAnswers = $question->answers;
                            $letters = ['A','B','C','D','E','F','G','H','I','J'];
                            $shuffledAnswers = $questionAnswers->shuffle();
                            $studentAnswer = $studentAnswers->firstWhere('question_id', $question->id);
                            @endphp

                            <div class="question-container {{ $index == 0 ? 'active' : '' }}"
                                id="question-{{ $question->id }}"
                                data-question-number="{{ $index + 1 }}">

                                <div class="row">
                                    <!-- Question Card -->
                                    <div class="col-lg-8">
                                        <div class="card question-card">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-center mb-3">
                                                    <span class="badge badge-primary">{{ __('Question') }} {{ $index + 1 }}</span>
                                                    <small class="text-muted">{{ count($questions) }} {{ __('questions') }}</small>
                                                </div>

                                                <h6 class="mb-3 question-text math-content">{!! $question->text ?? __('Question text not found') !!}</h6>

                                                @if($question->image)
                                                <div class="text-center mb-3">
                                                    <img src="{{ asset('storage/questions/' . $question->image) }}"
                                                        class="img-fluid w-100 rounded border question-image"
                                                        alt="{{ __('Question image') }}">
                                                </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Answers Card -->
                                    <div class="col-lg-4">
                                        <div class="card answers-card">
                                            <div class="card-header py-2">
                                                <h6 class="mb-0 small">{{ __('Please select an answer') }}</h6>
                                            </div>
                                            <div class="card-body">
                                                @foreach($shuffledAnswers as $answerIndex => $answer)
                                                <div class="variant-card mb-2"
                                                    data-answer-id="{{ $answer->id }}"
                                                    data-question-id="{{ $question->id }}"
                                                    data-student-answer-id="{{ $studentAnswer->id ?? '' }}">
                                                    <div class="card-body p-2">
                                                        <div class="form-check">
                                                            <input class="form-check-input"
                                                                type="radio"
                                                                name="question{{ $question->id }}"
                                                                id="q{{ $question->id }}{{ $letters[$answerIndex] }}"
                                                                value="{{ $answer->id }}">
                                                            <label class="form-check-label w-100"
                                                                for="q{{ $question->id }}{{ $letters[$answerIndex] }}">
                                                                <div class="d-flex align-items-center">
                                                                    <span class="badge me-2">{{ $letters[$answerIndex] }}</span>
                                                                    <span class="answer-text math-content">{!! $answer->text !!}</span>
                                                                </div>
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                                @endforeach

                                                <button type="button"
                                                    class="btn btn-primary submit-btn w-100 mt-3"
                                                    id="submitBtn{{ $question->id }}"
                                                    data-question-id="{{ $question->id }}"
                                                    disabled>
                                                    <i class="icofont icofont-check me-1"></i>
                                                    <small>{{ __('Confirm Answer') }}</small>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <!-- Navigation and Progress -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-body py-3">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div>
                                                <h6 class="mb-1">{{ __('Progress') }}</h6>
                                                <small class="text-muted">
                                                    {{ __('Completed') }}: <span id="completedCount">0</span>/{{ count($questions) }}
                                                </small>
                                            </div>
                                            <button type="button" class="btn btn-danger" id="finishTestBtn">
                                                <i class="icofont icofont-racing-flag-alt"></i>
                                                {{ __('Finish Test') }}
                                            </button>
                                        </div>

                                        <div class="progress mb-3" style="height: 6px;">
                                            <div class="progress-bar bg-success"
                                                role="progressbar"
                                                id="progressBar"
                                                style="width: 0%"
                                                aria-valuenow="0"
                                                aria-valuemin="0"
                                                aria-valuemax="{{ count($questions) }}">
                                            </div>
                                        </div>

                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach($questions as $index => $question)
                                            <button type="button"
                                                class="btn btn-sm nav-btn {{ $index == 0 ? 'current' : '' }}"
                                                data-question-id="{{ $question->id }}"
                                                data-question-number="{{ $index + 1 }}"
                                                id="navBtn{{ $question->id }}"
                                                title="{{ __('Question') }} {{ $index + 1 }}">
                                                {{ $index + 1 }}
                                            </button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@php
$questionsData = $questions->map(function($question, $index) {
return [
'id' => $question->id,
'index' => $index,
'text' => $question->text ?? 'Question text not found',
'image' => $question->image ?? null
];
})->values();

$translations = [
'timeUpTitle' => __('Time is up!'),
'timeUpText' => __('Test is being completed automatically...'),
'warningTitle' => __('Warning!'),
'selectAnswer' => __('Please select an answer!'),
'errorTitle' => __('Error!'),
'errorOccurred' => __('An error occurred'),
'serverError' => __('Could not connect to server'),
'noFinishRoute' => __('Error: Test completion route not found. Please reload the page.'),
'finishTitle' => __('Finish Test'),
'finishText' => __('Do you want to finish the test?'),
'yesFinish' => __('Yes, finish'),
'cancel' => __('Cancel'),
'testFinished' => __('Test finished!'),
'answeredQuestions' => __('Answered questions'),
'correctAnswers' => __('Correct answers'),
'score' => __('Score'),
'timeUsed' => __('Time used'),
'logout' => __('Logout'),
];

$testData = [
'testAssignmentId' => $testAssignment->id,
'testResultId' => $testResult->id,
'totalQuestions' => $questions->count(),
'timeLimit' => $remainingSeconds,
'csrfToken' => csrf_token(),
'routes' => [
'submitAnswer' => route('student.test.submit-answer', $testAssignment->id),
'finish' => route('student.test.submit', $testAssignment->id),
'logout' => route('logout'),
],
];
@endphp

{{-- ✅ MathJax konfiguratsiyasi - MathML va LaTeX uchun --}}
<script>
    window.MathJax = {
        loader: {
            load: ['input/tex', 'input/mml', 'output/svg']
        },
        tex: {
            inlineMath: [
                ['\\(', '\\)'],
                ['$', '$']
            ],
            displayMath: [
                ['\\[', '\\]'],
                ['$$', '$$']
            ],
            processEscapes: true
        },
        mml: {
            extensions: ['mml3']
        },
        svg: {
            fontCache: 'global'
        },
        options: {
            skipHtmlTags: ['script', 'noscript', 'style', 'textarea', 'pre'],
            processHtmlClass: 'math-content'
        },
        startup: {
            ready: () => {
                MathJax.startup.defaultReady();
                console.log('MathJax yuklandi! MathML va LaTeX qo\'llab-quvvatlanadi');
            }
        }
    };
</script>

{{-- ✅ MathJax kutubxonasi - MathML va LaTeX uchun --}}
<script src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-svg.js" async></script>

<script>
    window.questions = @json($questionsData);
    window.testData = @json($testData);
    window.translations = @json($translations);
</script>

@vite(['resources/js/student/test.js'])
@endsection