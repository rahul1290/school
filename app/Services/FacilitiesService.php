<?php

namespace App\Services;

use App\Models\FacilityAccordion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FacilitiesService
{
    public function getPublicFacilities(): array
    {
        return FacilityAccordion::active()->ordered()->get()->map(function (FacilityAccordion $item) {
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
                'display_order' => $item->display_order,
            ];
        })->values()->all();
    }

    public function create(array $data, ?UploadedFile $image = null): FacilityAccordion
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
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : ((int) FacilityAccordion::max('display_order') + 1),
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            ];

            if ($image) {
                $payload['image_path'] = $this->storeUploadedFile($image);
            }

            return FacilityAccordion::create($payload);
        });
    }

    public function update(FacilityAccordion $facilityAccordion, array $data, ?UploadedFile $image = null): FacilityAccordion
    {
        return DB::transaction(function () use ($facilityAccordion, $data, $image) {
            $payload = [
                'title' => trim((string) $data['title']),
                'description' => array_key_exists('description', $data) ? $data['description'] : $facilityAccordion->description,
                'bullet_title' => array_key_exists('bullet_title', $data) ? $this->nullableTrim($data['bullet_title']) : $facilityAccordion->bullet_title,
                'bullet_points' => array_key_exists('bullet_points', $data) ? $this->normalizeBulletPoints($data['bullet_points']) : ($facilityAccordion->bullet_points ?? []),
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : $facilityAccordion->display_order,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $facilityAccordion->is_active,
            ];

            if (! empty($data['remove_image']) && ! $image) {
                $this->removeUploadedFile($facilityAccordion->image_path);
                $payload['image_path'] = null;
            }

            if ($image) {
                $this->removeUploadedFile($facilityAccordion->image_path);
                $payload['image_path'] = $this->storeUploadedFile($image);
            }

            $facilityAccordion->update($payload);

            return $facilityAccordion->fresh();
        });
    }

    public function delete(FacilityAccordion $facilityAccordion): void
    {
        DB::transaction(function () use ($facilityAccordion) {
            $this->removeUploadedFile($facilityAccordion->image_path);
            $facilityAccordion->delete();
        });
    }

    public function validationRules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'bullet_title' => 'nullable|string|max:255',
            'bullet_points' => 'nullable|array',
            'bullet_points.*' => 'nullable|string|max:500',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'remove_image' => 'nullable|boolean',
            'display_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }

    protected function storeUploadedFile(UploadedFile $file): string
    {
        $relativeDir = 'uploads/facilities';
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

        if (strpos($relativePath, 'uploads/facilities/') !== 0) {
            return;
        }

        $fullPath = public_path($relativePath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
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
        $base = Str::slug($title) ?: 'facility-topic';
        $slug = $base;
        $counter = 2;

        while (FacilityAccordion::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
