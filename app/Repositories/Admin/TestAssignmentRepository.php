<?php

namespace App\Repositories\Admin;

use App\Models\TestAssignment;

class TestAssignmentRepository
{
    public function filter($request)
    {
        return TestAssignment::with(['group.faculty', 'subject', 'language'])
            ->withCount([
                'testResults',
                'testResults as completed_count' => function ($query) {
                    $query->where('status', 'completed');
                },
                'testResults as failed_count' => function ($query) {
                    $query->where('status', 'completed')
                        ->whereRaw('(correct_answers * 100 / total_questions) < 60');
                }
            ])
            ->when($request->language_id, fn($q) => $q->where('language_id', $request->language_id))
            ->when($request->group_id, fn($q) => $q->where('group_id', $request->group_id))
            ->when($request->subject_id, fn($q) => $q->where('subject_id', $request->subject_id))
            ->when($request->status, function ($query) use ($request) {
                switch ($request->status) {
                    case 'scheduled':
                        $query->where('start_time', '>', now());
                        break;
                    case 'active':
                        $query->where('start_time', '<=', now())
                            ->where('end_time', '>=', now())
                            ->where('is_active', true);
                        break;
                    case 'completed':
                        $query->where('end_time', '<', now());
                        break;
                    case 'inactive':
                        $query->where('is_active', false);
                        break;
                }
            })
            ->latest()
            ->paginate(15)
            ->appends($request->query());
    }

    public function delete(TestAssignment $assignment): bool
    {
        return $assignment->delete();
    }

    public function hasCompletedResults(TestAssignment $assignment): bool
    {
        return $assignment->testResults()
            ->where('status', 'completed')
            ->exists();
    }

    public function find($id): TestAssignment
    {
        return TestAssignment::findOrFail($id);
    }

    public function update(TestAssignment $assignment, array $data): bool
    {
        return $assignment->update($data);
    }
}
