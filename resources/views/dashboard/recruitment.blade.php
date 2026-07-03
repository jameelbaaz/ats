<x-recruiter-layout :showSidebar="false">
    @push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <style>
        /* ── Stat cards ──────────────────────────────────────────────── */
        .recruit-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }
        .stat-card {
            border-radius: 12px;
            padding: 16px 18px;
            display: flex;
            align-items: center;
            gap: 14px;
            border: 1px solid transparent;
            transition: transform .15s, box-shadow .15s;
        }
        .stat-card { cursor: pointer; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(0,0,0,.1); }
        .stat-total.stat-active    { box-shadow: 0 0 0 3px #2563eb, 0 6px 18px rgba(37,99,235,.2); transform: translateY(-2px); }
        .stat-scheduled.stat-active { box-shadow: 0 0 0 3px #0284c7, 0 6px 18px rgba(2,132,199,.2); transform: translateY(-2px); }
        .stat-review.stat-active    { box-shadow: 0 0 0 3px #d97706, 0 6px 18px rgba(217,119,6,.2); transform: translateY(-2px); }
        .stat-selected.stat-active  { box-shadow: 0 0 0 3px #059669, 0 6px 18px rgba(5,150,105,.2); transform: translateY(-2px); }
        .stat-rejected.stat-active  { box-shadow: 0 0 0 3px #dc2626, 0 6px 18px rgba(220,38,38,.2); transform: translateY(-2px); }
        .stat-icon {
            width: 42px; height: 42px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 17px;
            flex-shrink: 0;
        }
        .stat-value { display: block; font-size: 24px; font-weight: 800; line-height: 1; }
        .stat-label { display: block; font-size: 11px; font-weight: 600; margin-top: 3px; text-transform: uppercase; letter-spacing: .05em; opacity: .75; }

        .stat-total    { background: #eff6ff; border-color: #bfdbfe; color: #1e40af; }
        .stat-total    .stat-icon { background: #dbeafe; color: #2563eb; }

        .stat-scheduled { background: #f0f9ff; border-color: #bae6fd; color: #075985; }
        .stat-scheduled .stat-icon { background: #e0f2fe; color: #0284c7; }

        .stat-review   { background: #fffbeb; border-color: #fde68a; color: #78350f; }
        .stat-review   .stat-icon { background: #fef3c7; color: #d97706; }

        .stat-selected { background: #f0fdf4; border-color: #a7f3d0; color: #065f46; }
        .stat-selected .stat-icon { background: #d1fae5; color: #059669; }

        .stat-rejected { background: #fff1f2; border-color: #fecdd3; color: #9f1239; }
        .stat-rejected .stat-icon { background: #fee2e2; color: #dc2626; }

        /* ── Page header ──────────────────────────────────────────────── */
        .recruit-header {
            background: linear-gradient(135deg, #1e3a5f 0%, #2563eb 100%);
            border-radius: 12px 12px 0 0;
            padding: 22px 26px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .recruit-header h3 { color: #fff; font-size: 20px; font-weight: 700; margin: 0; }
        .recruit-header p  { color: #93c5fd; font-size: 12px; margin: 3px 0 0; }
        .recruit-header-actions { display: flex; align-items: center; gap: 8px; }
        .recruit-pill {
            background: rgba(255,255,255,.15);
            color: #fff;
            font-size: 11px;
            font-weight: 600;
            padding: 5px 13px;
            border-radius: 9999px;
            border: 1px solid rgba(255,255,255,.25);
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        /* ── Toolbar (export buttons) ─────────────────────────────────── */
        .dt-toolbar { display: flex; align-items: center; gap: 6px; padding-bottom: 10px; flex-wrap: wrap; }
        .dt-buttons { display: flex; gap: 6px; flex-wrap: wrap; }
        #dashboard-table_length { margin-left: auto; }
        .dt-button {
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            padding: 6px 13px !important;
            background: #1e3a5f !important;
            color: #fff !important;
            border: none !important;
            border-radius: 7px !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            cursor: pointer;
            transition: background .15s, box-shadow .15s;
            box-shadow: none !important;
            white-space: nowrap;
        }
        .dt-button:hover {
            background: #163053 !important;
            box-shadow: 0 3px 8px rgba(30,58,95,.35) !important;
        }
        .dt-button:focus { outline: none !important; box-shadow: 0 0 0 3px rgba(59,130,246,.3) !important; }

        #dashboard-table_length label { display: flex; align-items: center; gap: 6px; font-size: 13px; color: #6b7280; }
        #dashboard-table_length select {
            padding: 6px 10px;
            border: 1px solid #d1d5db; border-radius: 7px;
            font-size: 13px; outline: none; cursor: pointer;
            transition: border-color .15s;
        }
        #dashboard-table_length select:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,.15); }

        .dt-search-wrap { position: relative; display: inline-flex; align-items: center; }
        .dt-search-wrap .dt-search-icon {
            position: absolute; left: 10px; color: #9ca3af; font-size: 13px; pointer-events: none;
        }
        #dashboard-table_filter label { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #6b7280; }
        #dashboard-table_filter input[type="search"] {
            padding: 7px 13px 7px 32px;
            border: 1px solid #d1d5db; border-radius: 8px;
            font-size: 13px; outline: none; min-width: 240px;
            transition: border-color .15s, box-shadow .15s;
        }
        #dashboard-table_filter input[type="search"]:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,.15);
        }

        /* ── Table ────────────────────────────────────────────────────── */
        #dashboard-table { width: 100% !important; border-collapse: collapse; }

        #dashboard-table thead tr th {
            background: #1e3a5f;
            color: #fff;
            font-size: 11px; font-weight: 600;
            letter-spacing: .06em; text-transform: uppercase;
            padding: 12px 14px;
            border: none !important;
            white-space: nowrap;
        }
        table.dataTable thead .sorting::before,
        table.dataTable thead .sorting_asc::before,
        table.dataTable thead .sorting_desc::before,
        table.dataTable thead .sorting::after,
        table.dataTable thead .sorting_asc::after,
        table.dataTable thead .sorting_desc::after { opacity: .5; }

        #dashboard-table tbody tr td {
            padding: 11px 14px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            font-size: 13px;
            color: #374151;
        }
        #dashboard-table tbody tr:nth-child(even) td { background: #f8fafc; }
        #dashboard-table tbody tr:hover td { background: #eff6ff; transition: background .1s; }

        #dashboard-table_processing {
            background: rgba(255,255,255,.95) !important;
            border: 1px solid #e5e7eb !important;
            border-radius: 8px !important;
            color: #1e3a5f !important;
            font-weight: 600 !important;
            padding: 8px 20px !important;
        }

        /* ── Footer ───────────────────────────────────────────────────── */
        .dt-footer {
            display: flex; align-items: center;
            justify-content: space-between;
            padding-top: 14px; flex-wrap: wrap; gap: 8px;
        }
        #dashboard-table_info { font-size: 12px; color: #9ca3af; }
        #dashboard-table_paginate { display: flex; gap: 4px; }
        #dashboard-table_paginate .paginate_button {
            padding: 5px 11px;
            border: 1px solid #e5e7eb; border-radius: 7px;
            font-size: 13px; cursor: pointer;
            color: #374151 !important;
            background: #fff;
            transition: all .15s;
            text-decoration: none !important;
        }
        #dashboard-table_paginate .paginate_button:hover:not(.disabled):not(.current) {
            background: #eff6ff !important; border-color: #93c5fd; color: #1e3a5f !important;
        }
        #dashboard-table_paginate .paginate_button.current,
        #dashboard-table_paginate .paginate_button.current:hover {
            background: #1e3a5f !important; color: #fff !important; border-color: #1e3a5f !important;
        }
        #dashboard-table_paginate .paginate_button.disabled,
        #dashboard-table_paginate .paginate_button.disabled:hover {
            color: #d1d5db !important; cursor: default; background: #fff !important;
        }

        /* ── Status badges ────────────────────────────────────────────── */
        .status-badge {
            display: inline-flex; align-items: center;
            padding: 3px 10px; border-radius: 9999px;
            font-size: 11px; font-weight: 600;
            border: 1px solid transparent; white-space: nowrap;
        }
        .status-scheduled { background: #dbeafe; color: #1d4ed8; border-color: #bfdbfe; }
        .status-review    { background: #fef3c7; color: #92400e; border-color: #fde68a; }
        .status-selected  { background: #d1fae5; color: #065f46; border-color: #a7f3d0; }
        .status-rejected  { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }

        /* ── Action menu ──────────────────────────────────────────────── */
        .dt-action-wrap { position: relative; display: inline-block; }
        .dt-action-btn {
            display: inline-flex; align-items: center; justify-content: center;
            width: 30px; height: 30px;
            background: #f1f5f9; border: 1px solid #e5e7eb;
            border-radius: 6px; cursor: pointer; color: #475569;
            transition: background .15s;
        }
        .dt-action-btn:hover { background: #e2e8f0; }
        .dt-action-menu {
            position: absolute; right: 0; top: calc(100% + 4px);
            min-width: 155px; background: #fff;
            border: 1px solid #e5e7eb; border-radius: 10px;
            box-shadow: 0 8px 24px rgba(0,0,0,.12);
            z-index: 50; overflow: hidden; padding: 4px 0;
        }
        .dt-action-link {
            display: block; padding: 8px 14px;
            font-size: 13px; color: #374151; text-decoration: none;
            transition: background .1s;
        }
        .dt-action-link:hover { background: #f0f7ff; color: #1e3a5f; }
        .dt-action-disabled { color: #9ca3af; cursor: default; }
        .dt-action-delete {
            display: block; width: 100%; text-align: left;
            padding: 8px 14px; font-size: 13px; color: #dc2626;
            background: none; border: none; cursor: pointer;
            border-top: 1px solid #fee2e2; margin-top: 4px;
            transition: background .1s;
        }
        .dt-action-delete:hover { background: #fff5f5; }
        .dt-preview-btn { width: 100%; text-align: left; background: none; border: none; cursor: pointer; gap: 8px; display: flex; align-items: center; }
        /* Scoped hide/show for action menus — avoids overriding Tailwind's md:flex on the page header nav */
        .dt-action-menu { display: none; }
        .dt-action-menu:not(.hidden) { display: block; }

        /* ── Bulk toolbar ─────────────────────────────────────────────── */
        #bulk-toolbar {
            display: flex; align-items: center; gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 10px;
            padding: 10px 16px;
            background: #eef2ff;
            border: 1px solid #c7d2fe;
            border-radius: 10px;
        }
        #bulk-toolbar.hidden { display: none !important; }
        #bulk-count { font-size: 13px; font-weight: 700; color: #4338ca; white-space: nowrap; }
        #bulk-status {
            padding: 6px 10px; border: 1px solid #a5b4fc; border-radius: 7px;
            font-size: 13px; font-weight: 500; color: #1e1b4b;
            background: #fff; outline: none; cursor: pointer;
            transition: border-color .15s;
        }
        #bulk-status:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.15); }
        #bulk-apply {
            padding: 6px 16px; background: #4f46e5; color: #fff;
            border: none; border-radius: 7px; font-size: 13px; font-weight: 600;
            cursor: pointer; transition: background .15s;
        }
        #bulk-apply:hover:not(:disabled) { background: #4338ca; }
        #bulk-apply:disabled { opacity: .45; cursor: not-allowed; }
        #bulk-deselect {
            font-size: 12px; font-weight: 600; color: #6366f1;
            background: none; border: none; cursor: pointer; text-decoration: underline;
        }
        #bulk-deselect:hover { color: #4338ca; }
        #bulk-delete {
            padding: 6px 16px; background: #dc2626; color: #fff;
            border: none; border-radius: 7px; font-size: 13px; font-weight: 600;
            cursor: pointer; transition: background .15s; margin-left: 4px;
        }
        #bulk-delete:hover { background: #b91c1c; }

        /* ── Resume Preview Panel ─────────────────────────────────────── */
        .rp-backdrop {
            position: fixed; inset: 0;
            background: rgba(15,23,42,.5);
            z-index: 200;
            opacity: 0; pointer-events: none;
            transition: opacity .25s;
        }
        .rp-backdrop.rp-open { opacity: 1; pointer-events: all; }

        .rp-panel {
            position: fixed; top: 0; right: 0; bottom: 0;
            width: 500px; max-width: 95vw;
            background: #fff;
            box-shadow: -6px 0 40px rgba(0,0,0,.18);
            z-index: 201;
            display: flex; flex-direction: column;
            transform: translateX(100%);
            transition: transform .3s cubic-bezier(.4,0,.2,1);
        }
        .rp-panel.rp-open { transform: translateX(0); }

        /* header */
        .rp-header {
            background: linear-gradient(135deg, #1e3a5f 0%, #2563eb 100%);
            padding: 18px 20px;
            display: flex; align-items: center; gap: 14px;
            flex-shrink: 0;
        }
        .rp-avatar {
            width: 48px; height: 48px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; font-weight: 800; color: #fff;
            flex-shrink: 0; border: 2px solid rgba(255,255,255,.3);
        }
        .rp-header-info { flex: 1; min-width: 0; }
        .rp-header-info h4 {
            color: #fff; font-size: 15px; font-weight: 700; margin: 0;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .rp-header-info p {
            color: #93c5fd; font-size: 12px; margin: 3px 0 0;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .rp-close {
            width: 32px; height: 32px; border-radius: 8px;
            background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.25);
            color: #fff; font-size: 16px; cursor: pointer; line-height: 1;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; transition: background .15s;
        }
        .rp-close:hover { background: rgba(255,255,255,.28); }

        /* meta */
        .rp-meta {
            padding: 14px 20px 16px;
            border-bottom: 1px solid #e5e7eb;
            flex-shrink: 0;
        }
        .rp-meta-status { margin-bottom: 12px; }
        .rp-grid {
            display: grid; grid-template-columns: 1fr 1fr;
            gap: 10px 20px;
        }
        .rp-item label {
            display: block; font-size: 10px; font-weight: 700;
            letter-spacing: .06em; text-transform: uppercase;
            color: #9ca3af; margin-bottom: 2px;
        }
        .rp-item span { font-size: 13px; color: #1f2937; font-weight: 500; }
        .rp-item a    { font-size: 13px; color: #2563eb; text-decoration: none; }
        .rp-item a:hover { text-decoration: underline; }

        /* resume section */
        .rp-resume-section { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
        .rp-resume-bar {
            display: flex; align-items: center; justify-content: space-between;
            padding: 9px 20px; border-bottom: 1px solid #e5e7eb;
            background: #f8fafc; flex-shrink: 0;
        }
        .rp-resume-bar span { font-size: 12px; font-weight: 600; color: #374151; }
        .rp-resume-bar a {
            font-size: 12px; font-weight: 600; color: #2563eb;
            text-decoration: none; display: inline-flex; align-items: center; gap: 5px;
        }
        .rp-resume-bar a:hover { text-decoration: underline; }
        #rp-iframe { flex: 1; border: none; width: 100%; min-height: 0; }
        .rp-no-resume {
            flex: 1; display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: 10px; color: #9ca3af;
        }
        .rp-no-resume i { font-size: 42px; }
        .rp-no-resume p { font-size: 13px; font-weight: 500; margin: 0; }
    </style>
    @endpush

    <section class="flex flex-col gap-0">

        {{-- ── Stat cards ── --}}
        <div class="recruit-stats">
            <div class="stat-card stat-total" data-stat="total" title="Show all applicants">
                <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
                <div>
                    <span class="stat-value">{{ $stats['total'] }}</span>
                    <span class="stat-label">Total</span>
                </div>
            </div>
            <div class="stat-card stat-scheduled" data-stat="scheduled" title="Filter by Interview Scheduled">
                <div class="stat-icon"><i class="fa-solid fa-calendar-check"></i></div>
                <div>
                    <span class="stat-value">{{ $stats['scheduled'] }}</span>
                    <span class="stat-label">Scheduled</span>
                </div>
            </div>
            <div class="stat-card stat-review" data-stat="in_review" title="Filter by In Review">
                <div class="stat-icon"><i class="fa-solid fa-magnifying-glass-chart"></i></div>
                <div>
                    <span class="stat-value">{{ $stats['in_review'] }}</span>
                    <span class="stat-label">In Review</span>
                </div>
            </div>
            <div class="stat-card stat-selected" data-stat="selected" title="Filter by Selected">
                <div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div>
                <div>
                    <span class="stat-value">{{ $stats['selected'] }}</span>
                    <span class="stat-label">Selected</span>
                </div>
            </div>
            <div class="stat-card stat-rejected" data-stat="rejected" title="Filter by Not Selected">
                <div class="stat-icon"><i class="fa-solid fa-circle-xmark"></i></div>
                <div>
                    <span class="stat-value">{{ $stats['rejected'] }}</span>
                    <span class="stat-label">Not Selected</span>
                </div>
            </div>
        </div>

        {{-- ── Main card ── --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 w-full overflow-hidden">

            <div class="recruit-header">
                <div>
                    <h3><i class="fa-solid fa-table-list mr-2 opacity-80"></i>Applicants</h3>
                    @if($filterJob)
                        <p>Recruitment Dashboard &rsaquo; <span style="color:#fff;font-weight:600;">{{ $filterJob->title }}</span>
                            @if($filterJob->company_name) &rsaquo; {{ $filterJob->company_name }}@endif
                        </p>
                    @else
                        <p>Recruitment Dashboard &rsaquo; All Applicants</p>
                    @endif
                </div>
                <div class="recruit-header-actions">
                    <a href="{{ route('dashboard.recruiter') }}"
                       class="recruit-pill" style="text-decoration:none;">
                        <i class="fa-solid fa-arrow-left"></i> Dashboard
                    </a>
                    @php
                        $trashCount = \App\Models\Applicant::onlyTrashed()
                            ->when(! auth()->user()->hasRole('Senior Recruiter'), fn($q) => $q->whereHas('job', fn($j) => $j->visibleTo(auth()->user())))
                            ->count();
                    @endphp
                    <a href="{{ route('dashboard.trash') }}" class="recruit-pill" style="text-decoration:none;{{ $trashCount > 0 ? 'background:rgba(220,38,38,.3);border-color:rgba(252,165,165,.5);' : '' }}">
                        <i class="fa-solid fa-trash-can"></i> Trash
                        @if($trashCount > 0)
                            <span style="background:#dc2626;color:#fff;border-radius:9999px;padding:1px 7px;font-size:10px;font-weight:700;margin-left:2px;">{{ $trashCount }}</span>
                        @endif
                    </a>
                    @if($filterJob)
                        <a href="{{ route('dashboard.recruitment') }}" class="recruit-pill" style="text-decoration:none;background:rgba(239,68,68,.25);border-color:rgba(252,165,165,.5);">
                            <i class="fa-solid fa-xmark"></i> Clear filter
                        </a>
                    @endif
                    <span class="recruit-pill"><i class="fa-solid fa-circle-dot"></i> Live Data</span>
                </div>
            </div>

            <div class="p-5">
                <p id="dt-error" class="text-sm text-red-600 mb-3 hidden"></p>

                {{-- Column filters --}}
                <div class="mb-4 flex flex-col gap-2">
                    {{-- Row 1: Global search + Skills --}}
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:gap-2">
                        <div class="flex-1 min-w-0">
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Search</label>
                            <div class="relative">
                                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                                <input id="global-search-filter" type="text" placeholder="Search name, email, phone..."
                                    class="w-full pl-8 pr-3 py-2 border border-gray-200 rounded-lg text-sm outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100">
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Skills</label>
                            <div class="relative">
                                <i class="fa-solid fa-tags absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                                <input id="skills-filter" type="text" placeholder="e.g. Laravel, PHP, MySQL..."
                                    class="w-full pl-8 pr-3 py-2 border border-gray-200 rounded-lg text-sm outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100">
                            </div>
                        </div>
                    </div>
                    {{-- Row 2: Job Title + Job Description + Location + Clear All --}}
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:gap-2">
                        <div class="flex-1 min-w-0">
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Job Title</label>
                            <div class="relative">
                                <i class="fa-solid fa-briefcase absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                                <input id="job-title-filter" type="text" placeholder="Filter by job title..."
                                    class="w-full pl-8 pr-3 py-2 border border-gray-200 rounded-lg text-sm outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100">
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Job Description</label>
                            <div class="relative">
                                <i class="fa-solid fa-file-lines absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                                <input id="job-desc-filter" type="text" placeholder="Search in description..."
                                    class="w-full pl-8 pr-3 py-2 border border-gray-200 rounded-lg text-sm outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100">
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Location</label>
                            <div class="relative">
                                <i class="fa-solid fa-location-dot absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                                <input id="location-filter" type="text" placeholder="Filter by location..."
                                    class="w-full pl-8 pr-3 py-2 border border-gray-200 rounded-lg text-sm outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100">
                            </div>
                        </div>
                        <button id="filters-clear-all" type="button"
                            class="shrink-0 self-end px-3 py-2 text-xs font-semibold text-gray-500 border border-gray-200 rounded-lg hover:bg-gray-50 hidden">
                            Clear All
                        </button>
                    </div>
                </div>

                {{-- Bulk action toolbar --}}
                <div id="bulk-toolbar" class="hidden">
                    <span id="bulk-count">0 selected</span>
                    <select id="bulk-status">
                        <option value="">Change status to...</option>
                        <option value="in_review">In Review</option>
                        <option value="scheduled_interview">Interview Scheduled</option>
                        <option value="selected">Selected</option>
                        <option value="not_selected">Not Selected</option>
                    </select>
                    <button id="bulk-apply" type="button" disabled>Apply</button>
                    <button id="bulk-deselect" type="button">Deselect all</button>
                    @role('Senior Recruiter')
                    <button id="bulk-delete" type="button">
                        <i class="fa-solid fa-trash" style="margin-right:5px;"></i>Delete selected
                    </button>
                    @endrole
                </div>

                <div class="overflow-x-auto">
                    {!! $dataTable->table(['id' => 'dashboard-table', 'class' => 'table w-full']) !!}
                </div>
            </div>
        </div>
    </section>

    {{-- ── Resume Preview Panel ── --}}
    <div id="rp-backdrop" class="rp-backdrop"></div>
    <div id="rp-panel" class="rp-panel" role="dialog" aria-modal="true" aria-label="Applicant Preview">

        <div class="rp-header">
            <div id="rp-avatar" class="rp-avatar">??</div>
            <div class="rp-header-info">
                <h4 id="rp-name"></h4>
                <p id="rp-job-title"></p>
            </div>
            <button id="rp-close" class="rp-close" aria-label="Close panel">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="rp-meta">
            <div class="rp-meta-status" id="rp-status"></div>
            <div class="rp-grid">
                <div class="rp-item">
                    <label>Email</label>
                    <span id="rp-email"></span>
                </div>
                <div class="rp-item">
                    <label>Phone</label>
                    <span id="rp-phone"></span>
                </div>
                <div class="rp-item">
                    <label>CTC (LPA)</label>
                    <span id="rp-ctc"></span>
                </div>
                <div class="rp-item">
                    <label>Expected (LPA)</label>
                    <span id="rp-expected"></span>
                </div>
                <div class="rp-item">
                    <label>Experience</label>
                    <span id="rp-experience"></span>
                </div>
                <div class="rp-item">
                    <label>Notice Period</label>
                    <span id="rp-notice"></span>
                </div>
                <div class="rp-item">
                    <label>Location</label>
                    <span id="rp-location"></span>
                </div>
                <div class="rp-item">
                    <label>Applied On</label>
                    <span id="rp-applied"></span>
                </div>
            </div>
        </div>

        <div class="rp-resume-section">
            <div class="rp-resume-bar" id="rp-resume-bar">
                <span><i class="fa-solid fa-file-pdf" style="color:#dc2626;margin-right:6px"></i>Resume</span>
                <a id="rp-download" href="#" target="_blank">
                    <i class="fa-solid fa-arrow-down-to-line"></i> Download
                </a>
            </div>
            <iframe id="rp-iframe" src="" title="Resume PDF"></iframe>
            <div class="rp-no-resume" id="rp-no-resume" style="display:none">
                <i class="fa-solid fa-file-slash"></i>
                <p>No resume uploaded</p>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
    <script>
        (function () {
            var avatarPalette = ['#3b82f6','#8b5cf6','#ec4899','#f97316','#10b981','#06b6d4','#f59e0b','#ef4444'];

            function avatarHtml(name) {
                if (!name) return '<span style="color:#9ca3af">—</span>';
                var initials = name.trim().split(/\s+/).slice(0, 2).map(function(w){ return w[0].toUpperCase(); }).join('');
                var bg = avatarPalette[name.charCodeAt(0) % avatarPalette.length];
                return '<div style="display:flex;align-items:center;gap:9px">' +
                    '<span style="display:inline-flex;align-items:center;justify-content:center;' +
                    'width:32px;height:32px;border-radius:50%;background:' + bg + ';' +
                    'color:#fff;font-size:11px;font-weight:700;flex-shrink:0;">' + initials + '</span>' +
                    '<span style="font-weight:500">' + name + '</span></div>';
            }

            function emailHtml(email) {
                if (!email) return '<span style="color:#9ca3af">—</span>';
                return '<a href="mailto:' + email + '" style="color:#2563eb;text-decoration:none;font-size:12px;" ' +
                    'onmouseover="this.style.textDecoration=\'underline\'" ' +
                    'onmouseout="this.style.textDecoration=\'none\'">' + email + '</a>';
            }

            function showError(message) {
                var el = document.getElementById('dt-error');
                if (!el) return;
                el.textContent = message;
                el.classList.remove('hidden');
            }

            function renderFallbackRows(rows) {
                var table = document.getElementById('dashboard-table');
                if (!table) return;
                var tbody = document.createElement('tbody');
                rows.forEach(function (row) {
                    var tr = document.createElement('tr');
                    tr.innerHTML =
                        '<td></td>' +
                        '<td>' + avatarHtml(row.full_name ?? '') + '</td>' +
                        '<td>' + emailHtml(row.contact_email ?? '') + '</td>' +
                        '<td>' + (row.contact_phone ?? '') + '</td>' +
                        '<td>' + (row.job_title ?? '') + '</td>' +
                        '<td>' + (row.status ?? '') + '</td>' +
                        '<td>' + (row.ctc_lpa ?? '') + '</td>' +
                        '<td>' + (row.expected_salary_lpa ?? '') + '</td>' +
                        '<td>' + (row.relevant_experience ?? '') + '</td>' +
                        '<td>' + (row.notice_period ?? '') + '</td>' +
                        '<td>' + (row.location ?? '') + '</td>' +
                        '<td style="display:none">' + (row.job_description ?? '') + '</td>' +
                        '<td>' + (row.created_at ?? '') + '</td>' +
                        '<td>' + (row.action ?? '') + '</td>';
                    tbody.appendChild(tr);
                });
                var oldBody = table.querySelector('tbody');
                if (oldBody) oldBody.remove();
                table.appendChild(tbody);
            }

            var selectedIds = new Set();
            var dtInstance = null;
            var activeStatFilter = null;
            var activeJobFilter = @json($filterJobId ?? null);

            function updateBulkToolbar() {
                var count = selectedIds.size;
                var $toolbar = jQuery('#bulk-toolbar');
                if (count > 0) {
                    $toolbar.removeClass('hidden');
                    jQuery('#bulk-count').text(count + ' selected');
                } else {
                    $toolbar.addClass('hidden');
                }
                jQuery('#bulk-apply').prop('disabled', count === 0 || jQuery('#bulk-status').val() === '');
            }

            function syncCheckboxes() {
                jQuery('#dashboard-table tbody .row-cb').each(function () {
                    jQuery(this).prop('checked', selectedIds.has(parseInt(this.value)));
                });
                var total = jQuery('#dashboard-table tbody .row-cb').length;
                var checked = jQuery('#dashboard-table tbody .row-cb:checked').length;
                jQuery('#select-all-cb').prop('indeterminate', checked > 0 && checked < total)
                                        .prop('checked', total > 0 && checked === total);
            }

            function initDataTable() {
                if (!window.jQuery) { showError('jQuery did not load.'); return; }

                if (!jQuery.fn || !jQuery.fn.DataTable) {
                    showError('DataTables plugin did not load. Showing fallback rows.');
                    jQuery.get('{{ route('dashboard.datatable', [], false) }}', { draw: 1, start: 0, length: 10 })
                        .done(function (resp) { renderFallbackRows(resp.data || []); });
                    return;
                }

                if (jQuery.fn.dataTable.isDataTable('#dashboard-table')) {
                    jQuery('#dashboard-table').DataTable().destroy();
                }

                dtInstance = jQuery('#dashboard-table').DataTable({
                    processing: true,
                    serverSide: true,
                    dom: '<"dt-toolbar"Bl>rt<"dt-footer"ip>',
                    buttons: [
                        { extend: 'excel', text: '<i class="fa-solid fa-file-excel"></i> Excel', exportOptions: { columns: [1,2,3,4,5,6,7,8,9,10,12] } },
                        { extend: 'csv',   text: '<i class="fa-solid fa-file-csv"></i> CSV',   exportOptions: { columns: [1,2,3,4,5,6,7,8,9,10,12] } },
                        { extend: 'pdf',   text: '<i class="fa-solid fa-file-pdf"></i> PDF',   exportOptions: { columns: [1,2,3,4,5,6,7,8,9,10,12] } },
                        { extend: 'print', text: '<i class="fa-solid fa-print"></i> Print',    exportOptions: { columns: [1,2,3,4,5,6,7,8,9,10,12] } },
                        {
                            text: '<i class="fa-solid fa-rotate-left"></i> Reset',
                            action: function (e, dt) {
                                activeStatFilter = null;
                                activeJobFilter  = null;
                                jQuery('.stat-card').removeClass('stat-active');
                                dt.search('').columns().search('').order([[13, 'desc']]).draw();
                                jQuery('#global-search-filter, #skills-filter, #job-title-filter, #job-desc-filter, #location-filter').val('');
                                jQuery('#filters-clear-all').addClass('hidden');
                            }
                        },
                        {
                            text: '<i class="fa-solid fa-rotate"></i> Reload',
                            action: function (e, dt) { dt.ajax.reload(); }
                        }
                    ],
                    ajax: {
                        url: '{{ route('dashboard.datatable', [], false) }}',
                        type: 'GET',
                        data: function (d) {
                            if (activeStatFilter) d.status_filter = activeStatFilter;
                            if (activeJobFilter)  d.job_id = activeJobFilter;
                            return d;
                        },
                        error: function (xhr) { showError('DataTables AJAX failed: HTTP ' + xhr.status); }
                    },
                    order: [[13, 'desc']],
                    columns: [
                        {
                            data: 'checkbox', name: 'checkbox',
                            orderable: false, searchable: false, className: 'text-center'
                        },
                        {
                            data: 'full_name', name: 'full_name',
                            render: function (data) { return avatarHtml(data); }
                        },
                        {
                            data: 'contact_email', name: 'contact_email',
                            render: function (data) { return emailHtml(data); }
                        },
                        { data: 'contact_phone',           name: 'contact_phone' },
                        { data: 'job_title',               name: 'job_title',           orderable: false, searchable: true },
                        { data: 'status',                  name: 'status',              searchable: false },
                        { data: 'ctc_lpa',                 name: 'ctc_lpa' },
                        { data: 'expected_salary_lpa',     name: 'expected_salary_lpa' },
                        { data: 'relevant_experience',     name: 'relevant_experience' },
                        { data: 'notice_period',           name: 'notice_period' },
                        { data: 'location',                name: 'location' },
                        { data: 'skills',                  name: 'skills',              orderable: false, visible: false },
                        { data: 'job_description',         name: 'job_description',     orderable: false, visible: false },
                        { data: 'created_at',              name: 'created_at',          searchable: false },
                        { data: 'action',                  name: 'action',              orderable: false, searchable: false }
                    ],
                    headerCallback: function (thead) {
                        var $th = jQuery(thead).find('th').first();
                        if (!$th.find('#select-all-cb').length) {
                            $th.html('<input type="checkbox" id="select-all-cb" style="width:15px;height:15px;cursor:pointer;" title="Select all on this page">');
                        }
                    },
                    drawCallback: function () {
                        syncCheckboxes();
                    },
                    initComplete: function () {
                        var dt = this.api();
                        var $globalSearch = jQuery('#global-search-filter');
                        var $skills   = jQuery('#skills-filter');
                        var $jobTitle = jQuery('#job-title-filter');
                        var $jobDesc  = jQuery('#job-desc-filter');
                        var $loc      = jQuery('#location-filter');
                        var $clearAll = jQuery('#filters-clear-all');
                        var filterTimer;

                        function anyActive() {
                            return $globalSearch.val() !== '' || $skills.val() !== '' ||
                                   $jobTitle.val() !== '' || $jobDesc.val() !== '' || $loc.val() !== '';
                        }

                        function applyFilters() {
                            dt.search($globalSearch.val())
                              .column(4).search($jobTitle.val())
                              .column(10).search($loc.val())
                              .column(11).search($skills.val())
                              .column(12).search($jobDesc.val())
                              .draw();
                            $clearAll.toggleClass('hidden', !anyActive());
                        }

                        [$globalSearch, $skills, $jobTitle, $jobDesc, $loc].forEach(function ($el) {
                            $el.on('keyup input', function () {
                                clearTimeout(filterTimer);
                                filterTimer = setTimeout(applyFilters, 350);
                            });
                        });

                        $clearAll.on('click', function () {
                            $globalSearch.val(''); $skills.val('');
                            $jobTitle.val(''); $jobDesc.val(''); $loc.val('');
                            dt.search('').columns([4, 10, 11, 12]).search('').draw();
                            $clearAll.addClass('hidden');
                        });

                        /* ── Checkbox events ── */
                        jQuery(document).on('change', '#select-all-cb', function () {
                            var checked = this.checked;
                            jQuery('#dashboard-table tbody .row-cb').each(function () {
                                var id = parseInt(this.value);
                                if (checked) { selectedIds.add(id); } else { selectedIds.delete(id); }
                                jQuery(this).prop('checked', checked);
                            });
                            updateBulkToolbar();
                        });

                        jQuery(document).on('change', '.row-cb', function () {
                            var id = parseInt(this.value);
                            if (this.checked) { selectedIds.add(id); } else { selectedIds.delete(id); }
                            syncCheckboxes();
                            updateBulkToolbar();
                        });

                        /* ── Bulk apply ── */
                        jQuery('#bulk-status').on('change', function () {
                            jQuery('#bulk-apply').prop('disabled', selectedIds.size === 0 || this.value === '');
                        });

                        jQuery('#bulk-apply').on('click', function () {
                            var ids = Array.from(selectedIds);
                            var status = jQuery('#bulk-status').val();
                            if (!ids.length || !status) return;

                            jQuery('#bulk-apply').prop('disabled', true).text('Applying...');

                            jQuery.ajax({
                                url: '{{ route('dashboard.bulk-status') }}',
                                type: 'POST',
                                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                data: { ids: ids, status: status },
                                success: function (resp) {
                                    selectedIds.clear();
                                    jQuery('#bulk-toolbar').addClass('hidden');
                                    jQuery('#bulk-status').val('');
                                    jQuery('#bulk-apply').prop('disabled', true).text('Apply');
                                    dt.ajax.reload(null, false);
                                    var msg = document.getElementById('dt-error');
                                    if (msg) {
                                        msg.className = 'text-sm text-green-600 mb-3';
                                        msg.textContent = (resp.updated || ids.length) + ' applicant(s) updated successfully.';
                                        msg.classList.remove('hidden');
                                        setTimeout(function () { msg.classList.add('hidden'); }, 4000);
                                    }
                                },
                                error: function () {
                                    jQuery('#bulk-apply').prop('disabled', false).text('Apply');
                                    showError('Bulk update failed. Please try again.');
                                }
                            });
                        });

                        jQuery('#bulk-deselect').on('click', function () {
                            selectedIds.clear();
                            syncCheckboxes();
                            updateBulkToolbar();
                        });

                        jQuery('#bulk-delete').on('click', function () {
                            var ids = Array.from(selectedIds);
                            if (!ids.length) return;

                            Swal.fire({
                                title: 'Delete ' + ids.length + ' applicant' + (ids.length > 1 ? 's' : '') + '?',
                                text: 'This cannot be undone. Withdrawn applicants will also be deleted.',
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonColor: '#dc2626',
                                cancelButtonColor: '#6b7280',
                                confirmButtonText: 'Yes, delete',
                                cancelButtonText: 'Cancel',
                            }).then(function (result) {
                                if (!result.isConfirmed) return;

                                jQuery.ajax({
                                    url: '{{ route('dashboard.bulk-delete') }}',
                                    type: 'DELETE',
                                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                    data: { ids: ids },
                                    success: function (resp) {
                                        selectedIds.clear();
                                        jQuery('#bulk-toolbar').addClass('hidden');
                                        jQuery('#bulk-apply').prop('disabled', true).text('Apply');
                                        dt.ajax.reload(null, false);
                                        var msg = document.getElementById('dt-error');
                                        if (msg) {
                                            msg.className = 'text-sm text-green-600 mb-3';
                                            msg.textContent = (resp.deleted || ids.length) + ' applicant(s) deleted.';
                                            msg.classList.remove('hidden');
                                            setTimeout(function () { msg.classList.add('hidden'); }, 4000);
                                        }
                                    },
                                    error: function () {
                                        showError('Bulk delete failed. Please try again.');
                                    }
                                });
                            });
                        });
                    }
                });
            }

            function bindActionMenuEvents() {
                jQuery(document).off('click.dtActionMenu').on('click.dtActionMenu', '.dt-action-btn', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var $wrap = jQuery(this).closest('.dt-action-wrap');
                    var $menu = $wrap.find('.dt-action-menu');
                    jQuery('.dt-action-menu').not($menu).addClass('hidden');
                    $menu.toggleClass('hidden');
                });
                jQuery(document).off('click.dtActionOutside').on('click.dtActionOutside', function () {
                    jQuery('.dt-action-menu').addClass('hidden');
                });
                jQuery(document).off('submit.dtDeleteConfirm').on('submit.dtDeleteConfirm', '.dt-delete-form', function () {
                    return confirm('Are you sure you want to delete this applicant?');
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () {
                    bindActionMenuEvents();
                    initDataTable();
                });
            } else {
                bindActionMenuEvents();
                initDataTable();
            }

            /* ── Resume Preview Panel ── */
            var statusMap = {
                'scheduled_interview': { label: 'Interview Scheduled', cls: 'status-scheduled' },
                'in_review':           { label: 'In Review',           cls: 'status-review'    },
                'selected':            { label: 'Selected',            cls: 'status-selected'  },
                'not_selected':        { label: 'Not Selected',        cls: 'status-rejected'  },
                'rejected':            { label: 'Not Selected',        cls: 'status-rejected'  },
                'withdrawn':           { label: 'Withdrawn',           cls: ''                 },
            };

            function openPanel(rowData) {
                var name = rowData.full_name || '';

                // Avatar
                var initials = name.trim().split(/\s+/).slice(0,2).map(function(w){ return w[0].toUpperCase(); }).join('') || '?';
                var bg = avatarPalette[name.charCodeAt(0) % avatarPalette.length];
                var $av = jQuery('#rp-avatar');
                $av.text(initials).css('background', bg);

                // Header
                jQuery('#rp-name').text(name || '—');
                jQuery('#rp-job-title').text(rowData.job_title || '—');

                // Status badge
                var raw = rowData.status_raw || 'scheduled_interview';
                var badge = statusMap[raw] || { label: raw, cls: 'status-scheduled' };
                jQuery('#rp-status').html('<span class="status-badge ' + badge.cls + '">' + badge.label + '</span>');

                // Meta
                var email = rowData.contact_email || '';
                jQuery('#rp-email').html(email
                    ? '<a href="mailto:' + email + '">' + email + '</a>'
                    : '<span style="color:#9ca3af">—</span>');
                jQuery('#rp-phone').text(rowData.contact_phone || '—');
                jQuery('#rp-ctc').text(rowData.ctc_lpa ? rowData.ctc_lpa + ' LPA' : '—');
                jQuery('#rp-expected').text(rowData.expected_salary_lpa ? rowData.expected_salary_lpa + ' LPA' : '—');
                jQuery('#rp-experience').text(rowData.relevant_experience || '—');
                jQuery('#rp-notice').text(rowData.notice_period || '—');
                jQuery('#rp-location').text(rowData.location || '—');
                jQuery('#rp-applied').text(rowData.created_at || '—');

                // Resume iframe
                var url = rowData.resume_url || null;
                if (url) {
                    jQuery('#rp-iframe').attr('src', url).show();
                    jQuery('#rp-no-resume').hide();
                    jQuery('#rp-resume-bar').show();
                    jQuery('#rp-download').attr('href', url);
                } else {
                    jQuery('#rp-iframe').attr('src', '').hide();
                    jQuery('#rp-no-resume').show();
                    jQuery('#rp-resume-bar').hide();
                }

                jQuery('#rp-backdrop, #rp-panel').addClass('rp-open');
                jQuery('body').css('overflow', 'hidden');
            }

            function closePanel() {
                jQuery('#rp-backdrop, #rp-panel').removeClass('rp-open');
                jQuery('body').css('overflow', '');
                setTimeout(function(){ jQuery('#rp-iframe').attr('src', ''); }, 320);
            }

            jQuery('#rp-close, #rp-backdrop').on('click', closePanel);
            jQuery(document).on('keydown', function(e){ if (e.key === 'Escape') closePanel(); });

            /* ── Stat card click → filter table by status ── */
            jQuery(document).on('click', '.stat-card', function () {
                var stat = jQuery(this).data('stat');
                var newFilter = (stat === 'total') ? null : stat;
                if (activeStatFilter === newFilter) {
                    activeStatFilter = null;
                    jQuery('.stat-card').removeClass('stat-active');
                } else {
                    activeStatFilter = newFilter;
                    jQuery('.stat-card').removeClass('stat-active');
                    if (newFilter) jQuery(this).addClass('stat-active');
                }
                if (dtInstance) dtInstance.ajax.reload(null, false);
            });

            jQuery(document).on('click', '.dt-preview-btn', function(e){
                e.stopPropagation();
                var $tr  = jQuery(this).closest('tr');
                var data = jQuery('#dashboard-table').DataTable().row($tr).data();
                jQuery('.dt-action-menu').addClass('hidden');
                if (data) openPanel(data);
            });
        })();
    </script>
    @endpush
</x-recruiter-layout>
