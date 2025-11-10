@extends('layouts.admin.main')
@push('css')
<link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/select2.css') }}">
@endpush

@section('title', __('Upload Students'))

@section('content')
<x-admin.breadcrumb :title="__('Upload Students')">
    <a href="#" class="btn btn-info me-2" data-bs-toggle="modal" data-bs-target="#formatGuideModal">
        <i class="icofont icofont-question-circle"></i>
        {{ __('Format Guide') }}
    </a>
    <a href="#" class="btn btn-success me-2" id="downloadTemplateBtn">
        <i class="icofont icofont-download"></i>
        {{ __('Download Template') }}
    </a>
</x-admin.breadcrumb>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">{{ __('Upload Students from Excel') }}</h5>
                </div>
                <div class="card-body">
                    <form id="uploadForm" enctype="multipart/form-data">
                        @csrf

                        <div class="row">
                            <!-- Faculty Select -->
                            <div class="col-md-6 mb-3">
                                <label for="faculty" class="form-label fw-bold">{{ __('Faculty') }} <span class="text-danger">*</span></label>
                                <select name="faculty_id" id="faculty" class="form-select js-select2">
                                    <option value="">{{ __('Select Faculty') }}</option>
                                    @foreach(getFaculties() as $faculty)
                                    <option value="{{ $faculty->id }}">
                                        {{ optional($faculty->translations->firstWhere('language_id', currentLanguageId()))->name }}
                                    </option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <!-- Group Select -->
                            <div class="col-md-6 mb-3">
                                <label for="group" class="form-label fw-bold">{{ __('Group') }} <span class="text-danger">*</span></label>
                                <select name="group_id" id="group" class="form-select js-select2" disabled>
                                    <option value="">{{ __('First select faculty') }}</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <!-- File Upload -->
                        <div class="mb-3">
                            <label for="file" class="form-label fw-bold">{{ __('Excel File') }} <span class="text-danger">*</span></label>
                            <input type="file" name="file" id="file" class="form-control" accept=".xlsx,.xls">
                            <small class="text-muted d-block mt-1">{{ __('Supported: .xlsx, .xls (Max: 5MB)') }}</small>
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
                        <div class="text-end pt-3 border-top">
                            <button type="reset" class="btn btn-outline-secondary me-2">
                                <i class="icofont icofont-refresh"></i>
                                {{ __('Reset') }}
                            </button>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="icofont icofont-upload"></i>
                                {{ __('Upload Students') }}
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
                <h5 class="modal-title">{{ __('Upload Result') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="resultContent"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                <a href="{{ route('admin.students.index') }}" class="btn btn-primary">{{ __('View Students') }}</a>
            </div>
        </div>
    </div>
</div>

<!-- Format Guide Modal -->
<div class="modal fade" id="formatGuideModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="icofont icofont-book-alt"></i>
                    {{ __('Excel Format Guide') }}
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="icofont icofont-info-circle"></i>
                    <strong>{{ __('Important') }}:</strong> {{ __('Excel file must contain the following columns in exact order') }}
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" width="60">#</th>
                                <th>{{ __('Column Name') }}</th>
                                <th>{{ __('Description') }}</th>
                                <th>{{ __('Example') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-center">1</td>
                                <td><strong>full_name</strong></td>
                                <td>{{ __('Student full name') }}</td>
                                <td><code>Sipatdinov Dawranbek Islamatdin uli</code></td>
                            </tr>
                            <tr>
                                <td class="text-center">2</td>
                                <td><strong>login</strong></td>
                                <td>{{ __('Unique login (letters and numbers)') }}</td>
                                <td><code>student001</code></td>
                            </tr>
                            <tr>
                                <td class="text-center">3</td>
                                <td><strong>password</strong></td>
                                <td>{{ __('Password (minimum 6 characters)') }}</td>
                                <td><code>password123</code></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <h6 class="text-primary mt-4 mb-3">
                    <i class="icofont icofont-check-circled"></i>
                    {{ __('Correct Format Example') }}:
                </h6>
                <div class="bg-light p-3 rounded">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-success">
                            <tr>
                                <th>full_name</th>
                                <th>login</th>
                                <th>password</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Sipatdinov Dawranbek Islamatdin uli</td>
                                <td>student001</td>
                                <td>pass123</td>
                            </tr>
                            <tr>
                                <td>Kayratdinov Islam Mirzabek uli</td>
                                <td>student002</td>
                                <td>pass456</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <h6 class="text-danger mt-4 mb-3">
                    <i class="icofont icofont-close-circled"></i>
                    {{ __('Common Errors') }}:
                </h6>
                <ul class="text-danger">
                    <li>{{ __('Empty cells in required columns') }}</li>
                    <li>{{ __('Duplicate login values') }}</li>
                    <li>{{ __('Password less than 8 characters') }}</li>
                    <li>{{ __('Wrong column names or order') }}</li>
                    <li>{{ __('Starting from row 2 (row 1 is header)') }}</li>
                </ul>

                <div class="alert alert-warning mt-3">
                    <i class="icofont icofont-light-bulb"></i>
                    <strong>{{ __('Tip') }}:</strong> {{ __('Download the template file and fill it with your data') }}
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="icofont icofont-close"></i>
                    {{ __('Close') }}
                </button>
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

        // Faculty -> Group
        $('#faculty').on('change', function() {
            const facultyId = $(this).val();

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

        // Download Template
        $('#downloadTemplateBtn').on('click', function(e) {
            e.preventDefault();
            window.location.href = "{{ route('admin.students.downloadTemplate') }}";
        });

        // Form Submit
        $('#uploadForm').on('submit', function(e) {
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
                url: "{{ route('admin.students.uploadExcel') }}",
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    progressBar.css('width', '100%').text('100%').removeClass('progress-bar-animated');

                    setTimeout(function() {
                        showResultModal(response);
                        if (response.success && response.error_count === 0) {
                            $('#uploadForm')[0].reset();
                            $('.js-select2').val(null).trigger('change');
                        }
                    }, 500);
                },
                error: function(xhr) {
                    progressBar.css('width', '100%').addClass('bg-danger').removeClass('progress-bar-animated');

                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;

                        $.each(errors, function(field, messages) {
                            let input = $('[name="' + field + '"]');
                            input.addClass('is-invalid');
                            input.siblings('.invalid-feedback').text(messages[0]);
                        });

                        if (xhr.responseJSON.error_count > 0) {
                            showResultModal(xhr.responseJSON);
                        }
                    } else {
                        alert('{{ __("Server error occurred") }}');
                    }
                },
                complete: function() {
                    submitBtn.prop('disabled', false).html('<i class="icofont icofont-upload"></i> {{ __("Upload Students") }}');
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
                    <strong>${response.uploaded_count}</strong> {{ __('students uploaded successfully') }}
                </div>`;
            }

            if (response.error_count > 0) {
                html += `<div class="alert alert-danger">
                    <i class="icofont icofont-close-circled"></i> 
                    <strong>${response.error_count}</strong> {{ __('students with errors') }}
                </div>`;

                html += `<div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th width="100">{{ __('Row #') }}</th>
                                <th>{{ __('Error') }}</th>
                            </tr>
                        </thead>
                        <tbody>`;

                response.errors.forEach(function(error) {
                    html += `<tr>
                        <td class="text-center"><strong>${error.row}</strong></td>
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