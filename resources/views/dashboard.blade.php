@extends('layouts.app')

@section('title', 'Dashboard')

@section('subtitle')
    @if (auth()->user()->isAdmin())
        @if ($stats['pending'] > 0)
            {{ number_format($stats['pending']) }} {{ Str::plural('report', $stats['pending']) }} waiting for your review.
        @else
            No reports are waiting for review.
        @endif
    @else
        Reports you submitted.
    @endif
@endsection

@if (auth()->user()->isOfficer())
    @section('actions')
        <a href="{{ route('reports.create') }}" class="btn btn-navy">
            <i class="bi bi-plus-lg me-1"></i> New report
        </a>
    @endsection
@endif

@section('content')
    @php
        $isAdmin = auth()->user()->isAdmin();
        $total = $stats['total'];
        $share = fn (int $count) => $total > 0 ? round($count / $total * 100, 2) : 0;
    @endphp

    {{-- ===== Status ledger: real counts, each one opens that list ===== --}}
    <div class="ledger mb-4">
        <div class="ledger-grid">
            <a class="ledger-item" href="{{ route('reports.index') }}">
                <div class="ledger-label">Total reports</div>
                <div class="ledger-figure">{{ number_format($stats['total']) }}</div>
            </a>
            <a class="ledger-item {{ $isAdmin && $stats['pending'] > 0 ? 'is-urgent' : '' }}" href="{{ route('reports.index', ['status' => 'pending']) }}">
                <div class="ledger-label"><span class="ledger-dot seg-pending"></span> Pending</div>
                <div class="ledger-figure">{{ number_format($stats['pending']) }}</div>
            </a>
            <a class="ledger-item" href="{{ route('reports.index', ['status' => 'approved']) }}">
                <div class="ledger-label"><span class="ledger-dot seg-approved"></span> Approved</div>
                <div class="ledger-figure">{{ number_format($stats['approved']) }}</div>
            </a>
            <a class="ledger-item" href="{{ route('reports.index', ['status' => 'rejected']) }}">
                <div class="ledger-label"><span class="ledger-dot seg-rejected"></span> Rejected</div>
                <div class="ledger-figure">{{ number_format($stats['rejected']) }}</div>
            </a>
        </div>

        @if ($total > 0)
            <div class="ledger-bar" role="img"
                 aria-label="Of {{ $total }} reports: {{ $stats['pending'] }} pending, {{ $stats['approved'] }} approved, {{ $stats['rejected'] }} rejected">
                <span class="seg-pending" style="width: {{ $share($stats['pending']) }}%"></span>
                <span class="seg-approved" style="width: {{ $share($stats['approved']) }}%"></span>
                <span class="seg-rejected" style="width: {{ $share($stats['rejected']) }}%"></span>
            </div>
        @endif
    </div>

    @if ($isAdmin)
        <div class="row g-4">

            {{-- ===== Review queue ===== --}}
            <div class="col-xl-8">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Waiting for review</span>
                        <a href="{{ route('reports.index', ['status' => 'pending']) }}" class="btn btn-sm btn-outline-secondary">See all pending</a>
                    </div>

                    @if ($queue->isEmpty())
                        <div class="empty-state">
                            <i class="bi bi-check-circle"></i>
                            <strong>You're all caught up</strong>
                            New reports from officers will show up here.
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Category</th>
                                        <th>Reported by</th>
                                        <th>Submitted</th>
                                        <th class="text-end"><span class="visually-hidden">Action</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($queue as $report)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $report->student->full_name }}</div>
                                                <div class="small text-muted text-nowrap">{{ $report->student->student_number }}</div>
                                            </td>
                                            <td>{{ $report->category->name }}</td>
                                            <td>{{ $report->reporter->name }}</td>
                                            <td class="text-nowrap" title="{{ $report->created_at->format('M d, Y h:i A') }}">
                                                {{ $report->created_at->diffForHumans() }}
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('reports.show', $report) }}" class="btn btn-sm btn-navy">Review</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($stats['pending'] > $queue->count())
                            <div class="card-footer bg-white small text-muted">
                                Showing the {{ $queue->count() }} oldest of {{ number_format($stats['pending']) }} pending reports.
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            {{-- ===== Who and what (approved reports only) ===== --}}
            <div class="col-xl-4">
                <div class="card mb-4">
                    <div class="card-header">
                        Most reported violations
                        <div class="small fw-normal text-muted">Approved reports only</div>
                    </div>
                    @forelse ($topCategories as $category)
                        @if ($loop->first)
                            @php $max = max($topCategories->max('approved_count'), 1); @endphp
                            <ul class="rank-list">
                        @endif
                        <li>
                            <div class="rank-row">
                                <span>{{ $category->name }}</span>
                                <span class="rank-count">{{ number_format($category->approved_count) }}</span>
                            </div>
                            <div class="meter" aria-hidden="true"><span style="width: {{ round($category->approved_count / $max * 100) }}%"></span></div>
                        </li>
                        @if ($loop->last)
                            </ul>
                        @endif
                    @empty
                        <div class="empty-state py-4">
                            Nothing here until a report is approved.
                        </div>
                    @endforelse
                </div>

                <div class="card">
                    <div class="card-header">
                        Students with the most violations
                        <div class="small fw-normal text-muted">Approved reports only</div>
                    </div>
                    @forelse ($topStudents as $student)
                        @if ($loop->first)
                            <ul class="rank-list">
                        @endif
                        <li>
                            <div class="rank-row">
                                <div>
                                    <a href="{{ route('students.show', $student) }}" class="fw-semibold text-decoration-none">{{ $student->full_name }}</a>
                                    <div class="small text-muted">{{ collect([$student->course, $student->year_level])->filter()->implode(' · ') }}</div>
                                </div>
                                <span class="rank-count">{{ number_format($student->approved_reports_count) }}</span>
                            </div>
                        </li>
                        @if ($loop->last)
                            </ul>
                        @endif
                    @empty
                        <div class="empty-state py-4">
                            Nothing here until a report is approved.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    @else
        {{-- ===== Officer: latest reports ===== --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Your recent reports</span>
                <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-secondary">View all</a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Category</th>
                            <th>Incident date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recent as $report)
                            <tr>
                                <td>
                                    <a href="{{ route('reports.show', $report) }}" class="fw-semibold text-decoration-none">{{ $report->student->full_name }}</a>
                                    <div class="small text-muted">{{ $report->student->student_number }}</div>
                                </td>
                                <td>{{ $report->category->name }}</td>
                                <td>{{ $report->incident_at->format('M d, Y h:i A') }}</td>
                                <td><x-status-badge :status="$report->status" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="empty-state py-4">
                                        <strong>No reports yet</strong>
                                        Use "New report" to file your first one.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection