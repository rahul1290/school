<?php

namespace App\Services;

use App\Models\Faculty;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class FacultyService
{
    public function getPublicFaculties(): array
    {
        return Faculty::active()->ordered()->get()->map(function (Faculty $faculty) {
            return [
                'id' => $faculty->id,
                'name' => $faculty->name,
                'qualification' => $faculty->qualification,
                'designation' => $faculty->designation,
                'photo_path' => $faculty->photo_path,
                'photo_url' => $faculty->photo_path ? asset($faculty->photo_path) : null,
                'display_order' => $faculty->display_order,
            ];
        })->values()->all();
    }

    public function create(array $data, ?UploadedFile $photo = null): Faculty
    {
        return DB::transaction(function () use ($data, $photo) {
            $payload = [
                'name' => trim((string) $data['name']),
                'qualification' => $this->nullableTrim($data['qualification'] ?? null),
                'designation' => $this->nullableTrim($data['designation'] ?? null),
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : ((int) Faculty::max('display_order') + 1),
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            ];

            if ($photo) {
                $payload['photo_path'] = $this->storePhoto($photo);
            }

            return Faculty::create($payload);
        });
    }

    public function update(Faculty $faculty, array $data, ?UploadedFile $photo = null): Faculty
    {
        return DB::transaction(function () use ($faculty, $data, $photo) {
            $payload = [
                'name' => trim((string) $data['name']),
                'qualification' => array_key_exists('qualification', $data) ? $this->nullableTrim($data['qualification']) : $faculty->qualification,
                'designation' => array_key_exists('designation', $data) ? $this->nullableTrim($data['designation']) : $faculty->designation,
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : $faculty->display_order,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $faculty->is_active,
            ];

            if (! empty($data['remove_photo']) && ! $photo) {
                $this->deletePhoto($faculty->photo_path);
                $payload['photo_path'] = null;
            }

            if ($photo) {
                $this->deletePhoto($faculty->photo_path);
                $payload['photo_path'] = $this->storePhoto($photo);
            }

            $faculty->update($payload);

            return $faculty->fresh();
        });
    }

    public function delete(Faculty $faculty): void
    {
        DB::transaction(function () use ($faculty) {
            $this->deletePhoto($faculty->photo_path);
            $faculty->delete();
        });
    }

    public function validationRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'qualification' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'remove_photo' => 'nullable|boolean',
            'display_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }

    protected function storePhoto(UploadedFile $file): string
    {
        $relativeDir = 'uploads/faculties';
        $targetDir = public_path($relativeDir);
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $filename = time() . '_' . uniqid() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $file->move($targetDir, $filename);

        return $relativeDir . '/' . $filename;
    }

    protected function deletePhoto(?string $relativePath): void
    {
        if (empty($relativePath) || strpos($relativePath, 'uploads/faculties/') !== 0) {
            return;
        }

        $fullPath = public_path($relativePath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    protected function nullableTrim($val): ?string
    {
        if ($val === null) {
            return null;
        }
        $trimmed = trim((string) $val);
        return $trimmed === '' ? null : $trimmed;
    }
}
