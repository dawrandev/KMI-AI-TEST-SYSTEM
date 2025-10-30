<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>{{ __('Test Result') }} - {{ $testResult->student->full_name }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #374151;
        }

        .container {
            width: 100%;
            max-width: 100%;
        }

        /* Header */
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding: 15px;
            background: #f3f4f6;
            border-bottom: 2px solid #3b82f6;
        }

        .header h1 {
            font-size: 18px;
            color: #1f2937;
            margin-bottom: 5px;
        }

        .header p {
            font-size: 11px;
            color: #6b7280;
        }

        /* Student Info */
        .student-info {
            margin-bottom: 20px;
            padding: 15px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
        }

        .info-row {
            display: table;
            width: 100%;
            margin-bottom: 8px;
        }

        .info-label {
            display: table-cell;
            width: 35%;
            font-weight: 600;
            color: #6b7280;
            font-size: 10px;
        }

        .info-value {
            display: table-cell;
            width: 65%;
            color: #1f2937;
            font-size: 10px;
        }

        /* Test Results Summary */
        .summary {
            margin-bottom: 20px;
            padding: 15px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
        }

        .summary-grid {
            display: table;
            width: 100%;
        }

        .summary-item {
            display: table-cell;
            width: 25%;
            text-align: center;
            padding: 8px;
        }

        .summary-label {
            font-size: 9px;
            color: #6b7280;
            margin-bottom: 4px;
        }

        .summary-value {
            font-size: 14px;
            font-weight: 700;
            color: #1f2937;
        }

        .summary-value.success {
            color: #10b981;
        }

        .summary-value.danger {
            color: #ef4444;
        }

        /* Questions */
        .question-card {
            page-break-inside: avoid;
            margin-bottom: 15px;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            background: #ffffff;
        }

        .question-header {
            padding: 8px 12px;
            background: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
        }

        .question-number {
            font-size: 10px;
            font-weight: 600;
            color: #6b7280;
        }

        .question-type {
            font-size: 9px;
            color: #9ca3af;
            margin-left: 8px;
        }

        .question-status {
            float: right;
            font-size: 9px;
            font-weight: 600;
        }

        .question-status.correct {
            color: #10b981;
        }

        .question-status.incorrect {
            color: #ef4444;
        }

        .question-body {
            padding: 12px;
        }

        .question-text {
            font-size: 11px;
            line-height: 1.5;
            color: #1f2937;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .question-image {
            text-align: center;
            margin: 10px 0;
        }

        .question-image img {
            max-width: 100%;
            max-height: 200px;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
        }

        /* Answer Options (Single/Multiple Choice) */
        .answer-option {
            display: table;
            width: 100%;
            padding: 6px 8px;
            margin-bottom: 4px;
            border: 1px solid #e5e7eb;
            border-radius: 3px;
            font-size: 10px;
        }

        .answer-option.correct {
            background: #f0fdf4;
            border-color: #d1fae5;
            border-left: 3px solid #10b981;
        }

        .answer-option.selected {
            background: #fff7ed;
            border-color: #fed7aa;
        }

        .answer-option.selected.correct {
            background: #f0fdf4;
            border-color: #d1fae5;
            border-left: 3px solid #10b981;
        }

        .answer-option.selected.incorrect {
            background: #fef2f2;
            border-color: #fecaca;
            border-left: 3px solid #ef4444;
        }

        .answer-marker {
            display: table-cell;
            width: 12px;
            color: #10b981;
            font-weight: 700;
            font-size: 11px;
        }

        .answer-letter {
            display: table-cell;
            width: 25px;
            color: #9ca3af;
            font-weight: 600;
        }

        .answer-text {
            display: table-cell;
            color: #374151;
        }

        .answer-icons {
            display: table-cell;
            width: 40px;
            text-align: right;
            font-size: 10px;
        }

        /* Matching */
        .matching-container {
            margin-top: 10px;
        }

        .matching-grid {
            display: table;
            width: 100%;
            margin-bottom: 10px;
        }

        .matching-column {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            padding: 0 5px;
        }

        .matching-title {
            font-size: 10px;
            font-weight: 600;
            margin-bottom: 6px;
            padding-bottom: 4px;
            border-bottom: 1px solid #e5e7eb;
        }

        .matching-title.left {
            color: #3b82f6;
        }

        .matching-title.right {
            color: #10b981;
        }

        .matching-item {
            padding: 5px 8px;
            margin-bottom: 4px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 3px;
            font-size: 9px;
        }

        .matching-item.left {
            border-left: 3px solid #3b82f6;
        }

        .matching-item.right {
            border-left: 3px solid #10b981;
        }

        .matching-key {
            font-weight: 700;
        }

        .matching-key.left {
            color: #3b82f6;
        }

        .matching-key.right {
            color: #10b981;
        }

        .matching-answers {
            margin-top: 10px;
        }

        .matching-answer-title {
            font-size: 9px;
            color: #6b7280;
            margin-bottom: 5px;
        }

        .matching-pair {
            display: table;
            width: 100%;
            padding: 5px 8px;
            margin-bottom: 3px;
            border: 1px solid #e5e7eb;
            border-radius: 3px;
            font-size: 9px;
        }

        .matching-pair.correct {
            background: #f0fdf4;
            border-color: #d1fae5;
        }

        .matching-pair.incorrect {
            background: #fef2f2;
            border-color: #fecaca;
        }

        .matching-pair-content {
            display: table-cell;
            color: #374151;
        }

        .matching-pair-icon {
            display: table-cell;
            width: 20px;
            text-align: right;
            font-size: 10px;
        }

        .correct-answer-box {
            padding: 8px;
            background: #f0fdf4;
            border: 1px solid #d1fae5;
            border-radius: 3px;
            margin-top: 8px;
        }

        .correct-answer-title {
            font-size: 9px;
            color: #10b981;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .correct-answer-content {
            font-size: 9px;
            color: #374151;
        }

        /* Sequence */
        .sequence-items-grid {
            display: table;
            width: 100%;
            margin-bottom: 10px;
        }

        .sequence-item-wrapper {
            display: table-cell;
            width: 50%;
            padding: 2px;
        }

        .sequence-item {
            padding: 5px 8px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-left: 2px solid #3b82f6;
            border-radius: 3px;
            font-size: 9px;
        }

        .sequence-number {
            color: #9ca3af;
            font-weight: 600;
        }

        .sequence-answers {
            margin-top: 10px;
        }

        .sequence-answer-row {
            margin-bottom: 8px;
        }

        .sequence-answer-title {
            font-size: 9px;
            color: #6b7280;
            margin-bottom: 5px;
        }

        .sequence-badges {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
        }

        .sequence-badge {
            display: inline-block;
            padding: 3px 8px;
            margin: 2px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: 600;
            color: white;
        }

        .sequence-badge.correct {
            background: #10b981;
        }

        .sequence-badge.incorrect {
            background: #ef4444;
        }

        .sequence-arrow {
            display: inline-block;
            margin: 0 4px;
            font-size: 9px;
        }

        /* Footer */
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 9px;
            color: #9ca3af;
        }

        /* Page break */
        @page {
            margin: 15mm;
        }

        .page-break {
            page-break-after: always;
        }

        /* Retake badge */
        .retake-badge {
            display: inline-block;
            padding: 3px 8px;
            background: #fef3c7;
            color: #92400e;
            border-radius: 3px;
            font-size: 9px;
            font-weight: 600;
            margin-left: 8px;
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>{{ __('Test Result') }}</h1>
            <p>{{ $testAssignment->subject->translations->firstWhere('language_id', $testAssignment->language_id)?->name ?? __('No subject') }}</p>
        </div>

        <!-- Student Information -->
        <div class="student-info">
            <div class="info-row">
                <div class="info-label">{{ __('Student') }}:</div>
                <div class="info-value">
                    <strong>{{ $testResult->student->full_name }}</strong>
                    @if($testAssignment->is_retake)
                    <span class="retake-badge">{{ __('RETAKE') }}</span>
                    @endif
                </div>
            </div>
            <div class="info-row">
                <div class="info-label">{{ __('Login') }}:</div>
                <div class="info-value">{{ $testResult->student->user->login }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">{{ __('Group') }}:</div>
                <div class="info-value">{{ $testAssignment->group->name }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">{{ __('Test Date') }}:</div>
                <div class="info-value">{{ $testAssignment->start_time->format('d.m.Y H:i') }}</div>
            </div>
        </div>

        <!-- Test Results Summary -->
        <div class="summary">
            <div class="summary-grid">
                <div class="summary-item">
                    <div class="summary-label">{{ __('Score') }}</div>
                    <div class="summary-value {{ $testResult->score >= 60 ? 'success' : 'danger' }}">
                        {{ $testResult->score }}%
                    </div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">{{ __('Grade') }}</div>
                    <div class="summary-value">
                        @if($testResult->grade)
                        {{ $testResult->grade }}
                        @else
                        {{ __('N/A') }}
                        @endif
                    </div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">{{ __('Correct Answers') }}</div>
                    <div class="summary-value">
                        {{ $testResult->correct_answers }}/{{ $testResult->total_questions }}
                    </div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">{{ __('Status') }}</div>
                    <div class="summary-value {{ $testResult->score >= 60 ? 'success' : 'danger' }}">
                        {{ $testResult->score >= 60 ? __('Passed') : __('Failed') }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Questions and Answers -->
        @foreach($studentAnswers as $index => $studentAnswer)
        @php
        $question = $studentAnswer->question;
        $isCorrect = $studentAnswer->is_correct;
        $partialScore = $studentAnswer->partial_score ?? 0;

        // Determine if multiple choice
        $isMultiple = false;
        if ($question->type === 'single_choice') {
        $correctCount = $question->answers->where('is_correct', true)->count();
        $isMultiple = $correctCount > 1;
        }
        @endphp

        <div class="question-card">
            <!-- Question Header -->
            <div class="question-header">
                <span class="question-number">№{{ $index + 1 }}</span>
                <span class="question-type">
                    @if($question->type === 'single_choice')
                    @if($isMultiple)
                    | {{ __('Multiple Choice') }}
                    @else
                    | {{ __('Single Choice') }}
                    @endif
                    @elseif($question->type === 'matching')
                    | {{ __('Matching') }}
                    @elseif($question->type === 'sequence')
                    | {{ __('Sequence') }}
                    @endif
                </span>
                <span class="question-status {{ $isCorrect ? 'correct' : 'incorrect' }}">
                    {{ $isCorrect ? '✓ ' . __('Correct') : '✗ ' . __('Incorrect') }}
                    @if($partialScore > 0 && $partialScore < 100)
                        ({{ $partialScore }}%)
                        @endif
                        </span>
            </div>

            <div class="question-body">
                <!-- Question Text -->
                <div class="question-text">
                    {!! $question->text !!}
                </div>

                <!-- Question Image -->
                @if($question->image)
                <div class="question-image">
                    <img src="{{ public_path('storage/questions/' . $question->image) }}" alt="Question image">
                </div>
                @endif

                <!-- SINGLE CHOICE OR MULTIPLE CHOICE -->
                @if($question->type === 'single_choice')
                @php
                $letters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
                $selectedIds = [];
                if ($isMultiple && $studentAnswer->answer_text) {
                $selectedIds = array_map('intval', explode(',', $studentAnswer->answer_text));
                }
                @endphp

                @foreach($question->answers as $answerIndex => $answer)
                @php
                $isSelected = $isMultiple
                ? in_array($answer->id, $selectedIds)
                : ($studentAnswer->answer_id == $answer->id);
                $isAnswerCorrect = $answer->is_correct;

                $class = '';
                if ($isSelected && $isAnswerCorrect) {
                $class = 'selected correct';
                } elseif ($isSelected && !$isAnswerCorrect) {
                $class = 'selected incorrect';
                } elseif (!$isSelected && $isAnswerCorrect) {
                $class = 'correct';
                }
                @endphp

                <div class="answer-option {{ $class }}">
                    @if($isAnswerCorrect)
                    <div class="answer-marker">*</div>
                    @endif
                    <div class="answer-letter">{{ $letters[$answerIndex] }}.</div>
                    <div class="answer-text">{!! $answer->text !!}</div>
                    <div class="answer-icons">
                        @if($isSelected)
                        <span style="color: #9ca3af;">→</span>
                        @endif
                        @if($isAnswerCorrect)
                        <span style="color: #10b981;">✓</span>
                        @endif
                        @if($isSelected && !$isAnswerCorrect)
                        <span style="color: #ef4444;">✗</span>
                        @endif
                    </div>
                </div>
                @endforeach
                @endif

                <!-- MATCHING TYPE -->
                @if($question->type === 'matching')
                @php
                $leftItems = $question->matchingPairs->where('side', 'left')->sortBy('order');
                $rightItems = $question->matchingPairs->where('side', 'right')->sortBy('order');
                @endphp

                <div class="matching-container">
                    <!-- Show left and right items -->
                    <div class="matching-grid">
                        <div class="matching-column">
                            <div class="matching-title left">{{ $question->left_items_title ?? __('Left Side') }}</div>
                            @foreach($leftItems as $item)
                            <div class="matching-item left">
                                <span class="matching-key left">{{ $item->key }}.</span>
                                {!! $item->text !!}
                            </div>
                            @endforeach
                        </div>
                        <div class="matching-column">
                            <div class="matching-title right">{{ $question->right_items_title ?? __('Right Side') }}</div>
                            @foreach($rightItems as $item)
                            <div class="matching-item right">
                                <span class="matching-key right">{{ $item->key }})</span>
                                {!! $item->text !!}
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="matching-answers">
                        <!-- Student Answer -->
                        @if(isset($studentAnswer->parsed_matching) && count($studentAnswer->parsed_matching) > 0)
                        <div class="matching-answer-title">{{ __('Student Answer') }}:</div>
                        @foreach($studentAnswer->parsed_matching as $left => $right)
                        @php
                        $isMatchCorrect = isset($studentAnswer->correct_matching[$left]) && $studentAnswer->correct_matching[$left] == $right;
                        @endphp
                        <div class="matching-pair {{ $isMatchCorrect ? 'correct' : 'incorrect' }}">
                            <div class="matching-pair-content">
                                {{ $left }} → {{ $right }}
                            </div>
                            <div class="matching-pair-icon">
                                {{ $isMatchCorrect ? '✓' : '✗' }}
                            </div>
                        </div>
                        @endforeach
                        @endif

                        <!-- Correct Answer -->
                        @if(isset($studentAnswer->correct_matching))
                        <div class="correct-answer-box">
                            <div class="correct-answer-title">{{ __('Correct Answer') }}:</div>
                            <div class="correct-answer-content">
                                @foreach($studentAnswer->correct_matching as $left => $right)
                                {{ $left }}-{{ $right }}{{ !$loop->last ? ', ' : '' }}
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                <!-- SEQUENCE TYPE -->
                @if($question->type === 'sequence')
                <div class="matching-container">
                    <!-- Show items to order -->
                    <div class="matching-answer-title">{{ __('Items to Order') }}:</div>
                    <div class="sequence-items-grid">
                        @foreach($question->answers as $seqItem)
                        <div class="sequence-item-wrapper">
                            <div class="sequence-item">
                                <span class="sequence-number">{{ $loop->iteration }}.</span>
                                {!! $seqItem->text !!}
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <div class="sequence-answers">
                        <!-- Student Sequence -->
                        @if(isset($studentAnswer->parsed_sequence_orders))
                        <div class="sequence-answer-row">
                            <div class="sequence-answer-title">{{ __('Student Sequence') }}:</div>
                            <div class="sequence-badges">
                                @foreach($studentAnswer->parsed_sequence_orders as $displayNumber)
                                <span class="sequence-badge {{ $isCorrect ? 'correct' : 'incorrect' }}">
                                    {{ $displayNumber }}
                                </span>
                                @if(!$loop->last)
                                <span class="sequence-arrow" style="color: {{ $isCorrect ? '#10b981' : '#ef4444' }};">→</span>
                                @endif
                                @endforeach
                            </div>
                        </div>
                        @endif

                        <!-- Correct Sequence -->
                        @if(isset($studentAnswer->correct_sequence))
                        <div class="sequence-answer-row">
                            <div class="correct-answer-box">
                                <div class="correct-answer-title">{{ __('Correct Sequence') }}:</div>
                                <div class="sequence-badges">
                                    @foreach($studentAnswer->correct_sequence as $order)
                                    <span class="sequence-badge correct">{{ $order }}</span>
                                    @if(!$loop->last)
                                    <span class="sequence-arrow" style="color: #10b981;">→</span>
                                    @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>
        @endforeach

        <!-- Footer -->
        <div class="footer">
            <p>{{ __('Generated on') }}: {{ now()->format('d.m.Y H:i') }}</p>
            <p>{{ config('app.name') }}</p>
        </div>
    </div>
</body>

</html>