<?php

namespace App\Models;

use App\Models\Concerns\PreventsPhysicalDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class DiplomaTemplate extends Model
{
    use PreventsPhysicalDeletion;

    protected $fillable = [
        'name',
        'course_id',
        'program_type',
        'template_type',
        'header_title',
        'body_template',
        'primary_color',
        'accent_color',
        'border_style',
        'background_image_path',
        'signatory_one_name',
        'signatory_one_title',
        'signatory_two_name',
        'signatory_two_title',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function backgroundImageDataUri(): ?string
    {
        if (! $this->background_image_path || ! Storage::disk('public')->exists($this->background_image_path)) {
            return null;
        }

        $bytes = Storage::disk('public')->get($this->background_image_path);
        $ext = strtolower(pathinfo($this->background_image_path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    public static function resolveForCourse(?int $courseId, string $type = 'egreso'): ?self
    {
        if ($courseId) {
            $courseSpecific = static::query()
                ->where('is_active', true)
                ->where('course_id', $courseId)
                ->where('template_type', $type)
                ->orderByDesc('id')
                ->first();

            if ($courseSpecific) {
                return $courseSpecific;
            }
        }

        $generalByType = static::query()
            ->where('is_active', true)
            ->whereNull('course_id')
            ->where('template_type', $type)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->first();

        if ($generalByType) {
            return $generalByType;
        }

        if ($type === 'egreso') {
            return static::query()
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->first();
        }

        return null;
    }
}
