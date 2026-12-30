@extends('layouts.app')

@section('title', 'Gallery & Downloads - Gyanoday Vidya Niketan')

@section('content')
<div x-data="galleryPage()" x-init="init()" @keydown.window.escape="closeModals()" class="bg-slate-50 min-h-screen pb-16">
    <!-- Hero Banner matching Gallery & Downloads Design + Website Header Language -->
    <section class="bg-gradient-to-r from-blue-900 via-indigo-900 to-slate-950 pt-12 pb-16 sm:pt-16 sm:pb-20 px-4 sm:px-6 lg:px-8 relative overflow-hidden">
        <!-- Logo Watermark Overlay -->
        <div class="absolute inset-0 z-0 opacity-[0.06] pointer-events-none"
             style="background-image: url('{{ asset('images/logo.png') }}'); background-repeat: repeat; background-size: 70px 70px;"></div>
        <div class="absolute top-0 right-0 -mr-16 -mt-16 w-72 h-72 rounded-full bg-white opacity-5 blur-3xl pointer-events-none"></div>
        <div class="absolute bottom-0 left-0 -ml-16 -mb-16 w-56 h-56 rounded-full bg-orange-500 opacity-10 blur-2xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto relative z-10">
            <div class="max-w-3xl text-left">
                <h1 class="text-4xl sm:text-5xl font-extrabold text-white font-['Outfit'] tracking-tight">
                    Gallery &amp; <span class="text-amber-400">Downloads</span>
                </h1>
                <p class="mt-3 text-slate-200 text-sm sm:text-base max-w-2xl leading-relaxed">
                    Explore the memorable moments of Gyanoday Vidya Niketan through our photo and video gallery. View school activities, cultural programmes, sports events, educational tours and celebrations.
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="#photos-section"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white text-sm font-bold shadow-lg shadow-orange-500/25 transition">
                        <span>🖼️ View Photos</span>
                    </a>
                    <a href="#videos-section"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/25 text-white text-sm font-bold backdrop-blur-sm transition">
                        <span>▶ Watch Videos</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-8 space-y-10 relative z-20">

        <!-- SECTION 1: IMAGE (ALBUMS + PHOTO VIEWER) -->
        <section id="photos-section" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-7">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-100 text-blue-700 flex items-center justify-center text-xl">🖼️</div>
                    <div>
                        <h2 class="text-2xl font-extrabold text-slate-900 font-['Outfit']">Image</h2>
                        <p class="text-xs text-slate-500">Select any album below to browse photos</p>
                    </div>
                </div>
                <button type="button"
                        @click="toggleShowAllPhotos()"
                        class="inline-flex items-center gap-1.5 text-sm font-bold text-blue-700 hover:text-orange-600 cursor-pointer transition">
                    <span x-text="showingAllPhotos ? 'Show Albums Only' : 'View All Photos →'"></span>
                </button>
            </div>

            <!-- 5-Column Album Cards Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
                <template x-for="album in albums" :key="'alb-' + album.id">
                    <button type="button"
                            @click="selectAlbum(album.id)"
                            class="group relative aspect-[4/3] rounded-2xl overflow-hidden text-left shadow-sm hover:shadow-xl transition-all duration-300 border-2 cursor-pointer"
                            :class="activeAlbumId === album.id && showingAllPhotos ? 'border-orange-500 ring-2 ring-orange-200' : 'border-slate-200'">
                        <template x-if="album.cover_url">
                            <img :src="album.cover_url" :alt="album.title"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        </template>
                        <template x-if="!album.cover_url">
                            <div class="w-full h-full bg-gradient-to-br from-indigo-100 to-blue-50 flex items-center justify-center text-4xl" x-text="album.icon"></div>
                        </template>

                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-transparent"></div>

                        <span class="absolute top-2.5 right-2.5 px-2.5 py-1 rounded-full bg-slate-950/70 backdrop-blur-sm text-white text-[11px] font-bold">
                            <span x-text="album.photos_count"></span> Photos
                        </span>

                        <div class="absolute bottom-2.5 left-3 right-3 flex items-center gap-2 text-white">
                            <span class="text-base flex-shrink-0" x-text="album.icon"></span>
                            <span class="text-sm font-bold leading-tight truncate font-['Outfit']" x-text="album.title"></span>
                        </div>
                    </button>
                </template>
            </div>

            <!-- Interactive Filtered Photo Grid -->
            <div x-show="showingAllPhotos" x-transition class="mt-7 pt-6 border-t border-slate-200" style="display: none;">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                @click="activeAlbumId = null"
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer"
                                :class="activeAlbumId === null ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'">
                            All Photos (<span x-text="photos.length"></span>)
                        </button>
                        <template x-for="album in albums" :key="'flt-' + album.id">
                            <button type="button"
                                    @click="activeAlbumId = album.id"
                                    class="px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer"
                                    :class="activeAlbumId === album.id ? 'bg-orange-500 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'">
                                <span x-text="album.title + ' (' + album.photos_count + ')'"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <template x-if="filteredPhotos.length === 0">
                    <div class="py-10 text-center text-slate-500 text-sm bg-slate-50 rounded-xl border border-dashed border-slate-300">
                        No photos have been uploaded to this album yet.
                    </div>
                </template>

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                    <template x-for="(photo, pIdx) in filteredPhotos" :key="'p-' + photo.id">
                        <button type="button"
                                @click="openLightbox(pIdx)"
                                class="group rounded-xl overflow-hidden border border-slate-200 bg-slate-50 text-left shadow-sm hover:shadow-md transition cursor-pointer">
                            <div class="aspect-[4/3] overflow-hidden bg-slate-100">
                                <img :src="photo.image_url" :alt="photo.title"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            </div>
                            <div class="p-2.5 bg-white">
                                <p class="text-xs font-bold text-slate-800 truncate" x-text="photo.title"></p>
                                <p class="text-[11px] text-slate-500 truncate" x-text="photo.album_title"></p>
                            </div>
                        </button>
                    </template>
                </div>
            </div>
        </section>

        <!-- SECTION 2: VIDEO -->
        <section id="videos-section" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-7">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center text-lg">▶</div>
                    <div>
                        <h2 class="text-2xl font-extrabold text-slate-900 font-['Outfit']">Video</h2>
                        <p class="text-xs text-slate-500">Watch our YouTube channel for school events, programmes and activities.</p>
                    </div>
                </div>

                <a :href="youtubeChannelUrl" target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-rose-50 hover:border-rose-300 text-slate-800 text-xs font-bold shadow-sm transition">
                    <span class="text-rose-600">▶</span>
                    <span>Visit YouTube Channel &nearr;</span>
                </a>
            </div>

            <template x-if="videos.length === 0">
                <div class="py-10 text-center text-slate-500 text-sm bg-slate-50 rounded-xl border border-dashed border-slate-300">
                    School event videos will be updated soon.
                </div>
            </template>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <template x-for="video in videos" :key="'v-' + video.id">
                    <button type="button"
                            @click="openVideo(video)"
                            class="group text-left bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all cursor-pointer">
                        <div class="aspect-video bg-slate-900 relative overflow-hidden">
                            <template x-if="video.thumbnail_url">
                                <img :src="video.thumbnail_url" :alt="video.title"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            </template>
                            <template x-if="!video.thumbnail_url">
                                <div class="w-full h-full flex items-center justify-center text-4xl text-white/60">🎬</div>
                            </template>

                            <div class="absolute inset-0 bg-black/20 group-hover:bg-black/35 flex items-center justify-center transition">
                                <span class="w-12 h-12 rounded-full bg-red-600/95 text-white flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform pl-0.5">
                                    ▶
                                </span>
                            </div>

                            <template x-if="video.duration_label">
                                <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded bg-black/80 text-white text-[11px] font-bold"
                                      x-text="video.duration_label"></span>
                            </template>
                        </div>

                        <div class="p-3.5">
                            <h3 class="font-bold text-slate-900 text-sm font-['Outfit'] line-clamp-2 leading-snug"
                                x-text="video.title"></h3>
                            <p class="text-[11px] text-slate-500 mt-1.5 flex items-center gap-1">
                                <span class="text-rose-600">▶</span>
                                <span x-text="video.subtitle"></span>
                            </p>
                        </div>
                    </button>
                </template>
            </div>
        </section>

        <!-- SECTION 3: DOWNLOADS -->
        <section id="downloads-section" class="bg-blue-50/75 rounded-2xl shadow-sm border border-blue-100 p-5 sm:p-7">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-blue-700 text-white flex items-center justify-center text-xl shadow-sm">⬇</div>
                    <div>
                        <h2 class="text-2xl font-extrabold text-slate-900 font-['Outfit']">Downloads</h2>
                        <p class="text-xs sm:text-sm text-slate-600">Access important school documents, notices, forms, syllabus and other educational resources.</p>
                    </div>
                </div>
            </div>

            <template x-if="downloads.length === 0">
                <div class="py-10 text-center text-slate-500 text-sm bg-white rounded-xl border border-dashed border-blue-200">
                    No downloadable documents have been published yet.
                </div>
            </template>

            <div class="space-y-3">
                <template x-for="doc in downloads" :key="'dl-' + doc.id">
                    <div class="bg-white rounded-xl border border-slate-200/90 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm hover:border-blue-300 transition">
                        <div class="flex items-start gap-3.5 min-w-0 sm:w-5/12">
                            <div class="w-11 h-11 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-extrabold text-xs flex items-center justify-center flex-shrink-0"
                                 x-text="doc.file_type || 'PDF'"></div>
                            <div class="min-w-0">
                                <h3 class="font-bold text-slate-900 text-sm sm:text-base font-['Outfit']" x-text="doc.title"></h3>
                                <p x-show="doc.description" class="text-xs text-slate-500 mt-0.5" x-text="doc.description"></p>
                            </div>
                        </div>

                        <div class="text-xs text-slate-500 font-medium sm:text-center">
                            <span x-text="doc.file_type"></span>
                            <template x-if="doc.file_size_label">
                                <span x-text="' • ' + doc.file_size_label"></span>
                            </template>
                            <template x-if="doc.updated_label">
                                <span x-text="' • ' + doc.updated_label"></span>
                            </template>
                        </div>

                        <div class="flex items-center gap-2 flex-shrink-0">
                            <a :href="doc.download_url"
                               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-800 hover:bg-blue-900 text-white text-xs font-bold shadow-sm transition">
                                <span>⬇ Download</span>
                            </a>
                        </div>
                    </div>
                </template>
            </div>
        </section>
    </div>

    <!-- Photo Lightbox Modal (teleported to body so it renders cleanly above sticky bottom menu) -->
    <template x-teleport="body">
        <div x-show="lightboxIndex !== null"
             x-transition.opacity
             @click.self="lightboxIndex = null"
             class="fixed inset-0 z-[100] bg-slate-950/90 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6"
             style="display: none;">
            <template x-if="lightboxIndex !== null && filteredPhotos[lightboxIndex]">
                <div class="max-w-4xl w-full bg-slate-900 rounded-2xl overflow-hidden border border-slate-700 shadow-2xl">
                    <div class="flex items-center justify-between px-5 py-3 border-b border-slate-800 text-white">
                        <div>
                            <h3 class="font-bold text-sm sm:text-base" x-text="filteredPhotos[lightboxIndex].title"></h3>
                            <p class="text-xs text-slate-400" x-text="filteredPhotos[lightboxIndex].album_title"></p>
                        </div>
                        <button type="button" @click="lightboxIndex = null" class="text-slate-300 hover:text-white text-2xl leading-none px-2 cursor-pointer">&times;</button>
                    </div>
                    <div class="relative bg-black flex items-center justify-center max-h-[75vh]">
                        <img :src="filteredPhotos[lightboxIndex].image_url" :alt="filteredPhotos[lightboxIndex].title"
                             class="max-h-[75vh] w-auto object-contain">
                        <button type="button" @click="prevLightbox()"
                                class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-black/60 text-white hover:bg-orange-500 transition flex items-center justify-center cursor-pointer">&larr;</button>
                        <button type="button" @click="nextLightbox()"
                                class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-black/60 text-white hover:bg-orange-500 transition flex items-center justify-center cursor-pointer">&rarr;</button>
                    </div>
                    <template x-if="filteredPhotos[lightboxIndex].caption">
                        <div class="px-5 py-3 text-xs sm:text-sm text-slate-300 border-t border-slate-800"
                             x-text="filteredPhotos[lightboxIndex].caption"></div>
                    </template>
                </div>
            </template>
        </div>
    </template>

    <!-- Video Player Modal (teleported to body above sticky menu) -->
    <template x-teleport="body">
        <div x-show="activeVideo !== null"
             x-transition.opacity
             @click.self="activeVideo = null"
             class="fixed inset-0 z-[100] bg-slate-950/90 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6"
             style="display: none;">
            <template x-if="activeVideo !== null">
                <div class="max-w-4xl w-full bg-slate-900 rounded-2xl overflow-hidden border border-slate-700 shadow-2xl">
                    <div class="flex items-center justify-between px-5 py-3 border-b border-slate-800 text-white">
                        <h3 class="font-bold text-sm sm:text-base truncate" x-text="activeVideo.title"></h3>
                        <button type="button" @click="activeVideo = null" class="text-slate-300 hover:text-white text-2xl leading-none px-2 cursor-pointer">&times;</button>
                    </div>
                    <div class="aspect-video bg-black">
                        <template x-if="activeVideo.embed_url">
                            <iframe :src="activeVideo.embed_url" class="w-full h-full" frameborder="0"
                                    allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </template>
</div>

<script>
    const __GALLERY_INITIAL__ = @json($initialPayload);
    const __GALLERY_API_URL__ = @json($apiUrl, JSON_UNESCAPED_SLASHES);

    function galleryPage() {
        const initData = __GALLERY_INITIAL__ || {};
        return {
            albums: Array.isArray(initData.albums) ? initData.albums : [],
            photos: Array.isArray(initData.photos) ? initData.photos : [],
            videos: Array.isArray(initData.videos) ? initData.videos : [],
            downloads: Array.isArray(initData.downloads) ? initData.downloads : [],
            stats: initData.stats || { total_media: 0 },
            youtubeChannelUrl: initData.youtube_channel_url || 'https://www.youtube.com',
            showingAllPhotos: false,
            activeAlbumId: null,
            lightboxIndex: null,
            activeVideo: null,

            init() {
                this.refreshFromApi();
            },

            get filteredPhotos() {
                if (this.activeAlbumId === null) return this.photos;
                return this.photos.filter((p) => p.album_id === this.activeAlbumId);
            },

            toggleShowAllPhotos() {
                this.showingAllPhotos = !this.showingAllPhotos;
                if (this.showingAllPhotos) {
                    this.activeAlbumId = null;
                }
            },

            selectAlbum(albumId) {
                this.activeAlbumId = albumId;
                this.showingAllPhotos = true;
            },

            openLightbox(idx) {
                this.lightboxIndex = idx;
            },

            prevLightbox() {
                if (this.filteredPhotos.length === 0) return;
                this.lightboxIndex = (this.lightboxIndex - 1 + this.filteredPhotos.length) % this.filteredPhotos.length;
            },

            nextLightbox() {
                if (this.filteredPhotos.length === 0) return;
                this.lightboxIndex = (this.lightboxIndex + 1) % this.filteredPhotos.length;
            },

            openVideo(video) {
                if (video.embed_url) {
                    this.activeVideo = video;
                } else if (video.video_url) {
                    window.open(video.video_url, '_blank');
                }
            },

            closeModals() {
                this.lightboxIndex = null;
                this.activeVideo = null;
            },

            async refreshFromApi() {
                try {
                    const res = await fetch(__GALLERY_API_URL__, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const json = await res.json();
                    const d = json.data || {};
                    if (Array.isArray(d.albums)) this.albums = d.albums;
                    if (Array.isArray(d.photos)) this.photos = d.photos;
                    if (Array.isArray(d.videos)) this.videos = d.videos;
                    if (Array.isArray(d.downloads)) this.downloads = d.downloads;
                    if (d.stats) this.stats = d.stats;
                    if (d.youtube_channel_url) this.youtubeChannelUrl = d.youtube_channel_url;
                } catch (err) {
                    // Keep initial payload if network fetch fails
                }
            }
        };
    }
</script>
@endsection
