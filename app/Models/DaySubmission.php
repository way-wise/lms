<?php

namespace App\Models;

use Database\Factories\DaySubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['course_day_id', 'answer'])]
class DaySubmission extends Model
{
    /** @use HasFactory<DaySubmissionFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Enrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * @return BelongsTo<CourseDay, $this>
     */
    public function courseDay(): BelongsTo
    {
        return $this->belongsTo(CourseDay::class);
    }
}
