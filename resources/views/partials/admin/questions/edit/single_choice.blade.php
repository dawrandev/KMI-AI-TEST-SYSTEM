<!-- Single Choice Answers Section -->
<script>
    console.log('=== SCRIPT LOADED ===');
    console.log('jQuery:', typeof $);
    console.log('jQuery version:', $.fn.jquery);

    $(document).ready(function() {
        console.log('Document ready');
        console.log('Form exists:', $('#fileEditForm').length);
        console.log('Submit button:', $('#fileEditSubmit').length);

        // Manual test
        $('#fileEditSubmit').on('click', function(e) {
            console.log('Submit button clicked!');
        });
    });
</script>
<div class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="text-primary">
            <i class="ti ti-list me-2"></i>{{ __('Answer Options') }}
        </h5>
        <div class="btn-group">
            <button type="button" class="btn btn-success btn-sm" id="addAnswerBtn">
                <i class="icofont icofont-plus me-1"></i> {{ __('Add Answer') }}
            </button>
            <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#fileEditModal">
                <i class="icofont icofont-file-document me-1"></i> {{ __('Edit via File') }}
            </button>
        </div>
    </div>

    <div id="answersContainer">
        @foreach($question->answers as $i => $answer)
        <div class="answer-row mb-3" data-index="{{ $i }}">
            <div class="d-flex align-items-start gap-3">
                <!-- Correct Radio -->
                <div class="form-check mt-2">
                    <input class="form-check-input correct-radio"
                        type="radio"
                        name="correct_answer"
                        value="{{ $i }}"
                        id="correct_{{ $i }}"
                        {{ $answer->is_correct ? 'checked' : '' }}>
                    <label class="form-check-label" for="correct_{{ $i }}">
                        <span class="key-badge bg-primary text-white">{{ chr(65 + $i) }}</span>
                    </label>
                </div>

                <!-- Answer Text -->
                <div class="flex-grow-1">
                    <textarea name="answers[{{ $i }}][text]"
                        id="answer_{{ $i }}"
                        class="form-control answer-text-input"
                        rows="2"
                        placeholder="{{ __('Answer text') }}"
                        required>{{ old("answers.$i.text", $answer->text) }}</textarea>

                    <input type="hidden" name="answers[{{ $i }}][id]" value="{{ $answer->id }}">
                </div>

                <!-- Remove Button -->
                <button type="button" class="btn btn-danger btn-sm remove-answer-btn mt-2">
                    <i class="icofont icofont-trash"></i>
                </button>
            </div>
        </div>
        @endforeach
    </div>

    @error('answers')
    <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
    @error('correct_answer')
    <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
</div>

<!-- Answer Template -->
<template id="answer-template">
    <div class="answer-row mb-3" data-index="{index}">
        <div class="d-flex align-items-start gap-3">
            <div class="form-check mt-2">
                <input class="form-check-input correct-radio"
                    type="radio"
                    name="correct_answer"
                    value="{index}"
                    id="correct_{index}">
                <label class="form-check-label" for="correct_{index}">
                    <span class="key-badge bg-primary text-white">{letter}</span>
                </label>
            </div>
            <div class="flex-grow-1">
                <textarea name="answers[{index}][text]"
                    id="answer_{index}"
                    class="form-control answer-text-input"
                    rows="2"
                    placeholder="{{ __('Answer text') }}"
                    required></textarea>

                <input type="hidden" name="answers[{index}][id]" value="">
            </div>
            <button type="button" class="btn btn-danger btn-sm remove-answer-btn mt-2">
                <i class="icofont icofont-trash"></i>
            </button>
        </div>
    </div>
</template>

<!-- File Edit Modal -->
<div class="modal fade" id="fileEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="icofont icofont-file-document me-2"></i>
                    {{ __('Edit Question via File Upload') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="fileEditForm" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="question_id" value="{{ $question->id }}">

                    <div class="alert alert-info">
                        <i class="icofont icofont-info-circle me-2"></i>
                        <strong>{{ __('Instructions') }}:</strong>
                        <ul class="mb-0 mt-2">
                            <li>{{ __('Upload a .docx file containing the corrected version of this question') }}</li>
                            <li>{{ __('The file should contain only ONE question') }}</li>
                            <li>{{ __('The question and answers will be replaced with the file content') }}</li>
                            <li>{{ __('Question ID will remain the same') }}</li>
                        </ul>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            <i class="icofont icofont-upload me-1"></i>
                            {{ __('Select File') }} <span class="text-danger">*</span>
                        </label>
                        <input type="file"
                            name="file"
                            id="editFile"
                            class="form-control"
                            accept=".docx"
                            required>
                        <small class="text-muted">{{ __('Only .docx files (Max: 5MB)') }}</small>
                        <div class="invalid-feedback"></div>
                    </div>

                    <!-- Current Question Preview -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">{{ __('Current Question') }}:</label>
                        <div class="card bg-light">
                            <div class="card-body">
                                <p class="mb-2"><strong>{{ __('Text') }}:</strong> {{ $question->text }}</p>
                                <p class="mb-0"><strong>{{ __('Answers') }}:</strong></p>
                                <ul class="mb-0">
                                    @foreach($question->answers as $i => $answer)
                                    <li class="{{ $answer->is_correct ? 'text-success fw-bold' : '' }}">
                                        {{ chr(65 + $i) }}) {{ $answer->text }}
                                        @if($answer->is_correct)
                                        <i class="icofont icofont-check-circled text-success"></i>
                                        @endif
                                    </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="mb-3 d-none" id="fileEditProgress">
                        <div class="progress">
                            <div class="progress-bar progress-bar-striped progress-bar-animated"
                                role="progressbar"
                                style="width: 0%">0%</div>
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="icofont icofont-close"></i> {{ __('Cancel') }}
                        </button>
                        <button type="submit" class="btn btn-warning" id="fileEditSubmit">
                            <i class="icofont icofont-upload"></i> {{ __('Upload and Replace') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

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

                const badge = row.querySelector('.key-badge');
                if (badge) badge.textContent = String.fromCharCode(65 + i);

                const radio = row.querySelector('.correct-radio');
                if (radio) {
                    radio.value = i;
                    radio.id = 'correct_' + i;
                    radio.name = 'correct_answer';
                }

                const label = row.querySelector('.form-check-label');
                if (label) label.setAttribute('for', 'correct_' + i);

                const textInput = row.querySelector('textarea');
                if (textInput) {
                    textInput.name = `answers[${i}][text]`;
                    textInput.id = 'answer_' + i;
                }

                const hiddenId = row.querySelector('input[type="hidden"]');
                if (hiddenId) {
                    hiddenId.name = `answers[${i}][id]`;
                }
            });
            index = rows.length;
        }

        function addAnswer() {
            const letter = String.fromCharCode(65 + index);
            const html = answerTemplate
                .replaceAll('{index}', index)
                .replaceAll('{letter}', letter);

            const wrapper = document.createElement('div');
            wrapper.innerHTML = html;
            const node = wrapper.firstElementChild;

            answersContainer.appendChild(node);
            reindex();
        }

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

        document.addEventListener('DOMContentLoaded', function() {
            const total = answersContainer.querySelectorAll('.answer-row').length;
            if (total === 0) {
                addAnswer();
                addAnswer();
            } else if (total === 1) {
                addAnswer();
            }
        });

        // File Edit Form Submit
        $('#fileEditForm').on('submit', function(e) {
            e.preventDefault();

            let formData = new FormData(this);
            let submitBtn = $('#fileEditSubmit');
            let progressContainer = $('#fileEditProgress');
            let progressBar = progressContainer.find('.progress-bar');
            let fileInput = $('#editFile');

            // Validate file
            if (!fileInput[0].files.length) {
                alert('{{ __("Please select a file") }}');
                return;
            }

            // Log request
            console.log('=== FILE EDIT UPLOAD STARTED ===');
            console.log('Question ID:', formData.get('question_id'));
            console.log('File:', fileInput[0].files[0].name);

            submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> {{ __("Uploading...") }}');
            progressContainer.removeClass('d-none');
            progressBar.css('width', '30%').text('30%');

            $.ajax({
                url: "{{ route('admin.questions.updateViaFile') }}",
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                xhr: function() {
                    var xhr = new window.XMLHttpRequest();
                    xhr.upload.addEventListener("progress", function(evt) {
                        if (evt.lengthComputable) {
                            var percentComplete = evt.loaded / evt.total * 100;
                            progressBar.css('width', percentComplete + '%').text(Math.round(percentComplete) + '%');
                        }
                    }, false);
                    return xhr;
                },
                success: function(response) {
                    console.log('=== UPLOAD SUCCESS ===');
                    console.log('Response:', response);

                    progressBar.css('width', '100%').text('100%').removeClass('progress-bar-animated');

                    if (response.success) {
                        // Show success message
                        alert('{{ __("Question updated successfully!") }}');

                        // Reload page after short delay
                        setTimeout(function() {
                            location.reload();
                        }, 500);
                    } else {
                        alert('{{ __("Error") }}: ' + (response.message || '{{ __("Unknown error") }}'));
                        progressBar.addClass('bg-danger');
                    }
                },
                error: function(xhr, status, error) {
                    console.log('=== UPLOAD ERROR ===');
                    console.log('Status:', status);
                    console.log('Error:', error);
                    console.log('Response:', xhr.responseText);

                    progressBar.css('width', '100%').addClass('bg-danger').removeClass('progress-bar-animated');

                    let errorMsg = '{{ __("Error uploading file") }}';

                    if (xhr.responseJSON) {
                        if (xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }

                        if (xhr.responseJSON.errors) {
                            let errors = xhr.responseJSON.errors;
                            errorMsg += '\n\n';
                            for (let field in errors) {
                                errorMsg += errors[field].join('\n') + '\n';
                            }
                        }

                        console.log('Error details:', xhr.responseJSON);
                    }

                    alert(errorMsg);
                },
                complete: function() {
                    console.log('=== UPLOAD COMPLETE ===');

                    submitBtn.prop('disabled', false).html('<i class="icofont icofont-upload"></i> {{ __("Upload and Replace") }}');

                    setTimeout(function() {
                        progressContainer.addClass('d-none');
                        progressBar.css('width', '0%').text('0%').removeClass('bg-danger').addClass('progress-bar-animated');
                    }, 3000);
                }
            });
        });

        // File input change event - validate file type
        $('#editFile').on('change', function() {
            let file = this.files[0];
            if (file) {
                console.log('File selected:', file.name, 'Size:', file.size);

                if (!file.name.endsWith('.docx')) {
                    alert('{{ __("Only .docx files are allowed") }}');
                    $(this).val('');
                    return;
                }

                if (file.size > 5 * 1024 * 1024) { // 5MB
                    alert('{{ __("File size must not exceed 5MB") }}');
                    $(this).val('');
                    return;
                }
            }
        });
    })();
</script>
@endpush