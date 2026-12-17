<?php

namespace App\Http\Requests;

class AnswerMediaRules
{
    /**
     * @var list<string>
     */
    private const MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/avif',
        'image/bmp',
        'image/heic',
        'image/heif',
        'audio/mpeg',
        'audio/mp4',
        'audio/aac',
        'audio/wav',
        'audio/x-wav',
        'audio/ogg',
        'audio/webm',
        'audio/flac',
        'video/mp4',
        'video/mpeg',
        'video/quicktime',
        'video/webm',
        'video/x-msvideo',
        'video/3gpp',
    ];

    /**
     * @return list<string>
     */
    public static function rules(): array
    {
        return [
            'file',
            'mimetypes:'.implode(',', self::MIME_TYPES),
            'max:102400',
        ];
    }
}
