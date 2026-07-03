<x-layout>
    @php
        $statusLabels = [
            'scheduled_interview' => 'Interview Scheduled',
            'in_review' => 'In Review',
            'selected' => 'Selected',
            'not_selected' => 'Not Selected',
        ];
        $tabBaseClasses = 'inline-flex shrink-0 items-center justify-center rounded-full border px-4 py-2 text-sm font-medium transition whitespace-nowrap';
    @endphp

    <section class="max-w-6xl mx-auto space-y-4">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-2xl font-semibold">My Applications</h2>
            <p class="text-sm text-gray-500 mt-1">Track jobs you have applied for.</p>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-xs uppercase text-gray-500">Total</p>
                <p class="text-2xl font-bold text-slate-900">{{ $counts['total'] }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-xs uppercase text-gray-500">Interview Scheduled</p>
                <p class="text-2xl font-bold text-blue-700">{{ $counts['scheduled_interview'] }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-xs uppercase text-gray-500">In Review</p>
                <p class="text-2xl font-bold text-amber-700">{{ $counts['in_review'] }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-xs uppercase text-gray-500">Selected</p>
                <p class="text-2xl font-bold text-green-700">{{ $counts['selected'] }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-xs uppercase text-gray-500">Not Selected</p>
                <p class="text-2xl font-bold text-red-700">{{ $counts['not_selected'] }}</p>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="mb-4 flex flex-nowrap items-center gap-3 overflow-x-auto pb-1">
                <a
                    href="{{ route('applicants.my-applications', ['search' => $search, 'status' => $status, 'view' => 'active']) }}"
                    aria-current="{{ $isActiveView ? 'page' : 'false' }}"
                    class="{{ $tabBaseClasses }} {{ $isActiveView ? 'border-yellow-400 bg-yellow-300 text-slate-900 shadow-sm' : 'border-gray-300 bg-slate-50 text-slate-800 hover:bg-slate-100' }}"
                >
                    Visible Applications
                </a>
                <a
                    href="{{ route('applicants.my-applications', ['search' => $search, 'status' => $status, 'view' => 'hidden']) }}"
                    aria-current="{{ $isHiddenView ? 'page' : 'false' }}"
                    class="{{ $tabBaseClasses }} {{ $isHiddenView ? 'border-yellow-400 bg-yellow-300 text-slate-900 shadow-sm' : 'border-gray-300 bg-slate-50 text-slate-800 hover:bg-slate-100' }}"
                >
                    Hidden Applications
                </a>
                <a
                    href="{{ route('applicants.my-applications', ['search' => $search, 'status' => $status, 'view' => 'all']) }}"
                    aria-current="{{ $isAllView ? 'page' : 'false' }}"
                    class="{{ $tabBaseClasses }} {{ $isAllView ? 'border-yellow-400 bg-yellow-300 text-slate-900 shadow-sm' : 'border-blue-300 bg-blue-50 text-blue-700 hover:bg-blue-100' }}"
                >
                    View All Applications
                </a>
            </div>

            <form method="GET" action="{{ route('applicants.my-applications') }}" class="flex flex-col md:flex-row gap-3">
                <input type="hidden" name="view" value="{{ $view }}">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search by job title or company"
                    class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                >

                <select
                    name="status"
                    class="w-full md:w-64 border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
                    <option value="">All Statuses</option>
                    @foreach ($statusLabels as $statusKey => $statusLabel)
                        <option value="{{ $statusKey }}" @selected($status === $statusKey)>{{ $statusLabel }}</option>
                    @endforeach
                </select>

                <div class="flex gap-2">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">
                        Filter
                    </button>
                    @if ($search !== '' || $status !== '')
                        <a href="{{ route('applicants.my-applications', ['view' => $view]) }}" class="bg-gray-200 hover:bg-gray-300 text-gray-800 px-4 py-2 rounded">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow-md p-6">
            @if (session('success'))
                <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            @forelse ($applications as $application)
                @php
                    $isWithdrawn = (bool) $application->withdrawn_at;
                    $normalizedStatus = $application->status ?: 'scheduled_interview';
                    $statusLabel = $statusLabels[$normalizedStatus] ?? ucfirst(str_replace('_', ' ', $normalizedStatus));
                    $statusClass = match (true) {
                        $isWithdrawn => 'bg-gray-100 text-gray-500',
                        $normalizedStatus === 'selected' => 'bg-green-100 text-green-700',
                        $normalizedStatus === 'in_review' => 'bg-amber-100 text-amber-700',
                        in_array($normalizedStatus, ['not_selected', 'rejected']) => 'bg-red-100 text-red-700',
                        default => 'bg-blue-100 text-blue-700',
                    };
                    $displayLabel = $isWithdrawn ? 'Withdrawn' : $statusLabel;
                @endphp

                <article class="border border-gray-200 rounded-lg p-4 mb-3">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">{{ $application->job->title ?? 'N/A' }}</h3>
                            <p class="text-sm text-gray-600">
                                {{ $application->job->company_name ?? 'N/A' }}
                                @if(($application->job->city ?? null) || ($application->job->state ?? null))
                                    | {{ $application->job->city ?? '' }}{{ ($application->job->city ?? null) && ($application->job->state ?? null) ? ', ' : '' }}{{ $application->job->state ?? '' }}
                                @endif
                            </p>
                        </div>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $statusClass }}">
                            {{ $displayLabel }}
                        </span>
                    </div>

                    <div class="mt-3 text-sm text-gray-700 space-y-1">
                        <p><strong>Applied On:</strong> {{ optional($application->created_at)->format('jS M Y, h:i A') }}</p>
                        @if($isWithdrawn)
                            <p class="text-gray-500"><strong>Withdrawn On:</strong> {{ $application->withdrawn_at->format('jS M Y, h:i A') }}</p>
                        @endif
                        @if($application->message)
                            <p><strong>Message:</strong> {{ $application->message }}</p>
                        @endif
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        @if($application->job)
                            <a href="{{ route('jobs.show', $application->job) }}" class="bg-slate-700 hover:bg-slate-800 text-white px-3 py-1.5 rounded text-sm">
                                View Job
                            </a>
                        @endif

                        @if($application->resume_path)
                            <button type="button"
                                class="resume-preview-btn bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded text-sm"
                                data-resume-url="{{ route('applicants.resume', $application) }}"
                                data-job-title="{{ $application->job->title ?? 'Application' }}">
                                <i class="fa fa-file-pdf mr-1"></i> Preview Resume
                            </button>
                            <a href="{{ route('applicants.resume', $application) }}" target="_blank"
                                class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-1.5 rounded text-sm">
                                <i class="fa fa-download mr-1"></i> Download
                            </a>
                        @endif

                        @if($isWithdrawn)
                            <form method="POST" action="{{ route('applicants.cancel-withdrawal', $application) }}" class="js-application-action"
                                data-action-label="Yes, Cancel Withdrawal"
                                data-confirm-title="Cancel your withdrawal?"
                                data-confirm-text="Your application will become active again.">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="search" value="{{ $search }}">
                                <input type="hidden" name="status" value="{{ $status }}">
                                <input type="hidden" name="page" value="{{ $applications->currentPage() }}">
                                <input type="hidden" name="view" value="{{ $view }}">
                                <button type="submit" class="bg-emerald-100 hover:bg-emerald-200 text-emerald-800 px-3 py-1.5 rounded text-sm">
                                    Cancel Withdrawal
                                </button>
                            </form>
                        @elseif(!in_array($application->status, ['selected', 'not_selected']))
                            <form method="POST" action="{{ route('applicants.withdraw', $application) }}" class="js-application-action"
                                data-action-label="Yes, Withdraw"
                                data-confirm-title="Withdraw this application?"
                                data-confirm-text="The recruiter will be notified. You can cancel this withdrawal later if needed.">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="search" value="{{ $search }}">
                                <input type="hidden" name="status" value="{{ $status }}">
                                <input type="hidden" name="page" value="{{ $applications->currentPage() }}">
                                <input type="hidden" name="view" value="{{ $view }}">
                                <button type="submit" class="bg-red-100 hover:bg-red-200 text-red-700 px-3 py-1.5 rounded text-sm">
                                    Withdraw
                                </button>
                            </form>
                        @endif

                        @if ($application->is_hidden)
                            <form method="POST" action="{{ route('applicants.unhide', $application) }}" class="js-application-action" data-action-label="Unhide application" data-confirm-title="Unhide this application?" data-confirm-text="Restore this application to your visible list.">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="search" value="{{ $search }}">
                                <input type="hidden" name="status" value="{{ $status }}">
                                <input type="hidden" name="page" value="{{ $applications->currentPage() }}">
                                <input type="hidden" name="view" value="{{ $view }}">
                                <button type="submit" class="bg-emerald-100 hover:bg-emerald-200 text-emerald-800 px-3 py-1.5 rounded text-sm">
                                    Unhide
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('applicants.hide', $application) }}" class="js-application-action" data-action-label="Hide application" data-confirm-title="Hide this application?" data-confirm-text="This removes it from your visible list but keeps the record in the system.">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="search" value="{{ $search }}">
                                <input type="hidden" name="status" value="{{ $status }}">
                                <input type="hidden" name="page" value="{{ $applications->currentPage() }}">
                                <input type="hidden" name="view" value="{{ $view }}">
                                <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1.5 rounded text-sm">
                                    Hide
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <p class="text-gray-600">
                    {{ $isHiddenView ? 'You have no hidden applications.' : ($isAllView ? 'No applications matched your filters.' : 'You have not applied to any jobs yet.') }}
                </p>
            @endforelse

            @if ($applications->hasPages())
                <div class="mt-6 flex flex-col gap-3 border-t border-gray-200 pt-4 md:flex-row md:items-center md:justify-between">
                    <p class="text-sm text-gray-500">
                        Showing {{ $applications->firstItem() }}-{{ $applications->lastItem() }} of {{ $applications->total() }} applications
                    </p>
                    {{ $applications->links() }}
                </div>
            @endif
        </div>
    </section>

    {{-- Resume Preview Panel --}}
    <div id="resume-backdrop" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:200;"></div>
    <div id="resume-panel" style="position:fixed;top:0;right:0;bottom:0;width:520px;max-width:95vw;background:#fff;box-shadow:-6px 0 40px rgba(0,0,0,.18);z-index:201;display:flex;flex-direction:column;transform:translateX(100%);transition:transform .3s cubic-bezier(.4,0,.2,1);">
        <div style="background:linear-gradient(135deg,#1e3a5f 0%,#2563eb 100%);padding:18px 20px;display:flex;align-items:center;gap:14px;flex-shrink:0;">
            <div style="flex:1;min-width:0;">
                <h4 id="rp-title" style="color:#fff;font-size:15px;font-weight:700;margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"></h4>
                <p style="color:#93c5fd;font-size:12px;margin:3px 0 0;">Resume Preview</p>
            </div>
            <a id="rp-download-btn" href="#" target="_blank"
                style="display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);color:#fff;font-size:12px;font-weight:600;padding:6px 12px;border-radius:6px;text-decoration:none;">
                <i class="fa fa-download"></i> Download
            </a>
            <button id="rp-close-btn" type="button"
                style="width:32px;height:32px;border-radius:8px;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);color:#fff;font-size:16px;cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="fa fa-xmark"></i>
            </button>
        </div>
        <iframe id="rp-iframe" src="" title="Resume PDF" style="flex:1;border:none;width:100%;min-height:0;"></iframe>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {

                // ── Resume Preview Panel ──
                var backdrop = document.getElementById('resume-backdrop');
                var panel    = document.getElementById('resume-panel');
                var iframe   = document.getElementById('rp-iframe');
                var title    = document.getElementById('rp-title');
                var dlBtn    = document.getElementById('rp-download-btn');
                var closeBtn = document.getElementById('rp-close-btn');

                function openResumePanel(url, jobTitle) {
                    title.textContent  = jobTitle;
                    dlBtn.href         = url;
                    iframe.src         = url;
                    backdrop.style.display = 'block';
                    panel.style.transform  = 'translateX(0)';
                    document.body.style.overflow = 'hidden';
                }

                function closeResumePanel() {
                    panel.style.transform  = 'translateX(100%)';
                    backdrop.style.display = 'none';
                    document.body.style.overflow = '';
                    setTimeout(function () { iframe.src = ''; }, 320);
                }

                document.querySelectorAll('.resume-preview-btn').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        openResumePanel(btn.dataset.resumeUrl, btn.dataset.jobTitle);
                    });
                });

                closeBtn.addEventListener('click', closeResumePanel);
                backdrop.addEventListener('click', closeResumePanel);
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') closeResumePanel();
                });

                // ── Confirm action forms ──
                document.querySelectorAll('.js-application-action').forEach(function (form) {
                    form.addEventListener('submit', function (event) {
                        event.preventDefault();

                        const submitForm = function () {
                            HTMLFormElement.prototype.submit.call(form);
                        };

                        if (typeof Swal === 'undefined') {
                            const fallbackMessage = form.dataset.confirmText || 'Are you sure you want to continue?';
                            if (window.confirm(fallbackMessage)) {
                                submitForm();
                            }
                            return;
                        }

                        Swal.fire({
                            title: form.dataset.confirmTitle || 'Are you sure?',
                            text: form.dataset.confirmText || '',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonText: form.dataset.actionLabel || 'Continue',
                            cancelButtonText: 'Cancel',
                            confirmButtonColor: '#eab308',
                            cancelButtonColor: '#334155',
                            reverseButtons: true,
                            background: '#ffffff',
                            color: '#0f172a',
                        }).then(function (result) {
                            if (result.isConfirmed) {
                                submitForm();
                            }
                        });
                    });
                });
            });
        </script>
    @endpush
</x-layout>
