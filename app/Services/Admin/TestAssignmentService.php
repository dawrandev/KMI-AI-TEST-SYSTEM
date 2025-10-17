<?php

namespace App\Services\Admin;

use App\Repositories\Admin\TestAssignmentRepository;
use Exception;
use Illuminate\Http\Request;

class TestAssignmentService
{
    public function __construct(protected TestAssignmentRepository $testAssignmentRepository)
    {
        //
    }

    public function getFilteredAssignments(Request $request)
    {
        return $this->testAssignmentRepository->filter($request);
    }

    public function delete($id): void
    {
        $assignment = $this->testAssignmentRepository->find($id);

        if ($this->testAssignmentRepository->hasCompletedResults($assignment)) {
            throw new Exception(__('Cannot delete a test with completed results.'));
        }

        $this->testAssignmentRepository->delete($assignment);
    }

    public function toggleStatus($id): string
    {
        $assignment = $this->testAssignmentRepository->find($id);

        $newStatus = !$assignment->is_active;

        $this->testAssignmentRepository->update($assignment, ['is_active' => $newStatus]);

        return $newStatus ? 'activated' : 'deactivated';
    }
}
