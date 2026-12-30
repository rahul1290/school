<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\Vacancy;
use App\Services\VacancyService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VacancyController extends Controller
{
    /** @var VacancyService */
    protected $vacancyService;

    public function __construct(VacancyService $vacancyService)
    {
        $this->vacancyService = $vacancyService;
    }

    public function index(Request $request)
    {
        $vacancies = Vacancy::withCount('applications')->ordered()->get();
        $editingVacancy = $request->filled('edit')
            ? Vacancy::find((int) $request->input('edit'))
            : null;
        $newApplicationsCount = JobApplication::where('status', 'New')->count();

        return view('admin.vacancies.index', compact('vacancies', 'editingVacancy', 'newApplicationsCount'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->vacancyService->vacancyValidationRules());
        $validated['is_active'] = $request->boolean('is_active');

        $this->vacancyService->createVacancy($validated);

        return redirect()->route('admin.vacancies.index')
            ->with('success', 'Vacancy created successfully.');
    }

    public function update(Request $request, Vacancy $vacancy)
    {
        $validated = $request->validate($this->vacancyService->vacancyValidationRules());
        $validated['is_active'] = $request->boolean('is_active');

        $this->vacancyService->updateVacancy($vacancy, $validated);

        return redirect()->route('admin.vacancies.index')
            ->with('success', 'Vacancy updated successfully.');
    }

    public function destroy(Vacancy $vacancy)
    {
        $this->vacancyService->deleteVacancy($vacancy);

        return redirect()->route('admin.vacancies.index')
            ->with('success', 'Vacancy deleted successfully.');
    }

    public function applicationsIndex(Request $request)
    {
        $vacancies = Vacancy::ordered()->get();
        $selectedVacancyId = $request->filled('vacancy_id') ? (int) $request->input('vacancy_id') : null;
        $selectedStatus = $request->filled('status') ? trim((string) $request->input('status')) : null;

        $query = JobApplication::with('vacancy')->latest();

        if ($selectedVacancyId) {
            $query->where('vacancy_id', $selectedVacancyId);
        }
        if ($selectedStatus && in_array($selectedStatus, VacancyService::APPLICATION_STATUSES, true)) {
            $query->where('status', $selectedStatus);
        }

        $applications = $query->get();
        $newApplicationsCount = JobApplication::where('status', 'New')->count();
        $statuses = VacancyService::APPLICATION_STATUSES;

        return view('admin.vacancies.applications', compact(
            'applications',
            'vacancies',
            'selectedVacancyId',
            'selectedStatus',
            'newApplicationsCount',
            'statuses'
        ));
    }

    public function updateApplication(Request $request, JobApplication $jobApplication)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(VacancyService::APPLICATION_STATUSES)],
            'admin_remarks' => 'nullable|string|max:1000',
        ]);

        $this->vacancyService->updateApplicationStatus($jobApplication, $validated);

        return redirect()->route('admin.vacancies.applications.index')
            ->with('success', 'Application status updated successfully.');
    }

    public function destroyApplication(JobApplication $jobApplication)
    {
        $this->vacancyService->deleteApplication($jobApplication);

        return redirect()->route('admin.vacancies.applications.index')
            ->with('success', 'Job application deleted successfully.');
    }

    public function downloadResume(JobApplication $jobApplication)
    {
        if (empty($jobApplication->resume_path)) {
            abort(404);
        }

        $fullPath = public_path($jobApplication->resume_path);
        if (! is_file($fullPath)) {
            abort(404);
        }

        $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
        $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '_', $jobApplication->applicant_name);
        $downloadName = trim($safeName . '_Resume', '_') . ($ext ? '.' . $ext : '');

        return response()->download($fullPath, $downloadName);
    }
}
