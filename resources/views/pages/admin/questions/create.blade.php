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
        <div class="col-md-8 ">
            <div class="card shadow-sm rounded-3">
                <div class="card-body">
                    <form action="{{ route('admin.questions.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <!-- Language Select -->
                        <div class="mb-3">
                            <label class="form-label">{{ __('Language') }}</label>
                            <select name="language_id" id="language" class="form-select @error('language_id') is-invalid @enderror">
                                <option value="">{{ __('Select Language') }}</option>
                                @foreach(getLanguages() as $lang)
                                <option value="{{ $lang->id }}" {{ old('language_id') == $lang->id ? 'selected' : '' }}>
                                    {{ $lang->name }}
                                </option>
                                @endforeach
                            </select>
                            @error('language_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <!-- Subject Select2 -->
                        <div class="mb-3">
                            <label class="form-label">{{ __('Subject') }}</label>
                            <select name="subject_id" id="subject" class="form-select js-select2 @error('subject_id') is-invalid @enderror">
                                <option value="">{{ __('Select Subject') }}</option>
                            </select>
                            @error('subject_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <!-- Topic Select2 -->
                        <div class="mb-3">
                            <label class="form-label">{{ __('Topic') }}</label>
                            <select name="topic_id" id="topic" class="form-select js-select2 @error('topic_id') is-invalid @enderror">
                                <option value="">{{ __('Select Topic') }}</option>
                            </select>
                            @error('topic_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <!-- File Upload -->
                        <div class="mb-3">
                            <label class="form-label">{{ __('Upload File') }}</label>
                            <div class="input-group">
                                <label class="input-group-text btn btn-outline-primary" for="file">
                                    <i class="icofont icofont-upload"></i> {{ __('Choose File') }}
                                </label>
                                <input type="file" name="file" id="file" class="form-control d-none @error('file') is-invalid @enderror">
                            </div>
                            <small class="text-muted">{{ __('Supported:docx') }}</small>
                            @error('file') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <!-- Submit -->
                        <div class="mt-4">
                            <button type="submit" class="btn btn-success">
                                <i class="icofont icofont-save"></i> {{ __('Save Question') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('assets/js/select2/select2-custom.js') }}"></script>
<script src="{{ asset('assets/js/select2/select2.full.min.js') }}"></script>

<script>
    $(document).ready(function() {
        // init select2
        $('.js-select2').select2();

        // when language changes -> load subjects
        $('#language').on('change', function() {
            let langId = $(this).val();
            $('#subject').empty().append('<option value="">{{ __("Loading...") }}</option>');
            $('#topic').empty().append('<option value="">{{ __("Select Topic") }}</option>');

            $.get("{{ route('admin.ajax.subjects.byLanguage', '') }}/" + langId, function(data) {
                $('#subject').empty().append('<option value="">{{ __("Select Subject") }}</option>');
                data.forEach(subject => {
                    let name = subject.translations[0]?.name ?? '{{ __("No name") }}';
                    $('#subject').append(`<option value="${subject.id}">${name}</option>`);
                });
            });
        });

        // when subject changes -> load topics
        $('#subject').on('change', function() {
            let subjectId = $(this).val();
            let langId = $('#language').val();
            $('#topic').empty().append('<option value="">{{ __("Loading...") }}</option>');

            $.get("{{ route('admin.ajax.topics.bySubjectAndLanguage', ['subject' => 'SUBJECT_ID', 'language' => 'LANG_ID']) }}"
                .replace('SUBJECT_ID', subjectId).replace('LANG_ID', langId),
                function(data) {
                    $('#topic').empty().append('<option value="">{{ __("Select Topic") }}</option>');
                    data.forEach(topic => {
                        let name = topic.translations[0]?.name ?? '{{ __("No name") }}';
                        $('#topic').append(`<option value="${topic.id}">${name}</option>`);
                    });
                });
        });
    });
</script>
@endpush

@endsection