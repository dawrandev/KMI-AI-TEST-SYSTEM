@extends('layouts.student.main')
@vite(['resources/css/student/test.css'])

@section('content')
<section class="section-space cuba-demo-section layout pt-5" id="layout">
    <div class="container mt-5">
        <div class="row">
            <div class="col-sm-12">
                <div class="cuba-demo-content">

                    {{-- Result Header --}}
                    <div class="row mb-4">
                        <div class="col-lg-12">
                            <div class="card">
                                <div class="card-body text-center py-4">
                                    <div class="result-icon mb-3">
                                        <i data-feather="{{ $level['icon'] }}" class="text-{{ $level['class'] }}"
                                            style="width: 48px; height: 48px;"></i>
                                    </div>
                                    <h3 class="text-{{ $level['class'] }} mb-2">{{ $level['name'] }}</h3>
                                    <h1 class="display-4 fw-bold mb-1">{{ $percentage }}%</h1>
                                    <p class="text-muted mb-0">{{ __('Test completed successfully') }}</p>
                                    @if($language)
                                        <small class="text-muted">{{ $language->name }} — {{ $durationFormatted }}</small>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Statistics Overview --}}
                    <div class="row mb-4">
                        <div class="col-lg-3 col-md-6 mb-3">
                            <div class="card h-100">
                                <div class="card-body text-center">
                                    <div class="stat-icon mb-2">
                                        <i data-feather="help-circle" class="text-primary" style="width: 32px; height: 32px;"></i>
                                    </div>
                                    <h4 class="mb-1">{{ $totalQuestions }}</h4>
                                    <small class="text-muted">{{ __('Total Questions') }}</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6 mb-3">
                            <div class="card h-100">
                                <div class="card-body text-center">
                                    <div class="stat-icon mb-2">
                                        <i data-feather="check-circle" class="text-success" style="width: 32px; height: 32px;"></i>
                                    </div>
                                    <h4 class="mb-1 text-success">{{ $correctAnswers }}</h4>
                                    <small class="text-muted">{{ __('Correct Answers') }}</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6 mb-3">
                            <div class="card h-100">
                                <div class="card-body text-center">
                                    <div class="stat-icon mb-2">
                                        <i data-feather="x-circle" class="text-danger" style="width: 32px; height: 32px;"></i>
                                    </div>
                                    <h4 class="mb-1 text-danger">{{ $incorrectAnswers }}</h4>
                                    <small class="text-muted">{{ __('Incorrect Answers') }}</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6 mb-3">
                            <div class="card h-100">
                                <div class="card-body text-center">
                                    <div class="stat-icon mb-2">
                                        <i data-feather="minus-circle" class="text-warning" style="width: 32px; height: 32px;"></i>
                                    </div>
                                    <h4 class="mb-1 text-warning">{{ $unansweredQuestions }}</h4>
                                    <small class="text-muted">{{ __('Unanswered') }}</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Score Circle + Test Info --}}
                    <div class="row mb-4">
                        <div class="col-lg-6">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h6 class="mb-0">{{ __('Test Performance') }}</h6>
                                </div>
                                <div class="card-body text-center">
                                    <div class="result-circle-container mb-3">
                                        <div class="result-circle">
                                            <svg class="result-progress" viewBox="0 0 120 120">
                                                <circle cx="60" cy="60" r="50" stroke="#e2e8f0" stroke-width="8" fill="none"/>
                                                <circle cx="60" cy="60" r="50" stroke="currentColor" stroke-width="8" fill="none"
                                                    class="text-{{ $level['class'] }}"
                                                    stroke-dasharray="314.16"
                                                    stroke-dashoffset="{{ 314.16 - (314.16 * $percentage / 100) }}"
                                                    transform="rotate(-90 60 60)"/>
                                            </svg>
                                            <div class="result-percentage">
                                                <span class="display-6 fw-bold text-{{ $level['class'] }}">{{ $percentage }}</span>
                                                <small class="text-muted d-block">%</small>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="mb-0">{{ __('Overall Score') }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h6 class="mb-0">{{ __('Test Information') }}</h6>
                                </div>
                                <div class="card-body">
                                    @if($language)
                                    <div class="info-item mb-3">
                                        <div class="d-flex align-items-center">
                                            <i data-feather="globe" class="me-2 text-primary"></i>
                                            <div>
                                                <small class="text-muted d-block">{{ __('Language') }}</small>
                                                <span class="fw-medium">{{ $language->name }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    @endif

                                    <div class="info-item mb-3">
                                        <div class="d-flex align-items-center">
                                            <i data-feather="clock" class="me-2 text-primary"></i>
                                            <div>
                                                <small class="text-muted d-block">{{ __('Duration') }}</small>
                                                <span class="fw-medium">{{ $durationFormatted }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="info-item mb-3">
                                        <div class="d-flex align-items-center">
                                            <i data-feather="calendar" class="me-2 text-primary"></i>
                                            <div>
                                                <small class="text-muted d-block">{{ __('Completed At') }}</small>
                                                <span class="fw-medium">
                                                    {{ $testResult->completed_at?->format('d.m.Y H:i') ?? '—' }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="info-item">
                                        <div class="d-flex align-items-center">
                                            <i data-feather="award" class="me-2 text-{{ $level['class'] }}"></i>
                                            <div>
                                                <small class="text-muted d-block">{{ __('Result Level') }}</small>
                                                <span class="fw-medium text-{{ $level['class'] }}">{{ $level['name'] }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ============================================================ --}}
                    {{-- AI TAHLIL BO'LIMI --}}
                    {{-- ============================================================ --}}
                    <div class="row mb-4" id="ai-analysis-section">
                        <div class="col-12">
                            <div class="card border-0 shadow-sm" style="border-left: 4px solid #6366f1 !important;">
                                <div class="card-header d-flex align-items-center gap-2"
                                    style="background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); border-radius: 0.375rem 0.375rem 0 0;">
                                    <div class="ai-icon-wrapper">
                                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none"
                                            xmlns="http://www.w3.org/2000/svg">
                                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z"
                                                fill="rgba(255,255,255,0.2)"/>
                                            <path d="M9.5 15.5L7 13l-1.5 1.5L9.5 18.5l9-9L17 8l-7.5 7.5z"
                                                fill="white" opacity="0"/>
                                            <circle cx="12" cy="12" r="3" fill="white"/>
                                            <path d="M12 5v2M12 17v2M5 12H7M17 12h2M7.05 7.05l1.41 1.41M15.54 15.54l1.41 1.41M7.05 16.95l1.41-1.41M15.54 8.46l1.41-1.41"
                                                stroke="white" stroke-width="1.5" stroke-linecap="round"/>
                                        </svg>
                                    </div>
                                    <h6 class="mb-0 text-white fw-semibold">
                                        {{ __('AI Tahlil') }} — {{ __('Shaxsiy O\'quv Tavsiyasi') }}
                                    </h6>
                                    <span class="badge ms-auto" style="background: rgba(255,255,255,0.25); font-size: 0.7rem;">
                                        Powered by Claude AI
                                    </span>
                                </div>

                                {{-- Loading state --}}
                                <div class="card-body" id="ai-loading-state">
                                    <div class="d-flex align-items-center gap-3 py-3">
                                        <div class="ai-spinner">
                                            <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                                        </div>
                                        <div>
                                            <p class="mb-1 fw-medium">{{ __('AI tahlil tayyorlanmoqda...') }}</p>
                                            <small class="text-muted">
                                                {{ __('Professor darajasidagi tibbiyot mutaxassisi natijalaringizni ko\'rib chiqmoqda') }}
                                            </small>
                                        </div>
                                    </div>
                                    <div class="progress" style="height: 4px;">
                                        <div class="progress-bar progress-bar-striped progress-bar-animated"
                                            style="width: 100%; background: linear-gradient(90deg, #6366f1, #8b5cf6);"></div>
                                    </div>
                                </div>

                                {{-- Error state (hidden by default) --}}
                                <div class="card-body d-none" id="ai-error-state">
                                    <div class="alert alert-warning mb-0 d-flex align-items-center gap-2">
                                        <i data-feather="alert-triangle" style="width:18px;height:18px;flex-shrink:0;"></i>
                                        <span id="ai-error-message">{{ __('AI tahlil yuklab olinmadi.') }}</span>
                                        <button class="btn btn-sm btn-outline-warning ms-auto" onclick="loadAiAnalysis()">
                                            {{ __('Qayta urinish') }}
                                        </button>
                                    </div>
                                </div>

                                {{-- Analysis content (hidden until loaded) --}}
                                <div class="card-body d-none" id="ai-content-state">
                                    <div id="ai-analysis-content" class="ai-markdown-content"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Detailed Question Results --}}
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0">{{ __('Detailed Results') }}</h6>
                                    <button class="btn btn-sm btn-outline-primary" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#detailedResults">
                                        <i class="icofont icofont-eye me-1"></i>
                                        {{ __('View Details') }}
                                    </button>
                                </div>
                                <div class="collapse" id="detailedResults">
                                    <div class="card-body">
                                        @foreach($studentAnswers as $index => $studentAnswer)
                                        @php
                                            $question       = $studentAnswer->question;
                                            $selectedAnswer = $studentAnswer->answer;
                                            $correctAnswer  = $question?->answers?->where('is_correct', true)->first();
                                        @endphp
                                        @if($question)
                                        <div class="question-result mb-3 p-3 border rounded">
                                            <div class="d-flex align-items-start">
                                                <div class="question-number me-3">
                                                    <span class="badge bg-light text-dark">{{ $index + 1 }}</span>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <h6 class="mb-1">{{ strip_tags($question->text ?? '') }}</h6>
                                                        @if($studentAnswer->is_correct)
                                                            <span class="badge bg-success ms-2 flex-shrink-0">
                                                                <i data-feather="check" style="width:12px;height:12px;"></i>
                                                                {{ __('Correct') }}
                                                            </span>
                                                        @elseif($studentAnswer->answer_id || $studentAnswer->answer_text)
                                                            <span class="badge bg-danger ms-2 flex-shrink-0">
                                                                <i data-feather="x" style="width:12px;height:12px;"></i>
                                                                {{ __('Incorrect') }}
                                                            </span>
                                                        @else
                                                            <span class="badge bg-warning ms-2 flex-shrink-0">
                                                                <i data-feather="minus" style="width:12px;height:12px;"></i>
                                                                {{ __('Not answered') }}
                                                            </span>
                                                        @endif
                                                    </div>

                                                    @if($selectedAnswer)
                                                    <div class="answer-info mb-2">
                                                        <small class="text-muted">{{ __('Your answer') }}:</small>
                                                        <div class="p-2 rounded mt-1
                                                            {{ $studentAnswer->is_correct ? 'bg-light-success' : 'bg-light-danger' }}">
                                                            {{ strip_tags($selectedAnswer->text ?? '') }}
                                                        </div>
                                                    </div>
                                                    @endif

                                                    @if(!$studentAnswer->is_correct && $correctAnswer)
                                                    <div class="correct-answer-info">
                                                        <small class="text-muted">{{ __('Correct answer') }}:</small>
                                                        <div class="p-2 rounded mt-1 bg-light-success">
                                                            {{ strip_tags($correctAnswer->text ?? '') }}
                                                        </div>
                                                    </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        @endif
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body text-center py-4">
                                    <div class="d-flex flex-wrap gap-3 justify-content-center">
                                        <a href="{{ route('student.home') }}" class="btn btn-primary">
                                            <i class="icofont icofont-home me-1"></i>
                                            {{ __('Back to Home') }}
                                        </a>
                                    </div>
                                    @if($percentage < 60)
                                    <div class="mt-3">
                                        <div class="alert alert-info">
                                            <i data-feather="info" class="me-2"></i>
                                            {{ __('Consider retaking the test to improve your score!') }}
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</section>

<style>
.result-circle-container {
    display: flex;
    justify-content: center;
    align-items: center;
}
.result-circle {
    position: relative;
    width: 160px;
    height: 160px;
}
.result-progress {
    width: 100%;
    height: 100%;
}
.result-percentage {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    text-align: center;
}
.stat-icon {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 50px;
    height: 50px;
    margin: 0 auto;
    border-radius: 50%;
    background: rgba(59, 130, 246, 0.1);
}
.info-item {
    padding: 8px 0;
    border-bottom: 1px solid #f1f5f9;
}
.info-item:last-child { border-bottom: none; }
.question-result { transition: all 0.3s ease; }
.question-result:hover { box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.bg-light-success {
    background-color: rgba(34, 197, 94, 0.1);
    border: 1px solid rgba(34, 197, 94, 0.2);
}
.bg-light-danger {
    background-color: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.2);
}

/* AI Analysis styles */
.ai-markdown-content h2 {
    font-size: 1rem;
    font-weight: 600;
    margin-top: 1.25rem;
    margin-bottom: 0.5rem;
    color: #374151;
    display: flex;
    align-items: center;
    gap: 0.4rem;
}
.ai-markdown-content h2:first-child { margin-top: 0; }
.ai-markdown-content p {
    color: #4b5563;
    line-height: 1.7;
    margin-bottom: 0.75rem;
}
.ai-markdown-content ul {
    padding-left: 1.4rem;
    color: #4b5563;
    line-height: 1.7;
}
.ai-markdown-content ul li { margin-bottom: 0.35rem; }
.ai-markdown-content strong { color: #1f2937; }

@media (max-width: 768px) {
    .result-circle { width: 120px; height: 120px; }
    .display-4 { font-size: 2rem; }
}
</style>

<script>
const AI_ANALYSIS_URL = '{{ route("student.ai.analysis", $testResult->id) }}';

function renderMarkdown(text) {
    return text
        .replace(/## (.*)/g, '<h2>$1</h2>')
        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
        .replace(/\*(.*?)\*/g, '<em>$1</em>')
        .replace(/^- (.*)/gm, '<li>$1</li>')
        .replace(/(<li>.*<\/li>)/gs, function(match) {
            return '<ul>' + match + '</ul>';
        })
        .replace(/\n{2,}/g, '</p><p>')
        .replace(/^(?!<[hupls])/gm, '')
        .trim()
        .replace(/^(.+)$/gm, function(line) {
            if (!/^<[hupls]/.test(line.trim())) return '<p>' + line + '</p>';
            return line;
        });
}

function loadAiAnalysis() {
    document.getElementById('ai-loading-state').classList.remove('d-none');
    document.getElementById('ai-error-state').classList.add('d-none');
    document.getElementById('ai-content-state').classList.add('d-none');

    fetch(AI_ANALYSIS_URL, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
        }
    })
    .then(res => {
        if (!res.ok) return res.json().then(d => Promise.reject(d.error || 'Xato yuz berdi'));
        return res.json();
    })
    .then(data => {
        document.getElementById('ai-loading-state').classList.add('d-none');
        document.getElementById('ai-content-state').classList.remove('d-none');

        const contentEl = document.getElementById('ai-analysis-content');
        contentEl.innerHTML = renderMarkdown(data.analysis);

        if (typeof feather !== 'undefined') feather.replace();
    })
    .catch(err => {
        document.getElementById('ai-loading-state').classList.add('d-none');
        document.getElementById('ai-error-state').classList.remove('d-none');
        document.getElementById('ai-error-message').textContent =
            typeof err === 'string' ? err : '{{ __("AI tahlil yuklab olinmadi. Qayta urinib ko\'ring.") }}';
    });
}

document.addEventListener('DOMContentLoaded', function () {
    if (typeof feather !== 'undefined') feather.replace();
    loadAiAnalysis();
});
</script>
@endsection
