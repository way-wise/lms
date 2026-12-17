<?php

namespace App\Models;

use Database\Factories\ReminderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['course_id', 'subject', 'body', 'sent_count', 'failed_count'])]
class Reminder extends Model
{
    /** @use HasFactory<ReminderFactory> */
    use HasFactory;

    /**
     * Placeholders an admin can use in the subject and body.
     *
     * @var list<string>
     */
    public const PLACEHOLDERS = ['{name}', '{course}', '{day}', '{days_inactive}'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_count' => 'integer',
            'failed_count' => 'integer',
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
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'reminder_recipients')
            ->withPivot('delivered')
            ->withTimestamps();
    }

    /**
     * Fill the placeholders for one learner.
     *
     * @param  array{name: string, course: string, day: int|string, days_inactive: int|string}  $values
     */
    public static function personalize(string $text, array $values): string
    {
        return strtr($text, [
            '{name}' => $values['name'],
            '{course}' => $values['course'],
            '{day}' => (string) $values['day'],
            '{days_inactive}' => (string) $values['days_inactive'],
        ]);
    }
}
