@extends('layouts.admin.main')

@section('title', __('Questions Management'))

@push('css')
<link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/select2.css') }}">
@vite(['resources/css/admin/questions/index.css'])
<style>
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

    .subject-card {
        transition: all 0.3s ease;
        cursor: pointer;
        border: 2px solid #e3e6f0;
        min-height: 150px;
    }

    .subject-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        border-color: var(--bs-primary);
    }

    .subject-card .subject-icon {
        font-size: 3rem;
        color: var(--bs-primary);
    }

    .questions-count {
        font-size: 1.5rem;
        font-weight: 600;
        color: var(--bs-success);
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
@endpush

@section('content')
<x-admin.breadcrumb :title="__('Questions Management')">
    <a href="{{ route('admin.questions.create') }}" class="btn btn-primary">
        <i class="icofont icofont-plus"></i>
        {{__('Add New Question')}}
    </a>
</x-admin.breadcrumb>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h4 class="mb-0">
                                <i class="icofont icofont-question-circle me-2"></i>
                                @if($showSubjects)
                                {{__('Select Subject')}}
                                @else
                                {{__('Questions List')}}
                                <span class="badge bg-light text-primary ms-2 fs-6">
                                    {{ $questions->total() }}
                                </span>
                                @endif
                            </h4>
                        </div>
                        <div class="col-md-6">
                            @if(!$showSubjects)
                            <div class="input-group">
                                <input type="text"
                                    id="searchInput"
                                    class="form-control bg-white"
                                    placeholder="{{__('Search questions...')}}"
                                    value="{{ request('search') }}">
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="card-body pb-2">
                    @if($showSubjects)
                    <!-- Fanlar sahifasi -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">
                                <i class="icofont icofont-globe me-1"></i>
                                {{__('Language')}}
                            </label>
                            <select id="languageFilterMain" class="form-select">
                                @foreach(getLanguages() as $lang)
                                <option value="{{ $lang->id }}" {{ request('language_id') == $lang->id ? 'selected' : '' }}>
                                    {{ $lang->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div id="subjectsContainer" class="row">
                        @include('partials.admin.questions.subjects_list', ['subjects' => $subjects])
                    </div>
                    @else
                    <!-- Savollar sahifasi -->
                    <div class="row g-3 align-items-end mb-4">
                        <!-- Language Filter -->
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label fw-bold">
                                <i class="icofont icofont-globe me-1"></i>
                                {{__('Language')}}
                            </label>
                            <select id="languageFilter" class="form-select">
                                @foreach(getLanguages() as $lang)
                                <option value="{{ $lang->id }}" {{ request('language_id') == $lang->id ? 'selected' : '' }}>
                                    {{ $lang->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Hidden Subject ID -->
                        <input type="hidden" id="subjectFilterHidden" value="{{ request('subject_id') }}">

                        <!-- Topic Filter -->
                        <div class="col-lg-3 col-md-4">
                            <label class="form-label fw-bold">
                                <i class="icofont icofont-list me-1"></i>
                                {{__('Topic')}}
                            </label>
                            <select id="topicFilter" class="form-select js-select2">
                                <option value="">{{__('All Topics')}}</option>
                            </select>
                        </div>

                        <!-- Actions -->
                        <div class="col-lg-3 col-md-4 d-flex gap-2">
                            <button type="button" id="applyFilters" class="btn btn-primary">
                                <i class="icofont icofont-filter me-1"></i>
                                {{__('Apply')}}
                            </button>
                            <button type="button" id="backToSubjects" class="btn btn-outline-secondary">
                                <i class="icofont icofont-arrow-left me-1"></i>
                                {{__('Back')}}
                            </button>
                        </div>
                    </div>

                    <!-- Questions Container -->
                    <div id="questionsContainer">
                        @include('partials.admin.questions.question_list', ['questions' => $questions])
                    </div>
                    @endif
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
        deleted: '{{ __("Deleted!") }}',
        deleteSuccess: '{{ __("Question has been successfully deleted.") }}',
        error: '{{ __("Error!") }}',
        deleteError: '{{ __("An error occurred while deleting the question.") }}'
    };

    // Fanlarni tanlash funksiyasi
    function selectSubject(subjectId) {
        const langId = $('#languageFilterMain').val();
        window.location.href = "{{ route('admin.questions.index') }}?subject_id=" + subjectId + "&language_id=" + langId;
    }

    $(document).ready(function() {
        $('.js-select2').select2({
            width: '100%'
        });

        @if($showSubjects)
        // Fanlar sahifasi uchun
        $('#languageFilterMain').on('change', function() {
            const langId = $(this).val();
            loadSubjects(langId);
        });

        function loadSubjects(langId) {
            $('#subjectsContainer').html('<div class="col-12 text-center py-5"><div class="spinner-border text-primary"></div></div>');

            $.get("{{ route('admin.ajax.subjects.byLanguage', '') }}/" + langId)
                .done(function(subjects) {
                    let html = '';
                    subjects.forEach(subject => {
                        const name = subject.translations[0]?.name ?? '{{__("No name")}}';
                        const count = subject.questions_count ?? 0;
                        html += `
                            <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                                <div class="card subject-card h-100" onclick="selectSubject(${subject.id})">
                                    <div class="card-body text-center d-flex flex-column justify-content-center">
                                        <div class="subject-icon mb-3">
                                            <i class="icofont icofont-book"></i>
                                        </div>
                                        <h5 class="card-title mb-2">${name}</h5>
                                        <div class="questions-count">${count} {{__('questions')}}</div>
                                    </div>
                                </div>
                            </div>
                        `;
                    });

                    if (subjects.length === 0) {
                        html = `
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <div class="mb-3">
                                        <i class="icofont icofont-book text-muted" style="font-size: 4rem;"></i>
                                    </div>
                                    <h5 class="text-muted">{{__('No subjects found')}}</h5>
                                </div>
                            </div>
                        `;
                    }

                    $('#subjectsContainer').html(html);
                })
                .fail(function() {
                    $('#subjectsContainer').html('<div class="col-12"><div class="alert alert-danger">{{__("Error loading subjects")}}</div></div>');
                });
        }
        @else
        // Savollar sahifasi uchun
        const subjectId = $('#subjectFilterHidden').val();
        const initialLangId = $('#languageFilter').val();

        if (subjectId) {
            loadTopics(subjectId, initialLangId);
        }

        $('#languageFilter').on('change', function() {
            const langId = $(this).val();
            loadTopics(subjectId, langId);
        });

        function loadTopics(subjectId, langId) {
            $('#topicFilter').prop('disabled', true).html('<option value="">{{__("Loading...")}}</option>');

            $.get("{{ route('admin.ajax.topics.bySubjectAndLanguage') }}", {
                    subject: subjectId,
                    language: langId
                })
                .done(function(data) {
                    $('#topicFilter').prop('disabled', false).html('<option value="">{{__("All Topics")}}</option>');
                    data.forEach(topic => {
                        const name = topic.translations[0]?.name ?? '{{__("No name")}}';
                        $('#topicFilter').append(`<option value="${topic.id}">${name}</option>`);
                    });
                })
                .fail(function() {
                    $('#topicFilter').prop('disabled', false).html('<option value="">{{__("All Topics")}}</option>');
                    alert('{{__("Error loading topics")}}');
                });
        }

        // Filtrlarni qo'llash
        $('#applyFilters').on('click', function() {
            const params = new URLSearchParams();
            const langId = $('#languageFilter').val();
            const topicId = $('#topicFilter').val();
            const search = $('#searchInput').val();

            if (langId) params.append('language_id', langId);
            if (subjectId) params.append('subject_id', subjectId);
            if (topicId) params.append('topic_id', topicId);
            if (search) params.append('search', search);

            window.location.href = "{{ route('admin.questions.index') }}?" + params.toString();
        });

        // Qidiruv
        $('#searchInput').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                $('#applyFilters').click();
            }
        });

        // Live search with AJAX
        let searchTimeout;
        $('#searchInput').on('keyup', function(e) {
            // Enter bosilsa, to'xtatish
            if (e.which === 13) {
                return;
            }

            clearTimeout(searchTimeout);
            const search = $(this).val();

            // 3 ta harf yoki bo'sh bo'lsa qidirish
            if (search.length >= 3 || search.length === 0) {
                searchTimeout = setTimeout(function() {
                    const params = {
                        search: search,
                        language_id: $('#languageFilter').val(),
                        subject_id: subjectId,
                        topic_id: $('#topicFilter').val()
                    };

                    // Loading state
                    $('#questionsContainer').html(`
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">{{__('Loading...')}}</span>
                            </div>
                            <p class="mt-2 text-muted">{{__('Searching...')}}</p>
                        </div>
                    `);

                    $.ajax({
                        url: "{{ route('admin.questions.index') }}",
                        type: "GET",
                        data: params,
                        dataType: 'html',
                        success: function(response) {
                            // Response to'g'ridan-to'g'ri question_list.blade.php dan keladi
                            $('#questionsContainer').html(response);

                            // MathJax render
                            if (window.MathJax) {
                                MathJax.typesetPromise();
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('AJAX Error:', error);
                            $('#questionsContainer').html(`
                                <div class="alert alert-danger">
                                    <i class="icofont icofont-warning me-2"></i>
                                    {{__('Error loading questions')}}
                                </div>
                            `);
                        }
                    });
                }, 500); // 500ms debounce
            }
        });
        @endif

        // Orqaga qaytish
        $('#backToSubjects').on('click', function() {
            window.location.href = "{{ route('admin.questions.index') }}";
        });

        // Savolni ko'rish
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

            $.get("{{ route('admin.questions.show', ':id') }}".replace(':id', questionId), {
                    language_id: languageId
                })
                .done(function(response) {
                    if (response.success) {
                        displayQuestionDetails(response.data);
                    } else {
                        $('#questionModalBody').html(`<div class="alert alert-danger">${response.message || window.translations.errorLoadingDetails}</div>`);
                    }
                })
                .fail(function() {
                    $('#questionModalBody').html(`<div class="alert alert-danger">${window.translations.errorLoadingDetails}</div>`);
                });
        });

        function displayQuestionDetails(question) {
            let html = `
                <div class="mb-4">
                    <div class="d-flex align-items-center mb-3">
                        <h6 class="text-primary mb-0 me-2">
                            <i class="icofont icofont-question-circle me-2"></i>
                            ${window.translations.question}
                        </h6>
                    </div>
                    <div class="p-3 bg-light rounded">
                        <p class="mb-0 fs-6 text-dark fw-semibold">
                            ${question.text ?? 'No text available'}
                        </p>
                    </div>
                </div>
            `;

            if (question.answers && question.answers.length > 0) {
                html += `
                    <div>
                        <h6 class="text-success mb-3">
                            <i class="icofont icofont-ui-check me-2"></i>
                            ${window.translations.answerOptions}
                        </h6>
                `;
                question.answers.forEach((answer, index) => {
                    const answerText = answer.text ?? 'No text available';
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

            // MathJax render
            if (window.MathJax) {
                MathJax.typesetPromise();
            }
        }

        // O'chirish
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