<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\ViolationCategory;
use App\Models\ViolationReport;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        // Admin sees every report; an officer sees only the reports they submitted.
        $reports = fn () => ViolationReport::query()
            ->when($user->isOfficer(), fn ($q) => $q->where('reported_by', $user->id));

        $stats = [
            'total' => $reports()->count(),
            'pending' => $reports()->pending()->count(),
            'approved' => $reports()->approved()->count(),
            'rejected' => $reports()->rejected()->count(),
        ];

        // Officer: their latest reports.
        $recent = new Collection();

        // Admin: the review queue and two "who / what" summaries (approved reports only).
        $queue = new Collection();
        $topCategories = new Collection();
        $topStudents = new Collection();

        if ($user->isAdmin()) {
            // Oldest first, so nothing waits forever.
            $queue = ViolationReport::query()
                ->pending()
                ->with(['student', 'category', 'reporter'])
                ->oldest()
                ->limit(8)
                ->get();

            $topCategories = ViolationCategory::query()
                ->withCount(['reports as approved_count' => fn ($q) => $q->approved()])
                ->whereHas('reports', fn ($q) => $q->approved())
                ->orderByDesc('approved_count')
                ->orderBy('name')
                ->limit(6)
                ->get();

            $topStudents = Student::query()
                ->withCount('approvedReports')
                ->whereHas('approvedReports')
                ->orderByDesc('approved_reports_count')
                ->orderBy('full_name')
                ->limit(5)
                ->get();
        } else {
            $recent = $reports()
                ->with(['student', 'category', 'reporter'])
                ->latest()
                ->limit(8)
                ->get();
        }

        return view('dashboard', compact('stats', 'recent', 'queue', 'topCategories', 'topStudents'));
    }
}