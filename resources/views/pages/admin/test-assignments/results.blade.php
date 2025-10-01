@extends('layouts.admin.main')
@section('title', __('Test Results'))
@section('content')

<x-admin.breadcrumb :title="__('Test Results')">
    <a href="{{ route('admin.test-assignments.index') }}" class="btn btn-outline-primary">
        <i class="icofont icofont-arrow-left"></i>
        {{ __('Back to Assignments') }}
    </a>
    <a href="{{ route('admin.test-assignments.show', $testAssignment) }}" class="btn btn-outline-info">
        <i class="icofont icofont-eye"></i>
        {{ __('View Details') }}
    </a>
</x-admin.breadcrumb>

<div class="container-fluid">
    <!-- Test Info Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h4 class="mb-2">
                                <span class="badge bg-primary me-2">{{ $testAssignment->group->name }}</span>
                                {{ optional($testAssignment->subject->translations->firstWhere('language_id', currentLanguageId()))->name }}
                            </h4>
                            <div class="text-muted">
                                <i class="icofont icofont-calendar"></i>
                                {{ $testAssignment->start_time->format('d.m.Y H:i') }} - {{ $testAssignment->end_time->format('d.m.Y H:i') }}
                                <span class="mx-2">|</span>
                                <i class="icofont icofont-clock-time"></i>
                                {{ $testAssignment->duration }} {{ __('minutes') }}
                                <span class="mx-2">|</span>
                                <i class="icofont icofont-question-circle"></i>
                                {{ $testAssignment->question_count }} {{ __('questions') }}
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <button class="btn btn-success" onclick="exportToExcel()">
                                <i class="icofont icofont-file-excel"></i>
                                {{ __('Export to Excel') }}
                            </button>
                            <button class="btn btn-info" onclick="window.print()">
                                <i class="icofont icofont-print"></i>
                                {{ __('Print') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-left-primary shadow h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __('Total Students') }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $results->count() }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="icofont icofont-users icofont-3x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-left-success shadow h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __('Completed') }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $results->where('status', 'completed')->count() }}
                            </div>
                            <small class="text-muted">
                                {{ $results->count() > 0 ? round(($results->where('status', 'completed')->count() / $results->count()) * 100) : 0 }}%
                            </small>
                        </div>
                        <div class="col-auto">
                            <i class="icofont icofont-check-circled icofont-3x text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-left-info shadow h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                {{ __('Average Score') }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $results->where('status', 'completed')->count() > 0 ? round($results->where('status', 'completed')->avg('score'), 1) : 0 }}%
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="icofont icofont-chart-line icofont-3x text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-left-warning shadow h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                {{ __('Highest Score') }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $results->where('status', 'completed')->count() > 0 ? $results->where('status', 'completed')->max('score') : 0 }}%
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="icofont icofont-trophy icofont-3x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Search -->
    <div class="row mb-3">
        <div class="col-md-6">
            <div class="input-group">
                <span class="input-group-text">
                    <i class="icofont icofont-search"></i>
                </span>
                <input type="text" id="searchInput" class="form-control" placeholder="{{ __('Search by student name...') }}">
            </div>
        </div>
        <div class="col-md-3">
            <select id="statusFilter" class="form-select">
                <option value="">{{ __('All Statuses') }}</option>
                <option value="completed">{{ __('Completed') }}</option>
                <option value="in_progress">{{ __('In Progress') }}</option>
                <option value="not_started">{{ __('Not Started') }}</option>
            </select>
        </div>
        <div class="col-md-3">
            <select id="scoreFilter" class="form-select">
                <option value="">{{ __('All Scores') }}</option>
                <option value="90-100">90-100% (A)</option>
                <option value="80-89">80-89% (B)</option>
                <option value="70-79">70-79% (C)</option>
                <option value="60-69">60-69% (D)</option>
                <option value="0-59">0-59% (F)</option>
            </select>
        </div>
    </div>

    <!-- Results Table -->
    <div class="card shadow-sm">
        <div class="card-header bg-light">
            <h5 class="mb-0">{{ __('Student Results') }}</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0" id="resultsTable">
                    <thead class="table-light">
                        <tr>
                            <th width="50">#</th>
                            <th>{{ __('Student Name') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-center">{{ __('Score') }}</th>
                            <th class="text-center">{{ __('Correct Answers') }}</th>
                            <th class="text-center">{{ __('Started At') }}</th>
                            <th class="text-center">{{ __('Completed At') }}</th>
                            <th class="text-center">{{ __('Duration') }}</th>
                            <th class="text-center">{{ __('Grade') }}</th>
                            <th width="100" class="text-center">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($results as $index => $result)
                        <tr data-status="{{ $result->status }}" data-score="{{ $result->score ?? 0 }}">
                            <td>{{ $index + 1 }}</td>

                            <!-- Student Name -->
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-circle bg-primary text-white me-2">
                                        {{ substr($result->student->full_name, 0, 1) }}
                                    </div>
                                    <div>
                                        <strong>{{ $result->student->full_name }}</strong>
                                        <br>
                                        <small class="text-muted">{{ $result->student->login }}</small>
                                    </div>
                                </div>
                            </td>

                            <!-- Status -->
                            <td class="text-center">
                                @if($result->status == 'completed')
                                <span class="badge bg-success">
                                    <i class="icofont icofont-check"></i>
                                    {{ __('Completed') }}
                                </span>
                                @elseif($result->status == 'in_progress')
                                <span class="badge bg-warning">
                                    <i class="icofont icofont-spinner"></i>
                                    {{ __('In Progress') }}
                                </span>
                                @else
                                <span class="badge bg-secondary">
                                    <i class="icofont icofont-minus"></i>
                                    {{ __('Not Started') }}
                                </span>
                                @endif
                            </td>

                            <!-- Score -->
                            <td class="text-center">
                                @if($result->status == 'completed')
                                <div class="progress" style="height: 25px;">
                                    <div class="progress-bar 
                                            @if($result->score >= 90) bg-success
                                            @elseif($result->score >= 80) bg-info
                                            @elseif($result->score >= 70) bg-primary
                                            @elseif($result->score >= 60) bg-warning
                                            @else bg-danger
                                            @endif"
                                        role="progressbar"
                                        style="width: {{ $result->score }}%;"
                                        aria-valuenow="{{ $result->score }}"
                                        aria-valuemin="0"
                                        aria-valuemax="100">
                                        <strong>{{ $result->score }}%</strong>
                                    </div>
                                </div>
                                @else
                                <span class="text-muted">-</span>
                                @endif
                            </td>

                            <!-- Correct Answers -->
                            <td class="text-center">
                                @if($result->status == 'completed')
                                <strong>{{ $result->correct_answers }}</strong> / {{ $result->total_questions }}
                                @else
                                <span class="text-muted">-</span>
                                @endif
                            </td>

                            <!-- Started At -->
                            <td class="text-center">
                                @if($result->started_at)
                                <small>{{ $result->started_at->format('d.m.Y H:i') }}</small>
                                @else
                                <span class="text-muted">-</span>
                                @endif
                            </td>

                            <!-- Completed At -->
                            <td class="text-center">
                                @if($result->completed_at)
                                <small>{{ $result->completed_at->format('d.m.Y H:i') }}</small>
                                @else
                                <span class="text-muted">-</span>
                                @endif
                            </td>

                            <!-- Duration -->
                            <td class="text-center">
                                @if($result->started_at && $result->completed_at)
                                @php
                                $duration = $result->started_at->diffInMinutes($result->completed_at);
                                @endphp
                                <span class="badge bg-light text-dark">
                                    {{ $duration }} {{ __('min') }}
                                </span>
                                @else
                                <span class="text-muted">-</span>
                                @endif
                            </td>

                            <!-- Grade -->
                            <td class="text-center">
                                @if($result->status == 'completed')
                                @php
                                $grade = $result->score >= 90 ? 'A' :
                                ($result->score >= 80 ? 'B' :
                                ($result->score >= 70 ? 'C' :
                                ($result->score >= 60 ? 'D' : 'F')));
                                $gradeColor = $result->score >= 90 ? 'success' :
                                ($result->score >= 80 ? 'info' :
                                ($result->score >= 70 ? 'primary' :
                                ($result->score >= 60 ? 'warning' : 'danger')));
                                @endphp
                                <span class="badge bg-{{ $gradeColor }} fs-5">{{ $grade }}</span>
                                @else
                                <span class="text-muted">-</span>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td class="text-center">
                                @if($result->status == 'completed')
                                <a href="{{ route('admin.test-assignments.student-detail', ['testAssignment' => $testAssignment, 'testResult' => $result]) }}"
                                    class="btn btn-sm btn-info"
                                    title="{{ __('View Detailed Answers') }}">
                                    <i class="icofont icofont-eye"></i>
                                </a>
                                @else
                                <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-4">
                                <i class="icofont icofont-users icofont-3x text-muted mb-2"></i>
                                <p class="text-muted">{{ __('No students found') }}</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Score Distribution Chart -->
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">{{ __('Score Distribution') }}</h5>
                </div>
                <div class="card-body">
                    <canvas id="scoreChart" height="200"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">{{ __('Status Distribution') }}</h5>
                </div>
                <div class="card-body">
                    <canvas id="statusChart" height="200"></canvas>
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

    .border-left-info {
        border-left: 4px solid #36b9cc;
    }

    .border-left-warning {
        border-left: 4px solid #f6c23e;
    }

    .icofont-3x {
        font-size: 3rem;
    }

    .avatar-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
    }

    @media print {

        .btn,
        .card-header {
            display: none !important;
        }
    }
</style>
@endpush
@php
$statusCounts = [
'Completed' => $results->where('status', 'completed')->count(),
'In Progress' => $results->where('status', 'in_progress')->count(),
'Not Started' => $results->where('status', 'not_started')->count(),
];
$completedResults = $results->where('status', 'completed')->values();
@endphp
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        const statusFilter = document.getElementById('statusFilter');
        const scoreFilter = document.getElementById('scoreFilter');
        const tableRows = document.querySelectorAll('#resultsTable tbody tr[data-status]');

        function filterTable() {
            const searchTerm = searchInput.value.toLowerCase();
            const statusValue = statusFilter.value;
            const scoreValue = scoreFilter.value;

            tableRows.forEach(row => {
                const studentName = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
                const status = row.getAttribute('data-status');
                const score = parseFloat(row.getAttribute('data-score'));

                let showRow = true;

                // Search filter
                if (searchTerm && !studentName.includes(searchTerm)) {
                    showRow = false;
                }

                // Status filter
                if (statusValue && status !== statusValue) {
                    showRow = false;
                }

                // Score filter
                if (scoreValue) {
                    const [min, max] = scoreValue.split('-').map(Number);
                    if (score < min || score > max) {
                        showRow = false;
                    }
                }

                row.style.display = showRow ? '' : 'none';
            });
        }

        searchInput.addEventListener('input', filterTable);
        statusFilter.addEventListener('change', filterTable);
        scoreFilter.addEventListener('change', filterTable);

        // Score Distribution Chart
        const completedResults = @json($completedResults);
        const scores = completedResults.map(r => r.score);

        const scoreRanges = {
            'A (90-100)': scores.filter(s => s >= 90).length,
            'B (80-89)': scores.filter(s => s >= 80 && s < 90).length,
            'C (70-79)': scores.filter(s => s >= 70 && s < 80).length,
            'D (60-69)': scores.filter(s => s >= 60 && s < 70).length,
            'F (0-59)': scores.filter(s => s < 60).length
        };

        new Chart(document.getElementById('scoreChart'), {
            type: 'bar',
            data: {
                labels: Object.keys(scoreRanges),
                datasets: [{
                    label: '{{ __("Number of Students") }}',
                    data: Object.values(scoreRanges),
                    backgroundColor: [
                        'rgba(28, 200, 138, 0.8)',
                        'rgba(54, 185, 204, 0.8)',
                        'rgba(78, 115, 223, 0.8)',
                        'rgba(246, 194, 62, 0.8)',
                        'rgba(231, 74, 59, 0.8)'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });

        // Status Distribution Chart
        const statusCounts = @json($statusCounts);

        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: Object.keys(statusCounts),
                datasets: [{
                    data: Object.values(statusCounts),
                    backgroundColor: [
                        'rgba(28, 200, 138, 0.8)',
                        'rgba(246, 194, 62, 0.8)',
                        'rgba(133, 135, 150, 0.8)'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    });

    // Export to Excel
    function exportToExcel() {
        window.location.href = '{{ route("admin.test-assignments.export", $testAssignment) }}';
    }
</script>
@endpush

@endsection