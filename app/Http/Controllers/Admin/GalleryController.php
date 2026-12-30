<?php

namespace App\Http\Controllers\Admin;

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

    public function index()
    {
        return redirect()->route('admin.gallery.albums.index');
    }

    /* ======================= ALBUMS ======================= */

    public function albumsIndex(Request $request)
    {
        $albums = GalleryAlbum::withCount('photos')->ordered()->get();
        $editingAlbum = $request->filled('edit')
            ? GalleryAlbum::find((int) $request->input('edit'))
            : null;

        return view('admin.gallery.albums', compact('albums', 'editingAlbum'));
    }

    public function storeAlbum(Request $request)
    {
        $validated = $request->validate($this->galleryService->albumValidationRules());
        $validated['is_active'] = $request->boolean('is_active');

        $this->galleryService->createAlbum($validated, $request->file('cover_image'));

        return redirect()->route('admin.gallery.albums.index')
            ->with('success', 'Photo album created successfully.');
    }

    public function updateAlbum(Request $request, GalleryAlbum $galleryAlbum)
    {
        $validated = $request->validate($this->galleryService->albumValidationRules());
        $validated['is_active'] = $request->boolean('is_active');
        $validated['remove_cover'] = $request->boolean('remove_cover');

        $this->galleryService->updateAlbum($galleryAlbum, $validated, $request->file('cover_image'));

        return redirect()->route('admin.gallery.albums.index')
            ->with('success', 'Photo album updated successfully.');
    }

    public function destroyAlbum(GalleryAlbum $galleryAlbum)
    {
        $this->galleryService->deleteAlbum($galleryAlbum);

        return redirect()->route('admin.gallery.albums.index')
            ->with('success', 'Photo album and its photos deleted successfully.');
    }

    /* ======================= PHOTOS ======================= */

    public function photosIndex(Request $request)
    {
        $albums = GalleryAlbum::ordered()->get();
        $selectedAlbumId = $request->filled('album_id') ? (int) $request->input('album_id') : null;
        $editingPhoto = $request->filled('edit') ? GalleryPhoto::find((int) $request->input('edit')) : null;

        $photosQuery = GalleryPhoto::with('album')->ordered();
        if ($selectedAlbumId) {
            $photosQuery->where('gallery_album_id', $selectedAlbumId);
        }
        $photos = $photosQuery->get();

        return view('admin.gallery.photos', compact('albums', 'photos', 'selectedAlbumId', 'editingPhoto'));
    }

    public function storePhotos(Request $request)
    {
        $validated = $request->validate($this->galleryService->photoUploadValidationRules());
        $album = GalleryAlbum::findOrFail((int) $validated['gallery_album_id']);
        $validated['is_active'] = $request->boolean('is_active');

        $uploaded = $request->file('photos', []);
        $count = count($this->galleryService->uploadPhotos($album, $uploaded, $validated));

        return redirect()->route('admin.gallery.photos.index', ['album_id' => $album->id])
            ->with('success', $count . ' photo(s) uploaded to ' . $album->title . ' successfully.');
    }

    public function updatePhoto(Request $request, GalleryPhoto $galleryPhoto)
    {
        $validated = $request->validate($this->galleryService->photoUpdateValidationRules());
        $validated['is_active'] = $request->boolean('is_active');

        $updated = $this->galleryService->updatePhoto($galleryPhoto, $validated, $request->file('image'));

        return redirect()->route('admin.gallery.photos.index', ['album_id' => $updated->gallery_album_id])
            ->with('success', 'Photo updated successfully.');
    }

    public function destroyPhoto(GalleryPhoto $galleryPhoto)
    {
        $albumId = $galleryPhoto->gallery_album_id;
        $this->galleryService->deletePhoto($galleryPhoto);

        return redirect()->route('admin.gallery.photos.index', ['album_id' => $albumId])
            ->with('success', 'Photo deleted successfully.');
    }

    /* ======================= VIDEOS ======================= */

    public function videosIndex(Request $request)
    {
        $videos = GalleryVideo::ordered()->get();
        $editingVideo = $request->filled('edit')
            ? GalleryVideo::find((int) $request->input('edit'))
            : null;

        return view('admin.gallery.videos', compact('videos', 'editingVideo'));
    }

    public function storeVideo(Request $request)
    {
        $validated = $request->validate($this->galleryService->videoValidationRules());
        $validated['is_active'] = $request->boolean('is_active');

        $this->galleryService->createVideo($validated, $request->file('thumbnail'));

        return redirect()->route('admin.gallery.videos.index')
            ->with('success', 'Video added successfully.');
    }

    public function updateVideo(Request $request, GalleryVideo $galleryVideo)
    {
        $validated = $request->validate($this->galleryService->videoValidationRules());
        $validated['is_active'] = $request->boolean('is_active');
        $validated['remove_thumbnail'] = $request->boolean('remove_thumbnail');

        $this->galleryService->updateVideo($galleryVideo, $validated, $request->file('thumbnail'));

        return redirect()->route('admin.gallery.videos.index')
            ->with('success', 'Video updated successfully.');
    }

    public function destroyVideo(GalleryVideo $galleryVideo)
    {
        $this->galleryService->deleteVideo($galleryVideo);

        return redirect()->route('admin.gallery.videos.index')
            ->with('success', 'Video deleted successfully.');
    }

    /* ======================= DOWNLOADS ======================= */

    public function downloadsIndex(Request $request)
    {
        $downloads = SchoolDownload::ordered()->get();
        $editingDownload = $request->filled('edit')
            ? SchoolDownload::find((int) $request->input('edit'))
            : null;

        return view('admin.gallery.downloads', compact('downloads', 'editingDownload'));
    }

    public function storeDownload(Request $request)
    {
        $validated = $request->validate($this->galleryService->downloadValidationRules(true));
        $validated['is_active'] = $request->boolean('is_active');

        $this->galleryService->createDownload($validated, $request->file('file'));

        return redirect()->route('admin.gallery.downloads.index')
            ->with('success', 'Document added to Downloads successfully.');
    }

    public function updateDownload(Request $request, SchoolDownload $schoolDownload)
    {
        $validated = $request->validate($this->galleryService->downloadValidationRules(false));
        $validated['is_active'] = $request->boolean('is_active');

        $this->galleryService->updateDownload($schoolDownload, $validated, $request->file('file'));

        return redirect()->route('admin.gallery.downloads.index')
            ->with('success', 'Document updated successfully.');
    }

    public function destroyDownload(SchoolDownload $schoolDownload)
    {
        $this->galleryService->deleteDownload($schoolDownload);

        return redirect()->route('admin.gallery.downloads.index')
            ->with('success', 'Document deleted successfully.');
    }
}
