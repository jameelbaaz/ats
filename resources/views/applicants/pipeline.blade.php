<x-layout>
    <section class="bg-white p-6 rounded-lg shadow-md">
        @php
            $scheduledApplicants = $applicants->filter(function ($applicant) {
                return in_array($applicant->status, [null, '', 'scheduled_interview'], true);
            });
            $inReviewApplicants = $applicants->where('status', 'in_review');
            $selectedApplicants = $applicants->where('status', 'selected');
            $notSelectedApplicants = $applicants->filter(function ($applicant) {
                return in_array($applicant->status, ['not_selected', 'rejected'], true);
            });
        @endphp

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <h1 class="text-2xl font-bold">Recruitment Pipeline</h1>
            <div class="flex items-center gap-3">
                <a href="{{ route('applicants.pipeline.livewire') }}" class="text-blue-600 hover:underline">Open Livewire Page</a>
                <a href="{{ route('dashboard') }}" class="text-blue-600 hover:underline">Back to Dashboard</a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            <div>
                <h2 class="font-semibold mb-3 text-blue-700">Interview Scheduled</h2>
                <div class="kanban-column min-h-[320px] bg-blue-50 border border-blue-100 rounded p-3 space-y-3" data-status="scheduled_interview">
                    @foreach ($scheduledApplicants as $applicant)
                        <div class="candidate-card bg-white border rounded p-3 shadow-sm cursor-move" data-id="{{ $applicant->id }}">
                            <p class="font-semibold">{{ $applicant->full_name }}</p>
                            <p class="text-sm text-gray-700">{{ $applicant->contact_email }}</p>
                            <p class="text-sm text-gray-700">{{ $applicant->created_at }}</p>
                            <p class="text-xs text-gray-500 mt-1">Job: {{ $applicant->job->title ?? 'N/A' }}</p>
                        </div>
                    @endforeach
                    <p class="empty-message text-sm text-gray-600 {{ $scheduledApplicants->count() ? 'hidden' : '' }}">No applicants</p>
                </div>
            </div>

            <div>
                <h2 class="font-semibold mb-3 text-amber-700">In Review</h2>
                <div class="kanban-column min-h-[320px] bg-amber-50 border border-amber-100 rounded p-3 space-y-3" data-status="in_review">
                    @foreach ($inReviewApplicants as $applicant)
                        <div class="candidate-card bg-white border rounded p-3 shadow-sm cursor-move" data-id="{{ $applicant->id }}">
                            <p class="font-semibold">{{ $applicant->full_name }}</p>
                            <p class="text-sm text-gray-700">{{ $applicant->contact_email }}</p>
                            <p class="text-sm text-gray-700">{{ $applicant->created_at }}</p>
                            <p class="text-xs text-gray-500 mt-1">Job: {{ $applicant->job->title ?? 'N/A' }}</p>
                        </div>
                    @endforeach
                    <p class="empty-message text-sm text-gray-600 {{ $inReviewApplicants->count() ? 'hidden' : '' }}">No applicants</p>
                </div>
            </div>

            <div>
                <h2 class="font-semibold mb-3 text-green-700">Selected</h2>
                <div class="kanban-column min-h-[320px] bg-green-50 border border-green-100 rounded p-3 space-y-3" data-status="selected">
                    @foreach ($selectedApplicants as $applicant)
                        <div class="candidate-card bg-white border rounded p-3 shadow-sm cursor-move" data-id="{{ $applicant->id }}">
                            <p class="font-semibold">{{ $applicant->full_name }}</p>
                            <p class="text-sm text-gray-700">{{ $applicant->contact_email }}</p>
                            <p class="text-xs text-gray-500 mt-1">Job: {{ $applicant->job->title ?? 'N/A' }}</p>
                        </div>
                    @endforeach
                    <p class="empty-message text-sm text-gray-600 {{ $selectedApplicants->count() ? 'hidden' : '' }}">No applicants</p>
                </div>
            </div>

            <div>
                <h2 class="font-semibold mb-3 text-red-700">Not Selected</h2>
                <div class="kanban-column min-h-[320px] bg-red-50 border border-red-100 rounded p-3 space-y-3" data-status="not_selected">
                    @foreach ($notSelectedApplicants as $applicant)
                        <div class="candidate-card bg-white border rounded p-3 shadow-sm cursor-move" data-id="{{ $applicant->id }}">
                            <p class="font-semibold">{{ $applicant->full_name }}</p>
                            <p class="text-sm text-gray-700">{{ $applicant->contact_email }}</p>
                            <p class="text-xs text-gray-500 mt-1">Job: {{ $applicant->job->title ?? 'N/A' }}</p>
                        </div>
                    @endforeach
                    <p class="empty-message text-sm text-gray-600 {{ $notSelectedApplicants->count() ? 'hidden' : '' }}">No applicants</p>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    <script>
        const toggleEmptyState = (column) => {
            const hasCards = column.querySelector('.candidate-card') !== null;
            const emptyMessage = column.querySelector('.empty-message');
            if (emptyMessage) {
                emptyMessage.classList.toggle('hidden', hasCards);
            }
        };

        document.querySelectorAll('.kanban-column').forEach(column => {
            toggleEmptyState(column);

            new Sortable(column, {
                group: 'shared',
                animation: 150,
                draggable: '.candidate-card',
                onEnd: async function (evt) {
                    const candidateId = evt.item.dataset.id;
                    const newStatus = evt.to.dataset.status;
                    const oldStatus = evt.from.dataset.status;

                    toggleEmptyState(evt.from);
                    toggleEmptyState(evt.to);

                    if (!candidateId || !newStatus || newStatus === oldStatus) {
                        return;
                    }

                    const response = await fetch("{{ route('candidate.update.status') }}", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            "Accept": "application/json",
                            "X-CSRF-TOKEN": "{{ csrf_token() }}"
                        },
                        credentials: "same-origin",
                        body: JSON.stringify({
                            id: candidateId,
                            status: newStatus
                        })
                    });

                    if (!response.ok) {
                        window.location.reload();
                    }
                }
            });
        });
    </script>
</x-layout>
