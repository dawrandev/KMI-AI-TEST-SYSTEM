@extends('layouts.admin.main')
@vite([
'resources/css/admin/questions/create.css', 'resources/js/admin/questions/edit.js'
])
@section('title', __('Edit Question and Answers'))

@push('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.css">
<style>
    .question-type-badge {
        font-size: 0.9rem;
        padding: 0.5rem 1rem;
    }

    .matching-container {
        border: 2px solid #e9ecef;
        border-radius: 8px;
        padding: 1.5rem;
        background: #f8f9fa;
    }

    .matching-side {
        border: 1px solid #dee2e6;
        border-radius: 6px;
        padding: 1rem;
        background: white;
    }

    .matching-item {
        background: white;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        padding: 0.75rem;
        margin-bottom: 0.5rem;
    }

    .sequence-item {
        background: white;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        padding: 0.75rem;
        margin-bottom: 0.5rem;
    }

    .answer-row {
        background: white;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        padding: 0.75rem;
        margin-bottom: 0.75rem;
    }

    .math-preview {
        min-height: 50px;
        padding: 1rem;
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        margin-top: 0.5rem;
    }

    .key-badge {
        width: 35px;
        height: 35px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-weight: bold;
    }

    .math-editor-container {
        position: relative;
    }

    .math-toolbar {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        padding: 0.5rem;
        margin-bottom: 0.5rem;
        display: flex;
        flex-wrap: wrap;
        gap: 0.25rem;
    }

    .math-btn {
        padding: 0.25rem 0.5rem;
        border: 1px solid #dee2e6;
        background: white;
        border-radius: 3px;
        cursor: pointer;
        font-size: 0.9rem;
        transition: all 0.2s;
    }

    .math-btn:hover {
        background: #e9ecef;
        border-color: #adb5bd;
    }

    .math-btn-group {
        display: flex;
        gap: 0.25rem;
        margin-right: 0.5rem;
    }

    .math-mode-switch {
        margin-left: auto;
    }

    .raw-latex-view {
        font-family: 'Courier New', monospace;
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        padding: 0.5rem;
        border-radius: 4px;
        margin-top: 0.5rem;
        font-size: 0.85rem;
    }
</style>
@endpush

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
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">
                            <i class="icofont icofont-edit me-2"></i>
                            {{__('Edit Question')}}
                        </h4>
                        <span class="question-type-badge badge bg-light text-primary">
                            {{ __(ucfirst(str_replace('_', ' ', $question->type))) }}
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <form id="questionForm" action="{{ route('admin.questions.update', $question->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <input type="hidden" name="type" value="{{ $question->type }}">

                        <!-- Image Upload Section -->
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
                                                <span class="file-name">{{__('Current image')}}</span>
                                                <span class="file-size text-muted">{{__('Existing')}}</span>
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
                                <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Question Text with Math Editor -->
                        <div class="mb-4 math-editor-container">
                            <label class="form-label fw-bold">
                                {{ __('Question Text') }}
                            </label>

                            <!-- Math Toolbar -->
                            <div class="math-toolbar">
                                <div class="math-btn-group">
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '\\\\frac{}{}')" title="Fraction">
                                        <i>a/b</i>
                                    </button>
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '^{}')" title="Superscript">
                                        x<sup>2</sup>
                                    </button>
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '_{}')" title="Subscript">
                                        x<sub>n</sub>
                                    </button>
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '\\\\sqrt{}')" title="Square root">
                                        √
                                    </button>
                                </div>

                                <div class="math-btn-group">
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '\\\\int')" title="Integral">∫</button>
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '\\\\sum')" title="Sum">∑</button>
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '\\\\lim')" title="Limit">lim</button>
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '\\\\prod')" title="Product">∏</button>
                                </div>

                                <div class="math-btn-group">
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '\\\\alpha')" title="Alpha">α</button>
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '\\\\beta')" title="Beta">β</button>
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '\\\\gamma')" title="Gamma">γ</button>
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '\\\\Delta')" title="Delta">Δ</button>
                                </div>

                                <div class="math-btn-group">
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '\\\\leq')" title="Less or equal">≤</button>
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '\\\\geq')" title="Greater or equal">≥</button>
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '\\\\neq')" title="Not equal">≠</button>
                                    <button type="button" class="math-btn" onclick="insertMath('questionText', '\\\\approx')" title="Approximately">≈</button>
                                </div>

                                <div class="math-btn-group">
                                    <button type="button" class="math-btn" onclick="wrapMath('questionText', 'inline')" title="Inline math">
                                        \\( \\)
                                    </button>
                                    <button type="button" class="math-btn" onclick="wrapMath('questionText', 'display')" title="Display math">
                                        \\[ \\]
                                    </button>
                                </div>

                                <div class="math-mode-switch">
                                    <button type="button" class="math-btn" onclick="toggleRawLatex('questionText')" title="Toggle LaTeX view">
                                        <i class="icofont icofont-code"></i> LaTeX
                                    </button>
                                </div>
                            </div>

                            <textarea name="text" id="questionText" class="form-control" rows="5" required>{{ old('text', $question->text) }}</textarea>

                            <!-- Math Preview -->
                            <div class="math-preview" id="questionPreview">
                                <small class="text-muted">{{__('Preview')}}: </small>
                                <div id="questionMathPreview"></div>
                            </div>

                            @error('text')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Dynamic Content Based on Question Type -->
                        @switch($question->type)
                        @case('single_choice')
                        @include('partials.admin.questions.edit.single_choice')
                        @break

                        @case('multiple_choice')
                        @include('partials.admin.questions.edit.multiple_choice')
                        @break

                        @case('matching')
                        @include('partials.admin.questions.edit.matching')
                        @break

                        @case('sequence')
                        @include('partials.admin.questions.edit.sequence')
                        @break
                        @endswitch

                        <!-- Submit Buttons -->
                        <div class="text-end mt-4">
                            <button type="button" class="btn btn-secondary me-2" onclick="window.history.back()">
                                <i class="icofont icofont-arrow-left"></i> {{__('Cancel')}}
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="icofont icofont-save"></i> {{__('Update Question')}}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<!-- KaTeX for faster rendering -->
<script src="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/contrib/auto-render.min.js"></script>

<!-- MathJax as fallback -->
<script src="https://polyfill.io/v3/polyfill.min.js?features=es6"></script>
<script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>

<script>
    // MathJax Configuration
    MathJax = {
        tex: {
            inlineMath: [
                ['\\(', '\\)']
            ],
            displayMath: [
                ['\\[', '\\]']
            ]
        },
        startup: {
            ready: () => {
                MathJax.startup.defaultReady();
                console.log('MathJax is ready!');
            }
        }
    };

    // MathML to LaTeX Converter
    function mathMLToLaTeX(mathMLString) {
        // Remove MathML tags and convert to LaTeX
        let latex = mathMLString;

        // Remove opening and closing math tags
        latex = latex.replace(/<math[^>]*>/gi, '');
        latex = latex.replace(/<\/math>/gi, '');

        // Convert common MathML elements to LaTeX
        latex = latex.replace(/<mfrac><mrow>(.*?)<\/mrow><mrow>(.*?)<\/mrow><\/mfrac>/gi, '\\frac{$1}{$2}');
        latex = latex.replace(/<msup><mi>(.*?)<\/mi><mn>(.*?)<\/mn><\/msup>/gi, '$1^{$2}');
        latex = latex.replace(/<msub><mi>(.*?)<\/mi><mn>(.*?)<\/mn><\/msub>/gi, '$1_{$2}');
        latex = latex.replace(/<msqrt>(.*?)<\/msqrt>/gi, '\\sqrt{$1}');

        // Convert limit
        latex = latex.replace(/<msub><mrow><mi mathvariant="normal">lim<\/mi>.*?<\/mrow><mrow>(.*?)<\/mrow><\/msub>/gi, '\\lim_{$1}');

        // Remove remaining tags
        latex = latex.replace(/<mi[^>]*>(.*?)<\/mi>/gi, '$1');
        latex = latex.replace(/<mn[^>]*>(.*?)<\/mn>/gi, '$1');
        latex = latex.replace(/<mo[^>]*>(.*?)<\/mo>/gi, '$1');
        latex = latex.replace(/<mrow>(.*?)<\/mrow>/gi, '$1');

        // Clean up arrows and special symbols
        latex = latex.replace(/→/g, '\\rightarrow');
        latex = latex.replace(/−/g, '-');
        latex = latex.replace(/&#8289;/g, '');

        // Clean up parentheses
        latex = latex.replace(/\(([^)]+)\)/g, '($1)');

        // Wrap in LaTeX delimiters if not already wrapped
        if (!latex.includes('\\(') && !latex.includes('\\[')) {
            latex = '\\(' + latex.trim() + '\\)';
        }

        return latex;
    }

    // Clean text on page load
    document.addEventListener('DOMContentLoaded', function() {
        const questionText = document.getElementById('questionText');

        if (questionText && questionText.value) {
            let text = questionText.value;

            // Convert MathML to LaTeX if present
            if (text.includes('<math')) {
                text = mathMLToLaTeX(text);
                questionText.value = text;
            }

            // Update preview
            updateMathPreview(questionText, document.getElementById('questionMathPreview'));
        }
    });

    // Image Preview Handlers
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

    // Math Editor Functions
    window.insertMath = function(textareaId, mathSymbol) {
        const textarea = document.getElementById(textareaId);
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const text = textarea.value;

        // Find cursor position in braces
        const bracePos = mathSymbol.indexOf('{}');

        if (start !== end) {
            // If text is selected, wrap it
            const selectedText = text.substring(start, end);
            const newText = mathSymbol.replace('{}', selectedText);
            textarea.value = text.substring(0, start) + newText + text.substring(end);
        } else {
            // Just insert
            textarea.value = text.substring(0, start) + mathSymbol + text.substring(end);

            // Move cursor inside braces if present
            if (bracePos !== -1) {
                textarea.selectionStart = textarea.selectionEnd = start + bracePos + 1;
            }
        }

        textarea.focus();

        // Update preview
        const previewId = textareaId + 'Preview';
        const preview = document.getElementById(previewId) ||
            textarea.closest('.answer-row, .matching-item, .sequence-item')?.querySelector('.math-preview div') ||
            document.querySelector(`#${textareaId}MathPreview`);

        if (preview) {
            updateMathPreview(textarea, preview);
        }
    };

    window.wrapMath = function(textareaId, mode) {
        const textarea = document.getElementById(textareaId);
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const text = textarea.value;
        const selectedText = text.substring(start, end);

        let wrapped;
        if (mode === 'inline') {
            wrapped = '\\(' + selectedText + '\\)';
        } else {
            wrapped = '\\[' + selectedText + '\\]';
        }

        textarea.value = text.substring(0, start) + wrapped + text.substring(end);
        textarea.selectionStart = start + 2;
        textarea.selectionEnd = start + 2 + selectedText.length;
        textarea.focus();

        // Update preview
        const preview = document.getElementById(textareaId + 'MathPreview');
        if (preview) {
            updateMathPreview(textarea, preview);
        }
    };

    window.toggleRawLatex = function(textareaId) {
        const textarea = document.getElementById(textareaId);
        const container = textarea.closest('.math-editor-container');

        let rawView = container.querySelector('.raw-latex-view');

        if (rawView) {
            rawView.remove();
        } else {
            rawView = document.createElement('div');
            rawView.className = 'raw-latex-view';
            rawView.textContent = textarea.value;
            textarea.parentNode.insertBefore(rawView, textarea.nextSibling);
        }
    };

    // Math Preview Function
    window.updateMathPreview = function(inputElement, previewElement) {
        let text = inputElement.value;

        // Convert MathML to LaTeX if present
        if (text.includes('<math')) {
            text = mathMLToLaTeX(text);
            inputElement.value = text;
        }

        previewElement.textContent = text;

        if (window.MathJax) {
            MathJax.typesetPromise([previewElement]).catch((err) => console.log('MathJax error:', err));
        }
    };

    // Question Text Preview
    document.addEventListener('DOMContentLoaded', function() {
        const questionText = document.getElementById('questionText');
        const questionMathPreview = document.getElementById('questionMathPreview');

        if (questionText && questionMathPreview) {
            questionText.addEventListener('input', function() {
                updateMathPreview(questionText, questionMathPreview);
            });

            // Initial render
            if (window.MathJax) {
                setTimeout(() => {
                    MathJax.typesetPromise([questionMathPreview]);
                }, 500);
            }
        }
    });
</script>
@endpush

@endsection