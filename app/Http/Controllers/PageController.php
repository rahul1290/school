<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Services\VacancyService;

class PageController extends Controller
{
    public function show($slug)
    {
        $page = Page::where('slug', $slug)->firstOrFail();
        $vacancies = $slug === 'contact'
            ? app(VacancyService::class)->getPublicVacancies()
            : [];

        return view('pages.show', compact('page', 'vacancies'));
    }
}
