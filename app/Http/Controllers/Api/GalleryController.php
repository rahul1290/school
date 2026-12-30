<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\GalleryVideo;
use App\Models\SchoolDownload;
use App\Services\GalleryService;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    /** @var GalleryService */
    protected $galleryService;

    public function __construct(GalleryService $galleryService)
    {
        $this->galleryService = $galleryService;
    }

    public function publicIndex()
    {
        return response()->json([
            'data' => $this->galleryService->getPublicPayload(),
        ]);
    }

    public function albumsIndex()
    {
        return response()->json([
            'data' => GalleryAlbum::withCount('photos')->ordered()->get(),
        ]);
    }

    public function albumsStore(Request $request)
    {
        $validated = $request->validate($this->galleryService->albumValidationRules());
        $album = $this->galleryService->createAlbum($validated, $request->file('cover_image'));

        return response()->json(['data' => $album], 201);
    }

    public function albumsUpdate(Request $request, GalleryAlbum $galleryAlbum)
    {
        $validated = $request->validate($this->galleryService->albumValidationRules());
        $album = $this->galleryService->updateAlbum($galleryAlbum, $validated, $request->file('cover_image'));

        return response()->json(['data' => $album]);
    }

    public function albumsDestroy(GalleryAlbum $galleryAlbum)
    {
        $this->galleryService->deleteAlbum($galleryAlbum);

        return response()->json(['message' => 'Album deleted successfully.']);
    }

    public function photosStore(Request $request)
    {
        $validated = $request->validate($this->galleryService->photoUploadValidationRules());
        $album = GalleryAlbum::findOrFail((int) $validated['gallery_album_id']);
        $created = $this->galleryService->uploadPhotos($album, $request->file('photos', []), $validated);

        return response()->json(['data' => $created], 201);
    }

    public function photosDestroy(GalleryPhoto $galleryPhoto)
    {
        $this->galleryService->deletePhoto($galleryPhoto);

        return response()->json(['message' => 'Photo deleted successfully.']);
    }

    public function videosIndex()
    {
        return response()->json([
            'data' => GalleryVideo::ordered()->get(),
        ]);
    }

    public function videosStore(Request $request)
    {
        $validated = $request->validate($this->galleryService->videoValidationRules());
        $video = $this->galleryService->createVideo($validated, $request->file('thumbnail'));

        return response()->json(['data' => $video], 201);
    }

    public function videosDestroy(GalleryVideo $galleryVideo)
    {
        $this->galleryService->deleteVideo($galleryVideo);

        return response()->json(['message' => 'Video deleted successfully.']);
    }

    public function downloadsIndex()
    {
        return response()->json([
            'data' => SchoolDownload::ordered()->get(),
        ]);
    }

    public function downloadsStore(Request $request)
    {
        $validated = $request->validate($this->galleryService->downloadValidationRules(true));
        $doc = $this->galleryService->createDownload($validated, $request->file('file'));

        return response()->json(['data' => $doc], 201);
    }

    public function downloadsDestroy(SchoolDownload $schoolDownload)
    {
        $this->galleryService->deleteDownload($schoolDownload);

        return response()->json(['message' => 'Download deleted successfully.']);
    }
}
