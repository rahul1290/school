<?php

namespace Tests\Feature;

use App\Models\JobApplication;
use App\Models\ParentAccount;
use App\Models\User;
use App\Models\Vacancy;
use Database\Seeders\VacancySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VacancyModuleTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('vacancies')) {
            $this->markTestSkipped('Vacancies migration has not been executed.');
        }

        (new VacancySeeder())->run();
    }

    public function test_guest_and_parent_are_blocked_from_admin_vacancy_routes(): void
    {
        $this->get(route('admin.vacancies.index'))->assertRedirect(route('login'));
        $this->get(route('admin.vacancies.applications.index'))->assertRedirect(route('login'));
        $this->getJson('/api/v1/admin/vacancies')->assertStatus(401);
        $this->getJson('/api/v1/admin/job-applications')->assertStatus(401);

        $parent = ParentAccount::create([
            'mobile' => '9855566677',
            'parent_name' => 'Parent Guard',
            'is_active' => true,
        ]);
        Sanctum::actingAs($parent);

        $this->getJson('/api/v1/admin/vacancies')->assertStatus(403);
        $this->getJson('/api/v1/admin/job-applications')->assertStatus(403);
    }

    public function test_contact_page_displays_open_vacancies_and_hides_closed_or_expired_ones(): void
    {
        Vacancy::create([
            'title' => 'Closed Vacancy Sample',
            'is_active' => false,
            'display_order' => 10,
        ]);

        Vacancy::create([
            'title' => 'Expired Vacancy Sample',
            'last_date' => now()->subDays(2)->format('Y-m-d'),
            'is_active' => true,
            'display_order' => 11,
        ]);

        $this->get('/careers')->assertRedirect(url('/contact') . '#careers-section');

        $this->get('/contact')
            ->assertOk()
            ->assertSee('Write to Us')
            ->assertSee('Current Vacancies')
            ->assertSee('Primary Teacher (PRT)')
            ->assertSee(route('public.vacancies.apply'))
            ->assertDontSee('Closed Vacancy Sample')
            ->assertDontSee('Expired Vacancy Sample');

        $this->getJson('/api/v1/vacancies')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Primary Teacher (PRT) — Mathematics & Science'])
            ->assertJsonMissing(['title' => 'Closed Vacancy Sample'])
            ->assertJsonMissing(['title' => 'Expired Vacancy Sample']);
    }

    public function test_public_can_apply_with_resume_and_admin_can_manage_vacancies_and_applications(): void
    {
        $vacancy = Vacancy::where('is_active', true)->firstOrFail();
        $resume = UploadedFile::fake()->create('candidate_cv.pdf', 180, 'application/pdf');

        // Visitor applies from Contact page
        $this->post(route('public.vacancies.apply'), [
            'vacancy_id' => $vacancy->id,
            'applicant_name' => 'Priya Deshmukh',
            'email' => 'priya@example.com',
            'phone' => '9876543210',
            'qualification' => 'M.Sc., B.Ed.',
            'experience_years' => '3 Years',
            'current_address' => 'Deorbija, Bemetara',
            'cover_note' => 'Passionate about primary mathematics teaching.',
            'resume' => $resume,
        ])
            ->assertRedirect(url('/contact') . '#careers-section')
            ->assertSessionHas('vacancy_success');

        $application = JobApplication::where('applicant_name', 'Priya Deshmukh')->firstOrFail();
        $this->assertSame($vacancy->id, $application->vacancy_id);
        $this->assertSame($vacancy->title, $application->applied_position);
        $this->assertSame('New', $application->status);
        $resumePath = public_path($application->resume_path);
        $this->assertFileExists($resumePath);

        // General / Other position via API
        $this->postJson('/api/v1/vacancies/apply', [
            'applied_position' => 'Computer Lab Assistant',
            'applicant_name' => 'Amit Sahu',
            'phone' => '9812345678',
            'qualification' => 'BCA',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.applied_position', 'Computer Lab Assistant');

        $admin = User::factory()->create();

        $expectedNewCount = JobApplication::where('status', 'New')->count();

        // Admin views Vacancies & Applications, downloads resume, updates status, and cleans up
        $this->actingAs($admin)
            ->get(route('admin.vacancies.index'))
            ->assertOk()
            ->assertSee('Vacancies &amp; Career Applications', false)
            ->assertSee($expectedNewCount . ' New');

        $this->actingAs($admin)
            ->get(route('admin.vacancies.applications.index', ['status' => 'New']))
            ->assertOk()
            ->assertSee('Priya Deshmukh')
            ->assertSee('M.Sc., B.Ed.');

        $this->actingAs($admin)
            ->get(route('admin.vacancies.applications.resume', $application))
            ->assertOk();

        $this->actingAs($admin)
            ->patch(route('admin.vacancies.applications.update', $application), [
                'status' => 'Shortlisted',
                'admin_remarks' => 'Call for demo class on Monday',
            ])
            ->assertRedirect(route('admin.vacancies.applications.index'));

        $application->refresh();
        $this->assertSame('Shortlisted', $application->status);
        $this->assertSame('Call for demo class on Monday', $application->admin_remarks);

        // Admin creates & deletes custom vacancy
        $this->actingAs($admin)
            ->post(route('admin.vacancies.store'), [
                'title' => 'School Bus Driver',
                'department' => 'Transport',
                'employment_type' => 'Full Time',
                'qualification' => 'Valid Heavy Vehicle License',
                'positions_count' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.vacancies.index'));

        $createdVac = Vacancy::where('title', 'School Bus Driver')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.vacancies.update', $createdVac), [
                'title' => 'Senior School Bus Driver',
                'positions_count' => 2,
                'is_active' => 0,
            ])
            ->assertRedirect(route('admin.vacancies.index'));

        $this->actingAs($admin)
            ->delete(route('admin.vacancies.destroy', $createdVac))
            ->assertRedirect(route('admin.vacancies.index'));

        // Delete application & verify resume cleaned from disk
        $this->actingAs($admin)
            ->delete(route('admin.vacancies.applications.destroy', $application))
            ->assertRedirect(route('admin.vacancies.applications.index'));

        $this->assertFileDoesNotExist($resumePath);
        $this->assertDatabaseMissing('job_applications', ['id' => $application->id]);
    }

    public function test_admin_sanctum_api_crud_for_vacancies(): void
    {
        $admin = User::factory()->create();
        Sanctum::actingAs($admin);

        $createRes = $this->postJson('/api/v1/admin/vacancies', [
            'title' => 'Sanskrit Teacher',
            'department' => 'Middle School',
            'qualification' => 'M.A. Sanskrit, B.Ed.',
            'is_active' => true,
        ])->assertStatus(201);

        $id = $createRes->json('data.id');

        $this->getJson('/api/v1/admin/vacancies')
            ->assertOk()
            ->assertJsonFragment(['id' => $id]);

        $this->putJson('/api/v1/admin/vacancies/' . $id, [
            'title' => 'Sanskrit & Hindi Teacher',
            'is_active' => false,
        ])->assertOk()
            ->assertJsonFragment(['title' => 'Sanskrit & Hindi Teacher']);

        $this->deleteJson('/api/v1/admin/vacancies/' . $id)->assertOk();
        $this->assertDatabaseMissing('vacancies', ['id' => $id]);
    }
}
