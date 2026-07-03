<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Job extends Model
{  
    use HasFactory;

    protected $table= 'job_listings';
    protected $fillable = [
            'title',
            'description',
            'salary',
            'ctc_lpa',
            'tags',
            'expires_at',
            'job_type',
            'remote',
            'requirements',
            'benefits',
            'address',
            'city',
            'state',
            'zipcode',
            'contact_email',
            'contact_phone',
            'company_name',
            'company_description',
            'company_logo',
            'company_website',
            'user_id',
            'is_hidden',
        ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function scopePubliclyVisible($query)
    {
        return $query
            ->where('is_hidden', false)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()));
    }

        public function user(){
            return $this->belongsTo(User::class);
        }

        // Bookmark relationship
        public function bookmarkedByUsers(): BelongsToMany{
            return $this->belongsToMany(User::class, 'job_user_bookmark')->withTimestamps();
        }

        // relation to applicants
        public function applicants():HasMany{
            return $this->hasMany(Applicant::class);
        }

        public function getRouteKey(): mixed
        {
            return $this->slug();
        }

        public function slug(): string
        {
            $base = Str::slug(collect([
                $this->company_name,
                $this->title,
                $this->city,
            ])->filter()->implode(' '));

            return ($base ?: 'job').'-'.$this->getKey();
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

        public function getCompanyLogoUrlAttribute(): ?string
        {
            if (! $this->company_logo) {
                return null;
            }

            $path = ltrim((string) $this->company_logo, '/');

            if (Storage::disk('public')->exists($path)) {
                return Storage::url($path);
            }

            $imagesPath = public_path('images/'.$path);
            if (file_exists($imagesPath)) {
                return asset('images/'.$path);
            }

            $publicPath = public_path($path);
            if (file_exists($publicPath)) {
                return asset($path);
            }

            return null;
        }

    public function scopeVisibleTo($query, $user)
    {
        if ($user->hasRole('Senior Recruiter')) {
            return $query;
        }

        $grants = once(fn () => RecruiterDelegate::where('delegate_id', $user->id)->get());

        // Per-recruiter grants (job_id = null) — delegate sees all jobs from that owner
        $delegatorIds = $grants->whereNull('job_id')->pluck('owner_id');

        // Per-job grants — delegate sees only those specific jobs
        $grantedJobIds = $grants->whereNotNull('job_id')->pluck('job_id');

        return $query->where(function ($q) use ($user, $delegatorIds, $grantedJobIds) {
            $q->where('user_id', $user->id);
            if ($delegatorIds->isNotEmpty()) {
                $q->orWhereIn('user_id', $delegatorIds);
            }
            if ($grantedJobIds->isNotEmpty()) {
                $q->orWhereIn('id', $grantedJobIds);
            }
        });
    }
}



    
    
    
