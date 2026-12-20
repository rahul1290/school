<?php

namespace Tests\Feature;

use App\Models\Section;
use App\Models\SectionImage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HomepageSectionImageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_delete_section_images_via_bulk_update_and_single_delete(): void
    {
        $admin = User::factory()->create();
        $campus = Section::firstOrCreate(
            ['identifier' => 'campus'],
            ['title' => 'Our Campus']
        );
        $other = Section::firstOrCreate(
            ['identifier' => 'sports'],
            ['title' => 'Sports Activities']
        );

        // Create temporary test files inside public/images/sections/
        $dir = public_path('images/sections');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $file1 = 'images/sections/test_del_1_' . uniqid() . '.jpg';
        file_put_contents(public_path($file1), 'dummy-img-1');

        $img1 = SectionImage::create([
            'section_id' => $campus->id,
            'image_path' => $file1,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // Image whose physical file is missing on disk should still delete cleanly from DB
        $img2 = SectionImage::create([
            'section_id' => $campus->id,
            'image_path' => 'images/sections/nonexistent_' . uniqid() . '.jpg',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $img3 = SectionImage::create([
            'section_id' => $campus->id,
            'image_path' => 'images/sections/keep_' . uniqid() . '.jpg',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        // Edit page shows global admin loader, single Delete button, and Mark for Delete checkbox
        $this->actingAs($admin)
            ->get(route('admin.homepage.edit', $campus))
            ->assertOk()
            ->assertSee('admin-global-loader')
            ->assertSee('Updating images settings...')
            ->assertSee('Delete Now')
            ->assertSee(route('admin.homepage.destroyImage', [$campus, $img1]));

        // 1) Single-click DELETE removes img1 from both disk and DB
        $this->actingAs($admin)
            ->from(route('admin.homepage.edit', $campus))
            ->delete(route('admin.homepage.destroyImage', [$campus, $img1]))
            ->assertRedirect(route('admin.homepage.edit', $campus))
            ->assertSessionHas('success', 'Image deleted successfully.');

        $this->assertNull(SectionImage::find($img1->id));
        $this->assertFalse(file_exists(public_path($file1)));

        // Cross-section guard: cannot delete campus image under another section route
        $this->actingAs($admin)
            ->delete(route('admin.homepage.destroyImage', [$other, $img2]))
            ->assertNotFound();
        $this->assertNotNull(SectionImage::find($img2->id));

        // 2) Bulk Update Images deletes img2 (missing on disk) and updates img3
        $this->actingAs($admin)
            ->from(route('admin.homepage.edit', $campus))
            ->put(route('admin.homepage.updateImages', $campus), [
                'images' => [
                    $img2->id => [
                        'sort_order' => 2,
                        'is_active' => '1',
                        'delete' => '1',
                    ],
                    $img3->id => [
                        'sort_order' => 5,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.homepage.edit', $campus))
            ->assertSessionHas('success');

        $this->assertNull(SectionImage::find($img2->id));
        $img3->refresh();
        $this->assertSame(5, (int) $img3->sort_order);
        $this->assertFalse((bool) $img3->is_active);
    }
}
