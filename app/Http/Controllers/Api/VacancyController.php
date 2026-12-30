<?php

namespace App\Http\Controllers\Api;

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

    public function publicIndex()
    {
        return response()->json([
            'data' => $this->vacancyService->getPublicVacancies(),
        ]);
    }

    public function apply(Request $request)
    {
        $validated = $request->validate($this->vacancyService->applicationValidationRules());
        $application = $this->vacancyService->submitApplication($validated, $request->file('resume'));

        return response()->json([
            'message' => 'Application submitted successfully.',
            'data' => $application,
        ], 201);
    }

    public function index()
    {
        return response()->json([
            'data' => Vacancy::withCount('applications')->ordered()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->vacancyService->vacancyValidationRules());
        $vacancy = $this->vacancyService->createVacancy($validated);

        return response()->json(['data' => $vacancy], 201);
    }

    public function update(Request $request, Vacancy $vacancy)
    {
        $validated = $request->validate($this->vacancyService->vacancyValidationRules());
        $updated = $this->vacancyService->updateVacancy($vacancy, $validated);

        return response()->json(['data' => $updated]);
    }

    public function destroy(Vacancy $vacancy)
    {
        $this->vacancyService->deleteVacancy($vacancy);

        return response()->json(['message' => 'Vacancy deleted successfully.']);
    }

    public function applicationsIndex()
    {
        return response()->json([
            'data' => JobApplication::with('vacancy:id,title')->latest()->get(),
        ]);
    }

    public function updateApplication(Request $request, JobApplication $jobApplication)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(VacancyService::APPLICATION_STATUSES)],
            'admin_remarks' => 'nullable|string|max:1000',
        ]);

        $updated = $this->vacancyService->updateApplicationStatus($jobApplication, $validated);

        return response()->json(['data' => $updated]);
    }

    public function destroyApplication(JobApplication $jobApplication)
    {
        $this->vacancyService->deleteApplication($jobApplication);

        return response()->json(['message' => 'Job application deleted successfully.']);
    }
}
