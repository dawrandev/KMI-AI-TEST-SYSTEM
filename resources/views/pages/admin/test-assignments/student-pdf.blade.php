<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>{{ __('Test Result') }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .info-table {
            width: 100%;
            margin-bottom: 20px;
        }

        .info-table td {
            padding: 5px;
        }

        .summary {
            background: #f5f5f5;
            padding: 15px;
            margin-bottom: 20px;
        }

        .question {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }

        .question-header {
            background: #e3f2fd;
            padding: 10px;
            margin-bottom: 10px;
        }

        .answer {
            padding: 8px;
            margin-bottom: 5px;
            border: 1px solid #ddd;
        }

        .correct {
            background: #c8e6c9;
            border-color: #4caf50;
        }

        .wrong {
            background: #ffcdd2;
            border-color: #f44336;
        }
    </style>
</head>

<body>
    <div class="header">
        <h2>{{ __('Test Result') }}</h2>
    </div>

    <!-- Student Information -->
    <table class="info-table">
        <tr>
            <td width="50%"><strong>{{ __('Student') }}:</strong> {{ $testResult->student->full_name }}</td>
        </tr>
        <tr>
            <td>
                <strong>{{ __('Group') }}:</strong>
                {{ $testAssignment->group?->name ?? __('No group') }}
            </td>
            <td>
                <strong>{{ __('Subject') }}:</strong>
                {{ $testAssignment->subject?->translations?->firstWhere('language_id', $testAssignment->language_id)?->name ?? __('No subject') }}
            </td>

        </tr>
    </table>

    <!-- Result -->
    <div class="summary">
        <strong>{{ __('Score') }}:</strong> {{ $testResult->score }}%
        ({{ $testResult->correct_answers }}/{{ $testResult->total_questions }})
    </div>

    <!-- Questions -->
    @foreach($studentAnswers as $index => $sa)
    <div class="question">
        <div class="question-header">
            <strong>{{ $index + 1 }}.</strong> {{ $sa->question->text }}
        </div>

        @foreach($sa->question->answers as $answer)
        @php
        $isStudent = $sa->answer_id == $answer->id;
        $isCorrect = $answer->is_correct;

        if ($isStudent && !$isCorrect) {
        // Student noto‘g‘ri javobni tanlagan — qizil
        $class = 'wrong';
        } elseif ($isCorrect) {
        // To‘g‘ri javob — yashil bo‘lsin (hatto student tanlamagan bo‘lsa ham)
        $class = 'correct';
        } else {
        $class = '';
        }
        @endphp

        <div class="answer {{ $class }}">
            {{ $answer->text }}
            @if($isStudent) ← {{ __('Student answer') }} @endif
            @if($isCorrect) ✓ {{ __('Correct answer') }} @endif
        </div>
        @endforeach

    </div>
    @endforeach
</body>

</html>