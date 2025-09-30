@extends('layouts.admin.main')
@vite([
'resources/css/admin/questions/create.css',
])
@section('title', __('Edit Question and Answers'))

@section('content')
<x-admin.breadcrumb :title="__('Edit Question and Answers')">
    <a href="{{ route('admin.questions.index') }}" class="btn btn-primary">
        <i class="icofont icofont-arrow-left"></i>
        {{__('Back to Questions')}}
    </a>
</x-admin.breadcrumb>

<div class="container-fluid questions-create">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="icofont icofont-edit me-2"></i>
                        {{__('Edit Question')}}
                    </h4>
                </div>
                <div class="card-body">
                    <form id="questionForm" action="{{ route('admin.questions.update', $question->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <!-- Image -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <label class="form-label fw-bold">
                                    <i class="icofont icofont-image me-2"></i>{{__('Question Image')}}
                                </label>

                                @php
                                $currentImage = $question->image;
                                @endphp

                                <div class="image-upload-container @if($currentImage) has-image @endif">
                                    <input type="file" id="imageInput" name="image" accept="image/*" style="display: none;">

                                    <button type="button" class="btn btn-outline-primary btn-upload" onclick="document.getElementById('imageInput').click()">
                                        <i class="icofont icofont-upload me-2"></i>
                                        @if($currentImage) {{__('Change Image')}} @else {{__('Select Image')}} @endif
                                    </button>

                                    @if($currentImage)
                                    <div id="currentImage" class="image-preview-container mt-3">
                                        <div class="preview-card">
                                            <img id="currentImg" src="{{ asset('storage/questions/' . $currentImage) }}" alt="Current Image" class="preview-image" style="max-height:120px; object-fit:cover;">
                                            <div class="preview-info">
                                                <span class="file-name">Joriy rasm</span>
                                                <span class="file-size text-muted">Mavjud</span>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-danger btn-remove" onclick="removeCurrentImage()">
                                                <i class="icofont icofont-close"></i>
                                            </button>
                                        </div>
                                    </div>
                                    @endif

                                    <div id="imagePreview" class="image-preview-container mt-3" style="display: none;">
                                        <div class="preview-card">
                                            <img id="previewImg" src="" alt="Preview" class="preview-image" style="max-height:120px; object-fit:cover;">
                                            <div class="preview-info">
                                                <span id="fileName" class="file-name"></span>
                                                <span id="fileSize" class="file-size text-muted"></span>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-danger btn-remove" onclick="removeImagePreview()">
                                                <i class="icofont icofont-close"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <input type="hidden" id="removeCurrentImage" name="remove_current_image" value="0">
                                </div>

                                @error('image')
                                <div class="text-danger small mt-1">
                                    {{ $message }}
                                </div>
                                @enderror
                            </div>
                        </div>

                        <!-- Question text -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">{{ __('Question Text') }}</label>
                            <textarea name="text" class="form-control" rows="3" required>{{ old('text', $question->text) }}</textarea>
                            @error('text')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Answers -->
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="text-primary">
                                    <i class="ti ti-list me-2"></i>{{ __('Answers') }}
                                </h5>
                                <button type="button" class="btn btn-success btn-sm" id="addAnswerBtn">
                                    <i class="icofont icofont-plus me-1"></i> {{ __('Add Answer') }}
                                </button>
                            </div>

                            <div id="answersContainer">
                                @foreach($question->answers as $i => $answer)
                                <div class="answer-row mb-2" data-index="{{ $i }}">
                                    <div class="d-flex align-items-center">
                                        <div class="form-check me-3">
                                            <input class="form-check-input correct-radio" type="radio" name="correct_answer" value="{{ $i }}" id="correct_{{ $i }}" {{ $answer->is_correct ? 'checked' : '' }}>
                                        </div>
                                        <div class="flex-grow-1">
                                            <input type="text" name="answers[{{ $i }}][text]" class="form-control" placeholder="Answer text" value="{{ old("answers.$i.text", $answer->text) }}" required>
                                            <input type="hidden" name="answers[{{ $i }}][id]" value="{{ $answer->id }}">
                                        </div>
                                        <button type="button" class="btn btn-danger btn-sm ms-2 remove-answer-btn">
                                            <i class="icofont icofont-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                @endforeach
                                @if($question->answers->count() < 2)
                                    {{-- ensure at least 2 inputs --}}
                                    <script>document.addEventListener('DOMContentLoaded', function(){ /* handled by JS below */ });</script>
                                    @endif
                            </div>

                            @error('answers')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                            @error('correct_answer')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="text-end">
                            <button type="button" class="btn btn-secondary me-2" onclick="window.history.back()">
                                <i class="icofont icofont-arrow-left"></i> {{__('Cancel')}}
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="icofont icofont-save"></i> {{__('Update')}}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Template for new answer --}}
<template id="answer-template">
    <div class="answer-row mb-2" data-index="{index}">
        <div class="d-flex align-items-center">
            <div class="form-check me-3">
                <input class="form-check-input correct-radio" type="radio" name="correct_answer" value="{index}" id="correct_{index}">
            </div>
            <div class="flex-grow-1">
                <input type="text" name="answers[{index}][text]" class="form-control" placeholder="Answer text" required>
                <input type="hidden" name="answers[{index}][id]" value="">
            </div>
            <button type="button" class="btn btn-danger btn-sm ms-2 remove-answer-btn">
                <i class="icofont icofont-trash"></i>
            </button>
        </div>
    </div>
</template>

@push('scripts')
<script>
    (function() {
        let answersContainer = document.getElementById('answersContainer');
        let addBtn = document.getElementById('addAnswerBtn');
        let answerTemplate = document.getElementById('answer-template').innerHTML;
        let index = answersContainer.querySelectorAll('.answer-row').length;

        function reindex() {
            const rows = answersContainer.querySelectorAll('.answer-row');
            rows.forEach((row, i) => {
                row.dataset.index = i;
                // update inputs names and radio values
                const radio = row.querySelector('.correct-radio');
                if (radio) {
                    radio.value = i;
                    radio.id = 'correct_' + i;
                    radio.name = 'correct_answer';
                }
                const textInput = row.querySelector('input[type="text"]');
                if (textInput) {
                    textInput.name = `answers[${i}][text]`;
                }
                const hiddenId = row.querySelector('input[type="hidden"]');
                if (hiddenId) {
                    hiddenId.name = `answers[${i}][id]`;
                }
            });
            index = rows.length;
        }

        function addAnswer(existing = null, isCorrect = false) {
            const html = answerTemplate.replaceAll('{index}', index);
            const wrapper = document.createElement('div');
            wrapper.innerHTML = html;
            const node = wrapper.firstElementChild;
            if (existing) {
                node.querySelector('input[type="text"]').value = existing.text || '';
                node.querySelector('input[type="hidden"]').value = existing.id || '';
                if (isCorrect) {
                    node.querySelector('.correct-radio').checked = true;
                }
            }
            answersContainer.appendChild(node);
            reindex();
        }

        // attach remove handler (event delegation)
        answersContainer.addEventListener('click', function(e) {
            if (e.target.closest('.remove-answer-btn')) {
                const row = e.target.closest('.answer-row');
                if (!row) return;
                const total = answersContainer.querySelectorAll('.answer-row').length;
                if (total <= 2) {
                    alert('{{ __("At least 2 answers are required") }}');
                    return;
                }
                row.remove();
                reindex();
            }
        });

        addBtn.addEventListener('click', function() {
            addAnswer();
        });

        // initial: if less than 2 answers, add blanks
        document.addEventListener('DOMContentLoaded', function() {
            const total = answersContainer.querySelectorAll('.answer-row').length;
            if (total === 0) {
                addAnswer();
                addAnswer();
            } else if (total === 1) {
                addAnswer();
            }
        });

        // image preview handlers
        const imageInput = document.getElementById('imageInput');
        const imagePreview = document.getElementById('imagePreview');
        const previewImg = document.getElementById('previewImg');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');
        const currentImage = document.getElementById('currentImage');
        const removeCurrentImageInput = document.getElementById('removeCurrentImage');

        if (imageInput) {
            imageInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = function(ev) {
                    previewImg.src = ev.target.result;
                    fileName.textContent = file.name;
                    fileSize.textContent = (file.size / 1024).toFixed(1) + ' KB';
                    imagePreview.style.display = 'block';
                    if (currentImage) currentImage.style.display = 'none';
                    removeCurrentImageInput.value = '0';
                };
                reader.readAsDataURL(file);
            });
        }

        window.removeImagePreview = function() {
            if (imageInput) imageInput.value = '';
            if (imagePreview) imagePreview.style.display = 'none';
            if (currentImage) currentImage.style.display = 'block';
            removeCurrentImageInput.value = '0';
        };

        window.removeCurrentImage = function() {
            if (currentImage) currentImage.style.display = 'none';
            removeCurrentImageInput.value = '1';
        };
    })();
</script>
@endpush

@endsection