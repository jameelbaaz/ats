<?php

namespace App\DataTables;

use App\Models\Applicant;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class DashboardDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addColumn('job_title', function (Applicant $applicant) {
                return $applicant->job?->title ?? '-';
            })
            ->addColumn('resume_url', function (Applicant $applicant) {
                return $applicant->resume_path ? route('applicants.resume', $applicant) : null;
            })
            ->addColumn('status_raw', function (Applicant $applicant) {
                if ($applicant->withdrawn_at) {
                    return 'withdrawn';
                }
                return $applicant->status ?? 'scheduled_interview';
            })
            ->addColumn('action', function (Applicant $applicant) {
                $resumeUrl = $applicant->resume_path ? route('applicants.resume', $applicant) : null;
                $deleteUrl = route('applicant.destroy', $applicant->id);
                $profileUrl = route('applicants.show', $applicant);
                $pipelineUrl = route('applicants.pipeline.livewire', [
                    'focus_applicant' => $applicant->id,
                ]);
                $activityUrl = route('applicants.activity.livewire', [
                    'job_id' => $applicant->job_id,
                    'candidate_email' => $applicant->contact_email,
                    'candidate_name' => $applicant->full_name,
                    'application_id' => $applicant->id,
                ]);
                $csrf = csrf_token();

                $resumeAction = $resumeUrl
                    ? '<a href="'.$resumeUrl.'" target="_blank" class="dt-action-link">View Resume</a>'
                    : '<span class="dt-action-link dt-action-disabled">No Resume</span>';

                return '
                    <div class="dt-action-wrap">
                        <button type="button" class="dt-action-btn" title="Actions" aria-haspopup="true" aria-expanded="false">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <div class="dt-action-menu hidden" role="menu">
                            <button type="button" class="dt-action-link dt-preview-btn">
                                <i class="fa-solid fa-eye" style="width:14px;color:#2563eb"></i> Preview
                            </button>
                            <a href="'.$profileUrl.'" class="dt-action-link">
                                <i class="fa-solid fa-user" style="width:14px;color:#6b7280"></i> Profile
                            </a>
                            <a href="'.$pipelineUrl.'" class="dt-action-link">
                                <i class="fa-solid fa-columns" style="width:14px;color:#6b7280"></i> Pipeline
                            </a>
                            <a href="'.$activityUrl.'" class="dt-action-link">
                                <i class="fa-solid fa-chart-line" style="width:14px;color:#6b7280"></i> Activity
                            </a>
                            '.$resumeAction.'
                            <form method="POST" action="'.$deleteUrl.'" class="dt-delete-form">
                                <input type="hidden" name="_token" value="'.$csrf.'">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="dt-action-delete">
                                    <i class="fa-solid fa-trash" style="width:14px"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                ';
            })
            ->editColumn('status', function (Applicant $applicant) {
                if ($applicant->withdrawn_at) {
                    return '<span class="status-badge" style="background:#f3f4f6;color:#6b7280;border-color:#d1d5db;">Withdrawn</span>';
                }
                $status = $applicant->status ?? '';
                $map = [
                    'scheduled_interview' => ['Interview Scheduled', 'status-scheduled'],
                    'in_review'           => ['In Review',           'status-review'],
                    'selected'            => ['Selected',            'status-selected'],
                    'not_selected'        => ['Not Selected',        'status-rejected'],
                    'rejected'            => ['Not Selected',        'status-rejected'],
                ];
                [$label, $cls] = $map[$status] ?? [
                    $status ? ucwords(str_replace('_', ' ', $status)) : 'Interview Scheduled',
                    'status-scheduled',
                ];
                return '<span class="status-badge ' . $cls . '">' . $label . '</span>';
            })
            ->editColumn('created_at', function (Applicant $applicant) {
                return optional($applicant->created_at)->format('Y-m-d H:i');
            })
            ->addColumn('job_description', function (Applicant $applicant) {
                return $applicant->job?->description ?? '';
            })
            ->filterColumn('job_title', function (QueryBuilder $query, $keyword) {
                $query->whereHas('job', function (QueryBuilder $jobQuery) use ($keyword) {
                    $jobQuery->where('title', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('job_description', function (QueryBuilder $query, $keyword) {
                $query->whereHas('job', function (QueryBuilder $jobQuery) use ($keyword) {
                    $jobQuery->where('description', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('skills', function (QueryBuilder $query, $keyword) {
                $query->where('skills', 'like', "%{$keyword}%");
            })
            ->addColumn('checkbox', function (Applicant $applicant) {
                return '<input type="checkbox" class="row-cb" value="' . $applicant->id . '" style="width:15px;height:15px;cursor:pointer;">';
            })
            ->rawColumns(['action', 'status', 'checkbox'])
            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(Applicant $model): QueryBuilder
    {
        $query = $model->newQuery()
            ->with('job:id,title,description,user_id')
            ->visibleToRecruiter();

        $statusFilter = request('status_filter');
        if ($statusFilter === 'scheduled') {
            $query->where('status', 'scheduled_interview');
        } elseif ($statusFilter === 'in_review') {
            $query->where('status', 'in_review');
        } elseif ($statusFilter === 'selected') {
            $query->where('status', 'selected');
        } elseif ($statusFilter === 'rejected') {
            $query->whereIn('status', ['not_selected', 'rejected']);
        }

        if ($jobId = (int) request('job_id')) {
            $query->where('job_id', $jobId);
        }

        return $query;
    }

    /**
     * Optional method if you want to use the html builder.
     */
    public function html(): HtmlBuilder
    {
        return $this->builder()
                    ->setTableId('dashboard-table')
                    ->columns($this->getColumns())
                    ->minifiedAjax(route('dashboard.datatable', [], false))
                    ->orderBy(13, 'desc')
                    ->parameters([
                        'dom' => '<"dt-toolbar"B><"dt-controls"lf>rt<"dt-footer"ip>',
                        'pageLength' => 10,
                        'lengthMenu' => [[10, 25, 50, 100], [10, 25, 50, 100]],
                        'autoWidth' => false,
                    ])
                    ->buttons([
                        Button::make('excel')->text('<i class="fa-solid fa-file-excel"></i>'),
                        Button::make('csv')->text('<i class="fa-solid fa-file-csv"></i>'),
                        Button::make('pdf')->text('<i class="fa-solid fa-file-pdf"></i>'),
                        Button::make('print')->text('<i class="fa-solid fa-print"></i>'),
                        Button::make('reset')->text('<i class="fa-solid fa-rotate-left"></i>'),
                        Button::make('reload')->text('<i class="fa-solid fa-rotate"></i>'),
                    ]);
    }


    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {
        return [
            Column::computed('checkbox')
                ->title('')
                ->exportable(false)
                ->printable(false)
                ->searchable(false)
                ->orderable(false)
                ->width(30)
                ->addClass('text-center'),
            Column::make('full_name')->title('Name'),
            Column::make('contact_email')->title('Email'),
            Column::make('contact_phone')->title('Phone'),
            Column::computed('job_title')->title('Job')->searchable(true)->orderable(false),
            Column::make('status')->title('Status')->searchable(false),
            Column::make('ctc_lpa')->title('CTC (LPA)')->searchable(true),
            Column::make('expected_salary_lpa')->title('Expected (LPA)')->searchable(true),
            Column::make('relevant_experience')->title('Experience')->searchable(true),
            Column::make('notice_period')->title('Notice Period')->searchable(true),
            Column::make('location')->title('Location')->searchable(true),
            Column::make('skills')->title('Skills')->searchable(true)->visible(false),
            Column::computed('job_description')->title('Job Description')->searchable(true)->orderable(false)->visible(false),

            Column::make('created_at')->searchable(false),
            Column::computed('action')
                ->title('Action')
                ->exportable(false)
                ->printable(false)
                ->searchable(false)
                ->orderable(false)
                ->width(70)
            ->addClass('text-center'),
        ];
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'Dashboard_' . date('YmdHis');
    }
}
