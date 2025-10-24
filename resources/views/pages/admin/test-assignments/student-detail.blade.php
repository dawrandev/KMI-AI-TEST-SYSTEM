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
    /* Formula uchun maxsus stil */
    .formula-content {
        font-family: 'Times New Roman', serif;
        font-size: 1.1em;
        line-height: 1.8;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 8px;
        margin: 10px 0;
    }

    .formula-display {
        text-align: center;
        padding: 20px;
        background: white;
        border: 1px solid #dee2e6;
        border-radius: 5px;
        margin: 15px 0;
    }

    /* MathJax formulalar uchun */
    .question-text mjx-container,
    .matching-item mjx-container,
    .sequence-item mjx-container {
        display: inline-block;
        margin: 0 2px;
    }

    /* Matching turi uchun */
    .matching-container {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin: 15px 0;
    }

    .matching-item {
        padding: 12px;
        border-radius: 6px;
        border: 2px solid #dee2e6;
        background: #f8f9fa;
    }

    .matching-item.left-column {
        border-left: 4px solid #4e73df;
    }

    .matching-item.right-column {
        border-left: 4px solid #1cc88a;
    }

    /* Sequence turi uchun */
    .sequence-container {
        margin: 15px 0;
    }

    .sequence-item {
        padding: 12px;
        border-radius: 6px;
        margin-bottom: 10px;
        border-left: 4px solid #36b9cc;
        background: #f8f9fa;
    }

    .sequence-correct-order {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 15px;
        padding: 20px;
        background: #d4edda;
        border-radius: 8px;
        margin-top: 15px;
    }

    .sequence-number {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #28a745;
        color: white;
        border-radius: 50%;
        font-weight: bold;
        font-size: 1.2em;
    }

    /* Umumiy stillar */
    .border-left-primary {
        border-left: 4px solid #4e73df;
    }

    .border-left-success {
        border-left: 4px solid #1cc88a;
    }

    .border-left-danger {
        border-left: 4px solid #e74a3b;
    }

    .border-left-info {
        border-left: 4px solid #36b9cc;
    }

    .question-type-badge {
        position: absolute;
        top: 10px;
        right: 10px;
        z-index: 1;
    }

    @media print {

        .btn,
        .breadcrumb,
        .card-header {
            display: none !important;
        }

        .card {
            border: 1px solid #dee2e6 !important;
            box-shadow: none !important;
        }

        .question-item {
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
    <a href="{{ route('admin.test-assignments.student-pdf', ['testAssignment' => $testAssignment, 'testResult' => $testResult]) }}"
        class="btn btn-outline-dark btn-sm ms-2">
        <i class="icofont icofont-file-pdf"></i>
        {{ __('Download PDF') }}
    </a>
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
                                <i class="icofont icofont-file-document"></i>
                                {{ __('Test Information') }}
                            </h5>
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">{{ __('Subject') }}:</th>
                                    <td>{{ optional($testAssignment->subject->translations->where('language_id', $testAssignment->language_id)->first())->name ?? __('No subject') }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('Language') }}:</th>
                                    <td>{{ $testAssignment->language->name }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('Duration') }}:</th>
                                    <td>{{ $testAssignment->duration }} {{ __('minutes') }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Result Summary -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-left-primary shadow h-100">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                        {{ __('Total Questions') }}
                    </div>
                    <div class="h5 mb-0 font-weight-bold">{{ $testResult->total_questions }}</div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-left-success shadow h-100">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                        {{ __('Correct Answers') }}
                    </div>
                    <div class="h5 mb-0 font-weight-bold">{{ $testResult->correct_answers }}</div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-left-danger shadow h-100">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                        {{ __('Wrong Answers') }}
                    </div>
                    <div class="h5 mb-0 font-weight-bold">
                        {{ $testResult->total_questions - $testResult->correct_answers }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-left-info shadow h-100">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                        {{ __('Final Score') }}
                    </div>
                    <div class="h5 mb-0 font-weight-bold">{{ $testResult->score }}%</div>
                    <small class="text-muted">
                        @if($testResult->started_at && $testResult->completed_at)
                        {{ $testResult->started_at->diffInMinutes($testResult->completed_at) }} {{ __('minutes') }}
                        @endif
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- Questions and Answers -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0 text-dark">
                        <i class="icofont icofont-list"></i>
                        {{ __('Detailed Answers') }}
                    </h5>
                </div>
                <div class="card-body p-4">
                    @foreach($studentAnswers as $index => $studentAnswer)
                    @php
                    $question = $studentAnswer->question;
                    $questionType = $question->type ?? 'single_choice';
                    @endphp

                    <div class="question-item mb-4 pb-4 {{ $loop->last ? '' : 'border-bottom' }}" style="position: relative;">
                        <!-- Question Type Badge -->
                        <div class="question-type-badge">
                            @if($questionType == 'single_choice')
                            <span class="badge bg-primary">{{ __('Single Choice') }}</span>
                            @elseif($questionType == 'multiple_choice')
                            <span class="badge bg-info">{{ __('Multiple Choice') }}</span>
                            @elseif($questionType == 'matching')
                            <span class="badge bg-warning">{{ __('Matching') }}</span>
                            @elseif($questionType == 'sequence')
                            <span class="badge bg-success">{{ __('Sequence') }}</span>
                            @endif
                        </div>

                        <!-- Question Number and Status -->
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h6 class="mb-0">
                                <span class="badge bg-primary me-2">{{ $index + 1 }}</span>
                                {{ __('Question') }}
                            </h6>
                            @if($studentAnswer->is_correct)
                            <span class="badge bg-success">
                                <i class="icofont icofont-check"></i>
                                {{ __('Correct') }}
                            </span>
                            @else
                            <span class="badge bg-danger">
                                <i class="icofont icofont-close"></i>
                                {{ __('Wrong') }}
                            </span>
                            @endif
                        </div>

                        <!-- Question Text -->
                        @if($question->text)
                        <div class="question-text mb-3 p-3 bg-light rounded">
                            <strong class="text-dark">
                                {!! $question->text !!}
                            </strong>
                        </div>
                        @endif

                        <!-- Question Image -->
                        @if($question->image)
                        <div class="text-center mb-3">
                            <img src="{{ asset('storage/questions/' . $question->image) }}"
                                class="img-fluid rounded border"
                                style="max-height: 300px;"
                                alt="{{ __('Question image') }}">
                        </div>
                        @endif

                        <!-- SINGLE CHOICE va MULTIPLE CHOICE -->
                        @if(in_array($questionType, ['single_choice', 'multiple_choice']))
                        <div class="answers-list">
                            @php
                            $letters = ['A', 'B', 'C', 'D', 'E', 'F'];
                            $studentAnswerIds = is_array($studentAnswer->answer_id)
                            ? $studentAnswer->answer_id
                            : [$studentAnswer->answer_id];
                            @endphp

                            @foreach($question->answers as $answerIndex => $answer)
                            @php
                            $isStudentAnswer = in_array($answer->id, $studentAnswerIds);
                            $isCorrectAnswer = $answer->is_correct;
                            $cardClass = '';

                            if ($isStudentAnswer && $isCorrectAnswer) {
                            $cardClass = 'border-success bg-success bg-opacity-10';
                            } elseif ($isStudentAnswer && !$isCorrectAnswer) {
                            $cardClass = 'border-danger bg-danger bg-opacity-10';
                            } elseif ($isCorrectAnswer) {
                            $cardClass = 'border-success bg-success bg-opacity-10';
                            }
                            @endphp

                            <div class="card mb-2 {{ $cardClass }}">
                                <div class="card-body p-2">
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-secondary me-2">{{ $letters[$answerIndex] }}</span>
                                        <span class="flex-grow-1">{!! $answer->text !!}</span>

                                        @if($isStudentAnswer && $isCorrectAnswer)
                                        <i class="icofont icofont-check-circled text-success fs-5"></i>
                                        @elseif($isStudentAnswer && !$isCorrectAnswer)
                                        <i class="icofont icofont-close-circled text-danger fs-5"></i>
                                        @elseif($isCorrectAnswer)
                                        <i class="icofont icofont-check-circled text-success fs-5"></i>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <!-- Student's Answer -->
                        <div class="mt-2">
                            @if($studentAnswer->answer_id || $studentAnswer->selected_answers)
                            <small class="text-muted">
                                <strong>{{ __('Student answer') }}:</strong>
                                @if($studentAnswer->selected_answers && is_array($studentAnswer->selected_answers))
                                @foreach($question->answers->whereIn('id', $studentAnswer->selected_answers) as $ans)
                                <span class="badge bg-secondary">{!! $ans->text !!}</span>
                                @endforeach
                                @elseif($studentAnswer->answer_id)
                                {!! optional($studentAnswer->answer)->text ?? __('Answer not found') !!}
                                @endif
                            </small>
                            @else
                            <small class="text-danger">
                                <strong>{{ __('Not answered') }}</strong>
                            </small>
                            @endif
                        </div>
                        @endif

                        <!-- MATCHING TYPE -->
                        @if($questionType == 'matching')
                        <div class="matching-type-display">
                            <h6 class="text-primary mb-3">
                                <i class="icofont icofont-exchange me-2"></i>
                                {{ __('Matching Elements') }}
                            </h6>

                            <!-- Left Column (Savollar) -->
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <div class="card border-primary">
                                        <div class="card-header bg-primary text-white">
                                            <strong>{{ __('Left Column') }}</strong>
                                        </div>
                                        <div class="card-body">
                                            @if($question->matching_pairs)
                                            @foreach($question->matching_pairs as $pairIndex => $pair)
                                            <div class="matching-item left-column mb-2">
                                                <span class="badge bg-primary me-2">{{ $pairIndex + 1 }}</span>
                                                <span>{!! $pair['left'] ?? '' !!}</span>
                                                @if(isset($pair['left_image']) && $pair['left_image'])
                                                <div class="mt-2">
                                                    <img src="{{ asset('storage/' . $pair['left_image']) }}"
                                                        class="img-fluid rounded"
                                                        style="max-height: 100px;"
                                                        alt="Left image">
                                                </div>
                                                @endif
                                            </div>
                                            @endforeach
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Right Column (Javoblar - shuffled) -->
                                <div class="col-md-6">
                                    <div class="card border-success">
                                        <div class="card-header bg-success text-white">
                                            <strong>{{ __('Right Column') }} ({{ __('Shuffled') }})</strong>
                                        </div>
                                        <div class="card-body">
                                            @if($question->matching_pairs)
                                            @php
                                            $rightItems = collect($question->matching_pairs)
                                            ->map(function($pair, $index) {
                                            return [
                                            'display_number' => $index + 1,
                                            'text' => $pair['right'] ?? '',
                                            'image' => $pair['right_image'] ?? null
                                            ];
                                            })
                                            ->shuffle();
                                            @endphp

                                            @foreach($rightItems as $item)
                                            <div class="matching-item right-column mb-2">
                                                <span class="badge bg-success me-2">{{ $item['display_number'] }})</span>
                                                <span>{!! $item['text'] !!}</span>
                                                @if($item['image'])
                                                <div class="mt-2">
                                                    <img src="{{ asset('storage/' . $item['image']) }}"
                                                        class="img-fluid rounded"
                                                        style="max-height: 100px;"
                                                        alt="Right image">
                                                </div>
                                                @endif
                                            </div>
                                            @endforeach
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Correct Answer Variants -->
                            <div class="mt-4">
                                <h6 class="text-success mb-3">
                                    <i class="icofont icofont-ui-check me-2"></i>
                                    {{ __('Correct Answer Variants') }}
                                </h6>
                                @if($question->answer_variants)
                                @foreach($question->answer_variants as $variantIndex => $variant)
                                @php
                                $isStudentVariant = $studentAnswer->answer_variant_id == $variant['id'] ?? false;
                                $isCorrectVariant = $variant['is_correct'] ?? false;
                                @endphp

                                <div class="mb-3 p-3 rounded {{ $isCorrectVariant ? 'bg-success bg-opacity-25 border-success' : 'bg-light border-secondary' }}"
                                    style="border: 1px solid; border-left: 4px solid {{ $isCorrectVariant ? '#198754' : '#6c757d' }};">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="badge {{ $isCorrectVariant ? 'bg-success' : 'bg-secondary' }} me-2">
                                                {{ $variantIndex + 1 }}
                                            </span>
                                            <span>{!! $variant['pairs'] ?? '' !!}</span>
                                            @if($isStudentVariant)
                                            <span class="badge bg-info ms-2">
                                                <i class="icofont icofont-hand-right"></i>
                                                {{ __('Student chose this') }}
                                            </span>
                                            @endif
                                        </div>
                                        @if($isCorrectVariant)
                                        <i class="icofont icofont-check-circled text-success fs-4"></i>
                                        @endif
                                    </div>
                                </div>
                                @endforeach
                                @endif
                            </div>
                        </div>
                        @endif

                        <!-- SEQUENCE TYPE -->
                        @if($questionType == 'sequence')
                        <div class="sequence-type-display">
                            <h6 class="text-primary mb-3">
                                <i class="icofont icofont-numbered me-2"></i>
                                {{ __('Sequence Elements') }}
                            </h6>

                            <!-- Shuffled Elements -->
                            <div class="card border-info mb-3">
                                <div class="card-header bg-info text-white">
                                    <strong>{{ __('Shuffled Elements') }}</strong>
                                </div>
                                <div class="card-body">
                                    @if($question->sequence_items)
                                    @foreach($question->sequence_items as $item)
                                    <div class="sequence-item">
                                        <span class="badge bg-info me-2">{{ $item['display_number'] }})</span>
                                        <span>{!! $item['text'] ?? '' !!}</span>
                                        @if(isset($item['image']) && $item['image'])
                                        <div class="mt-2">
                                            <img src="{{ asset('storage/' . $item['image']) }}"
                                                class="img-fluid rounded"
                                                style="max-height: 120px;"
                                                alt="Sequence image">
                                        </div>
                                        @endif
                                    </div>
                                    @endforeach
                                    @endif
                                </div>
                            </div>

                            <!-- Correct Sequence -->
                            <div class="mt-4">
                                <h6 class="text-success mb-3">
                                    <i class="icofont icofont-check-circled me-2"></i>
                                    {{ __('Correct Sequence') }}
                                </h6>
                                <div class="sequence-correct-order">
                                    @if($question->correct_sequence)
                                    @foreach($question->correct_sequence as $seqIndex => $order)
                                    <div class="sequence-number">{{ $order }}</div>
                                    @if(!$loop->last)
                                    <i class="icofont icofont-arrow-right text-success fs-4"></i>
                                    @endif
                                    @endforeach
                                    @endif
                                </div>

                                <!-- Student's Answer -->
                                @if($studentAnswer->student_sequence)
                                <div class="alert {{ $studentAnswer->is_correct ? 'alert-success' : 'alert-danger' }} mt-3">
                                    <strong>{{ __('Student sequence') }}:</strong>
                                    <div class="d-flex align-items-center gap-2 mt-2">
                                        @foreach($studentAnswer->student_sequence as $studSeq)
                                        <span class="badge bg-{{ $studentAnswer->is_correct ? 'success' : 'danger' }} fs-6">{{ $studSeq }}</span>
                                        @if(!$loop->last)
                                        <i class="icofont icofont-arrow-right"></i>
                                        @endif
                                        @endforeach
                                    </div>
                                </div>
                                @else
                                <div class="alert alert-warning mt-3">
                                    <i class="icofont icofont-warning"></i>
                                    {{ __('Student did not complete the sequence') }}
                                </div>
                                @endif
                            </div>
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
                            <p class="mb-0">{{ $testResult->completed_at->format('d.m.Y H:i') }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong>{{ __('Duration') }}:</strong>
                            <p class="mb-0">
                                {{ round($testResult->started_at->diffInSeconds($testResult->completed_at) / 60, 1) }} {{ __('minutes') }}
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
    // MathJax ni qayta render qilish (dynamic content uchun)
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