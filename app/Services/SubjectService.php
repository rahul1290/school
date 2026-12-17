<?php

namespace App\Services;

use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubjectService
{
    /**
     * Create a subject and assign it to one or more classes without duplicates.
     */
    public function create(array $data): Subject
    {
        $classIds = $this->normalizeClassIds($data['class_ids'] ?? []);
        $this->assertNoDuplicateSubjectInClasses($data['name'], $classIds);

        return DB::transaction(function () use ($data, $classIds) {
            $subject = Subject::create([
                'name' => trim($data['name']),
                'code' => isset($data['code']) && trim((string) $data['code']) !== '' ? trim((string) $data['code']) : null,
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'Active',
            ]);

            $this->syncClasses($subject, $classIds, $subject->status);

            return $subject->load('classes');
        });
    }

    /**
     * Update a subject and its class mappings without duplicates or breaking existing marks.
     */
    public function update(Subject $subject, array $data): Subject
    {
        $classIds = $this->normalizeClassIds($data['class_ids'] ?? []);
        $this->assertNoDuplicateSubjectInClasses($data['name'], $classIds, $subject->id);

        return DB::transaction(function () use ($subject, $data, $classIds) {
            $existingClassIds = $subject->classes()->pluck('school_classes.id')->all();
            $removedClassIds = array_diff($existingClassIds, $classIds);

            if (! empty($removedClassIds)) {
                $usedClassIds = DB::table('exam_subjects')
                    ->join('exams', 'exams.id', '=', 'exam_subjects.exam_id')
                    ->where('exam_subjects.subject_id', $subject->id)
                    ->whereIn('exams.school_class_id', $removedClassIds)
                    ->pluck('exams.school_class_id')
                    ->unique()
                    ->all();

                if (! empty($usedClassIds)) {
                    $classNames = SchoolClass::whereIn('id', $usedClassIds)->pluck('name')->implode(', ');
                    throw ValidationException::withMessages([
                        'class_ids' => "Cannot unassign this subject from ({$classNames}) because examinations already use it.",
                    ]);
                }
            }

            $subject->update([
                'name' => trim($data['name']),
                'code' => isset($data['code']) && trim((string) $data['code']) !== '' ? trim((string) $data['code']) : null,
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'Active',
            ]);

            $this->syncClasses($subject, $classIds, $subject->status);

            return $subject->load('classes');
        });
    }

    /**
     * Delete a subject if it is not referenced by any examinations or marks.
     */
    public function delete(Subject $subject): void
    {
        if ($subject->examSubjects()->exists() || $subject->studentMarks()->exists()) {
            throw ValidationException::withMessages([
                'subject' => 'This subject is linked to existing examinations or student marks and cannot be deleted. Set its status to Inactive instead.',
            ]);
        }

        $subject->delete();
    }

    protected function normalizeClassIds(array $classIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $classIds)));
        if (empty($ids)) {
            throw ValidationException::withMessages([
                'class_ids' => 'Please select at least one class for the subject.',
            ]);
        }
        return $ids;
    }

    protected function assertNoDuplicateSubjectInClasses(string $subjectName, array $classIds, ?int $ignoreSubjectId = null): void
    {
        $normalizedName = mb_strtolower(trim($subjectName));

        $query = ClassSubject::with(['schoolClass', 'subject'])
            ->whereIn('school_class_id', $classIds)
            ->whereHas('subject', function ($q) use ($normalizedName, $ignoreSubjectId) {
                $q->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedName]);
                if ($ignoreSubjectId) {
                    $q->where('id', '!=', $ignoreSubjectId);
                }
            });

        $conflicts = $query->get();
        if ($conflicts->isNotEmpty()) {
            $classNames = $conflicts->pluck('schoolClass.name')->filter()->unique()->implode(', ');
            throw ValidationException::withMessages([
                'name' => "Subject '{$subjectName}' is already assigned to: {$classNames}.",
            ]);
        }
    }

    /**
     * Save custom display sort order for subjects assigned to a specific class.
     *
     * @param array<int|string, int|string> $subjectOrders Map of subject_id => desired sort_order
     */
    public function reorderForClass(SchoolClass $schoolClass, array $subjectOrders): void
    {
        if (empty($subjectOrders)) {
            return;
        }

        // Sort entries by requested order value ascending, tie-breaking by subject_id
        $items = [];
        foreach ($subjectOrders as $subjectId => $orderVal) {
            $items[] = [
                'subject_id' => (int) $subjectId,
                'order' => (int) $orderVal,
            ];
        }

        usort($items, function ($a, $b) {
            if ($a['order'] !== $b['order']) {
                return $a['order'] <=> $b['order'];
            }
            return $a['subject_id'] <=> $b['subject_id'];
        });

        DB::transaction(function () use ($schoolClass, $items) {
            $position = 1;
            foreach ($items as $item) {
                $updated = ClassSubject::where('school_class_id', $schoolClass->id)
                    ->where('subject_id', $item['subject_id'])
                    ->update(['sort_order' => $position]);

                if ($updated > 0) {
                    $position++;
                }
            }
        });
    }

    protected function syncClasses(Subject $subject, array $classIds, string $status): void
    {
        $existingOrders = ClassSubject::where('subject_id', $subject->id)
            ->pluck('sort_order', 'school_class_id');

        $syncPayload = [];
        foreach ($classIds as $classId) {
            if ($existingOrders->has($classId)) {
                $order = (int) $existingOrders->get($classId);
            } else {
                $maxOrder = (int) (ClassSubject::where('school_class_id', $classId)->max('sort_order') ?? 0);
                $order = $maxOrder + 1;
            }

            $syncPayload[$classId] = [
                'status' => $status,
                'sort_order' => $order,
            ];
        }
        $subject->classes()->sync($syncPayload);
    }
}
