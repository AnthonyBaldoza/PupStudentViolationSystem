@extends('layouts.app')

@section('title', 'Manage Accounts')

@section('content')

    {{-- Shown ONCE right after a password reset. It is never stored in the database. --}}
    @if (session('credentials'))
        @php $cred = session('credentials'); @endphp
        <div class="alert alert-warning border-warning" role="alert">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <div class="fw-semibold mb-1">
                        <i class="bi bi-key me-1"></i> Temporary password for {{ $cred['name'] }}
                    </div>
                    <div class="small text-muted mb-2">{{ $cred['email'] }}</div>
                    <code id="tempPassword" class="fs-5 px-2 py-1 bg-white border rounded user-select-all">{{ $cred['password'] }}</code>
                    <button type="button" id="copyPassword" class="btn btn-sm btn-outline-secondary ms-2">
                        <i class="bi bi-clipboard me-1"></i> Copy
                    </button>
                </div>
                <div class="small" style="max-width: 360px">
                    This is shown <strong>only once</strong>. Give it to the instructor privately, and ask them to change it in
                    <em>My Profile &rarr; Change Password</em> after logging in.
                </div>
            </div>
        </div>
    @endif

    {{-- ===== Search and filters ===== --}}
    <form method="GET" action="{{ route('users.index') }}" class="row g-2 align-items-center mb-2" role="search">
        <div class="col-12 col-lg-5">
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input type="search" name="q" value="{{ $search }}" class="form-control"
                       placeholder="Search by name, email or Student ID" aria-label="Search accounts">
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <select name="role" class="form-select" aria-label="Filter by role">
                <option value="">All roles</option>
                <option value="council" @selected($role === 'council')>Student Council</option>
                <option value="instructor" @selected($role === 'instructor')>Instructors</option>
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <select name="status" class="form-select" aria-label="Filter by status">
                <option value="">Any status</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="col-12 col-lg-auto d-flex gap-2">
            <button class="btn btn-navy" type="submit">Filter</button>
            @if ($search !== '' || $role || $status)
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Clear</a>
            @endif
        </div>
    </form>

    <p class="small text-muted mb-3">
        {{ number_format($totals->total) }} accounts &middot;
        {{ number_format($totals->council) }} Student Council &middot;
        {{ number_format($totals->instructors) }} instructors &middot;
        {{ number_format($totals->inactive) }} inactive
    </p>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Account</th>
                        <th>Role</th>
                        <th>Course / Year</th>
                        <th>Position</th>
                        <th class="text-center">Reports</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $account)
                        @php
                            $isSelf = $account->is(auth()->user());
                            $photo = $account->photo_path
                                ? route('users.photo', ['user' => $account, 'v' => $account->updated_at?->timestamp])
                                : null;
                        @endphp
                        <tr class="{{ $account->is_active ? '' : 'text-muted' }}">
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    @if ($photo)
                                        <img src="{{ $photo }}" alt="" loading="lazy" class="rounded-circle border flex-shrink-0"
                                             style="width: 40px; height: 40px; object-fit: cover;">
                                    @else
                                        <span class="rounded-circle border bg-light text-muted d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-semibold"
                                              style="width: 40px; height: 40px;">
                                            {{ strtoupper(mb_substr($account->name, 0, 1)) }}
                                        </span>
                                    @endif
                                    <div class="lh-sm">
                                        <div class="fw-semibold">
                                            {{ $account->name }}
                                            @if ($isSelf)
                                                <span class="badge text-bg-light border ms-1">You</span>
                                            @endif
                                        </div>
                                        <div class="small text-muted text-break">{{ $account->email }}</div>
                                        @if ($account->student_number)
                                            <div class="small text-muted">ID: {{ $account->student_number }}</div>
                                        @endif
                                        @if ($account->contact_number)
                                            <div class="small text-muted"><i class="bi bi-telephone me-1"></i>{{ $account->contact_number }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td>
                                @if ($account->isCouncil())
                                    <span class="badge" style="background: var(--maroon-700)">Student Council</span>
                                @else
                                    <span class="badge text-bg-warning">Instructor</span>
                                @endif
                            </td>

                            <td class="small">
                                @if ($account->isInstructor())
                                    @php
                                        $handledCourses = $account->handled_courses ?? [];
                                        $handledYears = $account->handled_year_levels ?? [];
                                    @endphp
                                    @if ($handledCourses || $handledYears)
                                        @foreach ($handledCourses as $course)
                                            <span class="badge text-bg-light border">{{ $course }}</span>
                                        @endforeach
                                        @if ($handledYears)
                                            <div class="text-muted mt-1">{{ implode(', ', $handledYears) }}</div>
                                        @endif
                                    @else
                                        —
                                    @endif
                                @else
                                    @if ($account->course || $account->year_level)
                                        <div>{{ collect([$account->course, $account->year_level])->filter()->implode(' · ') }}</div>
                                        @if ($account->section)
                                            <div class="text-muted">Section {{ $account->section }}</div>
                                        @endif
                                    @else
                                        —
                                    @endif
                                @endif
                            </td>

                            <td class="small">
                                {{ $account->position ?: '—' }}
                                @if ($account->isInstructor() && $account->department)
                                    <div class="text-muted">{{ $account->department }}</div>
                                @endif
                            </td>

                            <td class="text-center small">
                                @if ($account->isCouncil())
                                    {{ number_format($account->submitted_reports_count) }} <span class="text-muted">submitted</span>
                                    <div class="text-muted">{{ number_format($account->reviewed_reports_count) }} reviewed</div>
                                @else
                                    {{ number_format($account->submitted_reports_count) }}
                                    <div class="text-muted">submitted</div>
                                @endif
                            </td>

                            <td>
                                @if ($account->is_active)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>

                            <td class="text-end text-nowrap">
                                @if ($isSelf)
                                    <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-person"></i> My Profile
                                    </a>
                                @else
                                    @if ($account->isInstructor())
                                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                                data-bs-toggle="modal" data-bs-target="#resetModal"
                                                data-name="{{ $account->name }}"
                                                data-action="{{ route('users.reset-password', $account) }}">
                                            <i class="bi bi-key"></i> Reset password
                                        </button>
                                    @endif

                                    @if ($account->is_active)
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal" data-bs-target="#deactivateModal"
                                                data-name="{{ $account->name }}"
                                                data-action="{{ route('users.toggle', $account) }}">
                                            <i class="bi bi-slash-circle"></i> Deactivate
                                        </button>
                                    @else
                                        <form method="POST" action="{{ route('users.toggle', $account) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-check-circle"></i> Activate
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                @if ($search !== '' || $role || $status)
                                    No accounts match your filters.
                                @else
                                    No accounts yet.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->total() > 0)
            <div class="card-footer bg-white small text-muted">
                Showing {{ $users->firstItem() }}–{{ $users->lastItem() }} of {{ $users->total() }} accounts
            </div>
        @endif
    </div>

    @if ($users->hasPages())
        <div class="mt-3">
            {{ $users->links('pagination::bootstrap-5') }}
        </div>
    @endif

    {{-- ===== Confirm: reset password ===== --}}
    <div class="modal fade" id="resetModal" tabindex="-1" aria-labelledby="resetModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="" id="resetForm" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title h5" id="resetModalLabel">Reset password</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Create a new temporary password for <strong data-fill="name"></strong>?</p>
                    <ul class="small text-muted mb-0">
                        <li>Their current password stops working right away.</li>
                        <li>They are signed out on every device.</li>
                        <li>The new password is shown to you once. Give it to them privately.</li>
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy"><i class="bi bi-key me-1"></i> Create new password</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== Confirm: deactivate ===== --}}
    <div class="modal fade" id="deactivateModal" tabindex="-1" aria-labelledby="deactivateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="" id="deactivateForm" class="modal-content">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h2 class="modal-title h5" id="deactivateModalLabel">Deactivate account</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Deactivate <strong data-fill="name"></strong>?</p>
                    <ul class="small text-muted mb-0">
                        <li>They are signed out immediately and cannot log in.</li>
                        <li>Their past reports and review records are kept.</li>
                        <li>You can activate the account again at any time.</li>
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-slash-circle me-1"></i> Deactivate</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // One modal per action; the button that opened it tells the modal who it is for.
        ['resetModal', 'deactivateModal'].forEach(function (id) {
            var modal = document.getElementById(id);
            modal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                if (!button) { return; }
                modal.querySelector('form').setAttribute('action', button.getAttribute('data-action'));
                modal.querySelector('[data-fill="name"]').textContent = button.getAttribute('data-name');
            });
        });

        // Copy button for the temporary password (only exists right after a reset).
        var copyButton = document.getElementById('copyPassword');
        if (copyButton) {
            copyButton.addEventListener('click', function () {
                var field = document.getElementById('tempPassword');
                var done = function () {
                    copyButton.innerHTML = '<i class="bi bi-check2 me-1"></i> Copied';
                };
                var select = function () {
                    var range = document.createRange();
                    range.selectNodeContents(field);
                    var selection = window.getSelection();
                    selection.removeAllRanges();
                    selection.addRange(range);
                };

                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(field.textContent.trim()).then(done, select);
                } else {
                    select(); // fallback: highlight it so you can press Ctrl+C
                }
            });
        }
    </script>
@endpush