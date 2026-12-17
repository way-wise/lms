<?php

namespace App\Models;

use Database\Factories\CourseDayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['day_number', 'title', 'question'])]
class CourseDay extends Model
{
    /** @use HasFactory<CourseDayFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::deleting(function (CourseDay $day): void {
            $day->resources()->get()->each->delete();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_number' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return HasMany<DayResource, $this>
     */
    public function resources(): HasMany
    {
        return $this->hasMany(DayResource::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<DaySubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(DaySubmission::class);
    }

    public function hasQuestion(): bool
    {
        return filled($this->question);
    }
}
