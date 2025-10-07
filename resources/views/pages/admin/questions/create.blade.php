@extends('layouts.admin.main')
@push('css')
<link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/select2.css') }}">
@endpush

@section('title', __('Add Question'))

@section('content')
<x-admin.breadcrumb :title="__('Add Question')">
    <a href="{{ route('admin.questions.index') }}" class="btn btn-secondary">
        <i class="icofont icofont-list"></i>
        {{ __('All Questions') }}
    </a>
</x-admin.breadcrumb>

<div class="container-fluid">
    <div class="row d-flex justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm rounded-3">
                <div class="card-body">
                    <form id="questionForm" enctype="multipart/form-data">
                        @csrf

                        <!-- Language Select -->
                        <div class="mb-3">
                            <label class="form-label">{{ __('Language') }} <span class="text-danger">*</span></label>
                            <select name="language_id" id="language" class="form-select">
                                <option value="">{{ __('Select Language') }}</option>
                                @foreach(getLanguages() as $lang)
                                <option value="{{ $lang->id }}">{{ $lang->name }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>

                        <!-- Subject Select2 -->
                        <div class="mb-3">
                            <label class="form-label">{{ __('Subject') }} <span class="text-danger">*</span></label>
                            <select name="subject_id" id="subject" class="form-select js-select2" disabled>
                                <option value="">{{ __('Select Subject') }}</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>

                        <!-- Topic Select2 -->
                        <div class="mb-3">
                            <label class="form-label">{{ __('Topic') }} <span class="text-danger">*</span></label>
                            <select name="topic_id" id="topic" class="form-select js-select2" disabled>
                                <option value="">{{ __('Select Topic') }}</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>

                        <!-- File Upload -->
                        <div class="mb-3">
                            <label class="form-label">{{ __('Upload File') }} <span class="text-danger">*</span></label>
                            <input type="file" name="file" id="file" class="form-control" accept=".docx,.html,.htm">
                            <small class="text-muted d-block mt-1">{{ __('Supported: .docx (Max: 10MB)') }}</small>
                            <div class="invalid-feedback"></div>
                        </div>

                        <!-- Progress Bar -->
                        <div class="mb-3 d-none" id="progressContainer">
                            <div class="progress">
                                <div class="progress-bar progress-bar-striped progress-bar-animated"
                                    role="progressbar" style="width: 0%">0%</div>
                            </div>
                        </div>

                        <!-- Submit -->
                        <div class="mt-4">
                            <button type="submit" class="btn btn-success" id="submitBtn">
                                <i class="icofont icofont-save"></i> {{ __('Upload Questions') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Result Modal -->
<div class="modal fade" id="resultModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Import Result') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="resultContent"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                <a href="{{ route('admin.questions.index') }}" class="btn btn-primary">{{ __('View Questions') }}</a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('assets/js/select2/select2-custom.js') }}"></script>
<script src="{{ asset('assets/js/select2/select2.full.min.js') }}"></script>

<script>
    $(document).ready(function() {
        // Init select2
        $('.js-select2').select2();

        // ---------------- LANGUAGE -> FACULTY ----------------
        $('#language').on('change', function() {
            let langId = $(this).val();

            // reset subject, topic, faculty, group
            $('#subject').empty().append('<option value="">{{ __("Select Subject") }}</option>').prop('disabled', true);
            $('#topic').empty().append('<option value="">{{ __("Select Topic") }}</option>').prop('disabled', true);
            $('#faculty').empty().append('<option value="">{{ __("Select Faculty") }}</option>').prop('disabled', true);
            $('#group').empty().append('<option value="">{{ __("Select Group") }}</option>').prop('disabled', true);

            if (!langId) return;

            // Faculty yuklash
            $('#faculty').prop('disabled', false).append('<option value="">{{ __("Loading...") }}</option>');

            $.get("{{ url('admin/ajax/faculties/by-language') }}/" + langId, function(data) {
                $('#faculty').empty().append('<option value="">{{ __("Select Faculty") }}</option>');
                data.forEach(faculty => {
                    let name = faculty.translations[0]?.name ?? '{{ __("No name") }}';
                    $('#faculty').append(`<option value="${faculty.id}">${name}</option>`);
                });
            });

            // Subject yuklash
            $('#subject').prop('disabled', false).append('<option value="">{{ __("Loading...") }}</option>');
            $.get("{{ route('admin.ajax.subjects.byLanguage', '') }}/" + langId, function(data) {
                $('#subject').empty().append('<option value="">{{ __("Select Subject") }}</option>');
                data.forEach(subject => {
                    let name = subject.translations[0]?.name ?? '{{ __("No name") }}';
                    $('#subject').append(`<option value="${subject.id}">${name}</option>`);
                });
            });
        });

        // ---------------- FACULTY -> GROUP ----------------
        $('#faculty').on('change', function() {
            let facultyId = $(this).val();

            $('#group').empty().append('<option value="">{{ __("Select Group") }}</option>').prop('disabled', true);

            if (!facultyId) return;

            $('#group').prop('disabled', false).append('<option value="">{{ __("Loading...") }}</option>');

            $.get("{{ url('admin/ajax/groups/by-faculty') }}/" + facultyId, function(data) {
                $('#group').empty().append('<option value="">{{ __("Select Group") }}</option>');
                data.forEach(group => {
                    $('#group').append(`<option value="${group.id}">${group.name}</option>`);
                });
            });
        });

        // ---------------- SUBJECT -> TOPIC ----------------
        $('#subject').on('change', function() {
            let subjectId = $(this).val();
            let langId = $('#language').val();

            $('#topic').empty().append('<option value="">{{ __("Select Topic") }}</option>').prop('disabled', true);

            if (!subjectId || !langId) return;

            $('#topic').prop('disabled', false).append('<option value="">{{ __("Loading...") }}</option>');

            $.get("{{ route('admin.ajax.topics.bySubjectAndLanguage') }}", {
                subject: subjectId,
                language: langId
            }, function(data) {
                $('#topic').empty().append('<option value="">{{ __("Select Topic") }}</option>');
                data.forEach(topic => {
                    let name = topic.translations[0]?.name ?? '{{ __("No name") }}';
                    $('#topic').append(`<option value="${topic.id}">${name}</option>`);
                });
            }).fail(function(xhr) {
                console.error("Error loading topics:", xhr.responseText);
                $('#topic').empty().append('<option value="">{{ __("Error loading topics") }}</option>');
            });
        });

        // Form submit
        $('#questionForm').on('submit', function(e) {
            e.preventDefault();

            // Clear previous errors
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').text('');

            let formData = new FormData(this);
            let submitBtn = $('#submitBtn');
            let progressContainer = $('#progressContainer');
            let progressBar = progressContainer.find('.progress-bar');

            // Disable submit button
            submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> {{ __("Uploading...") }}');
            progressContainer.removeClass('d-none');
            progressBar.css('width', '50%').text('50%');

            $.ajax({
                url: "{{ route('admin.questions.store') }}",
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    progressBar.css('width', '100%').text('100%').removeClass('progress-bar-animated');

                    setTimeout(function() {
                        showResultModal(response);
                        if (response.success && response.error_count === 0) {
                            $('#questionForm')[0].reset();
                            $('.js-select2').val(null).trigger('change');
                        }
                    }, 500);
                },
                error: function(xhr) {
                    progressBar.css('width', '100%').addClass('bg-danger').removeClass('progress-bar-animated');

                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;

                        // Show validation errors
                        $.each(errors, function(field, messages) {
                            let input = $('[name="' + field + '"]');
                            input.addClass('is-invalid');
                            input.siblings('.invalid-feedback').text(messages[0]);
                        });

                        // If there are question errors, show modal
                        if (xhr.responseJSON.error_count > 0) {
                            showResultModal(xhr.responseJSON);
                        }
                    } else {
                        alert('{{ __("Server error occurred") }}');
                    }
                },
                complete: function() {
                    submitBtn.prop('disabled', false).html('<i class="icofont icofont-save"></i> {{ __("Upload Questions") }}');
                    setTimeout(function() {
                        progressContainer.addClass('d-none');
                        progressBar.css('width', '0%').text('0%').removeClass('bg-danger').addClass('progress-bar-animated');
                    }, 2000);
                }
            });
        });

        // Show result modal
        function showResultModal(response) {
            let html = '';

            if (response.uploaded_count > 0) {
                html += `<div class="alert alert-success">
                <i class="icofont icofont-check-circled"></i> 
                <strong>${response.uploaded_count}</strong> {{ __('questions uploaded successfully') }}
            </div>`;
            }

            if (response.error_count > 0) {
                html += `<div class="alert alert-danger">
                <i class="icofont icofont-close-circled"></i> 
                <strong>${response.error_count}</strong> {{ __('questions with errors') }}
            </div>`;

                html += `<div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead>
                        <tr>
                            <th width="100">{{ __('Question #') }}</th>
                            <th>{{ __('Error') }}</th>
                        </tr>
                    </thead>
                    <tbody>`;

                response.errors.forEach(function(error) {
                    html += `<tr>
                    <td class="text-center"><strong>${error.line}</strong></td>
                    <td>${error.message}</td>
                </tr>`;
                });

                html += `</tbody></table></div>`;
                html += `<p class="text-muted mt-3"><i class="icofont icofont-info-circle"></i> {{ __('Please fix the file and upload again.') }}</p>`;
            }

            $('#resultContent').html(html);
            $('#resultModal').modal('show');
        }
    });
</script>
@endpush

@endsection