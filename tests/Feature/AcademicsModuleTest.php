<?php

namespace Tests\Feature;

use App\Models\AcademicAccordion;
use App\Models\AcademicCalendar;
use App\Models\AcademicSlide;
use App\Models\User;
use Database\Seeders\AcademicsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AcademicsModuleTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('academic_accordions')) {
            $this->markTestSkipped('Academics migration has not been executed.');
        }

        (new AcademicsSeeder())->run();
    }

    public function test_guest_is_blocked_from_admin_academics_web_and_api(): void
    {
        $this->get(route('admin.academics.slides.index'))->assertRedirect(route('login'));
        $this->get(route('admin.academics.accordions.index'))->assertRedirect(route('login'));
        $this->get(route('admin.academics.calendars.index'))->assertRedirect(route('login'));

        $this->getJson('/api/v1/admin/academics/slides')->assertStatus(401);
        $this->getJson('/api/v1/admin/academics/accordions')->assertStatus(401);
        $this->getJson('/api/v1/admin/academics/calendars')->assertStatus(401);
    }

    public function test_public_academics_page_and_api_display_seeded_carousel_and_eight_accordions(): void
    {
        // Homepage displays Academics main nav link
        $this->get('/')
            ->assertOk()
            ->assertSee('Academics')
            ->assertSee(route('public.academics.index'));

        // Public API returns active slides, 8 accordions, and calendars
        $apiRes = $this->getJson('/api/v1/academics');
        $apiRes->assertOk()
            ->assertJsonFragment(['title' => 'Board and Syllabus'])
            ->assertJsonFragment(['title' => 'Classes'])
            ->assertJsonFragment(['title' => 'Syllabus'])
            ->assertJsonFragment(['title' => 'Teaching Method'])
            ->assertJsonFragment(['title' => 'Online Classes'])
            ->assertJsonFragment(['title' => 'Examination and Assessment'])
            ->assertJsonFragment(['title' => 'Common Educational Objective'])
            ->assertJsonFragment(['title' => 'Academic Calendar']);

        // Academics page renders hero + 8 accordions dynamically without carousel controls
        $pageRes = $this->get(route('public.academics.index'));
        $pageRes->assertOk()
            ->assertSee(route('api.v1.academics.public.index'))
            ->assertSee('Academic Framework')
            ->assertSee('Board and Syllabus')
            ->assertSee('Chhattisgarh Board of Secondary Education (CGBSE)')
            ->assertSee('Academic Calendar')
            ->assertDontSee('Previous slide')
            ->assertDontSee('Next slide');

        $admin = User::factory()->create();
        $this->actingAs($admin)
            ->get(route('admin.academics.index'))
            ->assertRedirect(route('admin.academics.accordions.index'));

        $this->actingAs($admin)
            ->get(route('admin.pages.index'))
            ->assertOk()
            ->assertSee('Academics Page')
            ->assertSee(route('admin.academics.accordions.index'));
    }

    public function test_admin_can_crud_carousel_slides_and_public_api_hides_inactive_slides(): void
    {
        $admin = User::factory()->create();
        $fakeImg1 = UploadedFile::fake()->image('banner1.jpg', 800, 400);
        $fakeImg2 = UploadedFile::fake()->image('banner2.jpg', 800, 400);

        // Create slide
        $this->actingAs($admin)->post(route('admin.academics.slides.store'), [
            'title' => 'Test Slide Dynamic',
            'description' => 'Testing dynamic carousel slide',
            'image' => $fakeImg1,
            'button_text' => 'Explore',
            'button_url' => '/admission',
            'display_order' => 10,
            'is_active' => '1',
        ])->assertRedirect(route('admin.academics.slides.index'));

        $slide = AcademicSlide::where('title', 'Test Slide Dynamic')->firstOrFail();
        $this->assertTrue(file_exists(public_path($slide->image_path)));

        // Public API includes active slide
        $this->getJson('/api/v1/academics/slides')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Test Slide Dynamic']);

        // Update + deactivate + replace image
        $oldPath = public_path($slide->image_path);
        $this->actingAs($admin)->put(route('admin.academics.slides.update', $slide), [
            'title' => 'Test Slide Updated',
            'description' => 'Updated desc',
            'image' => $fakeImg2,
            'display_order' => 11,
            'is_active' => '0',
        ])->assertRedirect(route('admin.academics.slides.index'));

        $slide->refresh();
        $this->assertSame('Test Slide Updated', $slide->title);
        $this->assertFalse($slide->is_active);
        $this->assertFalse(file_exists($oldPath));
        $this->assertTrue(file_exists(public_path($slide->image_path)));

        // Inactive slide must not appear in public API
        $this->getJson('/api/v1/academics/slides')
            ->assertOk()
            ->assertJsonMissing(['title' => 'Test Slide Updated']);

        // Delete slide cleans up DB and image file
        $newPath = public_path($slide->image_path);
        $this->actingAs($admin)->delete(route('admin.academics.slides.destroy', $slide))
            ->assertRedirect(route('admin.academics.slides.index'));
        $this->assertNull(AcademicSlide::find($slide->id));
        $this->assertFalse(file_exists($newPath));
    }

    public function test_admin_can_crud_generic_accordions_with_dynamic_bullet_points_and_image(): void
    {
        $admin = User::factory()->create();
        $fakeImg = UploadedFile::fake()->image('lab.jpg', 600, 400);

        $this->actingAs($admin)->post(route('admin.academics.accordions.store'), [
            'title' => 'Science & Computer Labs',
            'description' => '<p>Well-equipped laboratories for hands-on experiments.</p>',
            'bullet_title' => 'Lab Facilities:',
            'bullet_points' => ['Physics Experiments Corner', '20-Seat Computer Lab', ''],
            'image' => $fakeImg,
            'display_order' => 9,
            'is_active' => '1',
            'is_calendar_section' => '0',
        ])->assertRedirect(route('admin.academics.accordions.index'));

        $accordion = AcademicAccordion::where('title', 'Science & Computer Labs')->firstOrFail();
        $this->assertSame(['Physics Experiments Corner', '20-Seat Computer Lab'], $accordion->bullet_points);

        // Public API returns custom accordion & points
        $this->getJson('/api/v1/academics/accordions')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Science & Computer Labs'])
            ->assertJsonFragment(['Physics Experiments Corner']);

        // Edit: update title, edit/remove bullet point, remove image
        $oldImagePath = public_path($accordion->image_path);
        $this->actingAs($admin)->put(route('admin.academics.accordions.update', $accordion), [
            'title' => 'Updated Labs Topic',
            'description' => '<p>Updated content.</p>',
            'bullet_title' => 'Updated Facilities:',
            'bullet_points' => ['Modern Smart Lab'],
            'remove_image' => '1',
            'display_order' => 12,
            'is_active' => '1',
        ])->assertRedirect(route('admin.academics.accordions.index'));

        $accordion->refresh();
        $this->assertSame('Updated Labs Topic', $accordion->title);
        $this->assertSame(['Modern Smart Lab'], $accordion->bullet_points);
        $this->assertNull($accordion->image_path);
        $this->assertFalse(file_exists($oldImagePath));

        // Delete
        $this->actingAs($admin)->delete(route('admin.academics.accordions.destroy', $accordion))
            ->assertRedirect(route('admin.academics.accordions.index'));
        $this->assertNull(AcademicAccordion::find($accordion->id));
    }

    public function test_admin_can_crud_academic_calendars_and_public_download_works(): void
    {
        $admin = User::factory()->create();
        $fakePdf = UploadedFile::fake()->create('calendar_2026_27.pdf', 120, 'application/pdf');

        $this->actingAs($admin)->post(route('admin.academics.calendars.store'), [
            'academic_year' => '2026-27',
            'title' => 'Annual Term & Holiday Calendar',
            'description' => 'Complete academic year schedule',
            'document' => $fakePdf,
            'display_order' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.academics.calendars.index'));

        $calendar = AcademicCalendar::where('title', 'Annual Term & Holiday Calendar')->firstOrFail();
        $this->assertSame('pdf', $calendar->document_type);
        $this->assertTrue(file_exists(public_path($calendar->document_path)));

        // Public API returns calendar with document_url & download_url
        $this->getJson('/api/v1/academics/calendars')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Annual Term & Holiday Calendar', 'academic_year' => '2026-27']);

        // Download works when active
        $this->get(route('public.academics.calendar.download', $calendar))->assertOk();

        // Deactivate hides from public API and blocks download with 404
        $this->actingAs($admin)->put(route('admin.academics.calendars.update', $calendar), [
            'academic_year' => '2026-27',
            'title' => 'Annual Term & Holiday Calendar',
            'display_order' => 1,
            'is_active' => '0',
        ])->assertRedirect(route('admin.academics.calendars.index'));

        $this->getJson('/api/v1/academics/calendars')
            ->assertOk()
            ->assertJsonMissing(['title' => 'Annual Term & Holiday Calendar']);
        $this->get(route('public.academics.calendar.download', $calendar))->assertNotFound();

        // Cleanup
        $docFullPath = public_path($calendar->document_path);
        $this->actingAs($admin)->delete(route('admin.academics.calendars.destroy', $calendar))
            ->assertRedirect(route('admin.academics.calendars.index'));
        $this->assertFalse(file_exists($docFullPath));
    }

    public function test_sanctum_admin_academics_apis_support_crud(): void
    {
        $admin = User::factory()->create();
        Sanctum::actingAs($admin);

        // Accordion API CRUD
        $accRes = $this->postJson('/api/v1/admin/academics/accordions', [
            'title' => 'API Co-Curricular Clubs',
            'description' => '<p>Music, art, and robotics clubs.</p>',
            'bullet_title' => 'Clubs:',
            'bullet_points' => ['Art Club', 'Eco Club'],
            'display_order' => 20,
            'is_active' => true,
        ]);
        $accRes->assertStatus(201)->assertJsonPath('data.title', 'API Co-Curricular Clubs');
        $accId = $accRes->json('data.id');

        $this->putJson("/api/v1/admin/academics/accordions/{$accId}", [
            'title' => 'API Updated Clubs',
            'bullet_points' => ['Science Club'],
        ])->assertOk()->assertJsonPath('data.title', 'API Updated Clubs');

        $this->deleteJson("/api/v1/admin/academics/accordions/{$accId}")->assertOk();

        // Calendar API CRUD
        $calPdf = UploadedFile::fake()->create('api_cal.pdf', 50, 'application/pdf');
        $calRes = $this->post('/api/v1/admin/academics/calendars', [
            'academic_year' => '2027-28',
            'title' => 'API Calendar 2027-28',
            'document' => $calPdf,
        ], ['Accept' => 'application/json']);
        $calRes->assertStatus(201)->assertJsonPath('data.document_type', 'pdf');
        $calId = $calRes->json('data.id');

        $this->deleteJson("/api/v1/admin/academics/calendars/{$calId}")->assertOk();
    }
}
