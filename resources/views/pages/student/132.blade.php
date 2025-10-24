@extends('layouts.student.main')

@section('title', __('Test') . ' - ' . $testAssignment->name)

@push('css')
<style>
    /* Test styles */
    .question-container {
        display: none;
    }

    .question-container.active {
        display: block;
    }

    .variant-card {
        cursor: pointer;
        transition: all 0.3s ease;
        border: 2px solid #e5e5e5;
        padding: 15px;
        margin-bottom: 10px;
        border-radius: 8px;
        background: white;
    }

    .variant-card:hover {
        border-color: #3b82f6;
        background: #f0f9ff;
    }

    .variant-card.selected {
        border-color: #3b82f6;
        background: #eff6ff;
    }

    .variant-card.disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .nav-btn {
        width: 45px;
        height: 45px;
        border: 2px solid #dee2e6;
        background: white;
        color: #495057;
        font-weight: bold;
        transition: all 0.3s ease;
    }

    .nav-btn:hover {
        border-color: #3b82f6;
        color: #3b82f6;
    }

    .nav-btn.current {
        background: #3b82f6;
        color: white;
        border-color: #3b82f6;
    }

    .nav-btn.answered {
        background: #28a745;
        color: white;
        border-color: #28a745;
    }

    /* Timer styles */
    .timer-wrapper {
        position: relative;
        width: 80px;
        height: 80px;
    }

    #timerDisplay {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 1.2rem;
        font-weight: bold;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4">
    <div class="row">
        <!-- Timer and Progress -->
        <div class="col-12 mb-4">
            <div class="card shadow-sm">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">{{ $testAssignment->name }}</h4>
                    <div class="d-flex align-items-center">
                        <span class="me-3">
                            {{ __('Question') }}:
                            <span id="currentQuestion">1</span> / {{ $questions->count() }}
                        </span>
                        <div class="timer-wrapper">
                            <svg width="80" height="80">
                                <circle cx="40" cy="40" r="35" fill="none" stroke="#e5e5e5" stroke-width="5"></circle>
                                <circle id="progressCircle" cx="40" cy="40" r="35" fill="none" stroke="#3b82f6" stroke-width="5"
                                    transform="rotate(-90 40 40)"></circle>
                            </svg>
                            <div id="timerDisplay">--:--</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Question Navigation -->
        <div class="col-12 col-md-3 mb-4">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Questions') }}</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($questions as $index => $question)
                        <button type="button"
                            id="navBtn{{ $question->id }}"
                            class="btn nav-btn {{ $index == 0 ? 'current' : '' }}"
                            data-question-id="{{ $question->id }}">
                            {{ $index + 1 }}
                        </button>
                        @endforeach
                    </div>
                    <div class="mt-3">
                        <button type="button" id="finishTestBtn" class="btn btn-danger w-100">
                            {{ __('Finish Test') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Questions Container -->
        <div class="col-12 col-md-9">
            @foreach($questions as $index => $question)
            <div id="question-{{ $question->id }}"
                class="question-container {{ $index == 0 ? 'active' : '' }}">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <h5 class="mb-0">{{ __('Question') }} {{ $index + 1 }}</h5>
                    </div>
                    <div class="card-body">
                        <!-- Question Text -->
                        <div class="question-text fs-5 mb-4">
                            {!! $question->text !!}
                        </div>

                        @if($question->image)
                        <div class="text-center mb-3">
                            <img src="{{ asset('storage/questions/' . $question->image) }}"
                                class="img-fluid rounded"
                                style="max-height: 300px;"
                                alt="Question Image">
                        </div>
                        @endif

                        <!-- Answer Options -->
                        <div class="answers-container mt-4">
                            @foreach($question->answers as $answer)
                            <div class="variant-card"
                                data-answer-id="{{ $answer->id }}"
                                data-question-id="{{ $question->id }}">
                                <div class="form-check">
                                    <input class="form-check-input"
                                        type="radio"
                                        name="question_{{ $question->id }}"
                                        value="{{ $answer->id }}"
                                        id="answer_{{ $answer->id }}">
                                    <label class="form-check-label w-100"
                                        for="answer_{{ $answer->id }}">
                                        {!! $answer->text !!}
                                    </label>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <!-- Navigation Buttons -->
                        <div class="mt-4 d-flex justify-content-between">
                            @if($index > 0)
                            <button type="button"
                                id="prevQuestionBtn"
                                class="btn btn-secondary">
                                {{ __('Previous') }}
                            </button>
                            @else
                            <div></div>
                            @endif

                            <button type="button"
                                id="submitBtn{{ $question->id }}"
                                class="btn btn-primary submit-btn"
                                data-question-id="{{ $question->id }}"
                                disabled>
                                {{ __('Submit Answer') }}
                            </button>

                            @if($index < $questions->count() - 1)
                                <button type="button"
                                    id="nextQuestionBtn"
                                    class="btn btn-secondary">
                                    {{ __('Next') }}
                                </button>
                                @else
                                <div></div>
                                @endif
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<!-- MATHJAX CONFIGURATION - ADMIN PANELDAGI KABI -->
<script>
    MathJax = {
        tex: {
            inlineMath: [
                ['\\(', '\\)']
            ],
            displayMath: [
                ['\\[', '\\]']
            ]
        }
    };
</script>
@php
$questionJson = $questions->values();
@endphp
<!-- Pass data to JavaScript BEFORE test.js -->
<script>
    // Pass data to JavaScript
    window.questions = @json($questionJson);
    window.testData = {
        timeLimit: {
            {
                $remainingSeconds
            }
        },
        csrfToken: '{{ csrf_token() }}',
        routes: {
            submitAnswer: '{{ route("student.test.submit-answer", $testAssignment->id) }}',
            logout: '{{ route("logout") }}'
        }
    };

    window.translations = {
        timeUpTitle: "{{ __('Time is up!') }}",
        timeUpText: "{{ __('Test is being finished automatically...') }}",
        warningTitle: "{{ __('Warning!') }}",
        selectAnswer: "{{ __('Please select an answer!') }}",
        errorTitle: "{{ __('Error!') }}",
        errorOccurred: "{{ __('An error occurred') }}",
        serverError: "{{ __('Could not connect to server') }}",
        finishTitle: "{{ __('Finish Test') }}",
        finishText: "{{ __('Are you sure you want to finish the test?') }}",
        yesFinish: "{{ __('Yes, finish') }}",
        cancel: "{{ __('Cancel') }}",
        testFinished: "{{ __('Test Finished!') }}",
        answeredQuestions: "{{ __('Answered Questions') }}",
        correctAnswers: "{{ __('Correct Answers') }}",
        score: "{{ __('Score') }}",
        timeUsed: "{{ __('Time Used') }}",
        logout: "{{ __('Logout') }}"
    };
</script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Your test.js file -->
<script src="{{ asset('js/test.js') }}"></script>

<!-- MathJax render function AFTER test.js -->
<script>
    // MathJax ni render qilish funksiyasi
    function renderMathContent() {
        console.log('renderMathContent called');
        if (window.MathJax && MathJax.typesetPromise) {
            MathJax.typesetPromise()
                .then(() => {
                    console.log('MathJax rendering complete');
                })
                .catch((ex) => {
                    console.error('MathJax error:', ex);
                });
        } else {
            console.log('MathJax not ready, retrying...');
            setTimeout(renderMathContent, 500);
        }
    }

    // Savol o'zgarganda render qilish
    const originalShowQuestion = window.showQuestion;
    if (originalShowQuestion) {
        window.showQuestion = function(questionId, questionNumber) {
            console.log('Showing question:', questionId);

            // Avval eski funksiyani chaqiramiz
            document.querySelectorAll('.question-container').forEach((q) => {
                q.classList.remove('active');
                q.style.display = 'none';
            });

            const targetQuestion = document.getElementById(`question-${questionId}`);
            if (targetQuestion) {
                targetQuestion.classList.add('active');
                targetQuestion.style.display = 'block';
            }

            // Navigation buttons update
            document.querySelectorAll('.nav-btn').forEach((btn) => {
                btn.classList.remove('current');
            });

            const navBtn = document.getElementById(`navBtn${questionId}`);
            if (navBtn && !navBtn.classList.contains('answered')) {
                navBtn.classList.add('current');
            }

            // Update current question number
            const currentQuestionElement = document.getElementById('currentQuestion');
            if (currentQuestionElement) {
                currentQuestionElement.textContent = questionNumber;
            }

            // Update navigation buttons
            const prevBtn = document.getElementById('prevQuestionBtn');
            const nextBtn = document.getElementById('nextQuestionBtn');
            const currentIndex = window.questions.findIndex(q => q.id === questionId);

            if (prevBtn) {
                if (currentIndex === 0) {
                    prevBtn.style.display = 'none';
                } else {
                    prevBtn.style.display = 'inline-block';
                }
            }

            if (nextBtn) {
                if (currentIndex === window.questions.length - 1) {
                    nextBtn.style.display = 'none';
                } else {
                    nextBtn.style.display = 'inline-block';
                }
            }

            // MathJax ni render qilish
            setTimeout(() => {
                if (window.MathJax && MathJax.typesetPromise) {
                    const activeQuestion = document.querySelector('.question-container.active');
                    if (activeQuestion) {
                        MathJax.typesetPromise([activeQuestion])
                            .then(() => {
                                console.log('Question math rendered');
                            })
                            .catch((ex) => {
                                console.error('MathJax error on question change:', ex);
                            });
                    }
                }
            }, 100);
        };
    }

    // Sahifa yuklanganda render qilish
    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOM loaded, starting MathJax render...');
        setTimeout(renderMathContent, 500);
    });
</script>
@endpush

@section('scripts')
<!-- MATHJAX LIBRARY - LAYOUT'DA YUKLANMASA BU YERDA -->
<script src="https://polyfill.io/v3/polyfill.min.js?features=es6"></script>
<script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
@endsection