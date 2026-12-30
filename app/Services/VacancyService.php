<?php

namespace App\Services;

use App\Models\JobApplication;
use App\Models\Vacancy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class VacancyService
{
    public const APPLICATION_STATUSES = [
        'New',
        'Shortlisted',
        'Interview Scheduled',
        'Selected',
        'Rejected',
    ];

    public function getPublicVacancies(): array
    {
        return Vacancy::active()
            ->where(function ($q) {
                $q->whereNull('last_date')
                  ->orWhereDate('last_date', '>=', now()->toDateString());
            })
            ->ordered()
            ->get()
            ->map(function (Vacancy $vacancy) {
                return [
                    'id' => $vacancy->id,
                    'title' => $vacancy->title,
                    'department' => $vacancy->department,
                    'employment_type' => $vacancy->employment_type,
                    'qualification' => $vacancy->qualification,
                    'experience' => $vacancy->experience,
                    'positions_count' => $vacancy->positions_count,
                    'last_date' => $vacancy->last_date ? $vacancy->last_date->format('d M Y') : null,
                    'last_date_raw' => $vacancy->last_date ? $vacancy->last_date->format('Y-m-d') : null,
                    'description' => $vacancy->description,
                ];
            })->values()->all();
    }

    /* ======================= VACANCY CRUD ======================= */

    public function createVacancy(array $data): Vacancy
    {
        return DB::transaction(function () use ($data) {
            return Vacancy::create([
                'title' => trim((string) $data['title']),
                'department' => $this->nullableTrim($data['department'] ?? null),
                'employment_type' => $this->nullableTrim($data['employment_type'] ?? null) ?: 'Full Time',
                'qualification' => $this->nullableTrim($data['qualification'] ?? null),
                'experience' => $this->nullableTrim($data['experience'] ?? null),
                'positions_count' => isset($data['positions_count']) ? max(1, (int) $data['positions_count']) : 1,
                'last_date' => $this->nullableTrim($data['last_date'] ?? null),
                'description' => $this->nullableTrim($data['description'] ?? null),
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : ((int) Vacancy::max('display_order') + 1),
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            ]);
        });
    }

    public function updateVacancy(Vacancy $vacancy, array $data): Vacancy
    {
        return DB::transaction(function () use ($vacancy, $data) {
            $vacancy->update([
                'title' => trim((string) $data['title']),
                'department' => array_key_exists('department', $data) ? $this->nullableTrim($data['department']) : $vacancy->department,
                'employment_type' => array_key_exists('employment_type', $data) ? ($this->nullableTrim($data['employment_type']) ?: 'Full Time') : $vacancy->employment_type,
                'qualification' => array_key_exists('qualification', $data) ? $this->nullableTrim($data['qualification']) : $vacancy->qualification,
                'experience' => array_key_exists('experience', $data) ? $this->nullableTrim($data['experience']) : $vacancy->experience,
                'positions_count' => isset($data['positions_count']) ? max(1, (int) $data['positions_count']) : $vacancy->positions_count,
                'last_date' => array_key_exists('last_date', $data) ? $this->nullableTrim($data['last_date']) : $vacancy->last_date,
                'description' => array_key_exists('description', $data) ? $this->nullableTrim($data['description']) : $vacancy->description,
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : $vacancy->display_order,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $vacancy->is_active,
            ]);

            return $vacancy->fresh();
        });
    }

    public function deleteVacancy(Vacancy $vacancy): void
    {
        DB::transaction(function () use ($vacancy) {
            $vacancy->delete();
        });
    }

    /* ======================= JOB APPLICATIONS ======================= */

    public function submitApplication(array $data, ?UploadedFile $resume = null): JobApplication
    {
        return DB::transaction(function () use ($data, $resume) {
            $vacancy = ! empty($data['vacancy_id'])
                ? Vacancy::find((int) $data['vacancy_id'])
                : null;

            $appliedPosition = $vacancy
                ? $vacancy->title
                : ($this->nullableTrim($data['applied_position'] ?? null) ?: 'General Application');

            $payload = [
                'vacancy_id' => $vacancy ? $vacancy->id : null,
                'applied_position' => $appliedPosition,
                'applicant_name' => trim((string) $data['applicant_name']),
                'email' => $this->nullableTrim($data['email'] ?? null),
                'phone' => trim((string) $data['phone']),
                'qualification' => trim((string) $data['qualification']),
                'experience_years' => $this->nullableTrim($data['experience_years'] ?? null),
                'current_address' => $this->nullableTrim($data['current_address'] ?? null),
                'cover_note' => $this->nullableTrim($data['cover_note'] ?? null),
                'status' => 'New',
            ];

            if ($resume) {
                $payload['resume_path'] = $this->storeResume($resume);
            }

            return JobApplication::create($payload);
        });
    }

    public function updateApplicationStatus(JobApplication $application, array $data): JobApplication
    {
        return DB::transaction(function () use ($application, $data) {
            $application->update([
                'status' => $data['status'],
                'admin_remarks' => array_key_exists('admin_remarks', $data)
                    ? $this->nullableTrim($data['admin_remarks'])
                    : $application->admin_remarks,
            ]);

            return $application->fresh();
        });
    }

    public function deleteApplication(JobApplication $application): void
    {
        DB::transaction(function () use ($application) {
            $this->removeResume($application->resume_path);
            $application->delete();
        });
    }

    /* ======================= VALIDATION & FILES ======================= */

    public function vacancyValidationRules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'department' => 'nullable|string|max:120',
            'employment_type' => 'nullable|string|max:50',
            'qualification' => 'nullable|string|max:255',
            'experience' => 'nullable|string|max:100',
            'positions_count' => 'nullable|integer|min:1|max:500',
            'last_date' => 'nullable|date',
            'description' => 'nullable|string|max:3000',
            'display_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function applicationValidationRules(): array
    {
        return [
            'vacancy_id' => 'nullable|integer|exists:vacancies,id',
            'applied_position' => 'required_without:vacancy_id|nullable|string|max:255',
            'applicant_name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'required|string|min:8|max:25',
            'qualification' => 'required|string|max:255',
            'experience_years' => 'nullable|string|max:100',
            'current_address' => 'nullable|string|max:500',
            'cover_note' => 'nullable|string|max:3000',
            'resume' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
        ];
    }

    protected function storeResume(UploadedFile $file): string
    {
        $relativeDir = 'uploads/resumes';
        $targetDir = public_path($relativeDir);
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $safeName = time() . '_' . uniqid() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $file->move($targetDir, $safeName);

        return $relativeDir . '/' . $safeName;
    }

    protected function removeResume(?string $relativePath): void
    {
        if (empty($relativePath)) {
            return;
        }

        if (strpos($relativePath, 'uploads/resumes/') !== 0) {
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
