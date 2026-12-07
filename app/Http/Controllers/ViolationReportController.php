<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreViolationReportRequest;
use App\Http\Requests\UpdateViolationReportRequest;
use App\Models\Student;
use App\Models\ViolationCategory;
use App\Models\ViolationReport;
use App\Models\ViolationReportEvidence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ViolationReportController extends Controller
{
    /** Student Council sees all reports; an Instructor sees only their own. */
    public function index(Request $request): View
    {
        $user = $request->user();

        $status = $request->query('status');
        if (! in_array($status, ViolationReport::statuses(), true)) {
            $status = null;
        }

        $scope = fn () => ViolationReport::query()
            ->when($user->isInstructor(), fn ($q) => $q->where('reported_by', $user->id));

        // Numbers shown on the status tabs.
        $counts = $scope()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $reports = $scope()
            ->with(['student', 'category', 'reporter'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('reports.index', compact('reports', 'counts', 'status'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', ViolationReport::class);

        $categories = ViolationCategory::active()->orderBy('is_other')->orderBy('name')->get();

        // Pre-select students when coming from a student's profile (?student_id=)
        // or when the form is redisplayed after a validation error (old student_ids).
        $ids = collect(old('student_ids', [$request->query('student_id')]))
            ->filter(fn ($id) => ctype_digit((string) $id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->take(20)
            ->values();

        $found = Student::query()
            ->whereIn('id', $ids)
            ->get(['id', 'student_number', 'full_name', 'course', 'year_level', 'section'])
            ->keyBy('id');

        // Keep the order the reporter chose them in.
        $selectedStudents = $ids->map(fn ($id) => $found->get($id))->filter()->values();

        return view('reports.create', compact('categories', 'selectedStudents'));
    }

    /** One report is created for every selected student; they share an incident group. */
    public function store(StoreViolationReportRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['evidence', 'student_ids']);
        $data['other_details'] = $this->otherDetails($data);

        $studentIds = array_values(array_unique($request->validated('student_ids')));
        $incidentGroup = count($studentIds) > 1 ? (string) Str::uuid() : null;
        $uploadedFiles = $request->file('evidence', []);

        $storedEvidence = [];
        $reports = [];

        // Reports from an Instructor need no approval: they are official straight away.
        $autoApprove = $request->user()->isInstructor();

        try {
            DB::transaction(function () use ($request, $data, $studentIds, $incidentGroup, $uploadedFiles, $autoApprove, &$storedEvidence, &$reports) {
                $firstCopies = []; // evidence stored for the first report, copied for the others

                foreach ($studentIds as $studentId) {
                    $report = ViolationReport::create([
                        ...$data,
                        'student_id' => $studentId,
                        'reported_by' => $request->user()->id,
                        'incident_group' => $incidentGroup,
                    ]);

                    if ($autoApprove) {
                        // status / review fields are not mass-assignable, so they are set explicitly here.
                        $report->forceFill([
                            'status' => ViolationReport::STATUS_APPROVED,
                            'reviewed_by' => null, // nobody reviewed it: shown as "Approved automatically"
                            'reviewed_at' => now(),
                            'review_remarks' => 'Filed by an Instructor, approved automatically.',
                        ])->save();
                    }

                    $reports[] = $report;

                    foreach ($uploadedFiles as $index => $file) {
                        if (isset($firstCopies[$index])) {
                            // Each report owns its own file, so removing evidence from one never affects the others.
                            $extension = pathinfo($firstCopies[$index], PATHINFO_EXTENSION);
                            $path = 'evidence/' . Str::random(40) . '.' . $extension;
                            Storage::disk('local')->copy($firstCopies[$index], $path);
                        } else {
                            $path = $file->store('evidence', 'local');
                            $firstCopies[$index] = $path;
                        }

                        $storedEvidence[] = $path;

                        $report->evidence()->create([
                            'path' => $path,
                            'original_name' => $this->cleanEvidenceName($file->getClientOriginalName()),
                        ]);
                    }
                }
            });
        } catch (Throwable $e) {
            foreach ($storedEvidence as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        $after = $autoApprove
            ? 'It is approved and counts as an official violation.'
            : 'It is now pending review by another Student Council member.';

        if (count($reports) === 1) {
            return redirect()
                ->route('reports.show', $reports[0])
                ->with('success', 'Violation report submitted. ' . $after);
        }

        return redirect()
            ->route('reports.index')
            ->with('success', count($reports) . ' reports were created, one for each student. ' . ($autoApprove
                ? 'They are approved and count as official violations.'
                : 'They are now pending review by another Student Council member.'));
    }

    public function show(ViolationReport $report): View
    {
        Gate::authorize('view', $report);

        $report->load(['student', 'category', 'reporter', 'reviewer', 'evidence', 'sanction']);

        // Other students reported in the same incident (same reporter, so the same visibility).
        $related = $report->incident_group
            ? ViolationReport::query()
                ->where('incident_group', $report->incident_group)
                ->whereKeyNot($report->id)
                ->with('student')
                ->get()
            : collect();

        return view('reports.show', compact('report', 'related'));
    }

    public function edit(ViolationReport $report): View
    {
        Gate::authorize('update', $report);

        $categories = ViolationCategory::active()->orderBy('is_other')->orderBy('name')->get();
        $report->load(['student', 'evidence']);

        return view('reports.edit', compact('report', 'categories'));
    }

    public function update(UpdateViolationReportRequest $request, ViolationReport $report): RedirectResponse
    {
        Gate::authorize('update', $report);

        $data = $request->safe()->except(['evidence', 'remove_evidence']);
        $data['other_details'] = $this->otherDetails($data);
        $storedEvidence = [];

        try {
            $report->update($data);

            $removeIds = $request->validated('remove_evidence') ?? [];
            $evidenceToRemove = $report->evidence()
                ->whereIn('id', $removeIds)
                ->get();

            foreach ($evidenceToRemove as $evidence) {
                Storage::disk('local')->delete($evidence->path);
                $evidence->delete();
            }

            $existingCount = $report->evidence()->count();
            $uploadedFiles = $request->file('evidence', []);

            foreach ($uploadedFiles as $file) {
                if ($existingCount >= 5) {
                    break;
                }

                $path = $file->store('evidence', 'local');
                $storedEvidence[] = $path;

                $report->evidence()->create([
                    'path' => $path,
                    'original_name' => $this->cleanEvidenceName($file->getClientOriginalName()),
                ]);
                $existingCount++;
            }
        } catch (Throwable $e) {
            foreach ($storedEvidence as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return redirect()
            ->route('reports.show', $report)
            ->with('success', 'Pending report updated successfully.');
    }

    /** Protected evidence file: only the person who filed it or Student Council can open it. */
    public function evidence(ViolationReport $report, ?ViolationReportEvidence $evidence = null): StreamedResponse
    {
        Gate::authorize('view', $report);

        $disk = Storage::disk('local');

        if ($evidence) {
            abort_if((int) $evidence->violation_report_id !== (int) $report->id, 404);
            $path = $evidence->path;
            $originalName = $evidence->original_name;
        } else {
            $legacyEvidence = $report->evidence()->oldest()->first();
            $path = $legacyEvidence?->path ?? $report->evidence_path;
            $originalName = $legacyEvidence?->original_name ?? $report->evidence_original_name;
        }

        abort_if(
            ! $path || ! $disk->exists($path),
            404,
            'No evidence file found for this report.'
        );

        return $disk->response(
            $path,
            $originalName,
            [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    /**
     * What the reporter wrote for an "Others" category. Anything typed for another
     * category is dropped, so the report never carries a stale detail.
     *
     * @param  array<string, mixed>  $data
     */
    private function otherDetails(array $data): ?string
    {
        $isOther = ViolationCategory::query()
            ->whereKey($data['violation_category_id'])
            ->where('is_other', true)
            ->exists();

        $text = trim((string) ($data['other_details'] ?? ''));

        return $isOther && $text !== '' ? $text : null;
    }

    private function cleanEvidenceName(string $name): string
    {
        return (string) preg_replace(
            '/[^\p{L}\p{N}\s._()\-]/u',
            '_',
            mb_substr($name, 0, 200)
        );
    }
}