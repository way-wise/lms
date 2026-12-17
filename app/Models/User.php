<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\URL;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * How long an invitation link stays valid.
     */
    public const INVITATION_VALID_DAYS = 7;

    /**
     * A learner who answered within this many days counts as active.
     */
    public const ACTIVE_WITHIN_DAYS = 3;

    /**
     * New accounts are learners unless promoted to admin.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => UserRole::Learner->value,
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
            'invited_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Invited by an admin but has not set a password yet.
     */
    public function hasPendingInvitation(): bool
    {
        return $this->invited_at !== null && $this->email_verified_at === null;
    }

    /**
     * A signed link where an invited learner sets their password.
     */
    public function invitationUrl(): string
    {
        return URL::temporarySignedRoute(
            'invitation.show',
            now()->addDays(self::INVITATION_VALID_DAYS),
            ['user' => $this],
        );
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * @return HasManyThrough<DaySubmission, Enrollment, $this>
     */
    public function daySubmissions(): HasManyThrough
    {
        return $this->hasManyThrough(DaySubmission::class, Enrollment::class);
    }

    /**
     * Every learner has access to every published course, so the enrollment
     * is created the first time it is needed. Admins only preview courses
     * and are never enrolled.
     */
    public function enrollIn(Course $course): ?Enrollment
    {
        if ($this->isAdmin() || ! $course->is_published) {
            return null;
        }

        return $this->enrollments()->firstOrCreate(['course_id' => $course->id]);
    }

    /**
     * Give a learner an enrollment in each published course they are not in yet.
     */
    public function enrollInPublishedCourses(): void
    {
        if ($this->isAdmin()) {
            return;
        }

        Course::published()
            ->whereDoesntHave('enrollments', fn ($query) => $query->where('user_id', $this->id))
            ->pluck('id')
            ->each(fn (int $courseId) => $this->enrollments()->firstOrCreate(['course_id' => $courseId]));
    }
}
