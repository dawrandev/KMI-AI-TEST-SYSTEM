@extends('layouts.admin.main')
@section('title', __('Student Test Details'))
@vite(['resources/css/admin/test-assignments/student-detail.css'])
<!-- MathJax Configuration BEFORE loading library -->
<script>
    window.MathJax = {
        tex: {
            inlineMath: [
                ['\\(', '\\)']
            ],
            displayMath: [
                ['\\[', '\\]']
            ],
            processEscapes: true,
            processEnvironments: true
        },
        options: {
            skipHtmlTags: ['script', 'noscript', 'style', 'textarea', 'pre'],
            ignoreHtmlClass: 'tex2jax_ignore',
            processHtmlClass: 'tex2jax_process'
        },
        svg: {
            fontCache: 'global'
        },
        startup: {
            pageReady: () => {
                return MathJax.startup.defaultPageReady().then(() => {
                    console.log('✓ MathJax initial typesetting complete');
                });
            }
        }
    };
</script>
<script src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js" id="MathJax-script" async></script>


@section('content')

<x-admin.breadcrumb :title="__('Student Test Details')">
    <a href="{{ route('admin.test-assignments.show', $testAssignment) }}" class="btn btn-outline-primary btn-sm">
        <i class="icofont icofont-arrow-left"></i>
        {{ __('Back to Assignment') }}
    </a>
    <button onclick="window.print()" class="btn btn-outline-dark btn-sm ms-2">
        <i class="icofont icofont-print"></i>
        {{ __('Print') }}
    </button>
</x-admin.breadcrumb>

<div class="container-fluid">
    <!-- Student Info Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="mb-3">
                                <i class="icofont icofont-user"></i>
                                {{ __('Student Information') }}
                            </h5>
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">{{ __('Full Name') }}:</th>
                                    <td><strong>{{ $testResult->student->full_name }}</strong></td>
                                </tr>
                                <tr>
                                    <th>{{ __('Login') }}:</th>
                                    <td>{{ $testResult->student->user->login }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('Group') }}:</th>
                                    <td>{{ $testAssignment->group->name }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h5 class="mb-3">
                                <i class="icofont icofont-chart-bar-graph"></i>
                                {{ __('Test Results') }}
                            </h5>
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">{{ __('Score') }}:</th>
                                    <td>
                                        <h4 class="mb-0">
                                            <span class="badge bg-{{ $testResult->score >= 60 ? 'success' : 'danger' }}">
                                                {{ $testResult->score }}%
                                            </span>
                                        </h4>
                                    </td>
                                </tr>
                                <tr>
                                    <th>{{ __('Correct Answers') }}:</th>
                                    <td>
                                        <strong>{{ $testResult->correct_answers }} / {{ $studentAnswers->count() }}</strong>
                                    </td>
                                </tr>
                                <tr>
                                    <th>{{ __('Status') }}:</th>
                                    <td>
                                        <span class="badge bg-{{ $testResult->status === 'completed' ? 'success' : 'warning' }}">
                                            {{ __($testResult->status) }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Questions and Answers -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="icofont icofont-question-circle"></i>
                        {{ __('Questions and Answers') }}
                    </h5>
                </div>
                <div class="card-body">
                    @foreach($studentAnswers as $index => $studentAnswer)
                    @php
                    $question = $studentAnswer->question;
                    $isCorrect = $studentAnswer->is_correct;
                    @endphp

                    <div class="question-card mb-4 p-4 border-start border-{{ $isCorrect ? 'success' : 'danger' }} border-4 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                @if($isCorrect)
                                <span class="badge bg-success">
                                    <i class="icofont icofont-check"></i> {{ __('Correct') }}
                                </span>
                                @else
                                <span class="badge bg-danger">
                                    <i class="icofont icofont-close"></i> {{ __('Incorrect') }}
                                </span>
                                @endif
                            </div>
                        </div>

                        <!-- Question Text -->
                        <div class="question-text mb-4">
                            <div class="p-3 bg-white rounded border" style="color: #000 !important;">
                                <span class="badge bg-dark me-2">{{ $index + 1 }}</span>
                                {!! $question->text !!}
                            </div>
                        </div>

                        <!-- Question Image -->
                        @if($question->image)
                        <div class="text-center mb-4">
                            <img src="{{ asset('storage/questions/' . $question->image) }}"
                                class="img-fluid rounded border"
                                style="max-height: 300px;"
                                alt="Question image">
                        </div>
                        @endif

                        <!-- SINGLE CHOICE TYPE -->
                        @if($question->type === 'single_choice')
                        <div class="mt-4">
                            <h6 class="text-muted mb-3">{{ __('Answer Options') }}:</h6>
                            @php
                            $letters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
                            @endphp
                            @foreach($question->answers as $answerIndex => $answer)
                            @php
                            $isSelected = $studentAnswer->answer_id == $answer->id;
                            $isAnswerCorrect = $answer->is_correct;
                            $classes = 'answer-option';
                            if ($isAnswerCorrect) $classes .= ' correct';
                            if ($isSelected && $isAnswerCorrect) $classes .= ' selected correct';
                            if ($isSelected && !$isAnswerCorrect) $classes .= ' selected incorrect';
                            @endphp
                            <div class="{{ $classes }}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-{{ $isAnswerCorrect ? 'success' : 'secondary' }} me-2">
                                            {{ $letters[$answerIndex] ?? ($answerIndex + 1) }}
                                        </span>
                                        <span>{!! $answer->text !!}</span>
                                    </div>
                                    <div>
                                        @if($isSelected)
                                        <span class="badge bg-warning">
                                            <i class="icofont icofont-hand-right"></i> {{ __('Selected') }}
                                        </span>
                                        @endif
                                        @if($isAnswerCorrect)
                                        <i class="icofont icofont-check-circled text-success fs-4"></i>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @endif

                        <!-- MATCHING TYPE -->
                        @if($question->type === 'matching')
                        <div class="mt-4">
                            <!-- Display matching pairs -->
                            <div class="matching-display">
                                <div>
                                    <h6 class="text-primary mb-3">{{ __('Left Side') }}</h6>
                                    @foreach($question->matchingPairs->where('side', 'left') as $leftItem)
                                    <div class="matching-item left">
                                        <strong>{{ $leftItem->key }}.</strong> {!! $leftItem->text !!}
                                    </div>
                                    @endforeach
                                </div>
                                <div>
                                    <h6 class="text-success mb-3">{{ __('Right Side') }}</h6>
                                    @foreach($question->matchingPairs->where('side', 'right') as $rightItem)
                                    <div class="matching-item right">
                                        <strong>{{ $rightItem->key }})</strong> {!! $rightItem->text !!}
                                    </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Student's answer -->
                            @if(isset($studentAnswer->parsed_matching))
                            <div class="mt-4">
                                <h6 class="text-muted mb-3">{{ __('Student Answer') }}:</h6>
                                <div class="p-3 border rounded text-dark">
                                    @foreach($studentAnswer->parsed_matching as $left => $right)
                                    @php
                                    $isMatch = isset($studentAnswer->correct_matching[$left]) &&
                                    $studentAnswer->correct_matching[$left] == $right;
                                    @endphp
                                    <div class="matching-pair {{ $isMatch ? 'correct' : 'incorrect' }} mb-2">
                                        <strong>{{ $left }}</strong> → <strong>{{ $right }}</strong>
                                        @if($isMatch)
                                        <i class="icofont icofont-check text-success float-end"></i>
                                        @else
                                        <i class="icofont icofont-close text-danger float-end"></i>
                                        @endif
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            @endif

                            <!-- Correct answer -->
                            @if(isset($studentAnswer->correct_matching))
                            <div class="mt-3 alert alert-success">
                                <strong>{{ __('Correct Answer') }}:</strong>
                                <div class="mt-2">
                                    @foreach($studentAnswer->correct_matching as $left => $right)
                                    <span class="badge bg-success me-2">{{ $left }}-{{ $right }}</span>
                                    @endforeach
                                </div>
                            </div>
                            @endif
                        </div>
                        @endif

                        <!-- SEQUENCE TYPE -->
                        @if($question->type === 'sequence')
                        <div class="mt-4">
                            <!-- Display sequence items -->
                            <h6 class="text-muted mb-3">{{ __('Items to Order') }}:</h6>
                            <div class="sequence-items">
                                @foreach($question->answers as $seqItem)
                                <div class="sequence-item">
                                    <span class="badge bg-info me-2">{{ $loop->iteration }}</span>
                                    <span>{!! $seqItem->text !!}</span>
                                </div>
                                @endforeach
                            </div>

                            <!-- Student's sequence -->
                            @if(isset($studentAnswer->parsed_sequence))
                            <div class="mt-4">
                                <h6 class="text-muted mb-3">{{ __('Student Sequence') }}:</h6>
                                <div class="sequence-answer {{ $isCorrect ? 'correct' : 'incorrect' }}">
                                    @foreach($studentAnswer->parsed_sequence as $seqIndex => $answerId)
                                    @php
                                    // Answer ID ni order raqamiga o'zgartirish
                                    $displayNumber = isset($studentAnswer->id_to_order_map[$answerId])
                                    ? $studentAnswer->id_to_order_map[$answerId]
                                    : '?';
                                    @endphp
                                    <div class="sequence-number {{ $isCorrect ? 'correct' : 'incorrect' }}">
                                        {{ $displayNumber }}
                                    </div>
                                    @if(!$loop->last)
                                    <i class="icofont icofont-arrow-right sequence-arrow"></i>
                                    @endif
                                    @endforeach
                                </div>
                            </div>
                            @endif

                            <!-- Correct sequence -->
                            @if(isset($studentAnswer->correct_sequence))
                            <div class="mt-3 alert alert-success">
                                <strong>{{ __('Correct Sequence') }}:</strong>
                                <div class="sequence-answer correct mt-2">
                                    @foreach($studentAnswer->correct_sequence as $seqIndex => $answerId)
                                    @php
                                    $displayNumber = isset($studentAnswer->id_to_order_map[$answerId])
                                    ? $studentAnswer->id_to_order_map[$answerId]
                                    : '?';
                                    @endphp
                                    <div class="sequence-number correct">
                                        {{ $displayNumber }}
                                    </div>
                                    @if(!$loop->last)
                                    <i class="icofont icofont-arrow-right sequence-arrow text-success"></i>
                                    @endif
                                    @endforeach
                                </div>
                            </div>
                            @endif
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Time Information -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6 class="mb-3">
                        <i class="icofont icofont-clock-time"></i>
                        {{ __('Time Information') }}
                    </h6>
                    <div class="row">
                        <div class="col-md-4">
                            <strong>{{ __('Started At') }}:</strong>
                            <p class="mb-0">{{ $testResult->started_at->format('d.m.Y H:i') }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong>{{ __('Completed At') }}:</strong>
                            <p class="mb-0">{{ $testResult->completed_at ? $testResult->completed_at->format('d.m.Y H:i') : '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong>{{ __('Duration') }}:</strong>
                            <p class="mb-0">
                                @if($testResult->completed_at)
                                {{ round($testResult->started_at->diffInSeconds($testResult->completed_at) / 60, 1) }} {{ __('minutes') }}
                                @else
                                -
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@section('scripts')
<!-- MATHJAX LIBRARY -->
<script src="https://polyfill.io/v3/polyfill.min.js?features=es6"></script>
<script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
@endsection

@push('scripts')
<!-- MATHJAX CONFIGURATION -->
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

<!-- MathJax Rendering -->
<script>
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
            setTimeout(() => window.renderMathContent(element), 500);
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(() => window.renderMathContent(), 1000);
    });

    if (typeof MathJax !== 'undefined' && MathJax.startup && MathJax.startup.promise) {
        MathJax.startup.promise.then(() => {
            window.renderMathContent();
        }).catch(err => {
            console.warn('MathJax startup error:', err);
        });
    }
</script>
@endpush

@endsection