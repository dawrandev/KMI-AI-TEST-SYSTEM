<!-- Single Choice Answers Section -->
<div class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="text-primary">
            <i class="ti ti-list me-2"></i>{{ __('Answer Options') }}
        </h5>
        <button type="button" class="btn btn-success btn-sm" id="addAnswerBtn">
            <i class="icofont icofont-plus me-1"></i> {{ __('Add Answer') }}
        </button>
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

                <!-- Answer Text with Math Support -->
                <div class="flex-grow-1">
                    <!-- Math Toolbar for Answer -->
                    <div class="math-toolbar" style="margin-bottom: 0.5rem;">
                        <button type="button" class="math-btn" onclick="insertMathToAnswer({{ $i }}, '\\\\frac{}{}')" title="Fraction">a/b</button>
                        <button type="button" class="math-btn" onclick="insertMathToAnswer({{ $i }}, '^{}')" title="Power">x²</button>
                        <button type="button" class="math-btn" onclick="insertMathToAnswer({{ $i }}, '_{}')" title="Subscript">x₀</button>
                        <button type="button" class="math-btn" onclick="insertMathToAnswer({{ $i }}, '\\\\sqrt{}')" title="Root">√</button>
                        <button type="button" class="math-btn" onclick="insertMathToAnswer({{ $i }}, '\\\\(')" title="Inline math">\\(\\)</button>
                    </div>

                    <textarea name="answers[{{ $i }}][text]"
                        id="answer_{{ $i }}"
                        class="form-control answer-text-input"
                        rows="2"
                        placeholder="{{ __('Answer text (supports LaTeX)') }}"
                        required>{{ old("answers.$i.text", $answer->text) }}</textarea>

                    <!-- Math Preview -->
                    <div class="math-preview mt-2">
                        <small class="text-muted">{{__('Preview')}}: </small>
                        <div class="answer-math-preview" id="answer_preview_{{ $i }}">{{ $answer->text }}</div>
                    </div>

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
                <div class="math-toolbar" style="margin-bottom: 0.5rem;">
                    <button type="button" class="math-btn" onclick="insertMathToAnswer({index}, '\\\\frac{}{}')" title="Fraction">a/b</button>
                    <button type="button" class="math-btn" onclick="insertMathToAnswer({index}, '^{}')" title="Power">x²</button>
                    <button type="button" class="math-btn" onclick="insertMathToAnswer({index}, '_{}')" title="Subscript">x₀</button>
                    <button type="button" class="math-btn" onclick="insertMathToAnswer({index}, '\\\\sqrt{}')" title="Root">√</button>
                    <button type="button" class="math-btn" onclick="insertMathToAnswer({index}, '\\\\(')" title="Inline math">\\(\\)</button>
                </div>

                <textarea name="answers[{index}][text]"
                    id="answer_{index}"
                    class="form-control answer-text-input"
                    rows="2"
                    placeholder="{{ __('Answer text (supports LaTeX)') }}"
                    required></textarea>

                <div class="math-preview mt-2">
                    <small class="text-muted">{{__('Preview')}}: </small>
                    <div class="answer-math-preview" id="answer_preview_{index}"></div>
                </div>

                <input type="hidden" name="answers[{index}][id]" value="">
            </div>
            <button type="button" class="btn btn-danger btn-sm remove-answer-btn mt-2">
                <i class="icofont icofont-trash"></i>
            </button>
        </div>
    </div>
</template>

@push('scripts')
<script>
    // Helper function to insert math into specific answer
    window.insertMathToAnswer = function(index, mathSymbol) {
        const textarea = document.getElementById('answer_' + index);
        const preview = document.getElementById('answer_preview_' + index);

        if (!textarea) return;

        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const text = textarea.value;
        const bracePos = mathSymbol.indexOf('{}');

        if (mathSymbol === '\\(') {
            // Wrap selected text or insert empty inline math
            const selectedText = text.substring(start, end);
            const wrapped = '\\(' + selectedText + '\\)';
            textarea.value = text.substring(0, start) + wrapped + text.substring(end);
            textarea.selectionStart = start + 2;
            textarea.selectionEnd = start + 2 + selectedText.length;
        } else if (start !== end) {
            const selectedText = text.substring(start, end);
            const newText = mathSymbol.replace('{}', selectedText);
            textarea.value = text.substring(0, start) + newText + text.substring(end);
        } else {
            textarea.value = text.substring(0, start) + mathSymbol + text.substring(end);
            if (bracePos !== -1) {
                textarea.selectionStart = textarea.selectionEnd = start + bracePos + 1;
            }
        }

        textarea.focus();

        if (preview) {
            updateMathPreview(textarea, preview);
        }
    };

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
                    const oldId = textInput.id;
                    textInput.name = `answers[${i}][text]`;
                    textInput.id = 'answer_' + i;

                    // Update preview id
                    const preview = row.querySelector('.answer-math-preview');
                    if (preview) {
                        preview.id = 'answer_preview_' + i;
                    }

                    // Update toolbar buttons
                    const toolbarBtns = row.querySelectorAll('.math-toolbar .math-btn');
                    toolbarBtns.forEach(btn => {
                        const onclick = btn.getAttribute('onclick');
                        if (onclick) {
                            btn.setAttribute('onclick', onclick.replace(/\d+/, i));
                        }
                    });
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

            const textarea = node.querySelector('.answer-text-input');
            const preview = node.querySelector('.answer-math-preview');
            if (textarea && preview) {
                textarea.addEventListener('input', function() {
                    updateMathPreview(textarea, preview);
                });
            }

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

            const textareas = answersContainer.querySelectorAll('.answer-text-input');
            textareas.forEach((textarea) => {
                const preview = textarea.closest('.answer-row').querySelector('.answer-math-preview');
                if (preview) {
                    // Convert MathML to LaTeX on load
                    let text = textarea.value;
                    if (text.includes('<math')) {
                        text = mathMLToLaTeX(text);
                        textarea.value = text;
                    }

                    textarea.addEventListener('input', function() {
                        updateMathPreview(textarea, preview);
                    });

                    if (window.MathJax) {
                        setTimeout(() => {
                            MathJax.typesetPromise([preview]);
                        }, 500);
                    }
                }
            });
        });
    })();
</script>
@endpush