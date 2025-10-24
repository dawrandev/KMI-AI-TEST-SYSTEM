@extends('layouts.student.main')
@vite(['resources/css/student/test.css'])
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
                                                        <h5 class="mb-0">{{ $testAssignment->name }}</h5>
                                                        <small class="fw-bold text-primary d-block">{{ Auth::user()->full_name ?? 'Student' }}</small>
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
                            <div class="question-container {{ $index == 0 ? 'active' : '' }}"
                                id="question-{{ $question->id }}"
                                data-question-number="{{ $index + 1 }}"
                                data-question-type="{{ $question->type }}">

                                <div class="row">
                                    <!-- Question Card -->
                                    <div class="col-lg-8">
                                        <div class="card question-card">
                                            <div class="card-body">
                                                <!-- Question Header Badge -->
                                                <div class="d-flex justify-content-between align-items-center mb-3">
                                                    <span class="badge badge-primary">{{ __('Question') }} {{ $index + 1 }}</span>
                                                    <span class="badge bg-info">
                                                        @if($question->type === 'single_choice')
                                                        {{ __('Single Choice') }}
                                                        @elseif($question->type === 'matching')
                                                        {{ __('Matching') }}
                                                        @elseif($question->type === 'sequence')
                                                        {{ __('Sequence') }}
                                                        @endif
                                                    </span>
                                                </div>

                                                <!-- Question Text -->
                                                <h6 class="mb-3 question-text math-content">{!! $question->text ?? __('Question text not found') !!}</h6>

                                                <!-- Question Image -->
                                                @if($question->image)
                                                <div class="text-center mb-3">
                                                    <img src="{{ asset('storage/questions/' . $question->image) }}"
                                                        class="img-fluid w-100 rounded border question-image"
                                                        alt="{{ __('Question image') }}">
                                                </div>
                                                @endif

                                                <!-- MATCHING: Show left and right items -->
                                                @if($question->type === 'matching')
                                                <div class="matching-container">
                                                    <div class="row">
                                                        <div class="col-md-6 mb-3">
                                                            <div class="matching-column left">
                                                                <h6 class="text-primary mb-3">{{ __('Left Side') }}</h6>
                                                                @foreach($question->matchingPairs()->where('side', 'left')->orderBy('order')->get() as $item)
                                                                <div class="matching-item">
                                                                    <span class="matching-key">{{ $item->key }}.</span>
                                                                    <span class="math-content">{!! $item->text !!}</span>
                                                                </div>
                                                                @endforeach
                                                            </div>
                                                        </div>

                                                        <div class="col-md-6 mb-3">
                                                            <div class="matching-column right">
                                                                <h6 class="text-success mb-3">{{ __('Right Side') }}</h6>
                                                                @foreach($question->matchingPairs()->where('side', 'right')->orderBy('order')->get() as $item)
                                                                <div class="matching-item">
                                                                    <span class="matching-key text-success">{{ $item->key }})</span>
                                                                    <span class="math-content">{!! $item->text !!}</span>
                                                                </div>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Matching Answers -->
                                                    <div class="answers-container mt-4">
                                                        <h6 class="mb-3">{{ __('Connect the pairs') }}</h6>
                                                        @foreach($question->matchingPairs()->where('side', 'left')->orderBy('order')->get() as $leftItem)
                                                        <div class="mb-3">
                                                            <label class="form-label">
                                                                <strong>{{ $leftItem->key }}.</strong>
                                                                <span class="math-content">{!! $leftItem->text !!}</span>
                                                            </label>
                                                            <select class="form-select matching-select" data-left-id="{{ $leftItem->id }}">
                                                                <option value="">{{ __('Select...') }}</option>
                                                                @foreach($question->matchingPairs()->where('side', 'right')->orderBy('order')->get() as $rightItem)
                                                                <option value="{{ $rightItem->id }}">
                                                                    {{ $rightItem->key }}) {!! $rightItem->text !!}
                                                                </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        @endforeach
                                                    </div>

                                                    <!-- Submit Button for Matching -->
                                                    <button type="button"
                                                        class="btn btn-primary submit-btn w-100 mt-3"
                                                        id="submitBtn{{ $question->id }}"
                                                        data-question-id="{{ $question->id }}"
                                                        disabled>
                                                        <i class="icofont icofont-check me-1"></i>
                                                        <small>{{ __('Confirm Answer') }}</small>
                                                    </button>
                                                </div>
                                                @endif

                                                <!-- SEQUENCE: Show sequence items -->
                                                @if($question->type === 'sequence')
                                                @php
                                                $sequenceCount = $question->answers()->count();
                                                @endphp

                                                <div class="sequence-answer">
                                                    <p class="small text-muted mb-2">{{ __('Enter numbers from 1 to') }} {{ $sequenceCount }}</p>
                                                    <div class="sequence-input-group">
                                                        @for($i = 0; $i < $sequenceCount; $i++)
                                                            <input type="number"
                                                            class="form-control sequence-input"
                                                            data-position="{{ $i }}"
                                                            data-question-id="{{ $question->id }}"
                                                            min="1"
                                                            max="{{ $sequenceCount }}"
                                                            placeholder="{{ $i + 1 }}">
                                                            @if($i < $sequenceCount - 1)
                                                                <span class="sequence-arrow">→</span>
                                                                @endif
                                                                @endfor
                                                    </div>
                                                    <input type="hidden"
                                                        id="sequenceAnswer{{ $question->id }}"
                                                        data-question-id="{{ $question->id }}">
                                                </div>

                                                <!-- Submit Button for Sequence -->
                                                <button type="button"
                                                    class="btn btn-primary submit-btn w-100 mt-3"
                                                    id="submitBtn{{ $question->id }}"
                                                    data-question-id="{{ $question->id }}"
                                                    disabled>
                                                    <i class="icofont icofont-check me-1"></i>
                                                    <small>{{ __('Confirm Answer') }}</small>
                                                </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Answer Options (Right Side) -->
                                    <div class="col-lg-4">
                                        @if($question->type === 'single_choice')
                                        <div class="card">
                                            <div class="card-header">
                                                <h5 class="mb-0">{{ __('Answer Options') }}</h5>
                                            </div>
                                            <div class="card-body">
                                                <!-- Answer Variants -->
                                                <div class="answers-container">
                                                    @foreach($question->answers as $answerIndex => $answer)
                                                    <div class="variant-card mb-2"
                                                        data-answer-id="{{ $answer->id }}"
                                                        data-question-id="{{ $question->id }}">
                                                        <input class="form-check-input"
                                                            type="radio"
                                                            name="question_{{ $question->id }}"
                                                            value="{{ $answer->id }}"
                                                            id="answer_{{ $answer->id }}"
                                                            style="display: none;">
                                                        <label class="form-check-label w-100"
                                                            for="answer_{{ $answer->id }}"
                                                            style="cursor: pointer; margin: 0; display: flex; align-items: center; width: 100%;">
                                                            <span class="badge me-2">{{ $answerIndex + 1 }}</span>
                                                            <span class="answer-text math-content">{!! $answer->text !!}</span>
                                                        </label>
                                                    </div>
                                                    @endforeach
                                                </div>

                                                <!-- Submit Button Below Answer Options -->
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
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <!-- Navigation and Progress (Bottom navigation) -->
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
                                            <button type="button" class="btn btn-danger" id="finishTestBtn2">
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
                                            @foreach($questions as $progIndex => $progQuestion)
                                            <button type="button"
                                                class="btn btn-sm nav-btn {{ $progIndex == 0 ? 'current' : '' }}"
                                                data-question-id="{{ $progQuestion->id }}"
                                                data-question-number="{{ $progIndex + 1 }}"
                                                id="navBtn{{ $progQuestion->id }}"
                                                title="{{ __('Question') }} {{ $progIndex + 1 }}">
                                                {{ $progIndex + 1 }}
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

@endsection

@section('scripts')
<!-- MATHJAX LIBRARY - YUKLASH BIRINCHI -->
<script src="https://polyfill.io/v3/polyfill.min.js?features=es6"></script>
<script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
@endsection

@push('scripts')
<!-- MATHJAX CONFIGURATION - LIBRARY YUKLANISHIDAN OLDIN -->
<script>
    window.MathJax = {
        tex: {
            inlineMath: [
                ['\\(', '\\)']
            ],
            displayMath: [
                ['\\[', '\\]']
            ],
            processEscapes: true
        },
        svg: {
            fontCache: 'global'
        }
    };
</script>

@php
$questionJson = $questions->values();
@endphp

<!-- Pass data to JavaScript -->
<script>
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
            finish: '{{ route("student.test.submit", $testAssignment->id) }}',
            logout: '{{ route("logout") }}'
        }
    };

    window.translations = {
        timeUpTitle: "{{ __('Time is up!') }}",
        timeUpText: "{{ __('Test is being completed automatically...') }}",
        warningTitle: "{{ __('Warning!') }}",
        selectAnswer: "{{ __('Please select an answer!') }}",
        enterSequence: "{{ __('Please enter the correct sequence!') }}",
        invalidSequence: "{{ __('Invalid sequence! Use numbers from 1 to N without repetition.') }}",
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

<!-- MathJax Rendering - LIBRARY YUKLANGANIDAN KEYIN -->
<script>
    // MathJax render qilish funksiyasi
    window.renderMathContent = function(element = null) {
        if (typeof MathJax !== 'undefined' && MathJax.typesetPromise) {
            try {
                if (element) {
                    MathJax.typesetPromise([element])
                        .then(() => console.log('MathJax rendered for element'))
                        .catch((err) => console.warn('MathJax render error:', err));
                } else {
                    MathJax.typesetPromise()
                        .then(() => console.log('MathJax rendering complete'))
                        .catch((err) => console.warn('MathJax render error:', err));
                }
            } catch (err) {
                console.warn('MathJax error:', err);
            }
        } else {
            // Retry if MathJax not ready
            setTimeout(() => window.renderMathContent(element), 500);
        }
    };

    // Sahifa yuklanganda MathJax render qilish
    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOM loaded, starting MathJax render...');
        setTimeout(() => {
            window.renderMathContent();
        }, 1000);
    });

    // MathJax script o'zini yuklashi tugagach
    if (typeof MathJax !== 'undefined') {
        MathJax.startup.promise.then(() => {
            console.log('MathJax initialized');
            window.renderMathContent();
        });
    }
</script>
@endpush