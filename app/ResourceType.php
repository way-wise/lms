<?php

namespace App;

enum ResourceType: string
{
    case RichText = 'rich_text';
    case Pdf = 'pdf';
    case Youtube = 'youtube';
    case Link = 'link';

    public function label(): string
    {
        return match ($this) {
            self::RichText => 'Rich text',
            self::Pdf => 'PDF',
            self::Youtube => 'YouTube video',
            self::Link => 'External link',
        };
    }
}
