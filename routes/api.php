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

Route::middleware('auth:sanctum')->prefix('v1')->name('api.v1.')->group(function () {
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
