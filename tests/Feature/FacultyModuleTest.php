<?php

namespace Tests\Feature;

use App\Models\Faculty;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FacultyModuleTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('faculties')) {
            $this->markTestSkipped('Faculties migration has not been executed.');
        }
    }

    public function test_guest_is_blocked_from_admin_faculties_web_and_api(): void
    {
        $this->get(route('admin.faculties.index'))->assertRedirect(route('login'));
        $this->post(route('admin.faculties.store'), ['name' => 'Guest Teacher'])->assertRedirect(route('login'));

        $this->getJson('/api/v1/admin/faculties')->assertStatus(401);
        $this->postJson('/api/v1/admin/faculties', ['name' => 'Guest Teacher'])->assertStatus(401);
    }

    public function test_homepage_shows_faculties_under_about_us_and_admin_pages_lists_it(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('About Us')
            ->assertSee('Academics')
            ->assertSee(route('public.academics.index'))
            ->assertDontSee('Academics Overview')
            ->assertSee('Faculties')
            ->assertSee(route('public.faculties.index'));

        $this->get('/faculties')
            ->assertRedirect(route('public.faculties.index'));

        $this->get('/about-us')
            ->assertOk()
            ->assertSee('Faculties')
            ->assertSee(route('public.faculties.index'));

        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.pages.index'))
            ->assertOk()
            ->assertSee('Faculties')
            ->assertSee('/aboutus/faculties')
            ->assertSee(route('admin.faculties.index'));

        $this->actingAs($admin)
            ->get(route('admin.faculties.index'))
            ->assertOk()
            ->assertSee('Faculties Page')
            ->assertSee('Faculties Management');
    }

    public function test_public_faculties_page_and_api_return_active_ordered_members_only(): void
    {
        $first = Faculty::create([
            'name' => 'Dr. Asha Verma',
            'qualification' => 'Ph.D., M.Sc. (Physics)',
            'designation' => 'Principal',
            'display_order' => 1,
            'is_active' => true,
        ]);

        $second = Faculty::create([
            'name' => 'Rajesh Sahu',
            'qualification' => 'M.A., B.Ed.',
            'designation' => 'Senior Teacher',
            'display_order' => 2,
            'is_active' => true,
        ]);

        Faculty::create([
            'name' => 'Inactive Staff Member',
            'qualification' => 'B.Sc.',
            'display_order' => 3,
            'is_active' => false,
        ]);

        $this->get(route('public.faculties.index'))
            ->assertOk()
            ->assertSee('Faculty')
            ->assertSee('Our Team')
            ->assertSee('Dr. Asha Verma')
            ->assertSee('Ph.D., M.Sc. (Physics)')
            ->assertSee(route('api.v1.faculties.public.index'));

        $apiRes = $this->getJson('/api/v1/faculties');
        $apiRes->assertOk()
            ->assertJsonFragment([
                'id' => $first->id,
                'name' => 'Dr. Asha Verma',
                'qualification' => 'Ph.D., M.Sc. (Physics)',
            ])
            ->assertJsonFragment([
                'id' => $second->id,
                'name' => 'Rajesh Sahu',
                'qualification' => 'M.A., B.Ed.',
            ])
            ->assertJsonMissing(['name' => 'Inactive Staff Member']);
    }

    public function test_admin_web_can_crud_faculty_with_photo_upload_replace_remove_and_delete(): void
    {
        $admin = User::factory()->create();
        $photo1 = UploadedFile::fake()->image('teacher1.jpg', 400, 400);
        $photo2 = UploadedFile::fake()->image('teacher2.jpg', 400, 400);

        $this->actingAs($admin)
            ->post(route('admin.faculties.store'), [
                'name' => 'Sunita Tiwari',
                'qualification' => 'M.Sc., B.Ed.',
                'designation' => 'Science Teacher',
                'display_order' => 1,
                'is_active' => 1,
                'photo' => $photo1,
            ])
            ->assertRedirect(route('admin.faculties.index'))
            ->assertSessionHas('success');

        $faculty = Faculty::where('name', 'Sunita Tiwari')->firstOrFail();
        $this->assertNotNull($faculty->photo_path);
        $oldPhotoFullPath = public_path($faculty->photo_path);
        $this->assertFileExists($oldPhotoFullPath);

        // Replace photo and deactivate
        $this->actingAs($admin)
            ->put(route('admin.faculties.update', $faculty), [
                'name' => 'Sunita Tiwari Updated',
                'qualification' => 'M.Sc., M.Ed.',
                'designation' => 'Head of Science',
                'display_order' => 5,
                'is_active' => 0,
                'photo' => $photo2,
            ])
            ->assertRedirect(route('admin.faculties.index'));

        $faculty->refresh();
        $this->assertSame('Sunita Tiwari Updated', $faculty->name);
        $this->assertSame('M.Sc., M.Ed.', $faculty->qualification);
        $this->assertFalse((bool) $faculty->is_active);
        $this->assertFileDoesNotExist($oldPhotoFullPath);
        $newPhotoFullPath = public_path($faculty->photo_path);
        $this->assertFileExists($newPhotoFullPath);

        // Public API hides inactive member
        $this->getJson('/api/v1/faculties')
            ->assertOk()
            ->assertJsonMissing(['id' => $faculty->id]);

        // Remove photo and reactivate
        $this->actingAs($admin)
            ->put(route('admin.faculties.update', $faculty), [
                'name' => 'Sunita Tiwari Updated',
                'qualification' => 'M.Sc., M.Ed.',
                'display_order' => 5,
                'is_active' => 1,
                'remove_photo' => 1,
            ])
            ->assertRedirect(route('admin.faculties.index'));

        $faculty->refresh();
        $this->assertNull($faculty->photo_path);
        $this->assertTrue((bool) $faculty->is_active);
        $this->assertFileDoesNotExist($newPhotoFullPath);

        // Delete record
        $this->actingAs($admin)
            ->delete(route('admin.faculties.destroy', $faculty))
            ->assertRedirect(route('admin.faculties.index'));

        $this->assertDatabaseMissing('faculties', ['id' => $faculty->id]);
    }

    public function test_admin_sanctum_api_crud_for_faculties(): void
    {
        $admin = User::factory()->create();
        Sanctum::actingAs($admin);

        $createRes = $this->postJson('/api/v1/admin/faculties', [
            'name' => 'Prakash Patel',
            'qualification' => 'B.E., B.Ed.',
            'designation' => 'Computer Teacher',
            'display_order' => 10,
            'is_active' => true,
        ]);

        $createRes->assertStatus(201)
            ->assertJsonFragment([
                'name' => 'Prakash Patel',
                'qualification' => 'B.E., B.Ed.',
            ]);

        $facultyId = $createRes->json('data.id');

        $this->getJson('/api/v1/admin/faculties')
            ->assertOk()
            ->assertJsonFragment(['id' => $facultyId]);

        $this->getJson('/api/v1/admin/faculties/' . $facultyId)
            ->assertOk()
            ->assertJsonFragment(['name' => 'Prakash Patel']);

        $this->putJson('/api/v1/admin/faculties/' . $facultyId, [
            'name' => 'Prakash Patel Senior',
            'qualification' => 'M.Tech., B.Ed.',
            'is_active' => false,
        ])->assertOk()
            ->assertJsonFragment([
                'name' => 'Prakash Patel Senior',
                'qualification' => 'M.Tech., B.Ed.',
            ]);

        $this->deleteJson('/api/v1/admin/faculties/' . $facultyId)
            ->assertOk();

        $this->assertDatabaseMissing('faculties', ['id' => $facultyId]);
    }
}
