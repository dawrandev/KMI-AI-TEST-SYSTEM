@extends('layouts.admin.main')
@section('title', __('Student Test Details'))
@section('content')

<x-admin.breadcrumb :title="__('Student Test Details')">
    <a href="{{ route('admin.test-assignments.show', $testAssignment) }}" class="btn btn-outline-primary btn-sm">
        <i class="icofont icofont-arrow-left"></i>
        {{ __('Back to Assignment') }}
    </a>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm ms-2">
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
                    <div class="question-item mb-4 pb-4 {{ $loop->last ? '' : 'border-bottom' }}">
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
                        <div class="question-text mb-3 p-3 bg-light rounded">
                            <strong class="text-dark">
                                {{ optional($studentAnswer->question)->text ?? __('Question not found') }}
                            </strong>
                        </div>

                        <!-- Question Image -->
                        @if(optional($studentAnswer->question)->image)
                        <div class="text-center mb-3">
                            <img src="{{ asset('storage/questions/' . $studentAnswer->question->image) }}"
                                class="img-fluid rounded border"
                                style="max-height: 300px;"
                                alt="{{ __('Question image') }}">
                        </div>
                        @endif

                        <!-- Answers List -->
                        <div class="answers-list">
                            @php
                            $letters = ['A', 'B', 'C', 'D', 'E', 'F'];
                            @endphp
                            @foreach($studentAnswer->question->answers as $answerIndex => $answer)
                            @php
                            $isStudentAnswer = $studentAnswer->answer_id == $answer->id;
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
                                        <span class="flex-grow-1">{{ $answer->text }}</span>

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
                            @if($studentAnswer->answer_id)
                            <small class="text-muted">
                                <strong>{{ __('Student answer') }}:</strong>
                                {{ optional($studentAnswer->answer)->text ?? __('Answer not found') }}
                            </small>
                            @else
                            <small class="text-danger">
                                <strong>{{ __('Not answered') }}</strong>
                            </small>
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
                            <p class="mb-0">{{ $testResult->started_at->format('d.m.Y H:i:s') }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong>{{ __('Completed At') }}:</strong>
                            <p class="mb-0">{{ $testResult->completed_at->format('d.m.Y H:i:s') }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong>{{ __('Duration') }}:</strong>
                            <p class="mb-0">
                                {{ $testResult->started_at->diffInMinutes($testResult->completed_at) }} {{ __('minutes') }}
                                {{ $testResult->started_at->diffInSeconds($testResult->completed_at) % 60 }} {{ __('seconds') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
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

@endsection