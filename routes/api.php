<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Public Academics API (active content only)
Route::prefix('v1/academics')->name('api.v1.academics.public.')->group(function () {
    Route::get('/', [App\Http\Controllers\Api\AcademicsController::class, 'publicIndex'])->name('index');
    Route::get('/slides', [App\Http\Controllers\Api\AcademicsController::class, 'publicSlides'])->name('slides');
    Route::get('/accordions', [App\Http\Controllers\Api\AcademicsController::class, 'publicAccordions'])->name('accordions');
    Route::get('/calendars', [App\Http\Controllers\Api\AcademicsController::class, 'publicCalendars'])->name('calendars');
});

// Public Faculties API (active content only)
Route::get('v1/faculties', [App\Http\Controllers\Api\FacultyController::class, 'publicIndex'])->name('api.v1.faculties.public.index');

// Public Our Facilities API (active ordered only)
Route::get('v1/our-facilities', [App\Http\Controllers\Api\FacilitiesController::class, 'publicIndex'])->name('api.v1.ourFacilities.public.index');

Route::middleware('auth:sanctum')->prefix('v1')->name('api.v1.')->group(function () {
    // Admin Academics Management APIs
    Route::prefix('admin/academics')->name('academics.')->group(function () {
        Route::get('/slides', [App\Http\Controllers\Api\AcademicsController::class, 'slidesIndex'])->name('slides.index');
        Route::post('/slides', [App\Http\Controllers\Api\AcademicsController::class, 'slidesStore'])->name('slides.store');
        Route::get('/slides/{academicSlide}', [App\Http\Controllers\Api\AcademicsController::class, 'slidesShow'])->name('slides.show');
        Route::match(['post', 'put', 'patch'], '/slides/{academicSlide}', [App\Http\Controllers\Api\AcademicsController::class, 'slidesUpdate'])->name('slides.update');
        Route::delete('/slides/{academicSlide}', [App\Http\Controllers\Api\AcademicsController::class, 'slidesDestroy'])->name('slides.destroy');

        Route::get('/accordions', [App\Http\Controllers\Api\AcademicsController::class, 'accordionsIndex'])->name('accordions.index');
        Route::post('/accordions', [App\Http\Controllers\Api\AcademicsController::class, 'accordionsStore'])->name('accordions.store');
        Route::get('/accordions/{academicAccordion}', [App\Http\Controllers\Api\AcademicsController::class, 'accordionsShow'])->name('accordions.show');
        Route::match(['post', 'put', 'patch'], '/accordions/{academicAccordion}', [App\Http\Controllers\Api\AcademicsController::class, 'accordionsUpdate'])->name('accordions.update');
        Route::delete('/accordions/{academicAccordion}', [App\Http\Controllers\Api\AcademicsController::class, 'accordionsDestroy'])->name('accordions.destroy');

        Route::get('/calendars', [App\Http\Controllers\Api\AcademicsController::class, 'calendarsIndex'])->name('calendars.index');
        Route::post('/calendars', [App\Http\Controllers\Api\AcademicsController::class, 'calendarsStore'])->name('calendars.store');
        Route::get('/calendars/{academicCalendar}', [App\Http\Controllers\Api\AcademicsController::class, 'calendarsShow'])->name('calendars.show');
        Route::match(['post', 'put', 'patch'], '/calendars/{academicCalendar}', [App\Http\Controllers\Api\AcademicsController::class, 'calendarsUpdate'])->name('calendars.update');
        Route::delete('/calendars/{academicCalendar}', [App\Http\Controllers\Api\AcademicsController::class, 'calendarsDestroy'])->name('calendars.destroy');
    });

    // Admin Faculties Management APIs
    Route::prefix('admin/faculties')->name('faculties.')->group(function () {
        Route::get('/', [App\Http\Controllers\Api\FacultyController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\Api\FacultyController::class, 'store'])->name('store');
        Route::get('/{faculty}', [App\Http\Controllers\Api\FacultyController::class, 'show'])->name('show');
        Route::match(['post', 'put', 'patch'], '/{faculty}', [App\Http\Controllers\Api\FacultyController::class, 'update'])->name('update');
        Route::delete('/{faculty}', [App\Http\Controllers\Api\FacultyController::class, 'destroy'])->name('destroy');
    });

    // Admin Our Facilities Management APIs
    Route::prefix('admin/our-facilities')->name('ourFacilities.')->group(function () {
        Route::get('/', [App\Http\Controllers\Api\FacilitiesController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\Api\FacilitiesController::class, 'store'])->name('store');
        Route::get('/{facilityAccordion}', [App\Http\Controllers\Api\FacilitiesController::class, 'show'])->name('show');
        Route::match(['post', 'put', 'patch'], '/{facilityAccordion}', [App\Http\Controllers\Api\FacilitiesController::class, 'update'])->name('update');
        Route::delete('/{facilityAccordion}', [App\Http\Controllers\Api\FacilitiesController::class, 'destroy'])->name('destroy');
    });

    // Students
    Route::get('/students', [App\Http\Controllers\Api\StudentController::class, 'index'])->name('students.index');
    Route::post('/students', [App\Http\Controllers\Api\StudentController::class, 'store'])->name('students.store');
    Route::post('/students/import', [App\Http\Controllers\Api\StudentController::class, 'import'])->name('students.import');
    Route::get('/students/{student}', [App\Http\Controllers\Api\StudentController::class, 'show'])->name('students.show');
    Route::match(['put', 'patch'], '/students/{student}', [App\Http\Controllers\Api\StudentController::class, 'update'])->name('students.update');
    Route::delete('/students/{student}', [App\Http\Controllers\Api\StudentController::class, 'destroy'])->name('students.destroy');

    // Subjects
    Route::get('/subjects', [App\Http\Controllers\Api\SubjectController::class, 'index'])->name('subjects.index');
    Route::get('/classes/{schoolClass}/subjects', [App\Http\Controllers\Api\SubjectController::class, 'byClass'])->name('subjects.byClass');
    Route::post('/subjects', [App\Http\Controllers\Api\SubjectController::class, 'store'])->name('subjects.store');
    Route::get('/subjects/{subject}', [App\Http\Controllers\Api\SubjectController::class, 'show'])->name('subjects.show');
    Route::put('/subjects/{subject}', [App\Http\Controllers\Api\SubjectController::class, 'update'])->name('subjects.update');
    Route::delete('/subjects/{subject}', [App\Http\Controllers\Api\SubjectController::class, 'destroy'])->name('subjects.destroy');

    // Exam Types
    Route::get('/exam-types', [App\Http\Controllers\Api\ExamTypeController::class, 'index'])->name('examTypes.index');
    Route::post('/exam-types', [App\Http\Controllers\Api\ExamTypeController::class, 'store'])->name('examTypes.store');
    Route::put('/exam-types/{examType}', [App\Http\Controllers\Api\ExamTypeController::class, 'update'])->name('examTypes.update');
    Route::delete('/exam-types/{examType}', [App\Http\Controllers\Api\ExamTypeController::class, 'destroy'])->name('examTypes.destroy');

    // Examinations
    Route::get('/exams', [App\Http\Controllers\Api\ExamController::class, 'index'])->name('exams.index');
    Route::post('/exams', [App\Http\Controllers\Api\ExamController::class, 'store'])->name('exams.store');
    Route::post('/exams/bulk', [App\Http\Controllers\Api\ExamController::class, 'storeBulk'])->name('exams.storeBulk');
    Route::get('/exams/{exam}', [App\Http\Controllers\Api\ExamController::class, 'show'])->name('exams.show');
    Route::put('/exams/{exam}', [App\Http\Controllers\Api\ExamController::class, 'update'])->name('exams.update');
    Route::delete('/exams/{exam}', [App\Http\Controllers\Api\ExamController::class, 'destroy'])->name('exams.destroy');

    // Marks Entry
    Route::get('/marks-entry', [App\Http\Controllers\Api\MarksEntryController::class, 'show'])->name('marks.show');
    Route::post('/marks-entry', [App\Http\Controllers\Api\MarksEntryController::class, 'save'])->name('marks.save');
    Route::post('/marks-entry/reopen', [App\Http\Controllers\Api\MarksEntryController::class, 'reopen'])->name('marks.reopen');

    // Results & Reports
    Route::get('/results/class', [App\Http\Controllers\Api\ResultController::class, 'classResults'])->name('results.class');
    Route::get('/results/subject', [App\Http\Controllers\Api\ResultController::class, 'subjectMarks'])->name('results.subject');
    Route::get('/results/marksheet/{admission}/{exam}', [App\Http\Controllers\Api\ResultController::class, 'studentMarksheet'])->name('results.marksheet');
    Route::get('/results/student/{admission}/history', [App\Http\Controllers\Api\ResultController::class, 'studentHistory'])->name('results.history');
});
