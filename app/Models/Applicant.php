<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Applicant extends Model
{
    use SoftDeletes;
    //
    protected $fillable = [
        'job_id',
        'user_id',
        'full_name',
        'contact_phone',
        'contact_email',
        'message',
        'location',
        'resume_path',
        'ctc_lpa',
        'expected_salary_lpa',
        'status',
        'relevant_experience',
        'skills',
        'notice_period',
        'is_hidden',
        'data_retention_consent',
        'data_retention_consented_at',
        'interview_scheduled_at',
        'meeting_link',
        'interview_outcome',
        'interview_feedback',
        'withdrawn_at',
    ];

    protected $casts = [
        'is_hidden' => 'boolean',
        'data_retention_consent' => 'boolean',
        'data_retention_consented_at' => 'datetime',
        'interview_scheduled_at' => 'datetime',
        'withdrawn_at' => 'datetime',
    ];

    public function job(): BelongsTo{
        return $this->belongsTo(Job::class);
    }

    public function user(): BelongsTo{
        return $this->belongsTo(User::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    /**
     * Resumes live on the private "local" disk; "public" is only checked
     * for legacy files uploaded before resumes were made private.
     */
    public function resumeDisk(): ?string
    {
        if (! $this->resume_path) {
            return null;
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($this->resume_path)) {
                return $disk;
            }
        }

        return null;
    }

    public function scopeVisibleToRecruiter($query)
    {
        $user = auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('Senior Recruiter')) {
            return $query;
        }

        return $query->whereHas('job', function ($jobQuery) use ($user) {
            $jobQuery->visibleTo($user);
        });
    }

    public function getRouteKey(): mixed
    {
        return $this->slug();
    }

    public function slug(): string
    {
        $base = Str::slug((string) $this->full_name);

        return ($base ?: 'applicant').'-'.$this->getKey();
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if ($field) {
            return $this->where($field, $value)->first();
        }

        $id = (string) $value;

        if (! ctype_digit($id) && preg_match('/-(\d+)$/', $id, $matches)) {
            $id = $matches[1];
        }

        if (! ctype_digit($id)) {
            return null;
        }

        return $this->whereKey($id)->first();
    }
}
