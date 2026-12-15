<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AcademicSessionController extends Controller
{
    protected EnrollmentService $enrollmentService;

    public function __construct(EnrollmentService $enrollmentService)
    {
        $this->enrollmentService = $enrollmentService;
    }

    public function index(Request $request)
    {
        $sessions = AcademicSession::withCount(['enrollments', 'exams'])
            ->orderByDesc('is_current')
            ->orderByDesc('name')
            ->get();

        $classes = SchoolClass::where('is_active', true)->orderBy('sort_order')->get();

        $selectedSessionId = $request->input('session_id')
            ?: optional(AcademicSession::current())->id;
        $selectedClassId = $request->input('class_id');

        $enrollmentsQuery = StudentEnrollment::with(['admission', 'academicSession', 'schoolClass'])
            ->when($selectedSessionId, fn ($q) => $q->where('academic_session_id', (int) $selectedSessionId))
            ->when($selectedClassId, fn ($q) => $q->where('school_class_id', (int) $selectedClassId));

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $enrollmentsQuery->where(function ($q) use ($search) {
                $q->where('roll_no', 'like', "%{$search}%")
                  ->orWhereHas('admission', function ($aq) use ($search) {
                      $aq->where('name', 'like', "%{$search}%")
                         ->orWhere('admission_no', 'like', "%{$search}%");
                  });
            });
        }

        $enrollments = $enrollmentsQuery->orderBy('school_class_id')->orderBy('roll_no')->paginate(15)->withQueryString();
        $approvedAdmissions = Admission::where('status', 'Approved')->orderBy('name')->get(['id', 'name', 'admission_no', 'class']);

        return view('admin.academic_sessions.index', compact(
            'sessions',
            'classes',
            'enrollments',
            'selectedSessionId',
            'selectedClassId',
            'approvedAdmissions'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50|unique:academic_sessions,name',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_current' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($validated) {
            $isCurrent = (bool) ($validated['is_current'] ?? false);
            if ($isCurrent) {
                AcademicSession::query()->update(['is_current' => false]);
            }

            AcademicSession::create([
                'name' => trim($validated['name']),
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'is_current' => $isCurrent,
                'is_active' => true,
            ]);
        });

        return redirect()->route('admin.sessions.index')
            ->with('success', 'Academic session created successfully.');
    }

    public function update(Request $request, AcademicSession $academicSession)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('academic_sessions', 'name')->ignore($academicSession->id)],
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'nullable|boolean',
        ]);

        $academicSession->update([
            'name' => trim($validated['name']),
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('admin.sessions.index')
            ->with('success', 'Academic session updated successfully.');
    }

    public function setCurrent(AcademicSession $academicSession)
    {
        DB::transaction(function () use ($academicSession) {
            AcademicSession::query()->update(['is_current' => false]);
            $academicSession->update(['is_current' => true, 'is_active' => true]);
        });

        return redirect()->route('admin.sessions.index')
            ->with('success', "'{$academicSession->name}' is now the current academic session.");
    }

    public function syncEnrollments(AcademicSession $academicSession)
    {
        $count = $this->enrollmentService->syncAllApprovedForSession($academicSession);

        return redirect()->route('admin.sessions.index', ['session_id' => $academicSession->id])
            ->with('success', "Synced {$count} approved admission(s) into session '{$academicSession->name}'.");
    }

    public function enrollStudent(Request $request)
    {
        $validated = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'school_class_id' => 'required|exists:school_classes,id',
            'admission_id' => 'required|exists:admissions,id',
            'roll_no' => 'nullable|string|max:50',
        ]);

        StudentEnrollment::updateOrCreate(
            [
                'admission_id' => (int) $validated['admission_id'],
                'academic_session_id' => (int) $validated['academic_session_id'],
            ],
            [
                'school_class_id' => (int) $validated['school_class_id'],
                'roll_no' => ! empty($validated['roll_no']) ? trim($validated['roll_no']) : null,
                'status' => 'Active',
            ]
        );

        return redirect()->route('admin.sessions.index', [
            'session_id' => $validated['academic_session_id'],
            'class_id' => $validated['school_class_id'],
        ])->with('success', 'Student enrollment saved successfully.');
    }

    public function updateEnrollment(Request $request, StudentEnrollment $enrollment)
    {
        $validated = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'roll_no' => 'nullable|string|max:50',
            'status' => 'required|in:Active,Promoted,Inactive',
        ]);

        $enrollment->update([
            'school_class_id' => (int) $validated['school_class_id'],
            'roll_no' => ! empty($validated['roll_no']) ? trim($validated['roll_no']) : null,
            'status' => $validated['status'],
        ]);

        return redirect()->back()->with('success', 'Enrollment updated successfully.');
    }
}
