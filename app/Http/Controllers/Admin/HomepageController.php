<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Models\SectionImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class HomepageController extends Controller
{
    public function index()
    {
        $sections = Section::all();
        return view('admin.homepage.index', compact('sections'));
    }

    public function edit(Section $section)
    {
        $section->load('images');
        return view('admin.homepage.edit', compact('section'));
    }

    public function update(Request $request, Section $section)
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'subtitle_top' => 'nullable|string|max:255',
            'subtitle_bottom' => 'nullable|string|max:255',
            'title_font' => 'nullable|string|max:100',
            'title_color' => 'nullable|string|max:20',
            'subtitle_color' => 'nullable|string|max:20',
        ]);

        $section->update($validated);

        return redirect()->back()->with('success', 'your data has been stored');
    }

    public function uploadImage(Request $request, Section $section)
    {
        $rules = [
            'image' => 'required|image|max:2048',
        ];

        if ($section->identifier === 'excellence') {
            $rules['student_name'] = 'nullable|string|max:255';
            $rules['student_title'] = 'nullable|string|max:255';
            $rules['student_description'] = 'nullable|string';
        }

        $request->validate($rules);

        $file = $request->file('image');
        $filename = time() . '_' . $file->getClientOriginalName();
        // Since we don't have symlink setup or want it simple, move it directly to public/images/sections
        $file->move(public_path('images/sections'), $filename);

        $sortOrder = $section->images()->max('sort_order') + 1;

        $imageData = [
            'image_path' => 'images/sections/' . $filename,
            'sort_order' => $sortOrder,
            'is_active' => true,
        ];

        if ($section->identifier === 'excellence') {
            $imageData['student_name'] = $request->input('student_name');
            $imageData['title'] = $request->input('student_title');
            $imageData['description'] = $request->input('student_description');
        }

        $section->images()->create($imageData);

        return redirect()->back()->with('success', 'your data has been stored');
    }

    public function updateImages(Request $request, Section $section)
    {
        $images = $request->input('images', []);
        $deletedCount = 0;

        foreach ($images as $id => $data) {
            $sectionImage = SectionImage::find((int) $id);
            if ($sectionImage && (int) $sectionImage->section_id === (int) $section->id) {
                if (! empty($data['delete']) && (string) $data['delete'] === '1') {
                    $this->deleteSectionImage($sectionImage);
                    $deletedCount++;
                } else {
                    $updateData = [
                        'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : 0,
                        'is_active' => isset($data['is_active']) ? true : false,
                    ];

                    if ($section->identifier === 'excellence') {
                        $updateData['student_name'] = $data['student_name'] ?? null;
                        $updateData['title'] = $data['student_title'] ?? null;
                        $updateData['description'] = $data['student_description'] ?? null;
                    }

                    $sectionImage->update($updateData);
                }
            }
        }

        $msg = $deletedCount > 0
            ? "Images updated successfully ({$deletedCount} deleted)."
            : 'Images updated successfully.';

        return redirect()->back()->with('success', $msg);
    }

    public function destroyImage(Section $section, SectionImage $sectionImage)
    {
        if ((int) $sectionImage->section_id !== (int) $section->id) {
            abort(404);
        }

        $this->deleteSectionImage($sectionImage);

        return redirect()->back()->with('success', 'Image deleted successfully.');
    }

    protected function deleteSectionImage(SectionImage $sectionImage): void
    {
        if (! empty($sectionImage->image_path)) {
            $fullPath = public_path($sectionImage->image_path);
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        $sectionImage->delete();
    }
}
