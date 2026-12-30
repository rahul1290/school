<?php

namespace App\Http\Controllers;

use App\Models\SchoolDownload;
use App\Services\GalleryService;

class PublicGalleryController extends Controller
{
    /** @var GalleryService */
    protected $galleryService;

    public function __construct(GalleryService $galleryService)
    {
        $this->galleryService = $galleryService;
    }

    public function index()
    {
        $initialPayload = $this->galleryService->getPublicPayload();
        $apiUrl = route('api.v1.gallery.public.index');

        return view('gallery', compact('initialPayload', 'apiUrl'));
    }

    public function download(SchoolDownload $schoolDownload)
    {
        if (! $schoolDownload->is_active || empty($schoolDownload->file_path)) {
            abort(404);
        }

        $fullPath = public_path($schoolDownload->file_path);
        if (! is_file($fullPath)) {
            abort(404);
        }

        $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
        $safeTitle = preg_replace('/[^A-Za-z0-9_-]+/', '_', $schoolDownload->title);
        $downloadName = trim($safeTitle, '_') . ($ext ? '.' . $ext : '');

        return response()->download($fullPath, $downloadName);
    }
}
