@extends('layouts.admin.main')
@section('title', __('Student Test Details'))

@push('css')
<!-- MathJax kutubxonasi -->
<script>
    MathJax = {
        tex: {
            inlineMath: [
                ['\\(', '\\)']
            ],
            displayMath: [
                ['\\[', '\\]']
            ]
        },
        svg: {
            fontCache: 'global'
        }
    };
</script>
<script src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js" id="MathJax-script" async></script>

<style>
    .question-card {
        page-break-inside: avoid;
        margin-bottom: 2rem;
    }

    .question-type-badge {
        position: absolute;
        top: 15px;
        right: 15px;
    }

    /* Single Choice */
    .answer-option {
        padding: 12px;
        margin-bottom: 10px;
        border-radius: 6px;
        border: 2px solid #dee2e6;
        background: #f8f9fa;
    }

    .answer-option.correct {
        background: #d4edda;
        border-color: #28a745;
    }

    .answer-option.selected {
        background: #fff3cd;
        border-color: #ffc107;
    }

    .answer-option.selected.correct {
        background: #d4edda;
        border-color: #28a745;
    }

    .answer-option.selected.incorrect {
        background: #f8d7da;
        border-color: #dc3545;
    }

    /* Matching */
    .matching-display {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin: 20px 0;
    }

    .matching-item {
        padding: 15px;
        border-radius: 8px;
        border: 2px solid #dee2e6;
        background: #f8f9fa;
    }

    .matching-item.left {
        border-left: 4px solid #4e73df;
    }

    .matching-item.right {
        border-left: 4px solid #1cc88a;
    }

    .matching-pair {
        padding: 10px;
        margin: 5px 0;
        border-radius: 5px;
        background: white;
        border: 1px solid #dee2e6;
    }

    .matching-pair.correct {
        background: #d4edda;
        border-color: #28a745;
    }

    .matching-pair.incorrect {
        background: #f8d7da;
        border-color: #dc3545;
    }

    /* Sequence */
    .sequence-items {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 15px;
        margin: 20px 0;
    }

    .sequence-item {
        padding: 15px;
        border-radius: 8px;
        background: #f8f9fa;
        border: 2px solid #36b9cc;
        border-left: 4px solid #36b9cc;
    }

    .sequence-answer {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 15px;
        margin: 20px 0;
        border-radius: 8px;
        flex-wrap: wrap;
    }

    .sequence-answer.correct {
        background: #d4edda;
        border: 2px solid #28a745;
    }

    .sequence-answer.incorrect {
        background: #f8d7da;
        border: 2px solid #dc3545;
    }

    .sequence-number {
        min-width: 45px;
        height: 45px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-weight: bold;
        font-size: 1.2em;
        color: white;
    }

    .sequence-number.correct {
        background: #28a745;
    }

    .sequence-number.incorrect {
        background: #dc3545;
    }

    @media print {

        .btn,
        .breadcrumb {
            display: none !important;
        }

        .question-card {
            page-break-inside: avoid;
        }
    }
</style>
@endpush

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

                    <div class="question-card card mb-4 border-{{ $isCorrect ? 'success' : 'danger' }}">
                        <div class="card-header bg-{{ $isCorrect ? 'success' : 'danger' }} bg-opacity-10">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">
                                    <span class="badge bg-dark">{{ $index + 1 }}</span>
                                    {{ __('Question') }}
                                </h6>
                                <div>
                                    <span class="badge bg-info text-uppercase">{{ $question->type }}</span>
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
                        </div>
                        <div class="card-body">
                            <!-- Question Text -->
                            <div class="question-text mb-4">
                                <h6 class="text-muted mb-2">{{ __('Question') }}:</h6>
                                <div class="p-3 bg-light rounded">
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
                                    <div class="p-3 border rounded">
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
                                        <div class="sequence-number {{ $isCorrect ? 'correct' : 'incorrect' }}">
                                            {{ array_search($answerId, $question->answers->pluck('id')->toArray()) + 1 }}
                                        </div>
                                        @if(!$loop->last)
                                        <i class="icofont icofont-arrow-right fs-4"></i>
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
                                        <div class="sequence-number correct">
                                            {{ array_search($answerId, $question->answers->pluck('id')->toArray()) + 1 }}
                                        </div>
                                        @if(!$loop->last)
                                        <i class="icofont icofont-arrow-right fs-4 text-success"></i>
                                        @endif
                                        @endforeach
                                    </div>
                                </div>
                                @endif
                            </div>
                            @endif

                        </div>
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

@push('scripts')
<script>
    // MathJax ni qayta render qilish
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof MathJax !== 'undefined') {
            MathJax.typesetPromise().catch(function(err) {
                console.log('MathJax typeset error:', err);
            });
        }
    });
</script>
@endpush

@endsection