<?php

namespace App\Models;

use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(['course_id', 'completed_at'])]
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return HasMany<DaySubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(DaySubmission::class);
    }

    /**
     * Day numbers the learner has already answered.
     *
     * @return Collection<int, int>
     */
    public function completedDayNumbers(): Collection
    {
        $this->loadMissing('submissions.courseDay:id,day_number');

        return $this->submissions->pluck('courseDay.day_number')->filter()->values();
    }

    /**
     * The first day the learner has not answered yet, or null when every day is done.
     */
    public function currentDayNumber(): ?int
    {
        $completed = $this->completedDayNumbers()->flip();

        for ($dayNumber = 1; $dayNumber <= $this->course->duration_days; $dayNumber++) {
            if (! $completed->has($dayNumber)) {
                return $dayNumber;
            }
        }

        return null;
    }

    /**
     * A day is unlocked once every earlier day has an answer.
     */
    public function hasUnlocked(CourseDay $day): bool
    {
        $currentDayNumber = $this->currentDayNumber();

        return $currentDayNumber === null || $day->day_number <= $currentDayNumber;
    }

    public function isCompleted(): bool
    {
        return $this->currentDayNumber() === null;
    }

    public function completedDaysCount(): int
    {
        return $this->completedDayNumbers()
            ->filter(fn (int $dayNumber): bool => $dayNumber <= $this->course->duration_days)
            ->count();
    }

    public function progressPercent(): int
    {
        if ($this->course->duration_days === 0) {
            return 0;
        }

        return (int) round($this->completedDaysCount() / $this->course->duration_days * 100);
    }
}
