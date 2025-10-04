<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Test Result</title>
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
        <h2>Тест натижаси</h2>
    </div>

    <!-- Студент маълумотлари -->
    <table class="info-table">
        <tr>
            <td width="50%"><strong>Студент:</strong> {{ $testResult->student->full_name }}</td>
            <td><strong>Логин:</strong> {{ $testResult->student->login }}</td>
        </tr>
        <tr>
            <td><strong>Гуруҳ:</strong> {{ $testAssignment->group->name }}</td>
            <td><strong>Фан:</strong> {{ $testAssignment->subject->translations->first()->name }}</td>
        </tr>
    </table>

    <!-- Натижа -->
    <div class="summary">
        <strong>Натижа:</strong> {{ $testResult->score }}%
        ({{ $testResult->correct_answers }}/{{ $testResult->total_questions }})
    </div>

    <!-- Саволлар -->
    @foreach($studentAnswers as $index => $sa)
    <div class="question">
        <div class="question-header">
            <strong>{{ $index + 1 }}.</strong> {{ $sa->question->translations->first()->text }}
        </div>

        @foreach($sa->question->answers as $answer)
        @php
        $isStudent = $sa->answer_id == $answer->id;
        $isCorrect = $answer->is_correct;
        $class = $isStudent && $isCorrect ? 'correct' : ($isStudent ? 'wrong' : '');
        @endphp
        <div class="answer {{ $class }}">
            {{ $answer->translations->first()->text }}
            @if($isStudent) ← Студент жавоби @endif
            @if($isCorrect) ✓ Тўғри @endif
        </div>
        @endforeach
    </div>
    @endforeach
</body>

</html>