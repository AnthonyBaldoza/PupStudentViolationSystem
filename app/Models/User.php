<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_COUNCIL = 'council';       // Student Council (files AND reviews reports, manages the system)
    public const ROLE_INSTRUCTOR = 'instructor'; // Instructor (files reports, approved automatically)

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'handled_courses' => 'array',
            'handled_year_levels' => 'array',
        ];
    }

    public function isCouncil(): bool
    {
        return $this->role === self::ROLE_COUNCIL;
    }

    public function isInstructor(): bool
    {
        return $this->role === self::ROLE_INSTRUCTOR;
    }

    /** Nice name of the role for screens and badges. */
    public function roleLabel(): string
    {
        return $this->isInstructor() ? 'Instructor' : 'Student Council';
    }

    /** Reports this user submitted. */
    public function submittedReports(): HasMany
    {
        return $this->hasMany(ViolationReport::class, 'reported_by');
    }

    /** Reports this user approved or rejected. */
    public function reviewedReports(): HasMany
    {
        return $this->hasMany(ViolationReport::class, 'reviewed_by');
    }
}