@extends('layouts.admin.main')

@section('title', __('Questions Management'))

@push('css')
<link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/select2.css') }}">
@vite(['resources/css/admin/questions/index.css'])
@endpush

@section('content')
<x-admin.breadcrumb :title="__('Questions Management')">
    <a href="{{ route('admin.questions.create') }}" class="btn btn-primary">
        <i class="icofont icofont-plus"></i>
        {{__('Add New Question')}}
    </a>
</x-admin.breadcrumb>
<style>
    /* Question Cards Styling */
    .question-card {
        min-height: 220px;
        border: 1px solid #e3e6f0 !important;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1) !important;
        transition: all 0.3s ease !important;
    }

    .question-card:hover {
        transform: translateY(-3px) !important;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15) !important;
    }

    /* Language Selector */
    .language-selector .btn-check:checked+.btn-outline-primary {
        background-color: var(--bs-primary);
        border-color: var(--bs-primary);
        color: white;
    }

    .language-selector .btn {
        font-size: 0.9rem;
        padding: 0.5rem 1rem;
    }

    /* Search Input */
    #searchInput {
        border-right: 0;
    }

    #searchButton {
        border-left: 0;
        background-color: white !important;
        border-color: #ced4da;
    }

    /* Modal */
    .modal-dialog-scrollable .modal-body {
        max-height: 70vh;
    }

    /* Answer Items */
    .answer-item {
        transition: all 0.2s ease;
        border-radius: 0.375rem;
    }

    .answer-item:hover {
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .bg-success.bg-opacity-25 {
        background-color: rgba(25, 135, 84, 0.25) !important;
    }

    .border-success {
        border-color: #198754 !important;
    }

    .border-secondary {
        border-color: #6c757d !important;
    }

    .answer-item.correct {
        border-left: 4px solid var(--bs-success);
        background-color: rgba(var(--bs-success-rgb), 0.1);
    }

    .answer-item.incorrect {
        border-left: 4px solid var(--bs-secondary);
    }

    /* Card Text */
    .card-text {
        display: -webkit-box;
        -webkit-line-clamp: 4;
        -webkit-box-orient: vertical;
        overflow: hidden;
        font-size: 0.95rem !important;
        line-height: 1.5 !important;
    }

    /* Buttons */
    .view-question-btn,
    .btn-outline-warning,
    .btn-outline-danger {
        font-size: 0.875rem !important;
        padding: 0.5rem 0.75rem !important;
        min-height: 38px !important;
    }

    .question-card .card-body {
        padding: 1.25rem !important;
    }

    .badge {
        font-size: 0.85rem !important;
        padding: 0.5em 0.75em !important;
    }

    .d-flex.gap-2 .btn {
        font-size: 0.875rem !important;
        padding: 0.5rem 0.75rem !important;
    }

    .btn-outline-info:hover,
    .btn-outline-warning:hover,
    .btn-outline-danger:hover {
        transform: translateY(-1px) !important;
    }

    /* Modal Question Image */
    .modal-question-image {
        max-height: 300px;
        object-fit: cover;
        border-radius: 0.5rem;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    /* SweetAlert2 Custom Styling */
    .swal2-popup {
        font-family: inherit;
    }

    .swal2-title {
        font-size: 1.5rem;
        font-weight: 600;
    }

    .swal2-content {
        font-size: 1rem;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .language-selector .btn {
            font-size: 0.8rem;
            padding: 0.4rem 0.8rem;
        }

        .col-lg-3 {
            margin-bottom: 1rem;
        }

        .question-card {
            min-height: 200px;
        }
    }
</style>
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h4 class="mb-0">
                                <i class="icofont icofont-question-circle me-2"></i>
                                {{__('Questions List')}}
                                <span class="badge bg-light text-primary ms-2 fs-6">
                                    {{ $questions->total() }}
                                </span>
                            </h4>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group">
                                <input type="text"
                                    id="searchInput"
                                    class="form-control bg-white"
                                    placeholder="{{__('Search questions...')}}"
                                    value="{{ request('search') }}">
                                <button class="btn btn-light" type="button" id="searchButton">
                                    <i class="icofont icofont-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body pb-2">
                    <!-- Filters in one row -->
                    <div class="row g-3 align-items-end mb-4">
                        <!-- Language Filter -->
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label fw-bold">
                                <i class="icofont icofont-globe me-1"></i>
                                {{__('Language')}}
                            </label>
                            <select id="languageFilter" class="form-select">
                                <option value="">{{__('All Languages')}}</option>
                                @foreach(getLanguages() as $lang)
                                <option value="{{ $lang->id }}" {{ request('language_id') == $lang->id ? 'selected' : '' }}>
                                    {{ $lang->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Subject Filter -->
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label fw-bold">
                                <i class="icofont icofont-book me-1"></i>
                                {{__('Subject')}}
                            </label>
                            <select id="subjectFilter" class="form-select js-select2">
                                <option value="">{{__('All Subjects')}}</option>
                            </select>
                        </div>

                        <!-- Topic Filter -->
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label fw-bold">
                                <i class="icofont icofont-list me-1"></i>
                                {{__('Topic')}}
                            </label>
                            <select id="topicFilter" class="form-select js-select2">
                                <option value="">{{__('All Topics')}}</option>
                            </select>
                        </div>

                        <!-- Filter Actions -->
                        <div class="col-lg-3 col-md-6 d-flex gap-2">
                            <button type="button" id="applyFilters" class="btn btn-primary">
                                <i class="icofont icofont-filter me-1"></i>
                                {{__('Apply')}}
                            </button>
                            <button type="button" id="resetFilters" class="btn btn-outline-secondary">
                                <i class="icofont icofont-refresh me-1"></i>
                                {{__('Reset')}}
                            </button>
                        </div>
                    </div>

                    <!-- Questions Container -->
                    <div id="questionsContainer">
                        @if($questions->count() > 0)
                        <div class="row">
                            @foreach($questions as $index => $question)
                            <div class="col-lg-3 col-md-6 mb-4">
                                <div class="card h-100 border-0 shadow-sm question-card">
                                    @php
                                    $languages = getLanguages();
                                    $selectedLanguageId = request('language_id', $languages->first()->id);
                                    $translation = $question->translations->where('language_id', $selectedLanguageId)->first();
                                    $questionNumber = ($questions->currentPage() - 1) * $questions->perPage() + $index + 1;
                                    @endphp

                                    @if($question->image)
                                    <div class="position-relative">
                                        <img src="{{ asset('storage/questions/' . $question->image) }}"
                                            class="card-img-top"
                                            style="height: 150px; object-fit: cover;"
                                            alt="Question Image">
                                        <div class="position-absolute top-0 start-0 p-2">
                                            <span class="badge bg-dark bg-opacity-75 fs-6">
                                                #{{ $questionNumber }}
                                            </span>
                                        </div>
                                    </div>
                                    @endif

                                    <div class="card-body d-flex flex-column">
                                        <div class="mb-3 flex-grow-1">
                                            @if(!$question->image)
                                            <div class="mb-2">
                                                <span class="badge bg-primary fs-6">
                                                    #{{ $questionNumber }}
                                                </span>
                                            </div>
                                            @endif
                                            <p class="card-text text-muted mb-0">
                                                {{ $translation ? $translation->text : __('No translation available') }}
                                            </p>
                                        </div>

                                        <div class="mt-auto">
                                            <div class="d-flex gap-2">
                                                <button type="button"
                                                    class="btn btn-outline-info btn-sm flex-fill view-question-btn"
                                                    data-question-id="{{ $question->id }}"
                                                    data-language-id="{{ $selectedLanguageId }}">
                                                    <i class="icofont icofont-eye me-1"></i>
                                                </button>

                                                <a href="{{ route('admin.questions.edit', $question->id) }}"
                                                    class="btn btn-outline-warning btn-sm flex-fill">
                                                    <i class="icofont icofont-edit me-1"></i>
                                                </a>

                                                <button type="button"
                                                    class="btn btn-outline-danger btn-sm flex-fill delete-btn"
                                                    data-question-id="{{ $question->id }}">
                                                    <i class="icofont icofont-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-center mt-4">
                            {{ $questions->appends(request()->query())->links() }}
                        </div>
                        @else
                        <div class="text-center py-5">
                            <div class="mb-3">
                                <i class="icofont icofont-question-circle text-muted" style="font-size: 4rem;"></i>
                            </div>
                            <h5 class="text-muted">{{__('No questions found')}}</h5>
                            <p class="text-muted">{{__('Try adjusting your filters or create new questions')}}</p>
                            <a href="{{ route('admin.questions.create') }}" class="btn btn-primary">
                                <i class="icofont icofont-plus me-1"></i>
                                {{__('Create Question')}}
                            </a>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Question Details Modal -->
<div class="modal fade" id="questionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="icofont icofont-question-circle me-2"></i>
                    {{__('Question Details')}}
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="questionModalBody">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">{{__('Loading...')}}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/select2/select2.full.min.js') }}"></script>
<script src="{{ asset('assets/js/select2/select2-custom.js') }}"></script>
<script>
    window.translations = {
        attention: '{{ __("Attention!") }}',
        selectLanguage: '{{ __("Please select a language") }}',
        loading: '{{ __("Loading...") }}',
        errorLoading: '{{ __("Error loading questions") }}',
        errorLoadingDetails: '{{ __("Error loading question details") }}',
        question: '{{ __("Question") }}',
        noTranslation: '{{ __("No translation available") }}',
        answerOptions: '{{ __("Answer Options") }}',
        deleteQuestion: '{{ __("Delete Question") }}',
        deleteConfirmText: '{{ __("Are you sure you want to delete this question? This action cannot be undone!") }}',
        confirmDelete: '{{ __("Yes, delete it!") }}',
        cancel: '{{ __("Cancel") }}',
        deleting: '{{ __("Deleting...") }}',
        pleaseWait: '{{ __("Please wait") }}',
        deleted: '{{ __("Deleted!") }}',
        deleteSuccess: '{{ __("Question has been successfully deleted.") }}',
        error: '{{ __("Error!") }}',
        deleteError: '{{ __("An error occurred while deleting the question.") }}',
        serverError: '{{ __("An error occurred while connecting to the server.") }}'
    };

    $(document).ready(function() {
        // Initialize Select2
        $('.js-select2').select2({
            width: '100%'
        });

        // Load subjects by language
        $('#languageFilter').on('change', function() {
            let langId = $(this).val();
            const subjectSelect = $('#subjectFilter');
            const topicSelect = $('#topicFilter');

            // reset subject va topic
            subjectSelect.empty().append('<option value="">{{__("All Subjects")}}</option>').prop('disabled', true);
            topicSelect.empty().append('<option value="">{{__("All Topics")}}</option>').prop('disabled', true);

            if (!langId) {
                subjectSelect.prop('disabled', false);
                return;
            }

            // til tanlansa subjectni aktiv qilamiz
            subjectSelect.prop('disabled', false).empty().append('<option value="">{{__("Loading...")}}</option>');

            $.get("{{ route('admin.ajax.subjects.byLanguage', '') }}/" + langId, function(data) {
                subjectSelect.empty().append('<option value="">{{__("All Subjects")}}</option>');
                data.forEach(subject => {
                    let name = subject.translations[0]?.name ?? '{{__("No name")}}';
                    subjectSelect.append(`<option value="${subject.id}">${name}</option>`);
                });
            }).fail(function() {
                subjectSelect.empty().append('<option value="">{{__("All Subjects")}}</option>');
                alert('{{__("Error loading subjects")}}');
            });
        });

        // Load topics by subject
        $('#subjectFilter').on('change', function() {
            let subjectId = $(this).val();
            let langId = $('#languageFilter').val();
            const topicSelect = $('#topicFilter');

            // reset topic
            topicSelect.empty().append('<option value="">{{__("All Topics")}}</option>').prop('disabled', true);

            if (!subjectId) {
                topicSelect.prop('disabled', false);
                return;
            }

            // subject tanlansa topicni aktiv qilamiz
            topicSelect.prop('disabled', false).empty().append('<option value="">{{__("Loading...")}}</option>');

            $.get("{{ url('admin/ajax/topics/by-subject') }}/" + subjectId + "/" + langId, function(data) {
                topicSelect.empty().append('<option value="">{{__("All Topics")}}</option>');
                data.forEach(topic => {
                    let name = topic.translations[0]?.name ?? '{{__("No name")}}';
                    topicSelect.append(`<option value="${topic.id}">${name}</option>`);
                });
            }).fail(function() {
                topicSelect.empty().append('<option value="">{{__("All Topics")}}</option>');
                alert('{{__("Error loading topics")}}');
            });
        });

        // Apply Filters
        $('#applyFilters').on('click', function() {
            const params = new URLSearchParams();
            const langId = $('#languageFilter').val();
            const subjectId = $('#subjectFilter').val();
            const topicId = $('#topicFilter').val();
            const search = $('#searchInput').val();

            if (langId) params.append('language_id', langId);
            if (subjectId) params.append('subject_id', subjectId);
            if (topicId) params.append('topic_id', topicId);
            if (search) params.append('search', search);

            window.location.href = "{{ route('admin.questions.index') }}?" + params.toString();
        });

        // Reset Filters
        $('#resetFilters').on('click', function() {
            window.location.href = "{{ route('admin.questions.index') }}";
        });

        // Search on Enter
        $('#searchInput').on('keypress', function(e) {
            if (e.which === 13) $('#applyFilters').click();
        });

        $('#searchButton').on('click', function() {
            $('#applyFilters').click();
        });

        // View Question
        // View Question - ishlaydigan kod
        $(document).on('click', '.view-question-btn', function() {
            const questionId = $(this).data('question-id');
            const languageId = $(this).data('language-id');

            $('#questionModal').modal('show');
            $('#questionModalBody').html(`
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">${window.translations.loading}</span>
            </div>
        </div>
    `);

            $.get("{{ route('admin.questions.show', '') }}/" + questionId, {
                    language_id: languageId
                })
                .done(function(response) {
                    if (response.success) {
                        displayQuestionDetails(response.data);
                    } else {
                        $('#questionModalBody').html(`
                <div class="alert alert-danger">${response.message || window.translations.errorLoadingDetails}</div>
            `);
                    }
                })
                .fail(function(xhr) {
                    console.error('Error:', xhr);
                    $('#questionModalBody').html(`
            <div class="alert alert-danger">${window.translations.errorLoadingDetails}</div>
        `);
                });
        });

        function displayQuestionDetails(question) {
            let html = '';

            // Translation mavjudligini tekshirish
            if (!question.translation) {
                html = `<div class="alert alert-warning">${window.translations.noTranslation}</div>`;
                $('#questionModalBody').html(html);
                return;
            }

            // Rasm (Question modelidan)
            // Image yo'lini aniqlash kerak - siz qayerda saqlaysiz?

            // Savol matni
            html += `
        <div class="mb-4">
            <div class="d-flex align-items-center mb-3">
                <h6 class="text-primary mb-0 me-2">
                    <i class="icofont icofont-question-circle me-2"></i>
                    ${window.translations.question}
                </h6>
                <span class="badge bg-primary">
                    ${question.translation.language.name}
                </span>
            </div>
            <div class="p-3 bg-light rounded">
                <p class="mb-0 fs-6 text-dark fw-semibold">
                    ${question.translation.text}
                </p>
            </div>
        </div>
    `;

            // Javoblar
            if (question.answers && question.answers.length > 0) {
                html += `
            <div>
                <h6 class="text-success mb-3">
                    <i class="icofont icofont-ui-check me-2"></i>
                    ${window.translations.answerOptions}
                </h6>
        `;

                question.answers.forEach((answer, index) => {
                    const answerText = answer.translation ? answer.translation.text : window.translations.noTranslation;
                    const isCorrect = answer.is_correct;

                    html += `
                <div class="answer-item mb-3 p-3 rounded ${isCorrect ? 'correct bg-success bg-opacity-25 border-success' : 'incorrect bg-light border-secondary'}" style="border: 1px solid;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge ${isCorrect ? 'bg-success' : 'bg-secondary'}">
                            ${String.fromCharCode(65 + index)}
                        </span>
                        ${isCorrect ? '<i class="icofont icofont-check-circled text-success fs-5"></i>' : ''}
                    </div>
                    <p class="mb-0 text-dark">${answerText}</p>
                </div>
            `;
                });

                html += '</div>';
            }

            $('#questionModalBody').html(html);
        }

        // Delete Question
        $(document).on('click', '.delete-btn', function() {
            const questionId = $(this).data('question-id');

            if (confirm(window.translations.deleteConfirmText)) {
                $.ajax({
                    url: "{{ route('admin.questions.destroy', '') }}/" + questionId,
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function() {
                        location.reload();
                    },
                    error: function() {
                        alert(window.translations.deleteError);
                    }
                });
            }
        });
    });
</script>
@endpush