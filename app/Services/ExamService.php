<?php

namespace App\Services;

use App\Models\ClassSubject;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\ExamType;
use App\Models\StudentMark;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamService
{
    /**
     * Create an examination with its configured class subjects, dates, and max marks.
     */
    public function create(array $data): Exam
    {
        $examType = ExamType::findOrFail((int) $data['exam_type_id']);
        $name = trim((string) ($data['name'] ?? '')) ?: $examType->name;

        $this->assertNoDuplicateExam(
            (int) $data['academic_session_id'],
            (int) $data['school_class_id'],
            $examType,
            $name
        );

        $subjectsPayload = $this->validateSubjectsPayload(
            (int) $data['school_class_id'],
            $data['subjects'] ?? []
        );

        return DB::transaction(function () use ($data, $name, $subjectsPayload) {
            $exam = Exam::create([
                'academic_session_id' => (int) $data['academic_session_id'],
                'school_class_id' => (int) $data['school_class_id'],
                'exam_type_id' => (int) $data['exam_type_id'],
                'name' => $name,
                'start_date' => ! empty($data['start_date']) ? $data['start_date'] : null,
                'end_date' => ! empty($data['end_date']) ? $data['end_date'] : null,
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'Active',
            ]);

            foreach ($subjectsPayload as $row) {
                $exam->examSubjects()->create($row);
            }

            return $exam->load(['academicSession', 'schoolClass', 'examType', 'examSubjects.subject']);
        });
    }

    /**
     * Create examinations for multiple exam types at once for a single session and class.
     */
    public function createForMultipleExamTypes(array $data): array
    {
        $sessionId = (int) $data['academic_session_id'];
        $classId = (int) $data['school_class_id'];
        $examTypeIds = array_values(array_unique(array_map('intval', $data['exam_type_ids'] ?? [])));
        $skipExisting = ! empty($data['skip_existing']);

        if (empty($examTypeIds)) {
            throw ValidationException::withMessages([
                'exam_type_ids' => 'Please select at least one exam type.',
            ]);
        }

        $examTypes = ExamType::whereIn('id', $examTypeIds)->orderBy('sort_order')->orderBy('name')->get();
        if ($examTypes->count() !== count($examTypeIds)) {
            throw ValidationException::withMessages([
                'exam_type_ids' => 'One or more selected exam types are invalid.',
            ]);
        }

        $subjectsPayload = $this->validateSubjectsPayload($classId, $data['subjects'] ?? []);

        return DB::transaction(function () use ($data, $sessionId, $classId, $examTypes, $subjectsPayload, $skipExisting) {
            $created = [];
            $skipped = [];

            foreach ($examTypes as $examType) {
                $name = $examType->name;

                $existsQuery = Exam::where('academic_session_id', $sessionId)
                    ->where('school_class_id', $classId)
                    ->where('exam_type_id', $examType->id);

                if ($examType->allow_multiple) {
                    $existsQuery->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)]);
                }

                if ($existsQuery->exists()) {
                    if ($skipExisting) {
                        $skipped[] = $examType->name;
                        continue;
                    }

                    throw ValidationException::withMessages([
                        'exam_type_ids' => "An examination of type '{$examType->name}' already exists for the selected academic session and class.",
                    ]);
                }

                $exam = Exam::create([
                    'academic_session_id' => $sessionId,
                    'school_class_id' => $classId,
                    'exam_type_id' => $examType->id,
                    'name' => $name,
                    'start_date' => ! empty($data['start_date']) ? $data['start_date'] : null,
                    'end_date' => ! empty($data['end_date']) ? $data['end_date'] : null,
                    'description' => $data['description'] ?? null,
                    'status' => $data['status'] ?? 'Active',
                ]);

                foreach ($subjectsPayload as $row) {
                    $exam->examSubjects()->create($row);
                }

                $created[] = $exam->load(['academicSession', 'schoolClass', 'examType', 'examSubjects.subject']);
            }

            if (empty($created) && ! empty($skipped)) {
                throw ValidationException::withMessages([
                    'exam_type_ids' => 'All selected exam types (' . implode(', ', $skipped) . ') already exist for this session and class.',
                ]);
            }

            return [
                'created' => $created,
                'skipped' => $skipped,
            ];
        });
    }

    /**
     * Update an examination and synchronize its subject configurations safely.
     */
    public function update(Exam $exam, array $data): Exam
    {
        $examType = ExamType::findOrFail((int) $data['exam_type_id']);
        $name = trim((string) ($data['name'] ?? '')) ?: $examType->name;
        $sessionId = (int) $data['academic_session_id'];
        $classId = (int) $data['school_class_id'];

        $this->assertNoDuplicateExam($sessionId, $classId, $examType, $name, $exam->id);

        if (($sessionId !== (int) $exam->academic_session_id || $classId !== (int) $exam->school_class_id) && $exam->marks()->exists()) {
            throw ValidationException::withMessages([
                'school_class_id' => 'Cannot change academic session or class after student marks have been entered for this examination.',
            ]);
        }

        $subjectsPayload = $this->validateSubjectsPayload($classId, $data['subjects'] ?? []);

        return DB::transaction(function () use ($exam, $data, $sessionId, $classId, $name, $subjectsPayload) {
            $existingSubjects = $exam->examSubjects()->get()->keyBy('subject_id');
            $incomingIds = collect($subjectsPayload)->pluck('subject_id')->all();

            // Prevent removing subjects that already have marks entered
            $removedIds = $existingSubjects->keys()->diff($incomingIds)->all();
            if (! empty($removedIds)) {
                $markedIds = StudentMark::where('exam_id', $exam->id)
                    ->whereIn('subject_id', $removedIds)
                    ->pluck('subject_id')
                    ->unique()
                    ->all();

                if (! empty($markedIds)) {
                    $names = Subject::whereIn('id', $markedIds)->pluck('name')->implode(', ');
                    throw ValidationException::withMessages([
                        'subjects' => "Cannot remove subject(s) ({$names}) because marks have already been entered for them.",
                    ]);
                }

                $exam->examSubjects()->whereIn('subject_id', $removedIds)->delete();
            }

            foreach ($subjectsPayload as $row) {
                $subjectId = $row['subject_id'];
                $existing = $existingSubjects->get($subjectId);

                if ($existing) {
                    $hasPublished = StudentMark::where('exam_subject_id', $existing->id)
                        ->where('status', 'Published')
                        ->exists();

                    if ($hasPublished && ((float) $existing->max_marks !== (float) $row['max_marks'] || (bool) $existing->is_grading_enabled !== (bool) $row['is_grading_enabled'])) {
                        $subName = Subject::find($subjectId)->name ?? "Subject #{$subjectId}";
                        throw ValidationException::withMessages([
                            'subjects' => "Cannot change max marks or grading for {$subName} because its marks are already published.",
                        ]);
                    }

                    $exceedingCount = StudentMark::where('exam_subject_id', $existing->id)
                        ->whereNotNull('obtained_marks')
                        ->where('obtained_marks', '>', $row['max_marks'])
                        ->count();

                    if ($exceedingCount > 0) {
                        $subName = Subject::find($subjectId)->name ?? "Subject #{$subjectId}";
                        throw ValidationException::withMessages([
                            'subjects' => "Cannot set max marks to {$row['max_marks']} for {$subName} because existing draft marks exceed that value.",
                        ]);
                    }

                    $existing->update($row);

                    // Keep draft marks max_marks in sync
                    StudentMark::where('exam_subject_id', $existing->id)
                        ->where('status', 'Draft')
                        ->update(['max_marks' => $row['max_marks']]);
                } else {
                    $exam->examSubjects()->create($row);
                }
            }

            $exam->update([
                'academic_session_id' => $sessionId,
                'school_class_id' => $classId,
                'exam_type_id' => (int) $data['exam_type_id'],
                'name' => $name,
                'start_date' => ! empty($data['start_date']) ? $data['start_date'] : null,
                'end_date' => ! empty($data['end_date']) ? $data['end_date'] : null,
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'Active',
            ]);

            return $exam->load(['academicSession', 'schoolClass', 'examType', 'examSubjects.subject']);
        });
    }

    /**
     * Delete an examination if no marks have been recorded.
     */
    public function delete(Exam $exam): void
    {
        if ($exam->marks()->exists()) {
            throw ValidationException::withMessages([
                'exam' => 'Cannot delete this examination because student marks have already been entered.',
            ]);
        }

        $exam->delete();
    }

    protected function assertNoDuplicateExam(
        int $sessionId,
        int $classId,
        ExamType $examType,
        string $name,
        ?int $ignoreExamId = null
    ): void {
        $baseQuery = Exam::where('academic_session_id', $sessionId)
            ->where('school_class_id', $classId)
            ->where('exam_type_id', $examType->id);

        if ($ignoreExamId) {
            $baseQuery->where('id', '!=', $ignoreExamId);
        }

        if (! $examType->allow_multiple) {
            if ($baseQuery->exists()) {
                throw ValidationException::withMessages([
                    'exam_type_id' => "An examination of type '{$examType->name}' already exists for the selected academic session and class.",
                ]);
            }
        } else {
            $duplicateName = (clone $baseQuery)
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
                ->exists();

            if ($duplicateName) {
                throw ValidationException::withMessages([
                    'name' => "An examination named '{$name}' already exists for the selected session, class, and exam type.",
                ]);
            }
        }
    }

    protected function validateSubjectsPayload(int $classId, array $subjects): array
    {
        if (empty($subjects)) {
            throw ValidationException::withMessages([
                'subjects' => 'Please select and configure at least one subject for this examination.',
            ]);
        }

        $allowedSubjectIds = ClassSubject::where('school_class_id', $classId)
            ->pluck('subject_id')
            ->flip();

        $clean = [];
        $seen = [];

        foreach ($subjects as $idx => $item) {
            $subjectId = (int) ($item['subject_id'] ?? 0);
            if (! $allowedSubjectIds->has($subjectId)) {
                throw ValidationException::withMessages([
                    "subjects.{$idx}.subject_id" => 'One or more selected subjects are not assigned to the selected class.',
                ]);
            }

            if (isset($seen[$subjectId])) {
                throw ValidationException::withMessages([
                    "subjects.{$idx}.subject_id" => 'Duplicate subject selected in examination configuration.',
                ]);
            }
            $seen[$subjectId] = true;

            $maxMarks = $item['max_marks'] ?? null;
            if (! is_numeric($maxMarks) || (float) $maxMarks <= 0) {
                throw ValidationException::withMessages([
                    "subjects.{$idx}.max_marks" => 'Maximum marks must be greater than zero for every selected subject.',
                ]);
            }

            $passMarks = $item['pass_marks'] ?? null;
            if ($passMarks !== null && $passMarks !== '') {
                if (! is_numeric($passMarks) || (float) $passMarks < 0 || (float) $passMarks > (float) $maxMarks) {
                    throw ValidationException::withMessages([
                        "subjects.{$idx}.pass_marks" => 'Passing marks must be between 0 and maximum marks.',
                    ]);
                }
                $passMarks = round((float) $passMarks, 2);
            } else {
                $passMarks = null;
            }

            $clean[] = [
                'subject_id' => $subjectId,
                'exam_date' => ! empty($item['exam_date']) ? $item['exam_date'] : null,
                'max_marks' => round((float) $maxMarks, 2),
                'pass_marks' => $passMarks,
                'is_grading_enabled' => isset($item['is_grading_enabled']) ? (bool) $item['is_grading_enabled'] : true,
            ];
        }

        return $clean;
    }
}
