<?php

namespace App\Http\Controllers;

use App\Services\VacancyService;
use Illuminate\Http\Request;

class PublicVacancyController extends Controller
{
    /** @var VacancyService */
    protected $vacancyService;

    public function __construct(VacancyService $vacancyService)
    {
        $this->vacancyService = $vacancyService;
    }

    public function apply(Request $request)
    {
        $validated = $request->validate($this->vacancyService->applicationValidationRules());

        $application = $this->vacancyService->submitApplication(
            $validated,
            $request->file('resume')
        );

        return redirect(url('/contact') . '#careers-section')
            ->with('vacancy_success', 'Thank you, ' . $application->applicant_name . '! Your application for "' . $application->applied_position . '" has been submitted successfully.');
    }
}
