<?php

namespace Tests\Feature;

use App\Models\FacilityAccordion;
use App\Models\User;
use Database\Seeders\FacilitiesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FacilitiesModuleTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('facility_accordions')) {
            $this->markTestSkipped('Facilities migration has not been executed.');
        }

        (new FacilitiesSeeder())->run();
    }

    public function test_guest_is_blocked_from_admin_our_facilities_web_and_api(): void
    {
        $this->get(route('admin.ourFacilities.index'))->assertRedirect(route('login'));
        $this->get(route('admin.ourFacilities.create'))->assertRedirect(route('login'));
        $this->post(route('admin.ourFacilities.store'), ['title' => 'Guest Item'])->assertRedirect(route('login'));

        $this->getJson('/api/v1/admin/our-facilities')->assertStatus(401);
        $this->postJson('/api/v1/admin/our-facilities', ['title' => 'Guest Item'])->assertStatus(401);
    }

    public function test_homepage_shows_our_facilities_right_next_to_academics_and_admin_lists_it(): void
    {
        $response = $this->get('/');
        $response->assertOk()
            ->assertSee('Our Facilities')
            ->assertSee(route('public.ourFacilities.index'));

        $content = $response->getContent();
        $academicsPos = strpos($content, route('public.academics.index'));
        $facilitiesPos = strpos($content, route('public.ourFacilities.index'));
        $admissionPos = strpos($content, url('/admission'));

        $this->assertNotFalse($academicsPos);
        $this->assertNotFalse($facilitiesPos);
        $this->assertNotFalse($admissionPos);
        $this->assertGreaterThan($academicsPos, $facilitiesPos);
        $this->assertLessThan($admissionPos, $facilitiesPos);

        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.pages.index'))
            ->assertOk()
            ->assertSee('Our Facilities')
            ->assertSee('/our-facilities')
            ->assertSee(route('admin.ourFacilities.index'));

        $this->actingAs($admin)
            ->get(route('admin.ourFacilities.index'))
            ->assertOk()
            ->assertSee('Our Facilities Page')
            ->assertSee('Our Facilities Management')
            ->assertSee('Smart Classrooms');
    }

    public function test_public_our_facilities_page_and_api_display_seeded_active_sections(): void
    {
        FacilityAccordion::create([
            'slug' => 'hidden-facility-draft',
            'title' => 'Hidden Facility Draft',
            'description' => '<p>Not active</p>',
            'display_order' => 99,
            'is_active' => false,
        ]);

        $this->get(route('public.ourFacilities.index'))
            ->assertOk()
            ->assertSee('Our Facilities')
            ->assertSee('Facility Sections')
            ->assertSee('Smart Classrooms')
            ->assertSee('Transport Facility')
            ->assertSee(route('api.v1.ourFacilities.public.index'));

        $this->getJson('/api/v1/our-facilities')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Smart Classrooms'])
            ->assertJsonFragment(['title' => 'Computer & Science Laboratories'])
            ->assertJsonFragment(['title' => 'Transport Facility'])
            ->assertJsonMissing(['title' => 'Hidden Facility Draft']);
    }

    public function test_admin_web_can_crud_facility_section_with_image_and_bullet_points(): void
    {
        $admin = User::factory()->create();
        $img1 = UploadedFile::fake()->image('lab1.jpg', 800, 400);
        $img2 = UploadedFile::fake()->image('lab2.jpg', 800, 400);

        $this->actingAs($admin)
            ->get(route('admin.ourFacilities.create'))
            ->assertOk()
            ->assertSee('Create Facility Section');

        $this->actingAs($admin)
            ->post(route('admin.ourFacilities.store'), [
                'title' => 'Music & Art Room',
                'description' => '<p>Creative studio for music and fine arts.</p>',
                'bullet_title' => 'Studio Highlights:',
                'bullet_points' => ['Musical Instruments', 'Painting Supplies'],
                'display_order' => 20,
                'is_active' => 1,
                'image' => $img1,
            ])
            ->assertRedirect(route('admin.ourFacilities.index'))
            ->assertSessionHas('success');

        $facility = FacilityAccordion::where('title', 'Music & Art Room')->firstOrFail();
        $this->assertNotNull($facility->image_path);
        $oldFullPath = public_path($facility->image_path);
        $this->assertFileExists($oldFullPath);
        $this->assertSame(['Musical Instruments', 'Painting Supplies'], $facility->bullet_points);

        $this->actingAs($admin)
            ->get(route('admin.ourFacilities.edit', $facility))
            ->assertOk()
            ->assertSee('Music & Art Room');

        // Replace image and update title + deactivate
        $this->actingAs($admin)
            ->put(route('admin.ourFacilities.update', $facility), [
                'title' => 'Music, Dance & Art Studio',
                'description' => '<p>Expanded performing arts room.</p>',
                'bullet_title' => 'Activities:',
                'bullet_points' => ['Classical Music', 'Dance Practice', 'Craft Workshop'],
                'display_order' => 21,
                'is_active' => 0,
                'image' => $img2,
            ])
            ->assertRedirect(route('admin.ourFacilities.index'));

        $facility->refresh();
        $this->assertSame('Music, Dance & Art Studio', $facility->title);
        $this->assertFalse((bool) $facility->is_active);
        $this->assertFileDoesNotExist($oldFullPath);
        $newFullPath = public_path($facility->image_path);
        $this->assertFileExists($newFullPath);

        $this->getJson('/api/v1/our-facilities')
            ->assertOk()
            ->assertJsonMissing(['id' => $facility->id]);

        // Remove image and reactivate
        $this->actingAs($admin)
            ->put(route('admin.ourFacilities.update', $facility), [
                'title' => 'Music, Dance & Art Studio',
                'description' => '<p>Expanded performing arts room.</p>',
                'display_order' => 21,
                'is_active' => 1,
                'remove_image' => 1,
            ])
            ->assertRedirect(route('admin.ourFacilities.index'));

        $facility->refresh();
        $this->assertNull($facility->image_path);
        $this->assertTrue((bool) $facility->is_active);
        $this->assertFileDoesNotExist($newFullPath);

        // Delete
        $this->actingAs($admin)
            ->delete(route('admin.ourFacilities.destroy', $facility))
            ->assertRedirect(route('admin.ourFacilities.index'));

        $this->assertDatabaseMissing('facility_accordions', ['id' => $facility->id]);
    }

    public function test_admin_sanctum_api_crud_for_our_facilities(): void
    {
        $admin = User::factory()->create();
        Sanctum::actingAs($admin);

        $createRes = $this->postJson('/api/v1/admin/our-facilities', [
            'title' => 'Auditorium Hall',
            'description' => '<p>Multi-purpose assembly hall.</p>',
            'bullet_title' => 'Features:',
            'bullet_points' => ['Stage Lighting', 'Sound System'],
            'display_order' => 30,
            'is_active' => true,
        ]);

        $createRes->assertStatus(201)
            ->assertJsonFragment(['title' => 'Auditorium Hall']);

        $id = $createRes->json('data.id');

        $this->getJson('/api/v1/admin/our-facilities')
            ->assertOk()
            ->assertJsonFragment(['id' => $id]);

        $this->getJson('/api/v1/admin/our-facilities/' . $id)
            ->assertOk()
            ->assertJsonFragment(['title' => 'Auditorium Hall']);

        $this->putJson('/api/v1/admin/our-facilities/' . $id, [
            'title' => 'School Assembly & Auditorium',
            'bullet_points' => ['Projector', 'Acoustic Sound'],
            'is_active' => false,
        ])->assertOk()
            ->assertJsonFragment(['title' => 'School Assembly & Auditorium']);

        $this->deleteJson('/api/v1/admin/our-facilities/' . $id)
            ->assertOk();

        $this->assertDatabaseMissing('facility_accordions', ['id' => $id]);
    }
}
