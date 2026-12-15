<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGradingRulesAndStudentMarksTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('grading_rules', function (Blueprint $table) {
            $table->id();
            $table->string('grade');
            $table->decimal('min_percentage', 5, 2);
            $table->decimal('max_percentage', 5, 2);
            $table->decimal('grade_point', 4, 2)->nullable();
            $table->string('description')->nullable();
            $table->boolean('is_passing')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('student_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('exam_subject_id')->constrained('exam_subjects')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
            $table->foreignId('student_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete();
            $table->decimal('max_marks', 6, 2);
            $table->decimal('obtained_marks', 6, 2)->nullable();
            $table->enum('attendance_status', ['Present', 'Absent', 'Medical', 'Exempt'])->default('Present');
            $table->string('grade')->nullable();
            $table->string('remarks')->nullable();
            $table->enum('status', ['Draft', 'Published'])->default('Draft');
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['exam_id', 'subject_id', 'admission_id'], 'uq_mark_exam_subject_student');
            $table->index(['academic_session_id', 'school_class_id', 'exam_id'], 'idx_mark_session_class_exam');
            $table->index(['admission_id', 'academic_session_id'], 'idx_mark_student_session');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('student_marks');
        Schema::dropIfExists('grading_rules');
    }
}
