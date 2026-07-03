<x-recruiter-layout>
    @push('styles')
    <style>
        .trash-wrap { font-family: 'DM Sans', ui-sans-serif, system-ui, sans-serif; max-width: 1200px; margin: 0 auto; padding: 8px 0 40px; }
        .trash-header {
            background: linear-gradient(135deg, #7f1d1d 0%, #dc2626 100%);
            border-radius: 12px; padding: 22px 26px;
            display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
            margin-bottom: 20px;
        }
        .trash-header h3 { color: #fff; font-size: 20px; font-weight: 700; margin: 0; }
        .trash-header p  { color: #fca5a5; font-size: 12px; margin: 3px 0 0; }
        .trash-pill {
            background: rgba(255,255,255,.15); color: #fff; font-size: 11px; font-weight: 600;
            padding: 5px 13px; border-radius: 9999px; border: 1px solid rgba(255,255,255,.25);
            display: inline-flex; align-items: center; gap: 5px; text-decoration: none;
        }
        .trash-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; overflow: hidden; }
        .trash-table { width: 100%; border-collapse: collapse; }
        .trash-table thead tr th {
            background: #7f1d1d; color: #fff; font-size: 11px; font-weight: 600;
            letter-spacing: .06em; text-transform: uppercase; padding: 13px 16px;
            white-space: nowrap; border: none; text-align: left;
        }
        .trash-table tbody tr td {
            padding: 12px 16px; font-size: 13px; color: #374151;
            border-bottom: 1px solid #f1f5f9; vertical-align: middle;
        }
        .trash-table tbody tr:last-child td { border-bottom: none; }
        .trash-table tbody tr:hover td { background: #fff5f5; }
        .trash-table tbody tr:nth-child(even) td { background: #fafafa; }
        .trash-table tbody tr:nth-child(even):hover td { background: #fff5f5; }
        .btn-restore {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 5px 14px; background: #059669; color: #fff;
            border: none; border-radius: 7px; font-size: 12px; font-weight: 600;
            cursor: pointer; transition: background .15s; text-decoration: none;
        }
        .btn-restore:hover { background: #047857; }
        .btn-force-delete {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 5px 14px; background: #dc2626; color: #fff;
            border: none; border-radius: 7px; font-size: 12px; font-weight: 600;
            cursor: pointer; transition: background .15s;
        }
        .btn-force-delete:hover { background: #b91c1c; }
        .empty-trash {
            padding: 60px 20px; text-align: center;
        }
        .empty-trash i { font-size: 48px; color: #d1d5db; display: block; margin-bottom: 16px; }
        .empty-trash p { font-size: 15px; font-weight: 600; color: #6b7280; margin: 0; }
        .empty-trash span { font-size: 13px; color: #9ca3af; margin-top: 4px; display: block; }
    </style>
    @endpush

    <div class="trash-wrap">

        {{-- Header --}}
        <div class="trash-header">
            <div>
                <h3><i class="fa-solid fa-trash-can" style="margin-right:8px;opacity:.8;"></i>Trash</h3>
                <p>Soft-deleted applicants &rsaquo; restore or permanently remove</p>
            </div>
            <a href="{{ route('dashboard.recruitment') }}" class="trash-pill">
                <i class="fa-solid fa-arrow-left"></i> Back to Applicants
            </a>
        </div>

        {{-- Flash --}}
        @if(session('success'))
            <div style="background:#f0fdf4;border:1px solid #a7f3d0;border-radius:10px;padding:12px 18px;color:#065f46;font-size:13px;font-weight:600;margin-bottom:16px;">
                <i class="fa-solid fa-circle-check" style="margin-right:6px;color:#059669;"></i>{{ session('success') }}
            </div>
        @endif

        {{-- Table card --}}
        <div class="trash-card">
            @if($trashedApplicants->isEmpty())
                <div class="empty-trash">
                    <i class="fa-solid fa-trash-can"></i>
                    <p>Trash is empty</p>
                    <span>Deleted applicants will appear here and can be restored</span>
                </div>
            @else
                <table class="trash-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Job</th>
                            <th>Status at deletion</th>
                            <th>Deleted On</th>
                            <th style="text-align:center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($trashedApplicants as $applicant)
                            <tr>
                                <td style="font-weight:600;color:#1e293b;">{{ $applicant->full_name }}</td>
                                <td style="color:#6b7280;">{{ $applicant->contact_email }}</td>
                                <td style="color:#6b7280;">{{ $applicant->job?->title ?? '—' }}</td>
                                <td>
                                    @php
                                        $statusMap = [
                                            'in_review'           => ['In Review',           '#fef3c7','#92400e','#fde68a'],
                                            'selected'            => ['Selected',             '#d1fae5','#065f46','#a7f3d0'],
                                            'not_selected'        => ['Not Selected',         '#fee2e2','#991b1b','#fca5a5'],
                                            'scheduled_interview' => ['Interview Scheduled',  '#dbeafe','#1d4ed8','#bfdbfe'],
                                        ];
                                        $s = $applicant->withdrawn_at ? 'withdrawn' : ($applicant->status ?? 'scheduled_interview');
                                        [$slabel, $sbg, $scol, $sbdr] = $statusMap[$s] ?? ['Interview Scheduled','#dbeafe','#1d4ed8','#bfdbfe'];
                                        if ($s === 'withdrawn') { $slabel = 'Withdrawn'; $sbg = '#f3f4f6'; $scol = '#6b7280'; $sbdr = '#d1d5db'; }
                                    @endphp
                                    <span style="display:inline-flex;align-items:center;padding:3px 10px;border-radius:9999px;font-size:11px;font-weight:600;background:{{ $sbg }};color:{{ $scol }};border:1px solid {{ $sbdr }};">
                                        {{ $slabel }}
                                    </span>
                                </td>
                                <td style="color:#9ca3af;font-size:12px;">{{ $applicant->deleted_at?->format('jS M Y, h:i A') }}</td>
                                <td style="text-align:center;">
                                    <div style="display:flex;align-items:center;justify-content:center;gap:8px;">
                                        <form method="POST" action="{{ route('applicants.restore', $applicant->id) }}">
                                            @csrf
                                            <button type="submit" class="btn-restore">
                                                <i class="fa-solid fa-rotate-left"></i> Restore
                                            </button>
                                        </form>
                                        @role('Senior Recruiter')
                                        <form method="POST" action="{{ route('applicants.force-delete', $applicant->id) }}" class="force-delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-force-delete">
                                                <i class="fa-solid fa-trash"></i> Delete Forever
                                            </button>
                                        </form>
                                        @endrole
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if($trashedApplicants->hasPages())
                    <div style="padding:16px;border-top:1px solid #f1f5f9;">
                        {{ $trashedApplicants->links() }}
                    </div>
                @endif
            @endif
        </div>

    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script>
        document.querySelectorAll('.force-delete-form').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Delete permanently?',
                    text: 'This cannot be undone. The resume file will also be removed.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Yes, delete forever',
                    cancelButtonText: 'Cancel',
                }).then(function (result) {
                    if (result.isConfirmed) form.submit();
                });
            });
        });
    </script>
    @endpush
</x-recruiter-layout>
