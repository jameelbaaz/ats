<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;


class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;
    use HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'avatar',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'linkedin_access_token',
        'linkedin_refresh_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'linkedin_token_expires_at' => 'datetime',
        ];
    }

    public function joblistings(){
        return $this->hasMany(Job::class);
    }

    // Relation to bookmarks
    public function bookmarkedJobs():BelongsToMany{
        return $this->belongsToMany(Job::class, 'job_user_bookmark')->withTimestamps();
    }


    // relation to applicants
        public function applicants():HasMany{
            return $this->hasMany(Applicant::class, 'user_id');
        }
        
        protected static function booted()
        {
            static::created(function ($user) {
                $user->assignRole('Applicant');
            });
        }

}
