<?php

namespace App\DataTables;

use App\Models\Job;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class JobsDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addColumn('checkbox', fn (Job $job) =>
                '<input type="checkbox" class="job-cb" value="' . $job->id . '" style="width:15px;height:15px;cursor:pointer;">'
            )
            ->addColumn('location', fn (Job $job) =>
                collect([$job->city, $job->state])->filter()->implode(', ') ?: '—'
            )
            ->editColumn('job_type', fn (Job $job) => $job->job_type ?? '—')
            ->editColumn('expires_at', function (Job $job) {
                if (! $job->expires_at) {
                    return '<span style="color:#9ca3af;font-size:12px;">No deadline</span>';
                }
                if ($job->isExpired()) {
                    return '<span style="display:inline-flex;align-items:center;padding:2px 9px;border-radius:9999px;font-size:11px;font-weight:600;background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;">Closed · ' . $job->expires_at->format('d M Y') . '</span>';
                }
                return '<span style="display:inline-flex;align-items:center;padding:2px 9px;border-radius:9999px;font-size:11px;font-weight:600;background:#fef3c7;color:#92400e;border:1px solid #fde68a;">' . $job->expires_at->format('d M Y') . '</span>';
            })
            ->addColumn('status', function (Job $job) {
                if ($job->is_hidden) {
                    return '<span style="display:inline-flex;align-items:center;padding:2px 9px;border-radius:9999px;font-size:11px;font-weight:600;background:#f3f4f6;color:#374151;border:1px solid #d1d5db;"><i class="fa-solid fa-eye-slash" style="margin-right:4px;font-size:10px;"></i>Hidden</span>';
                }
                if ($job->isExpired()) {
                    return '<span style="display:inline-flex;align-items:center;padding:2px 9px;border-radius:9999px;font-size:11px;font-weight:600;background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;">Expired</span>';
                }
                return '<span style="display:inline-flex;align-items:center;padding:2px 9px;border-radius:9999px;font-size:11px;font-weight:600;background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;">Active</span>';
            })
            ->editColumn('created_at', fn (Job $job) =>
                optional($job->created_at)->format('d M Y')
            )
            ->addColumn('action', function (Job $job) {
                $showUrl        = route('jobs.show', $job);
                $editUrl        = route('jobs.edit', $job);
                $applicantsUrl  = route('dashboard.recruitment', ['job_id' => $job->id]);
                $deleteUrl      = route('jobs.destroy', $job);
                $visibilityUrl  = route('dashboard.jobs.visibility', $job);
                $csrf           = csrf_token();
                $isHidden       = $job->is_hidden;

                return '
                    <div class="jdt-action-wrap">
                        <button type="button" class="jdt-action-btn" title="Actions">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <div class="jdt-action-menu hidden" role="menu">
                            <a href="' . $showUrl . '" class="jdt-action-link" target="_blank">
                                <i class="fa-solid fa-eye" style="width:14px;color:#2563eb"></i> View Job
                            </a>
                            <a href="' . $editUrl . '" class="jdt-action-link">
                                <i class="fa-solid fa-pen" style="width:14px;color:#6b7280"></i> Edit
                            </a>
                            <a href="' . $applicantsUrl . '" class="jdt-action-link">
                                <i class="fa-solid fa-users" style="width:14px;color:#6b7280"></i> Applicants
                            </a>
                            <form method="POST" action="' . $visibilityUrl . '" style="margin:0;">
                                <input type="hidden" name="_token" value="' . $csrf . '">
                                <input type="hidden" name="_method" value="PATCH">
                                <button type="submit" class="jdt-action-link" style="width:100%;text-align:left;background:none;border:none;cursor:pointer;color:' . ($isHidden ? '#059669' : '#d97706') . ';">
                                    <i class="fa-solid ' . ($isHidden ? 'fa-eye' : 'fa-eye-slash') . '" style="width:14px;"></i>
                                    ' . ($isHidden ? 'Make Visible' : 'Hide Post') . '
                                </button>
                            </form>
                            <form method="POST" action="' . $deleteUrl . '" class="jdt-delete-form">
                                <input type="hidden" name="_token" value="' . $csrf . '">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="jdt-action-delete">
                                    <i class="fa-solid fa-trash" style="width:14px"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                ';
            })
            ->filterColumn('location', fn ($query, $keyword) =>
                $query->where(fn ($q) => $q->where('city', 'like', "%{$keyword}%")->orWhere('state', 'like', "%{$keyword}%"))
            )
            ->filterColumn('status', function ($query, $keyword) {
                $k = strtolower(trim($keyword));
                if ($k === 'active') {
                    $query->where('is_hidden', false)
                          ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()));
                } elseif ($k === 'expired') {
                    $query->where('is_hidden', false)
                          ->whereNotNull('expires_at')->where('expires_at', '<', now());
                } elseif ($k === 'hidden') {
                    $query->where('is_hidden', true);
                }
                // any other keyword: no filter — prevents global search from interfering
            })
            ->rawColumns(['checkbox', 'action', 'expires_at', 'status'])
            ->setRowId('id');
    }

    public function query(Job $model): QueryBuilder
    {
        $user = auth()->user();

        $query = $model->newQuery()
            ->visibleTo($user)
            ->withCount('applicants')
            ->latest();

        // Stat-card filter (Total / Active / Expired / Hidden)
        $statusFilter = request('status_filter');
        if ($statusFilter === 'active') {
            $query->where('is_hidden', false)
                  ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()));
        } elseif ($statusFilter === 'expired') {
            $query->where('is_hidden', false)
                  ->whereNotNull('expires_at')->where('expires_at', '<', now());
        } elseif ($statusFilter === 'hidden') {
            $query->where('is_hidden', true);
        }

        return $query;
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('jobs-table')
            ->columns($this->getColumns())
            ->minifiedAjax(route('dashboard.jobs.datatable', [], false))
            ->orderBy(8, 'desc')
            ->parameters([
                'dom'        => '<"jdt-toolbar"Bl>rt<"jdt-footer"ip>',
                'pageLength' => 15,
                'lengthMenu' => [[10, 15, 25, 50], [10, 15, 25, 50]],
                'autoWidth'  => false,
            ])
            ->buttons(['excel', 'csv', 'pdf', 'print']);
    }

    public function getColumns(): array
    {
        return [
            Column::computed('checkbox')->title('')->exportable(false)->printable(false)->searchable(false)->orderable(false)->width(30)->addClass('text-center'),
            Column::make('title')->title('Job Title'),
            Column::make('company_name')->title('Company'),
            Column::computed('location')->title('Location')->searchable(true)->orderable(false),
            Column::make('job_type')->title('Type')->searchable(true),
            Column::make('applicants_count')->title('Applicants')->searchable(false),
            Column::computed('status')->title('Status')->searchable(true)->orderable(false),
            Column::make('expires_at')->title('Deadline')->searchable(false),
            Column::make('created_at')->title('Posted')->searchable(false),
            Column::computed('action')->title('Action')->exportable(false)->printable(false)->searchable(false)->orderable(false)->width(60)->addClass('text-center'),
        ];
    }

    protected function filename(): string
    {
        return 'Jobs_' . date('YmdHis');
    }
}
