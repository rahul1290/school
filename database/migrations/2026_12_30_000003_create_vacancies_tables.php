<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVacanciesTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('vacancies', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('department', 120)->nullable();
            $table->string('employment_type', 50)->default('Full Time');
            $table->string('qualification')->nullable();
            $table->string('experience', 100)->nullable();
            $table->unsignedInteger('positions_count')->default(1);
            $table->date('last_date')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'display_order'], 'idx_vacancies_active_order');
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vacancy_id')->nullable()->constrained('vacancies')->nullOnDelete();
            $table->string('applied_position');
            $table->string('applicant_name');
            $table->string('email')->nullable();
            $table->string('phone', 25);
            $table->string('qualification');
            $table->string('experience_years', 100)->nullable();
            $table->string('current_address', 500)->nullable();
            $table->text('cover_note')->nullable();
            $table->string('resume_path')->nullable();
            $table->enum('status', ['New', 'Shortlisted', 'Interview Scheduled', 'Selected', 'Rejected'])->default('New');
            $table->text('admin_remarks')->nullable();
            $table->timestamps();

            $table->index(['vacancy_id', 'status'], 'idx_job_applications_vacancy_status');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('vacancies');
    }
}
