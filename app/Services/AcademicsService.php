<?php

namespace App\Services;

use App\Models\AcademicAccordion;
use App\Models\AcademicCalendar;
use App\Models\AcademicSlide;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AcademicsService
{
    /**
     * Return active, ordered slides, accordions, and calendars for the public API and page.
     */
    public function getPublicPayload(): array
    {
        $slides = AcademicSlide::active()->ordered()->get()->map(function (AcademicSlide $slide) {
            return [
                'id' => $slide->id,
                'title' => $slide->title,
                'description' => $slide->description,
                'image_path' => $slide->image_path,
                'image_url' => $slide->image_path ? asset($slide->image_path) : null,
                'button_text' => $slide->button_text,
                'button_url' => $slide->button_url,
                'display_order' => $slide->display_order,
            ];
        })->values()->all();

        $accordions = AcademicAccordion::active()->ordered()->get()->map(function (AcademicAccordion $item) {
            $points = is_array($item->bullet_points) ? array_values(array_filter($item->bullet_points, function ($p) {
                return trim((string) $p) !== '';
            })) : [];

            return [
                'id' => $item->id,
                'slug' => $item->slug,
                'title' => $item->title,
                'description' => $item->description,
                'bullet_title' => $item->bullet_title,
                'bullet_points' => $points,
                'image_path' => $item->image_path,
                'image_url' => $item->image_path ? asset($item->image_path) : null,
                'is_calendar_section' => (bool) $item->is_calendar_section,
                'display_order' => $item->display_order,
            ];
        })->values()->all();

        $calendars = AcademicCalendar::active()->ordered()->get()->map(function (AcademicCalendar $cal) {
            return [
                'id' => $cal->id,
                'academic_year' => $cal->academic_year,
                'title' => $cal->title,
                'description' => $cal->description,
                'document_path' => $cal->document_path,
                'document_type' => $cal->document_type,
                'document_url' => $cal->document_path ? asset($cal->document_path) : null,
                'download_url' => $cal->document_path ? route('public.academics.calendar.download', $cal->id) : null,
                'display_order' => $cal->display_order,
            ];
        })->values()->all();

        return [
            'slides' => $slides,
            'accordions' => $accordions,
            'calendars' => $calendars,
        ];
    }

    /* ======================= SLIDES CRUD ======================= */

    public function createSlide(array $data, ?UploadedFile $image = null): AcademicSlide
    {
        return DB::transaction(function () use ($data, $image) {
            $payload = [
                'title' => trim((string) $data['title']),
                'description' => isset($data['description']) ? trim((string) $data['description']) : null,
                'button_text' => $this->nullableTrim($data['button_text'] ?? null),
                'button_url' => $this->nullableTrim($data['button_url'] ?? null),
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : ((int) AcademicSlide::max('display_order') + 1),
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            ];

            if ($image) {
                $payload['image_path'] = $this->storeUploadedFile($image, 'slides');
            }

            return AcademicSlide::create($payload);
        });
    }

    public function updateSlide(AcademicSlide $slide, array $data, ?UploadedFile $image = null): AcademicSlide
    {
        return DB::transaction(function () use ($slide, $data, $image) {
            $payload = [
                'title' => trim((string) $data['title']),
                'description' => array_key_exists('description', $data) ? $this->nullableTrim($data['description']) : $slide->description,
                'button_text' => array_key_exists('button_text', $data) ? $this->nullableTrim($data['button_text']) : $slide->button_text,
                'button_url' => array_key_exists('button_url', $data) ? $this->nullableTrim($data['button_url']) : $slide->button_url,
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : $slide->display_order,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $slide->is_active,
            ];

            if ($image) {
                $this->removeUploadedFile($slide->image_path);
                $payload['image_path'] = $this->storeUploadedFile($image, 'slides');
            }

            $slide->update($payload);

            return $slide->fresh();
        });
    }

    public function deleteSlide(AcademicSlide $slide): void
    {
        DB::transaction(function () use ($slide) {
            $this->removeUploadedFile($slide->image_path);
            $slide->delete();
        });
    }

    /* ======================= ACCORDIONS CRUD ======================= */

    public function createAccordion(array $data, ?UploadedFile $image = null): AcademicAccordion
    {
        return DB::transaction(function () use ($data, $image) {
            $title = trim((string) $data['title']);
            $slug = $this->generateUniqueSlug($title);

            $payload = [
                'slug' => $slug,
                'title' => $title,
                'description' => $data['description'] ?? null,
                'bullet_title' => $this->nullableTrim($data['bullet_title'] ?? null),
                'bullet_points' => $this->normalizeBulletPoints($data['bullet_points'] ?? []),
                'is_calendar_section' => ! empty($data['is_calendar_section']),
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : ((int) AcademicAccordion::max('display_order') + 1),
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            ];

            if ($image) {
                $payload['image_path'] = $this->storeUploadedFile($image, 'accordions');
            }

            return AcademicAccordion::create($payload);
        });
    }

    public function updateAccordion(AcademicAccordion $accordion, array $data, ?UploadedFile $image = null): AcademicAccordion
    {
        return DB::transaction(function () use ($accordion, $data, $image) {
            $payload = [
                'title' => trim((string) $data['title']),
                'description' => array_key_exists('description', $data) ? $data['description'] : $accordion->description,
                'bullet_title' => array_key_exists('bullet_title', $data) ? $this->nullableTrim($data['bullet_title']) : $accordion->bullet_title,
                'bullet_points' => array_key_exists('bullet_points', $data) ? $this->normalizeBulletPoints($data['bullet_points']) : ($accordion->bullet_points ?? []),
                'is_calendar_section' => array_key_exists('is_calendar_section', $data) ? (bool) $data['is_calendar_section'] : $accordion->is_calendar_section,
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : $accordion->display_order,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $accordion->is_active,
            ];

            if (! empty($data['remove_image']) && ! $image) {
                $this->removeUploadedFile($accordion->image_path);
                $payload['image_path'] = null;
            }

            if ($image) {
                $this->removeUploadedFile($accordion->image_path);
                $payload['image_path'] = $this->storeUploadedFile($image, 'accordions');
            }

            $accordion->update($payload);

            return $accordion->fresh();
        });
    }

    public function deleteAccordion(AcademicAccordion $accordion): void
    {
        DB::transaction(function () use ($accordion) {
            $this->removeUploadedFile($accordion->image_path);
            $accordion->delete();
        });
    }

    /* ======================= CALENDARS CRUD ======================= */

    public function createCalendar(array $data, ?UploadedFile $document = null): AcademicCalendar
    {
        return DB::transaction(function () use ($data, $document) {
            $payload = [
                'academic_year' => trim((string) $data['academic_year']),
                'title' => trim((string) $data['title']),
                'description' => $this->nullableTrim($data['description'] ?? null),
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : ((int) AcademicCalendar::max('display_order') + 1),
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            ];

            if ($document) {
                $payload['document_path'] = $this->storeUploadedFile($document, 'calendars');
                $payload['document_type'] = $this->detectDocumentType($document);
            }

            return AcademicCalendar::create($payload);
        });
    }

    public function updateCalendar(AcademicCalendar $calendar, array $data, ?UploadedFile $document = null): AcademicCalendar
    {
        return DB::transaction(function () use ($calendar, $data, $document) {
            $payload = [
                'academic_year' => trim((string) $data['academic_year']),
                'title' => trim((string) $data['title']),
                'description' => array_key_exists('description', $data) ? $this->nullableTrim($data['description']) : $calendar->description,
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : $calendar->display_order,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $calendar->is_active,
            ];

            if ($document) {
                $this->removeUploadedFile($calendar->document_path);
                $payload['document_path'] = $this->storeUploadedFile($document, 'calendars');
                $payload['document_type'] = $this->detectDocumentType($document);
            }

            $calendar->update($payload);

            return $calendar->fresh();
        });
    }

    public function deleteCalendar(AcademicCalendar $calendar): void
    {
        DB::transaction(function () use ($calendar) {
            $this->removeUploadedFile($calendar->document_path);
            $calendar->delete();
        });
    }

    /* ======================= HELPERS ======================= */

    protected function storeUploadedFile(UploadedFile $file, string $subFolder): string
    {
        $relativeDir = 'uploads/academics/' . $subFolder;
        $targetDir = public_path($relativeDir);
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $safeName = time() . '_' . uniqid() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $file->move($targetDir, $safeName);

        return $relativeDir . '/' . $safeName;
    }

    protected function removeUploadedFile(?string $relativePath): void
    {
        if (empty($relativePath)) {
            return;
        }

        // Only unlink files managed inside uploads/academics to preserve shared template assets
        if (strpos($relativePath, 'uploads/academics/') !== 0) {
            return;
        }

        $fullPath = public_path($relativePath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    protected function detectDocumentType(UploadedFile $file): string
    {
        $ext = strtolower((string) $file->getClientOriginalExtension());
        return $ext === 'pdf' ? 'pdf' : 'image';
    }

    protected function normalizeBulletPoints($points): array
    {
        if (! is_array($points)) {
            return [];
        }

        $cleaned = [];
        foreach ($points as $point) {
            $trimmed = trim((string) $point);
            if ($trimmed !== '') {
                $cleaned[] = $trimmed;
            }
        }

        return $cleaned;
    }

    protected function nullableTrim($val): ?string
    {
        if ($val === null) {
            return null;
        }
        $trimmed = trim((string) $val);
        return $trimmed === '' ? null : $trimmed;
    }

    protected function generateUniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'academic-topic';
        $slug = $base;
        $counter = 2;

        while (AcademicAccordion::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    public function slideValidationRules(bool $imageRequired = true): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'image' => ($imageRequired ? 'required' : 'nullable') . '|image|mimes:jpeg,png,jpg,webp|max:4096',
            'button_text' => 'nullable|string|max:100',
            'button_url' => 'nullable|string|max:500',
            'display_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function accordionValidationRules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'bullet_title' => 'nullable|string|max:255',
            'bullet_points' => 'nullable|array',
            'bullet_points.*' => 'nullable|string|max:500',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'remove_image' => 'nullable|boolean',
            'is_calendar_section' => 'nullable|boolean',
            'display_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function calendarValidationRules(bool $documentRequired = false): array
    {
        return [
            'academic_year' => 'required|string|max:50',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'document' => ($documentRequired ? 'required' : 'nullable') . '|file|mimes:pdf,jpeg,png,jpg,webp|max:10240',
            'display_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }
}
