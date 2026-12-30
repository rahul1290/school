<?php

namespace Tests\Feature;

use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\GalleryVideo;
use App\Models\ParentAccount;
use App\Models\SchoolDownload;
use App\Models\User;
use Database\Seeders\GallerySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GalleryModuleTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('gallery_albums')) {
            $this->markTestSkipped('Gallery migration has not been executed.');
        }

        (new GallerySeeder())->run();
    }

    public function test_guest_and_parent_are_blocked_from_admin_gallery_routes(): void
    {
        $this->get(route('admin.gallery.albums.index'))->assertRedirect(route('login'));
        $this->get(route('admin.gallery.photos.index'))->assertRedirect(route('login'));
        $this->get(route('admin.gallery.videos.index'))->assertRedirect(route('login'));
        $this->get(route('admin.gallery.downloads.index'))->assertRedirect(route('login'));

        $this->getJson('/api/v1/admin/gallery/albums')->assertStatus(401);

        $parent = ParentAccount::create([
            'mobile' => '9844455566',
            'parent_name' => 'Test Parent',
            'is_active' => true,
        ]);
        Sanctum::actingAs($parent);

        $this->getJson('/api/v1/admin/gallery/albums')->assertStatus(403);
    }

    public function test_homepage_and_public_gallery_display_seeded_albums_and_admin_lists_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Gallery')
            ->assertSee(route('public.gallery.index'));

        $this->get(route('public.gallery.index'))
            ->assertOk()
            ->assertSee('Gallery &amp;', false)
            ->assertSee('x-teleport="body"', false)
            ->assertDontSee('Captured Campus Memories')
            ->assertSee('School Activities')
            ->assertSee('Cultural Programmes')
            ->assertSee('Sports Events')
            ->assertSee('Educational Tours')
            ->assertSee('Celebrations')
            ->assertSee(route('api.v1.gallery.public.index'));

        $this->getJson('/api/v1/gallery')
            ->assertOk()
            ->assertJsonFragment(['title' => 'School Activities'])
            ->assertJsonFragment(['title' => 'Cultural Programmes'])
            ->assertJsonFragment(['title' => 'Celebrations']);

        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.pages.index'))
            ->assertOk()
            ->assertSee('/gallery')
            ->assertSee(route('admin.gallery.albums.index'));

        $this->actingAs($admin)
            ->get(route('admin.gallery.index'))
            ->assertRedirect(route('admin.gallery.albums.index'));
    }

    public function test_admin_can_crud_albums_bulk_photos_videos_and_downloads(): void
    {
        $admin = User::factory()->create();

        // 1. Create Album
        $cover = UploadedFile::fake()->image('cover.jpg', 800, 600);
        $this->actingAs($admin)
            ->post(route('admin.gallery.albums.store'), [
                'title' => 'Science Exhibition 2026',
                'icon' => '🔬',
                'description' => 'Student science models and demos.',
                'display_order' => 10,
                'is_active' => 1,
                'cover_image' => $cover,
            ])
            ->assertRedirect(route('admin.gallery.albums.index'));

        $album = GalleryAlbum::where('title', 'Science Exhibition 2026')->firstOrFail();
        $coverPath = public_path($album->cover_image_path);
        $this->assertFileExists($coverPath);

        // 2. Bulk Upload Photos (2 images)
        $p1 = UploadedFile::fake()->image('model1.jpg', 800, 600);
        $p2 = UploadedFile::fake()->image('model2.jpg', 800, 600);
        $this->actingAs($admin)
            ->post(route('admin.gallery.photos.store'), [
                'gallery_album_id' => $album->id,
                'title' => 'Solar System Project',
                'caption' => 'Class 6 Students',
                'is_active' => 1,
                'photos' => [$p1, $p2],
            ])
            ->assertRedirect(route('admin.gallery.photos.index', ['album_id' => $album->id]));

        $photos = GalleryPhoto::where('gallery_album_id', $album->id)->get();
        $this->assertCount(2, $photos);
        foreach ($photos as $photo) {
            $this->assertFileExists(public_path($photo->image_path));
        }

        // 3. Create Video (YouTube URL) + Hidden Video
        $this->actingAs($admin)
            ->post(route('admin.gallery.videos.store'), [
                'title' => 'Annual Day 2026 Highlights',
                'subtitle' => 'YouTube • Gyanoday Vidya Niketan',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'duration_label' => '10:15',
                'display_order' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.gallery.videos.index'));

        GalleryVideo::create([
            'title' => 'Hidden Draft Video',
            'video_url' => 'https://youtu.be/abcdefghijk',
            'youtube_id' => 'abcdefghijk',
            'is_active' => false,
        ]);

        // 4. Upload Downloadable Document + Hidden Document
        $pdf = UploadedFile::fake()->create('prospectus.pdf', 250, 'application/pdf');
        $this->actingAs($admin)
            ->post(route('admin.gallery.downloads.store'), [
                'title' => 'School Prospectus 2026-27',
                'description' => 'Complete school brochure.',
                'file' => $pdf,
                'updated_label' => 'Updated: December 2026',
                'display_order' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.gallery.downloads.index'));

        $doc = SchoolDownload::where('title', 'School Prospectus 2026-27')->firstOrFail();
        $docPath = public_path($doc->file_path);
        $this->assertFileExists($docPath);

        $hiddenDoc = SchoolDownload::create([
            'title' => 'Hidden Circular',
            'file_path' => $doc->file_path,
            'file_type' => 'PDF',
            'is_active' => false,
        ]);

        // Public API verifies active albums/photos/videos/downloads and hides inactive ones
        $this->getJson('/api/v1/gallery')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Science Exhibition 2026'])
            ->assertJsonFragment(['youtube_id' => 'dQw4w9WgXcQ'])
            ->assertJsonFragment(['title' => 'School Prospectus 2026-27'])
            ->assertJsonMissing(['title' => 'Hidden Draft Video'])
            ->assertJsonMissing(['title' => 'Hidden Circular']);

        // Public download route serves active doc and 404s inactive doc
        $this->get(route('public.gallery.download', $doc))->assertOk();
        $this->get(route('public.gallery.download', $hiddenDoc))->assertStatus(404);

        // Clean up uploaded test files via admin delete routes
        $this->actingAs($admin)->delete(route('admin.gallery.downloads.destroy', $doc))->assertRedirect();
        $this->assertFileDoesNotExist($docPath);

        $video = GalleryVideo::where('title', 'Annual Day 2026 Highlights')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.gallery.videos.destroy', $video))->assertRedirect();

        $this->actingAs($admin)->delete(route('admin.gallery.albums.destroy', $album))->assertRedirect();
        $this->assertFileDoesNotExist($coverPath);
        foreach ($photos as $photo) {
            $this->assertFileDoesNotExist(public_path($photo->image_path));
        }
    }

    public function test_admin_sanctum_api_crud_for_gallery(): void
    {
        $admin = User::factory()->create();
        Sanctum::actingAs($admin);

        $albRes = $this->postJson('/api/v1/admin/gallery/albums', [
            'title' => 'API Album Test',
            'icon' => '📸',
            'is_active' => true,
        ])->assertStatus(201);

        $albId = $albRes->json('data.id');

        $vidRes = $this->postJson('/api/v1/admin/gallery/videos', [
            'title' => 'API Video Test',
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'is_active' => true,
        ])->assertStatus(201)
            ->assertJsonPath('data.youtube_id', 'dQw4w9WgXcQ');

        $this->deleteJson('/api/v1/admin/gallery/videos/' . $vidRes->json('data.id'))->assertOk();
        $this->deleteJson('/api/v1/admin/gallery/albums/' . $albId)->assertOk();
    }
}
