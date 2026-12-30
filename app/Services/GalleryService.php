<?php

namespace App\Services;

use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\GalleryVideo;
use App\Models\SchoolDownload;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GalleryService
{
    public function getPublicPayload(): array
    {
        $albums = GalleryAlbum::active()
            ->with(['activePhotos'])
            ->ordered()
            ->get()
            ->map(function (GalleryAlbum $album) {
                $firstPhoto = $album->activePhotos->first();
                $coverPath = $album->cover_image_path ?: ($firstPhoto ? $firstPhoto->image_path : null);

                return [
                    'id' => $album->id,
                    'title' => $album->title,
                    'slug' => $album->slug,
                    'icon' => $album->icon ?: '📷',
                    'description' => $album->description,
                    'cover_url' => $coverPath ? asset($coverPath) : null,
                    'photos_count' => $album->activePhotos->count(),
                ];
            })->values()->all();

        $photos = GalleryPhoto::active()
            ->whereHas('album', function ($q) {
                $q->where('is_active', true);
            })
            ->with('album:id,title,slug,icon')
            ->ordered()
            ->get()
            ->map(function (GalleryPhoto $photo) {
                return [
                    'id' => $photo->id,
                    'album_id' => $photo->gallery_album_id,
                    'album_title' => $photo->album ? $photo->album->title : '',
                    'album_slug' => $photo->album ? $photo->album->slug : '',
                    'title' => $photo->title ?: ($photo->album ? $photo->album->title : 'School Photo'),
                    'caption' => $photo->caption,
                    'image_url' => asset($photo->image_path),
                    'display_order' => $photo->display_order,
                ];
            })->values()->all();

        $videos = GalleryVideo::active()
            ->ordered()
            ->get()
            ->map(function (GalleryVideo $video) {
                return [
                    'id' => $video->id,
                    'title' => $video->title,
                    'subtitle' => $video->subtitle ?: 'YouTube • Gyanoday Vidya Niketan',
                    'video_url' => $video->video_url,
                    'youtube_id' => $video->youtube_id,
                    'embed_url' => $video->embed_url,
                    'thumbnail_url' => $video->resolved_thumbnail_url,
                    'duration_label' => $video->duration_label,
                    'display_order' => $video->display_order,
                ];
            })->values()->all();

        $downloads = SchoolDownload::active()
            ->ordered()
            ->get()
            ->map(function (SchoolDownload $doc) {
                return [
                    'id' => $doc->id,
                    'title' => $doc->title,
                    'description' => $doc->description,
                    'file_type' => strtoupper((string) $doc->file_type),
                    'file_size_label' => $doc->file_size_label,
                    'updated_label' => $doc->updated_label,
                    'file_url' => asset($doc->file_path),
                    'download_url' => route('public.gallery.download', $doc->id),
                    'display_order' => $doc->display_order,
                ];
            })->values()->all();

        $youtubeSetting = Setting::where('key', 'social_youtube_link')->value('value');

        return [
            'albums' => $albums,
            'photos' => $photos,
            'videos' => $videos,
            'downloads' => $downloads,
            'youtube_channel_url' => $youtubeSetting ?: 'https://www.youtube.com',
            'stats' => [
                'total_photos' => count($photos),
                'total_videos' => count($videos),
                'total_downloads' => count($downloads),
                'total_media' => count($photos) + count($videos),
            ],
        ];
    }

    /* ======================= ALBUMS CRUD ======================= */

    public function createAlbum(array $data, ?UploadedFile $cover = null): GalleryAlbum
    {
        return DB::transaction(function () use ($data, $cover) {
            $title = trim((string) $data['title']);
            $payload = [
                'title' => $title,
                'slug' => $this->generateUniqueSlug($title),
                'icon' => $this->nullableTrim($data['icon'] ?? null) ?: '📷',
                'description' => $this->nullableTrim($data['description'] ?? null),
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : ((int) GalleryAlbum::max('display_order') + 1),
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            ];

            if ($cover) {
                $payload['cover_image_path'] = $this->storeUploadedFile($cover, 'albums');
            }

            return GalleryAlbum::create($payload);
        });
    }

    public function updateAlbum(GalleryAlbum $album, array $data, ?UploadedFile $cover = null): GalleryAlbum
    {
        return DB::transaction(function () use ($album, $data, $cover) {
            $payload = [
                'title' => trim((string) $data['title']),
                'icon' => array_key_exists('icon', $data) ? ($this->nullableTrim($data['icon']) ?: '📷') : $album->icon,
                'description' => array_key_exists('description', $data) ? $this->nullableTrim($data['description']) : $album->description,
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : $album->display_order,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $album->is_active,
            ];

            if (! empty($data['remove_cover']) && ! $cover) {
                $this->removeUploadedFile($album->cover_image_path);
                $payload['cover_image_path'] = null;
            }

            if ($cover) {
                $this->removeUploadedFile($album->cover_image_path);
                $payload['cover_image_path'] = $this->storeUploadedFile($cover, 'albums');
            }

            $album->update($payload);

            return $album->fresh();
        });
    }

    public function deleteAlbum(GalleryAlbum $album): void
    {
        DB::transaction(function () use ($album) {
            foreach ($album->photos as $photo) {
                $this->removeUploadedFile($photo->image_path);
            }
            $this->removeUploadedFile($album->cover_image_path);
            $album->delete();
        });
    }

    /* ======================= PHOTOS CRUD ======================= */

    public function uploadPhotos(GalleryAlbum $album, array $files, array $meta = []): array
    {
        return DB::transaction(function () use ($album, $files, $meta) {
            $created = [];
            $order = isset($meta['display_order']) && $meta['display_order'] !== null && $meta['display_order'] !== ''
                ? (int) $meta['display_order']
                : ((int) GalleryPhoto::where('gallery_album_id', $album->id)->max('display_order') + 1);

            foreach ($files as $file) {
                if (! ($file instanceof UploadedFile)) {
                    continue;
                }
                $created[] = GalleryPhoto::create([
                    'gallery_album_id' => $album->id,
                    'title' => $this->nullableTrim($meta['title'] ?? null),
                    'caption' => $this->nullableTrim($meta['caption'] ?? null),
                    'image_path' => $this->storeUploadedFile($file, 'photos'),
                    'display_order' => $order++,
                    'is_active' => array_key_exists('is_active', $meta) ? (bool) $meta['is_active'] : true,
                ]);
            }

            return $created;
        });
    }

    public function updatePhoto(GalleryPhoto $photo, array $data, ?UploadedFile $image = null): GalleryPhoto
    {
        return DB::transaction(function () use ($photo, $data, $image) {
            $payload = [
                'gallery_album_id' => isset($data['gallery_album_id']) ? (int) $data['gallery_album_id'] : $photo->gallery_album_id,
                'title' => array_key_exists('title', $data) ? $this->nullableTrim($data['title']) : $photo->title,
                'caption' => array_key_exists('caption', $data) ? $this->nullableTrim($data['caption']) : $photo->caption,
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : $photo->display_order,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $photo->is_active,
            ];

            if ($image) {
                $this->removeUploadedFile($photo->image_path);
                $payload['image_path'] = $this->storeUploadedFile($image, 'photos');
            }

            $photo->update($payload);

            return $photo->fresh();
        });
    }

    public function deletePhoto(GalleryPhoto $photo): void
    {
        DB::transaction(function () use ($photo) {
            $this->removeUploadedFile($photo->image_path);
            $photo->delete();
        });
    }

    /* ======================= VIDEOS CRUD ======================= */

    public function createVideo(array $data, ?UploadedFile $thumbnail = null): GalleryVideo
    {
        return DB::transaction(function () use ($data, $thumbnail) {
            $url = trim((string) $data['video_url']);
            $payload = [
                'title' => trim((string) $data['title']),
                'subtitle' => $this->nullableTrim($data['subtitle'] ?? null) ?: 'YouTube • Gyanoday Vidya Niketan',
                'video_url' => $url,
                'youtube_id' => $this->extractYoutubeId($url),
                'duration_label' => $this->nullableTrim($data['duration_label'] ?? null),
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : ((int) GalleryVideo::max('display_order') + 1),
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            ];

            if ($thumbnail) {
                $payload['thumbnail_path'] = $this->storeUploadedFile($thumbnail, 'videos');
            }

            return GalleryVideo::create($payload);
        });
    }

    public function updateVideo(GalleryVideo $video, array $data, ?UploadedFile $thumbnail = null): GalleryVideo
    {
        return DB::transaction(function () use ($video, $data, $thumbnail) {
            $url = array_key_exists('video_url', $data) ? trim((string) $data['video_url']) : $video->video_url;
            $payload = [
                'title' => trim((string) $data['title']),
                'subtitle' => array_key_exists('subtitle', $data) ? ($this->nullableTrim($data['subtitle']) ?: 'YouTube • Gyanoday Vidya Niketan') : $video->subtitle,
                'video_url' => $url,
                'youtube_id' => $this->extractYoutubeId($url),
                'duration_label' => array_key_exists('duration_label', $data) ? $this->nullableTrim($data['duration_label']) : $video->duration_label,
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : $video->display_order,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $video->is_active,
            ];

            if (! empty($data['remove_thumbnail']) && ! $thumbnail) {
                $this->removeUploadedFile($video->thumbnail_path);
                $payload['thumbnail_path'] = null;
            }

            if ($thumbnail) {
                $this->removeUploadedFile($video->thumbnail_path);
                $payload['thumbnail_path'] = $this->storeUploadedFile($thumbnail, 'videos');
            }

            $video->update($payload);

            return $video->fresh();
        });
    }

    public function deleteVideo(GalleryVideo $video): void
    {
        DB::transaction(function () use ($video) {
            $this->removeUploadedFile($video->thumbnail_path);
            $video->delete();
        });
    }

    /* ======================= DOWNLOADS CRUD ======================= */

    public function createDownload(array $data, UploadedFile $file): SchoolDownload
    {
        return DB::transaction(function () use ($data, $file) {
            $sizeBytes = $file->getSize() ?: 0;
            $ext = strtoupper((string) $file->getClientOriginalExtension()) ?: 'PDF';
            $storedPath = $this->storeUploadedFile($file, 'downloads');

            return SchoolDownload::create([
                'title' => trim((string) $data['title']),
                'description' => $this->nullableTrim($data['description'] ?? null),
                'file_path' => $storedPath,
                'file_type' => $ext,
                'file_size_label' => $this->formatBytesLabel((int) $sizeBytes),
                'updated_label' => $this->nullableTrim($data['updated_label'] ?? null) ?: ('Updated: ' . now()->format('F Y')),
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : ((int) SchoolDownload::max('display_order') + 1),
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            ]);
        });
    }

    public function updateDownload(SchoolDownload $download, array $data, ?UploadedFile $file = null): SchoolDownload
    {
        return DB::transaction(function () use ($download, $data, $file) {
            $payload = [
                'title' => trim((string) $data['title']),
                'description' => array_key_exists('description', $data) ? $this->nullableTrim($data['description']) : $download->description,
                'updated_label' => array_key_exists('updated_label', $data) ? ($this->nullableTrim($data['updated_label']) ?: $download->updated_label) : $download->updated_label,
                'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : $download->display_order,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $download->is_active,
            ];

            if ($file) {
                $sizeBytes = $file->getSize() ?: 0;
                $ext = strtoupper((string) $file->getClientOriginalExtension()) ?: 'PDF';
                $this->removeUploadedFile($download->file_path);
                $payload['file_path'] = $this->storeUploadedFile($file, 'downloads');
                $payload['file_type'] = $ext;
                $payload['file_size_label'] = $this->formatBytesLabel((int) $sizeBytes);
            }

            $download->update($payload);

            return $download->fresh();
        });
    }

    public function deleteDownload(SchoolDownload $download): void
    {
        DB::transaction(function () use ($download) {
            $this->removeUploadedFile($download->file_path);
            $download->delete();
        });
    }

    /* ======================= VALIDATION & HELPERS ======================= */

    public function albumValidationRules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'icon' => 'nullable|string|max:20',
            'description' => 'nullable|string|max:2000',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'remove_cover' => 'nullable|boolean',
            'display_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function photoUploadValidationRules(): array
    {
        return [
            'gallery_album_id' => 'required|integer|exists:gallery_albums,id',
            'title' => 'nullable|string|max:255',
            'caption' => 'nullable|string|max:1000',
            'photos' => 'required|array|min:1',
            'photos.*' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'display_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function photoUpdateValidationRules(): array
    {
        return [
            'gallery_album_id' => 'required|integer|exists:gallery_albums,id',
            'title' => 'nullable|string|max:255',
            'caption' => 'nullable|string|max:1000',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'display_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function videoValidationRules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'video_url' => 'required|url|max:500',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'remove_thumbnail' => 'nullable|boolean',
            'duration_label' => 'nullable|string|max:20',
            'display_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function downloadValidationRules(bool $fileRequired = true): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'file' => ($fileRequired ? 'required' : 'nullable') . '|file|mimes:pdf,doc,docx,xls,xlsx,jpeg,png,jpg,webp|max:15360',
            'updated_label' => 'nullable|string|max:60',
            'display_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function extractYoutubeId(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        if (preg_match('/(?:youtube\.com\/(?:watch\?.*v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/i', $url, $matches)) {
            return $matches[1];
        }

        return null;
    }

    protected function formatBytesLabel(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024) . ' KB';
        }
        return $bytes . ' B';
    }

    protected function storeUploadedFile(UploadedFile $file, string $subFolder): string
    {
        $relativeDir = 'uploads/gallery/' . $subFolder;
        $targetDir = public_path($relativeDir);
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $safeName = time() . '_' . uniqid() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $file->move($targetDir, $safeName);

        return $relativeDir . '/' . $safeName;
    }

    protected function removeUploadedFile(?string $relativePath): void
    {
        if (empty($relativePath)) {
            return;
        }

        if (strpos($relativePath, 'uploads/gallery/') !== 0) {
            return;
        }

        $fullPath = public_path($relativePath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    protected function nullableTrim($val): ?string
    {
        if ($val === null) {
            return null;
        }
        $trimmed = trim((string) $val);
        return $trimmed === '' ? null : $trimmed;
    }

    protected function generateUniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'gallery-album';
        $slug = $base;
        $counter = 2;

        while (GalleryAlbum::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
