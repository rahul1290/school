<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAcademicSessionsAndClassesTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        if (!Schema::hasColumn('admissions', 'academic_session_id')) {
            Schema::table('admissions', function (Blueprint $table) {
                $table->foreignId('academic_session_id')
                    ->nullable()
                    ->after('class')
                    ->constrained('academic_sessions')
                    ->nullOnDelete();
            });
        }

        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->string('roll_no')->nullable();
            $table->enum('status', ['Active', 'Promoted', 'Inactive'])->default('Active');
            $table->timestamps();

            $table->unique(['admission_id', 'academic_session_id'], 'uq_enrollment_student_session');
            $table->index(['academic_session_id', 'school_class_id', 'status'], 'idx_enrollment_session_class_status');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('student_enrollments');

        if (Schema::hasColumn('admissions', 'academic_session_id')) {
            Schema::table('admissions', function (Blueprint $table) {
                $table->dropForeign(['academic_session_id']);
                $table->dropColumn('academic_session_id');
            });
        }

        Schema::dropIfExists('school_classes');
        Schema::dropIfExists('academic_sessions');
    }
}
