<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\Admin\AdmissionController as AdminAdmissionController;
use App\Http\Controllers\AuthController;

Route::get('/', function () {
    $sections = \App\Models\Section::with(['images' => function($q) {
        $q->where('is_active', true)->orderBy('sort_order');
    }])->get()->keyBy('identifier');
    return view('welcome', compact('sections'));
});

Route::get('/admission', function () {
    return view('admission');
})->name('admissions.create');

Route::post('/admission', [AdmissionController::class, 'store'])->name('admissions.store');

Route::get('/results', [App\Http\Controllers\PublicResultController::class, 'index'])->name('public.results.index');
Route::get('/academics', [App\Http\Controllers\PublicAcademicsController::class, 'index'])->name('public.academics.index');
Route::get('/academics/calendars/{academicCalendar}/download', [App\Http\Controllers\PublicAcademicsController::class, 'downloadCalendar'])->name('public.academics.calendar.download');
Route::get('/our-facilities', [App\Http\Controllers\PublicFacilitiesController::class, 'index'])->name('public.ourFacilities.index');
Route::get('/gallery', [App\Http\Controllers\PublicGalleryController::class, 'index'])->name('public.gallery.index');
Route::get('/gallery/downloads/{schoolDownload}', [App\Http\Controllers\PublicGalleryController::class, 'download'])->name('public.gallery.download');
Route::get('/aboutus/faculties', [App\Http\Controllers\PublicFacultyController::class, 'index'])->name('public.faculties.index');
Route::get('/faculties', function () {
    return redirect()->route('public.faculties.index');
});
Route::get('/our-toppers', [App\Http\Controllers\PublicResultController::class, 'toppers'])->name('public.toppers.index');
Route::get('/results/marksheet/{admission}/{exam}', [App\Http\Controllers\PublicResultController::class, 'marksheet'])->name('public.results.marksheet');
Route::get('/results/marksheet/{admission}/{exam}/download', [App\Http\Controllers\PublicResultController::class, 'downloadStudent'])->name('public.results.studentDownload');

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
    Route::get('/admissions', [AdminAdmissionController::class, 'index'])->name('admissions.index');
    Route::get('/admissions/{admission}/edit', [AdminAdmissionController::class, 'edit'])->name('admissions.edit');
    Route::put('/admissions/{admission}', [AdminAdmissionController::class, 'update'])->name('admissions.update');
    Route::get('/admissions/{admission}/print', [AdminAdmissionController::class, 'print'])->name('admissions.print');

    // Homepage Management
    Route::get('/homepage', [App\Http\Controllers\Admin\HomepageController::class, 'index'])->name('homepage.index');
    Route::get('/homepage/{section}/edit', [App\Http\Controllers\Admin\HomepageController::class, 'edit'])->name('homepage.edit');
    Route::put('/homepage/{section}', [App\Http\Controllers\Admin\HomepageController::class, 'update'])->name('homepage.update');
    Route::post('/homepage/{section}/image', [App\Http\Controllers\Admin\HomepageController::class, 'uploadImage'])->name('homepage.uploadImage');
    Route::put('/homepage/{section}/images', [App\Http\Controllers\Admin\HomepageController::class, 'updateImages'])->name('homepage.updateImages');
    Route::delete('/homepage/{section}/images/{sectionImage}', [App\Http\Controllers\Admin\HomepageController::class, 'destroyImage'])->name('homepage.destroyImage');

    // Pages routes
    Route::resource('pages', App\Http\Controllers\Admin\PageController::class)->only(['index', 'edit', 'update']);

    // Settings routes
    Route::get('/settings', [App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');

    // Academics Page Management (Carousel, Accordions, Calendars)
    Route::prefix('academics')->name('academics.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\AcademicsController::class, 'index'])->name('index');

        Route::get('/slides', [App\Http\Controllers\Admin\AcademicsController::class, 'slidesIndex'])->name('slides.index');
        Route::post('/slides', [App\Http\Controllers\Admin\AcademicsController::class, 'storeSlide'])->name('slides.store');
        Route::put('/slides/{academicSlide}', [App\Http\Controllers\Admin\AcademicsController::class, 'updateSlide'])->name('slides.update');
        Route::delete('/slides/{academicSlide}', [App\Http\Controllers\Admin\AcademicsController::class, 'destroySlide'])->name('slides.destroy');

        Route::get('/accordions', [App\Http\Controllers\Admin\AcademicsController::class, 'accordionsIndex'])->name('accordions.index');
        Route::get('/accordions/create', [App\Http\Controllers\Admin\AcademicsController::class, 'createAccordion'])->name('accordions.create');
        Route::post('/accordions', [App\Http\Controllers\Admin\AcademicsController::class, 'storeAccordion'])->name('accordions.store');
        Route::get('/accordions/{academicAccordion}/edit', [App\Http\Controllers\Admin\AcademicsController::class, 'editAccordion'])->name('accordions.edit');
        Route::put('/accordions/{academicAccordion}', [App\Http\Controllers\Admin\AcademicsController::class, 'updateAccordion'])->name('accordions.update');
        Route::delete('/accordions/{academicAccordion}', [App\Http\Controllers\Admin\AcademicsController::class, 'destroyAccordion'])->name('accordions.destroy');

        Route::get('/calendars', [App\Http\Controllers\Admin\AcademicsController::class, 'calendarsIndex'])->name('calendars.index');
        Route::post('/calendars', [App\Http\Controllers\Admin\AcademicsController::class, 'storeCalendar'])->name('calendars.store');
        Route::put('/calendars/{academicCalendar}', [App\Http\Controllers\Admin\AcademicsController::class, 'updateCalendar'])->name('calendars.update');
        Route::delete('/calendars/{academicCalendar}', [App\Http\Controllers\Admin\AcademicsController::class, 'destroyCalendar'])->name('calendars.destroy');
    });

    // Admin Our Facilities Management
    Route::prefix('our-facilities')->name('ourFacilities.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\FacilitiesController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\Admin\FacilitiesController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\Admin\FacilitiesController::class, 'store'])->name('store');
        Route::get('/{facilityAccordion}/edit', [App\Http\Controllers\Admin\FacilitiesController::class, 'edit'])->name('edit');
        Route::put('/{facilityAccordion}', [App\Http\Controllers\Admin\FacilitiesController::class, 'update'])->name('update');
        Route::delete('/{facilityAccordion}', [App\Http\Controllers\Admin\FacilitiesController::class, 'destroy'])->name('destroy');
    });

    // Admin Faculties Management
    Route::prefix('faculties')->name('faculties.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\FacultyController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\Admin\FacultyController::class, 'store'])->name('store');
        Route::put('/{faculty}', [App\Http\Controllers\Admin\FacultyController::class, 'update'])->name('update');
        Route::delete('/{faculty}', [App\Http\Controllers\Admin\FacultyController::class, 'destroy'])->name('destroy');
    });

    // Admin Gallery & Downloads Management
    Route::prefix('gallery')->name('gallery.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\GalleryController::class, 'index'])->name('index');

        Route::get('/albums', [App\Http\Controllers\Admin\GalleryController::class, 'albumsIndex'])->name('albums.index');
        Route::post('/albums', [App\Http\Controllers\Admin\GalleryController::class, 'storeAlbum'])->name('albums.store');
        Route::put('/albums/{galleryAlbum}', [App\Http\Controllers\Admin\GalleryController::class, 'updateAlbum'])->name('albums.update');
        Route::delete('/albums/{galleryAlbum}', [App\Http\Controllers\Admin\GalleryController::class, 'destroyAlbum'])->name('albums.destroy');

        Route::get('/photos', [App\Http\Controllers\Admin\GalleryController::class, 'photosIndex'])->name('photos.index');
        Route::post('/photos', [App\Http\Controllers\Admin\GalleryController::class, 'storePhotos'])->name('photos.store');
        Route::put('/photos/{galleryPhoto}', [App\Http\Controllers\Admin\GalleryController::class, 'updatePhoto'])->name('photos.update');
        Route::delete('/photos/{galleryPhoto}', [App\Http\Controllers\Admin\GalleryController::class, 'destroyPhoto'])->name('photos.destroy');

        Route::get('/videos', [App\Http\Controllers\Admin\GalleryController::class, 'videosIndex'])->name('videos.index');
        Route::post('/videos', [App\Http\Controllers\Admin\GalleryController::class, 'storeVideo'])->name('videos.store');
        Route::put('/videos/{galleryVideo}', [App\Http\Controllers\Admin\GalleryController::class, 'updateVideo'])->name('videos.update');
        Route::delete('/videos/{galleryVideo}', [App\Http\Controllers\Admin\GalleryController::class, 'destroyVideo'])->name('videos.destroy');

        Route::get('/downloads', [App\Http\Controllers\Admin\GalleryController::class, 'downloadsIndex'])->name('downloads.index');
        Route::post('/downloads', [App\Http\Controllers\Admin\GalleryController::class, 'storeDownload'])->name('downloads.store');
        Route::put('/downloads/{schoolDownload}', [App\Http\Controllers\Admin\GalleryController::class, 'updateDownload'])->name('downloads.update');
        Route::delete('/downloads/{schoolDownload}', [App\Http\Controllers\Admin\GalleryController::class, 'destroyDownload'])->name('downloads.destroy');
    });

    // Student Management
    Route::get('/students/import', [App\Http\Controllers\Admin\StudentController::class, 'importForm'])->name('students.import');
    Route::post('/students/import', [App\Http\Controllers\Admin\StudentController::class, 'import'])->name('students.import.store');
    Route::get('/students/template', [App\Http\Controllers\Admin\StudentController::class, 'downloadTemplate'])->name('students.template');
    Route::get('/students/export', [App\Http\Controllers\Admin\StudentController::class, 'export'])->name('students.export');
    Route::resource('students', App\Http\Controllers\Admin\StudentController::class)->except(['show']);

    // Subject Management
    Route::post('/subjects/reorder', [App\Http\Controllers\Admin\SubjectController::class, 'reorder'])->name('subjects.reorder');
    Route::resource('subjects', App\Http\Controllers\Admin\SubjectController::class);

    // Exam Types & Academic Sessions / Enrollments
    Route::resource('exam-types', App\Http\Controllers\Admin\ExamTypeController::class)->except(['create', 'show', 'edit']);
    Route::get('/sessions', [App\Http\Controllers\Admin\AcademicSessionController::class, 'index'])->name('sessions.index');
    Route::post('/sessions', [App\Http\Controllers\Admin\AcademicSessionController::class, 'store'])->name('sessions.store');
    Route::put('/sessions/{academicSession}', [App\Http\Controllers\Admin\AcademicSessionController::class, 'update'])->name('sessions.update');
    Route::post('/sessions/{academicSession}/current', [App\Http\Controllers\Admin\AcademicSessionController::class, 'setCurrent'])->name('sessions.setCurrent');
    Route::post('/sessions/{academicSession}/sync', [App\Http\Controllers\Admin\AcademicSessionController::class, 'syncEnrollments'])->name('sessions.sync');
    Route::post('/enrollments', [App\Http\Controllers\Admin\AcademicSessionController::class, 'enrollStudent'])->name('enrollments.store');
    Route::put('/enrollments/{enrollment}', [App\Http\Controllers\Admin\AcademicSessionController::class, 'updateEnrollment'])->name('enrollments.update');

    // Exam Management
    Route::resource('exams', App\Http\Controllers\Admin\ExamController::class);

    // Student Marks Entry
    Route::get('/marks-entry', [App\Http\Controllers\Admin\MarksEntryController::class, 'index'])->name('marks.index');
    Route::post('/marks-entry', [App\Http\Controllers\Admin\MarksEntryController::class, 'save'])->name('marks.save');
    Route::post('/marks-entry/reopen', [App\Http\Controllers\Admin\MarksEntryController::class, 'reopen'])->name('marks.reopen');

    // Results & Reports + Grading Rules
    Route::get('/results', [App\Http\Controllers\Admin\ResultController::class, 'index'])->name('results.index');
    Route::get('/results/subject-wise', [App\Http\Controllers\Admin\ResultController::class, 'subjectWise'])->name('results.subjectWise');
    Route::get('/results/student-history', [App\Http\Controllers\Admin\ResultController::class, 'studentHistory'])->name('results.studentHistory');
    Route::get('/results/marksheet/{admission}/{exam}', [App\Http\Controllers\Admin\ResultController::class, 'marksheet'])->name('results.marksheet');
    Route::get('/results/session-marksheet/{admission}/{academicSession}', [App\Http\Controllers\Admin\ResultController::class, 'sessionMarksheet'])->name('results.sessionMarksheet');
    Route::resource('grading-rules', App\Http\Controllers\Admin\GradingRuleController::class)->except(['create', 'show', 'edit']);

    // Internal Admin AJAX APIs for dependent dropdowns
    Route::prefix('academics/api')->name('academics.api.')->group(function () {
        Route::get('/classes/{schoolClass}/subjects', [App\Http\Controllers\Admin\AcademicsApiController::class, 'classSubjects'])->name('classSubjects');
        Route::get('/exams', [App\Http\Controllers\Admin\AcademicsApiController::class, 'exams'])->name('exams');
        Route::get('/exams/{exam}/subjects', [App\Http\Controllers\Admin\AcademicsApiController::class, 'examSubjects'])->name('examSubjects');
        Route::get('/marks-sheet', [App\Http\Controllers\Admin\AcademicsApiController::class, 'marksSheet'])->name('marksSheet');
    });

    // Admin Vacancies & Job Applications Management
    Route::prefix('vacancies')->name('vacancies.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\VacancyController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\Admin\VacancyController::class, 'store'])->name('store');
        Route::put('/{vacancy}', [App\Http\Controllers\Admin\VacancyController::class, 'update'])->name('update');
        Route::delete('/{vacancy}', [App\Http\Controllers\Admin\VacancyController::class, 'destroy'])->name('destroy');

        Route::get('/applications', [App\Http\Controllers\Admin\VacancyController::class, 'applicationsIndex'])->name('applications.index');
        Route::patch('/applications/{jobApplication}', [App\Http\Controllers\Admin\VacancyController::class, 'updateApplication'])->name('applications.update');
        Route::delete('/applications/{jobApplication}', [App\Http\Controllers\Admin\VacancyController::class, 'destroyApplication'])->name('applications.destroy');
        Route::get('/applications/{jobApplication}/resume', [App\Http\Controllers\Admin\VacancyController::class, 'downloadResume'])->name('applications.resume');
    });
});

// Contact Form & Vacancy Application Routes
Route::post('/contact/submit', [App\Http\Controllers\ContactController::class, 'submit'])->name('contact.submit');
Route::post('/contact/vacancy-apply', [App\Http\Controllers\PublicVacancyController::class, 'apply'])->name('public.vacancies.apply');
Route::get('/careers', function () {
    return redirect(url('/contact') . '#careers-section');
})->name('public.careers.redirect');

// Generic Pages (must be at the bottom to avoid catching other routes like /admin)
Route::get('/about-us', [App\Http\Controllers\PageController::class, 'show'])
    ->defaults('slug', 'about-us')
    ->name('pages.about-us');

Route::get('/aboutus/about-us', function() {
    return redirect()->route('pages.about-us');
});

Route::get('/aboutus', function() {
    return redirect()->route('pages.about-us');
});

Route::get('/aboutus/{slug}', [App\Http\Controllers\PageController::class, 'show'])
    ->where('slug', 'establishment-objecties|campus|achievements|rules-and-regulations')
    ->name('pages.subpage');

Route::get('/{slug}', [App\Http\Controllers\PageController::class, 'show'])
    ->where('slug', 'contact')
    ->name('pages.show');
