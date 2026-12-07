<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ViolationReport;

class ViolationReportPolicy
{
    /**
     * Student Council can view every report. An Instructor can only view reports they filed.
     * This also guards the evidence file download.
     */
    public function view(User $user, ViolationReport $report): bool
    {
        return $user->isCouncil() || (int) $report->reported_by === (int) $user->id;
    }

    /** Student Council and Instructors can file reports. */
    public function create(User $user): bool
    {
        return $user->isCouncil() || $user->isInstructor();
    }

    /** Pending reports may be edited only by the person who filed them. */
    public function update(User $user, ViolationReport $report): bool
    {
        return $this->create($user)
            && $report->isPending()
            && (int) $report->reported_by === (int) $user->id;
    }

    /**
     * Approve or reject. Only Student Council, only while pending, and NEVER your own report:
     * another Student Council member has to decide it.
     */
    public function review(User $user, ViolationReport $report): bool
    {
        return $user->isCouncil()
            && $report->isPending()
            && (int) $report->reported_by !== (int) $user->id;
    }
}