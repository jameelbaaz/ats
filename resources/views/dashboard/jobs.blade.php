<x-recruiter-layout>
    @push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <style>
        /* ── Stat cards ── */
        .jstat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; margin-bottom: 20px; }
        .jstat-card { border-radius: 12px; padding: 16px 18px; display: flex; align-items: center; gap: 14px; border: 1px solid transparent; cursor: pointer; transition: transform .12s, box-shadow .12s; }
        .jstat-card:hover { transform: translateY(-2px); }
        .jstat-card.jstat-selected { box-shadow: 0 0 0 3px rgba(37,99,235,.35); transform: translateY(-2px); }
        .jstat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 17px; flex-shrink: 0; }
        .jstat-value { display: block; font-size: 24px; font-weight: 800; line-height: 1; }
        .jstat-label { display: block; font-size: 11px; font-weight: 600; margin-top: 3px; text-transform: uppercase; letter-spacing: .05em; opacity: .75; }
        .jstat-total   { background:#eff6ff; border-color:#bfdbfe; color:#1e40af; }
        .jstat-total   .jstat-icon { background:#dbeafe; color:#2563eb; }
        .jstat-active  { background:#f0fdf4; border-color:#a7f3d0; color:#065f46; }
        .jstat-active  .jstat-icon { background:#d1fae5; color:#059669; }
        .jstat-expired { background:#fff1f2; border-color:#fecdd3; color:#9f1239; }
        .jstat-expired .jstat-icon { background:#fee2e2; color:#dc2626; }
        .jstat-hidden  { background:#f9fafb; border-color:#d1d5db; color:#374151; }
        .jstat-hidden  .jstat-icon { background:#f3f4f6; color:#6b7280; }

        /* ── Page header ── */
        .jobs-header {
            background: linear-gradient(135deg, #1e3a5f 0%, #2563eb 100%);
            border-radius: 12px 12px 0 0; padding: 22px 26px 18px;
            display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
        }
        .jobs-header h3 { color:#fff; font-size:20px; font-weight:700; margin:0; }
        .jobs-header p  { color:#93c5fd; font-size:12px; margin:3px 0 0; }
        .jobs-pill {
            background:rgba(255,255,255,.15); color:#fff; font-size:11px; font-weight:600;
            padding:5px 13px; border-radius:9999px; border:1px solid rgba(255,255,255,.25);
            display:inline-flex; align-items:center; gap:5px; text-decoration:none;
        }

        /* ── Toolbar ── */
        .jdt-toolbar { display:flex; align-items:center; gap:6px; padding-bottom:10px; flex-wrap:wrap; }
        .jdt-buttons { display:flex; gap:6px; flex-wrap:wrap; }
        #jobs-table_length { margin-left:auto; }
        #jobs-table_length label { display:flex; align-items:center; gap:6px; font-size:13px; color:#6b7280; }
        #jobs-table_length select { padding:6px 10px; border:1px solid #d1d5db; border-radius:7px; font-size:13px; outline:none; cursor:pointer; }
        .dt-button {
            display:inline-flex !important; align-items:center !important; gap:6px !important;
            padding:6px 13px !important; background:#1e3a5f !important; color:#fff !important;
            border:none !important; border-radius:7px !important; font-size:12px !important;
            font-weight:600 !important; cursor:pointer; transition:background .15s; box-shadow:none !important; white-space:nowrap;
        }
        .dt-button:hover { background:#163053 !important; }

        /* ── Filters ── */
        .jfilter-row { display:flex; flex-wrap:wrap; gap:10px; padding:16px 20px; border-bottom:1px solid #f1f5f9; }
        .jfilter-col { flex:1; min-width:160px; }
        .jfilter-col label { display:block; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:.06em; color:#9ca3af; margin-bottom:5px; }
        .jfilter-col .jf-input { width:100%; padding:7px 10px 7px 32px; border:1px solid #e5e7eb; border-radius:8px; font-size:13px; outline:none; transition:border-color .15s; }
        .jfilter-col .jf-input:focus { border-color:#3b82f6; box-shadow:0 0 0 3px rgba(59,130,246,.12); }
        .jf-icon-wrap { position:relative; }
        .jf-icon { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:#9ca3af; font-size:12px; pointer-events:none; }
        .jf-select { width:100%; padding:7px 10px; border:1px solid #e5e7eb; border-radius:8px; font-size:13px; outline:none; background:#fff; cursor:pointer; }
        .jf-select:focus { border-color:#3b82f6; box-shadow:0 0 0 3px rgba(59,130,246,.12); }

        /* ── Bulk toolbar ── */
        #jbulk-toolbar {
            display:flex; align-items:center; gap:10px; flex-wrap:wrap;
            margin:0 20px 10px; padding:10px 16px;
            background:#fff7ed; border:1px solid #fed7aa; border-radius:10px;
        }
        #jbulk-toolbar.hidden { display:none !important; }
        #jbulk-count { font-size:13px; font-weight:700; color:#c2410c; white-space:nowrap; }
        #jbulk-deselect { font-size:12px; font-weight:600; color:#ea580c; background:none; border:none; cursor:pointer; text-decoration:underline; }
        #jbulk-delete {
            padding:6px 16px; background:#dc2626; color:#fff;
            border:none; border-radius:7px; font-size:13px; font-weight:600; cursor:pointer; transition:background .15s; margin-left:auto;
        }
        #jbulk-delete:hover { background:#b91c1c; }

        /* ── Table ── */
        #jobs-table { width:100% !important; border-collapse:collapse; }
        #jobs-table thead tr th { background:#1e3a5f; color:#fff; font-size:11px; font-weight:600; letter-spacing:.06em; text-transform:uppercase; padding:12px 14px; border:none !important; white-space:nowrap; }
        #jobs-table tbody tr td { padding:11px 14px; border-bottom:1px solid #f1f5f9; vertical-align:middle; font-size:13px; color:#374151; }
        #jobs-table tbody tr:nth-child(even) td { background:#f8fafc; }
        #jobs-table tbody tr:hover td { background:#eff6ff; }

        /* ── Footer ── */
        .jdt-footer { display:flex; align-items:center; justify-content:space-between; padding-top:14px; flex-wrap:wrap; gap:8px; }
        #jobs-table_info { font-size:12px; color:#9ca3af; }
        #jobs-table_paginate { display:flex; gap:4px; }
        #jobs-table_paginate .paginate_button { padding:5px 11px; border:1px solid #e5e7eb; border-radius:7px; font-size:13px; cursor:pointer; color:#374151 !important; background:#fff; transition:all .15s; text-decoration:none !important; }
        #jobs-table_paginate .paginate_button:hover:not(.disabled):not(.current) { background:#eff6ff !important; border-color:#93c5fd; }
        #jobs-table_paginate .paginate_button.current, #jobs-table_paginate .paginate_button.current:hover { background:#1e3a5f !important; color:#fff !important; border-color:#1e3a5f !important; }
        #jobs-table_paginate .paginate_button.disabled { color:#d1d5db !important; cursor:default; }

        /* ── Action menu ── */
        .jdt-action-wrap { position:relative; display:inline-block; }
        .jdt-action-btn { display:inline-flex; align-items:center; justify-content:center; width:30px; height:30px; background:#f1f5f9; border:1px solid #e5e7eb; border-radius:6px; cursor:pointer; color:#475569; transition:background .15s; }
        .jdt-action-btn:hover { background:#e2e8f0; }
        .jdt-action-menu { position:absolute; right:0; top:calc(100% + 4px); min-width:155px; background:#fff; border:1px solid #e5e7eb; border-radius:10px; box-shadow:0 8px 24px rgba(0,0,0,.12); z-index:50; overflow:hidden; padding:4px 0; display:none; }
        .jdt-action-menu:not(.hidden) { display:block; }
        .jdt-action-link { display:block; padding:8px 14px; font-size:13px; color:#374151; text-decoration:none; transition:background .1s; }
        .jdt-action-link:hover { background:#f0f7ff; color:#1e3a5f; }
        .jdt-action-delete { display:block; width:100%; text-align:left; padding:8px 14px; font-size:13px; color:#dc2626; background:none; border:none; cursor:pointer; border-top:1px solid #fee2e2; margin-top:4px; transition:background .1s; }
        .jdt-action-delete:hover { background:#fff5f5; }
    </style>
    @endpush

    <div style="font-family:'DM Sans',ui-sans-serif,system-ui,sans-serif;max-width:1400px;margin:0 auto;padding:8px 0 40px;">

        {{-- Stat cards --}}
        <div class="jstat-grid">
            <div class="jstat-card jstat-total" data-stat="all">
                <div class="jstat-icon"><i class="fa-solid fa-briefcase"></i></div>
                <div><span class="jstat-value">{{ $total }}</span><span class="jstat-label">Total Jobs</span></div>
            </div>
            <div class="jstat-card jstat-active" data-stat="active">
                <div class="jstat-icon"><i class="fa-solid fa-circle-check"></i></div>
                <div><span class="jstat-value">{{ $active }}</span><span class="jstat-label">Active</span></div>
            </div>
            <div class="jstat-card jstat-expired" data-stat="expired">
                <div class="jstat-icon"><i class="fa-solid fa-circle-xmark"></i></div>
                <div><span class="jstat-value">{{ $expired }}</span><span class="jstat-label">Expired</span></div>
            </div>
            <div class="jstat-card jstat-hidden" data-stat="hidden">
                <div class="jstat-icon"><i class="fa-solid fa-eye-slash"></i></div>
                <div><span class="jstat-value">{{ $hidden }}</span><span class="jstat-label">Hidden</span></div>
            </div>
        </div>

        {{-- Main card --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 w-full overflow-hidden">

            {{-- Header --}}
            <div class="jobs-header">
                <div>
                    <h3><i class="fa-solid fa-briefcase mr-2 opacity-80"></i>Job Listings</h3>
                    <p>Manage all job postings visible to you</p>
                </div>
                <div style="display:flex;align-items:center;gap:8px;">
                    <a href="{{ route('jobs.create') }}" class="jobs-pill" style="background:rgba(234,179,8,.25);border-color:rgba(253,224,71,.5);">
                        <i class="fa-solid fa-plus"></i> Post New Job
                    </a>
                    <a href="{{ route('jobs.index') }}" class="jobs-pill">
                        <i class="fa-solid fa-globe"></i> Public View
                    </a>
                </div>
            </div>

            {{-- Flash --}}
            @if(session('success'))
            <div style="margin:12px 20px 0;background:#f0fdf4;border:1px solid #a7f3d0;border-radius:10px;padding:10px 16px;color:#065f46;font-size:13px;font-weight:600;">
                <i class="fa-solid fa-circle-check" style="margin-right:6px;color:#059669;"></i>{{ session('success') }}
            </div>
            @endif

            {{-- Column filters --}}
            <div class="jfilter-row">
                <div class="jfilter-col">
                    <label>Search</label>
                    <div class="jf-icon-wrap">
                        <i class="fa-solid fa-magnifying-glass jf-icon"></i>
                        <input id="jf-search" type="text" class="jf-input" placeholder="Job title, company...">
                    </div>
                </div>
                <div class="jfilter-col">
                    <label>Location</label>
                    <div class="jf-icon-wrap">
                        <i class="fa-solid fa-location-dot jf-icon"></i>
                        <input id="jf-location" type="text" class="jf-input" placeholder="City or state...">
                    </div>
                </div>
                <div class="jfilter-col" style="max-width:160px;">
                    <label>Job Type</label>
                    <select id="jf-type" class="jf-select">
                        <option value="">All types</option>
                        <option>Full-Time</option>
                        <option>Part-Time</option>
                        <option>Contract</option>
                        <option>Temporary</option>
                        <option>Internship</option>
                        <option>Volunteer</option>
                        <option>On-Call</option>
                    </select>
                </div>
                <div class="jfilter-col" style="max-width:140px;">
                    <label>Status</label>
                    <select id="jf-status" class="jf-select">
                        <option value="">All</option>
                        <option value="active">Active</option>
                        <option value="expired">Expired</option>
                        <option value="hidden">Hidden</option>
                    </select>
                </div>
                <div class="jfilter-col" style="max-width:100px;display:flex;align-items:flex-end;">
                    <button id="jf-clear" type="button" class="hidden" style="width:100%;padding:7px 10px;font-size:12px;font-weight:600;color:#6b7280;border:1px solid #e5e7eb;border-radius:8px;background:#fff;cursor:pointer;">
                        Clear All
                    </button>
                </div>
            </div>

            {{-- Bulk toolbar --}}
            @role('Senior Recruiter')
            <div id="jbulk-toolbar" class="hidden">
                <span id="jbulk-count">0 selected</span>
                <button id="jbulk-deselect" type="button">Deselect all</button>
                <button id="jbulk-delete" type="button">
                    <i class="fa-solid fa-trash" style="margin-right:5px;"></i>Delete selected
                </button>
            </div>
            @endrole

            {{-- DataTable --}}
            <div style="padding:0 20px 20px;">
                {!! $dataTable->table(['id' => 'jobs-table', 'class' => 'table w-full']) !!}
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
        var selectedIds = new Set();
        var dtInstance  = null;
        var activeStatusFilter = null;

        function updateBulkToolbar() {
            var count = selectedIds.size;
            var $tb   = jQuery('#jbulk-toolbar');
            if (count > 0) { $tb.removeClass('hidden'); jQuery('#jbulk-count').text(count + ' selected'); }
            else            { $tb.addClass('hidden'); }
        }

        function syncCheckboxes() {
            jQuery('#jobs-table tbody .job-cb').each(function () {
                jQuery(this).prop('checked', selectedIds.has(parseInt(this.value)));
            });
            var total   = jQuery('#jobs-table tbody .job-cb').length;
            var checked = jQuery('#jobs-table tbody .job-cb:checked').length;
            jQuery('#jselect-all-cb')
                .prop('indeterminate', checked > 0 && checked < total)
                .prop('checked', total > 0 && checked === total);
        }

        jQuery(function () {
            dtInstance = jQuery('#jobs-table').DataTable({
                processing: true,
                serverSide: true,
                dom: '<"jdt-toolbar"Bl>rt<"jdt-footer"ip>',
                buttons: [
                    { extend: 'excel', text: '<i class="fa-solid fa-file-excel"></i> Excel', exportOptions: { columns: [1,2,3,4,5,6,7,8] } },
                    { extend: 'csv',   text: '<i class="fa-solid fa-file-csv"></i> CSV',     exportOptions: { columns: [1,2,3,4,5,6,7,8] } },
                    { extend: 'pdf',   text: '<i class="fa-solid fa-file-pdf"></i> PDF',     exportOptions: { columns: [1,2,3,4,5,6,7,8] } },
                    { extend: 'print', text: '<i class="fa-solid fa-print"></i> Print',      exportOptions: { columns: [1,2,3,4,5,6,7,8] } },
                    {
                        text: '<i class="fa-solid fa-rotate-left"></i> Reset',
                        action: function (e, dt) {
                            activeStatusFilter = null;
                            jQuery('.jstat-card').removeClass('jstat-selected');
                            jQuery('#jf-search, #jf-location').val('');
                            jQuery('#jf-type, #jf-status').val('');
                            jQuery('#jf-clear').addClass('hidden');
                            dt.search('').columns().search('').order([[8, 'desc']]).draw();
                        }
                    },
                ],
                ajax: {
                    url: '{{ route('dashboard.jobs.datatable', [], false) }}',
                    type: 'GET',
                    data: function (d) {
                        if (activeStatusFilter) d.status_filter = activeStatusFilter;
                        return d;
                    },
                    error: function () {}
                },
                order: [[8, 'desc']],
                columns: [
                    { data: 'checkbox',         name: 'checkbox',         orderable: false, searchable: false, className: 'text-center' },
                    { data: 'title',             name: 'title' },
                    { data: 'company_name',      name: 'company_name' },
                    { data: 'location',          name: 'location',         orderable: false, searchable: false },
                    { data: 'job_type',          name: 'job_type',         searchable: false },
                    { data: 'applicants_count',  name: 'applicants_count', searchable: false },
                    { data: 'status',            name: 'status',           orderable: false, searchable: false },
                    { data: 'expires_at',        name: 'expires_at',       searchable: false },
                    { data: 'created_at',        name: 'created_at',       searchable: false },
                    { data: 'action',            name: 'action',           orderable: false, searchable: false, className: 'text-center' },
                ],
                headerCallback: function (thead) {
                    var $th = jQuery(thead).find('th').first();
                    if (!$th.find('#jselect-all-cb').length) {
                        $th.html('<input type="checkbox" id="jselect-all-cb" style="width:15px;height:15px;cursor:pointer;" title="Select all">');
                    }
                },
                drawCallback: function () {
                    syncCheckboxes();
                },
            });

            /* ── Filters ── */
            var filterTimer;
            function applyFilters() {
                var s = jQuery('#jf-search').val();
                dtInstance.search(s)
                    .column(3).search(jQuery('#jf-location').val())
                    .column(4).search(jQuery('#jf-type').val())
                    .column(6).search(jQuery('#jf-status').val())
                    .draw();
                var anyActive = s || jQuery('#jf-location').val() || jQuery('#jf-type').val() || jQuery('#jf-status').val();
                jQuery('#jf-clear').toggleClass('hidden', !anyActive);
            }

            jQuery('#jf-search, #jf-location').on('input', function () {
                clearTimeout(filterTimer);
                filterTimer = setTimeout(applyFilters, 350);
            });
            jQuery('#jf-type, #jf-status').on('change', applyFilters);

            jQuery('#jf-clear').on('click', function () {
                jQuery('#jf-search, #jf-location').val('');
                jQuery('#jf-type, #jf-status').val('');
                dtInstance.search('').columns([3,4,6]).search('').draw();
                jQuery(this).addClass('hidden');
            });

            /* ── Clickable stat cards ── */
            jQuery(document).on('click', '.jstat-card', function () {
                var stat = jQuery(this).data('stat'); // 'all' | 'active' | 'expired' | 'hidden'
                var newFilter = (stat === 'all') ? null : String(stat);

                if (newFilter && activeStatusFilter === newFilter) {
                    // toggle off
                    activeStatusFilter = null;
                    jQuery('.jstat-card').removeClass('jstat-selected');
                } else {
                    activeStatusFilter = newFilter;
                    jQuery('.jstat-card').removeClass('jstat-selected');
                    if (newFilter) jQuery(this).addClass('jstat-selected');
                }
                // keep the Status dropdown in sync (visual only)
                jQuery('#jf-status').val(newFilter || '');
                dtInstance.ajax.reload();
            });

            /* ── Select all ── */
            jQuery(document).on('change', '#jselect-all-cb', function () {
                var checked = this.checked;
                jQuery('#jobs-table tbody .job-cb').each(function () {
                    var id = parseInt(this.value);
                    if (checked) selectedIds.add(id); else selectedIds.delete(id);
                    jQuery(this).prop('checked', checked);
                });
                updateBulkToolbar();
            });

            jQuery(document).on('change', '.job-cb', function () {
                var id = parseInt(this.value);
                if (this.checked) selectedIds.add(id); else selectedIds.delete(id);
                syncCheckboxes();
                updateBulkToolbar();
            });

            /* ── Deselect ── */
            jQuery('#jbulk-deselect').on('click', function () {
                selectedIds.clear();
                syncCheckboxes();
                updateBulkToolbar();
            });

            /* ── Bulk delete ── */
            jQuery('#jbulk-delete').on('click', function () {
                var ids = Array.from(selectedIds);
                if (!ids.length) return;
                Swal.fire({
                    title: 'Delete ' + ids.length + ' job' + (ids.length > 1 ? 's' : '') + '?',
                    text: 'This will permanently remove the job postings and their data.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Yes, delete',
                    cancelButtonText: 'Cancel',
                }).then(function (result) {
                    if (!result.isConfirmed) return;
                    jQuery.ajax({
                        url: '{{ route('dashboard.jobs.bulk-delete') }}',
                        type: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        data: { ids: ids },
                        success: function (resp) {
                            selectedIds.clear();
                            jQuery('#jbulk-toolbar').addClass('hidden');
                            dtInstance.ajax.reload(null, false);
                        },
                        error: function () {
                            Swal.fire('Error', 'Bulk delete failed. Please try again.', 'error');
                        }
                    });
                });
            });

            /* ── Single delete confirm ── */
            jQuery(document).on('submit', '.jdt-delete-form', function (e) {
                e.preventDefault();
                var form = this;
                Swal.fire({
                    title: 'Delete this job?',
                    text: 'The job posting will be removed permanently.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Yes, delete',
                }).then(function (result) {
                    if (result.isConfirmed) form.submit();
                });
            });

            /* ── Action menu toggle ── */
            jQuery(document).on('click', '.jdt-action-btn', function (e) {
                e.stopPropagation();
                var $menu = jQuery(this).siblings('.jdt-action-menu');
                jQuery('.jdt-action-menu').not($menu).addClass('hidden');
                $menu.toggleClass('hidden');
            });
            jQuery(document).on('click', function () {
                jQuery('.jdt-action-menu').addClass('hidden');
            });
        });
    })();
    </script>
    @endpush
</x-recruiter-layout>
