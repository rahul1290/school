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
});

// Contact Form Route
Route::post('/contact/submit', [App\Http\Controllers\ContactController::class, 'submit'])->name('contact.submit');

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
