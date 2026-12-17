<?php

namespace App\Models;

use App\Casts\SanitizedHtml;
use App\ResourceType;
use Database\Factories\DayResourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['type', 'title', 'body', 'url', 'file_path', 'file_name', 'position'])]
class DayResource extends Model
{
    /** @use HasFactory<DayResourceFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::deleted(function (DayResource $resource): void {
            $resource->deleteStoredFile();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ResourceType::class,
            'body' => SanitizedHtml::class,
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<CourseDay, $this>
     */
    public function courseDay(): BelongsTo
    {
        return $this->belongsTo(CourseDay::class);
    }

    /**
     * Extract the video ID from any common YouTube URL format.
     */
    public static function youtubeIdFrom(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $pattern = '~^(?:https?://)?(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&#/].*)?$~';

        return preg_match($pattern, trim($url), $matches) ? $matches[1] : null;
    }

    public function youtubeEmbedUrl(): ?string
    {
        $videoId = static::youtubeIdFrom($this->url);

        return $videoId ? "https://www.youtube-nocookie.com/embed/{$videoId}" : null;
    }

    public function deleteStoredFile(): void
    {
        if ($this->file_path) {
            Storage::disk()->delete($this->file_path);
        }
    }
}
