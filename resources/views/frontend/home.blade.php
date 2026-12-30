@extends('frontend.layout')

@section('title', 'HMVE - Himpunan Mahasiswa Vokasi Elektro-Elektronika')

@php
    $hasProfile = $siteContent && ($siteContent->sejarah || $siteContent->visi || $siteContent->misi);
    $hasContact = $siteContent && ($siteContent->contact_email || $siteContent->contact_phone || $siteContent->contact_address || $siteContent->instagram_url || $siteContent->youtube_url || $siteContent->tiktok_url);
    $showJoin = $siteContent?->show_join_menu;
    $units = $biros->concat($divisis);
@endphp

@section('navigation')
    @include('frontend.navigation')
@endsection

@section('content')
    <section class="site-frame site-hero relative isolate overflow-hidden rounded-[1.6rem] bg-hmve text-white lg:rounded-[2.25rem]">
        @if($siteContent?->hero_image)
            <img src="{{ asset($siteContent->hero_image) }}" alt="Foto bersama anggota HMVE" fetchpriority="high" class="hero-photo -z-20 w-full object-cover">
        @else
            <div class="circuit-pattern absolute inset-0 -z-20" aria-hidden="true"></div>
        @endif
        <div class="hero-copy">
            <h1 class="hero-title">HMVE</h1>
            <p class="hero-subtitle">
                Himpunan Mahasiswa Vokasi <span class="whitespace-nowrap">Elektro-Elektronika</span><br>
                Universitas Negeri Yogyakarta
            </p>
            <div class="hero-actions mt-5 flex flex-wrap items-center gap-2 sm:mt-8 sm:gap-3">
                @if($showJoin)
                    <a href="{{ route('join') }}" class="site-button bg-accent text-forest hover:bg-white">
                        <span>Bergabung<span class="max-sm:sr-only"> dengan HMVE</span></span> <x-hmve-icon name="up-right" class="size-4" />
                    </a>
                @endif
                <a href="{{ $hasProfile ? '#tentang' : '#struktur' }}" @class([
                    'site-button',
                    'border border-white/75 bg-black/15 text-white backdrop-blur-sm hover:bg-white hover:text-forest' => $showJoin,
                    'bg-accent text-forest hover:bg-white' => ! $showJoin,
                ])>
                    {{ $hasProfile ? 'Tentang HMVE' : 'Lihat Struktur' }} <x-hmve-icon name="down" class="size-4" />
                </a>
            </div>
        </div>
    </section>

    @if($hasProfile)
        <section id="tentang" @class([
            'site-content site-spacing grid items-start gap-9',
            'lg:grid-cols-[1fr_1.05fr] lg:gap-[8%]' => $siteContent->visi || $siteContent->misi,
            'max-w-3xl' => ! $siteContent->visi && ! $siteContent->misi,
        ])>
            <div data-reveal>
                <p class="section-label">Profil Himpunan</p>
                <h2 class="section-title">Mengenal Kabinet <span class="text-brand-ink">Sinergi Karsa</span></h2>
                @if($siteContent->sejarah)
                    <p class="mt-5 leading-relaxed whitespace-pre-line text-muted">{{ $siteContent->sejarah }}</p>
                @endif
                <div class="mt-5 flex flex-wrap gap-2 text-brand-ink empty:hidden"><x-hmve-socials :content="$siteContent" /></div>
                @if($units->isNotEmpty() || $pimpinans->isNotEmpty())
                    <dl class="mt-6 flex flex-wrap justify-around gap-y-5 border-t border-line pt-5 sm:mt-9 sm:justify-start sm:gap-x-14 sm:pt-7">
                        @foreach([['Biro', 'units', $biros], ['Divisi', 'structure', $divisis], ['Pimpinan', 'people', $pimpinans]] as [$label, $icon, $records])
                            @if($records->isNotEmpty())
                                <div class="flex flex-col items-center gap-1">
                                    <dt class="text-sm font-medium text-muted">{{ $label }}</dt>
                                    <dd class="order-first flex flex-col items-center gap-2 text-3xl font-bold">
                                        <span class="grid size-11 place-items-center rounded-full bg-hmve text-white"><x-hmve-icon :name="$icon" /></span>
                                        {{ $records->count() }}
                                    </dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                @endif
            </div>
            @if($siteContent->visi || $siteContent->misi)
                <div class="grid gap-4" data-reveal-group>
                    @if($siteContent->visi)
                        <div data-reveal class="profile-card bg-hmve text-white">
                            <span class="profile-icon bg-accent text-forest"><x-hmve-icon name="eye" class="size-7" /></span>
                            <div>
                                <h3 class="text-xl font-bold tracking-tight sm:text-2xl">Visi</h3>
                                <p class="mt-2 leading-relaxed whitespace-pre-line">{{ $siteContent->visi }}</p>
                            </div>
                        </div>
                    @endif
                    @if($siteContent->misi)
                        <div data-reveal class="profile-card bg-mint">
                            <span class="profile-icon bg-page text-brand-ink"><x-hmve-icon name="target" class="size-7" /></span>
                            <div>
                                <h3 class="text-xl font-bold tracking-tight sm:text-2xl">Misi</h3>
                                <ol class="mt-3 grid list-decimal gap-3 pl-4 text-sm leading-relaxed text-muted marker:font-bold marker:text-brand-ink sm:text-[0.9375rem]">
                                    @foreach(preg_split('/\R+/', trim($siteContent->misi)) as $misiItem)
                                        <li class="pl-1">{{ preg_replace('/^\d+[.)]\s*/', '', $misiItem) }}</li>
                                    @endforeach
                                </ol>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </section>
    @endif

    @if($publications->isNotEmpty())
        <section id="publikasi" class="site-frame site-spacing rounded-[1.75rem] bg-mint py-10 lg:py-16">
            <div class="site-content">
                <div data-reveal>
                    <p class="section-label">Publikasi</p>
                    <h2 class="section-title">Kabar, Kegiatan & Karya</h2>
                </div>
                <div class="mt-8 grid gap-5 md:grid-flow-col md:auto-cols-fr" data-reveal-group>
                    @foreach($publications as $publication)
                        <a data-reveal href="{{ route('publication.detail', $publication->id) }}" aria-label="Baca {{ $publication->judul }}"
                           class="publication group relative isolate flex min-h-85 flex-col justify-between gap-20 overflow-hidden rounded-3xl bg-forest p-6 text-white lg:min-h-100 lg:p-8">
                            @if($publication->image_url)
                                <img src="{{ asset($publication->image_url) }}" alt="{{ $publication->judul }}" loading="lazy"
                                     class="absolute inset-0 -z-20 size-full object-cover transition-transform duration-700 group-hover:scale-105">
                            @else
                                <div class="circuit-pattern absolute inset-0 -z-20" aria-hidden="true"></div>
                            @endif
                            <div class="flex items-center justify-between gap-3">
                                <span class="rounded-full bg-accent px-4 py-2 text-xs font-bold text-forest">{{ $publication->kategori }}</span>
                                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-forest/65 transition-colors group-hover:bg-accent group-hover:text-forest">
                                    <x-hmve-icon name="up-right" />
                                </span>
                            </div>
                            <div>
                                @if($publication->tanggal)
                                    <time datetime="{{ $publication->tanggal->format('Y-m-d') }}" class="mb-2 flex items-center gap-2 text-sm">
                                        <x-hmve-icon name="calendar" class="size-4" />
                                        {{ $publication->tanggal->locale('id')->translatedFormat('d F Y') }}
                                    </time>
                                @endif
                                <h3 class="text-2xl font-bold tracking-tight md:text-3xl">{{ $publication->judul }}</h3>
                                <p class="mt-2 line-clamp-4 leading-relaxed whitespace-pre-line">{{ $publication->deskripsi }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section id="struktur" class="site-content site-spacing">
        <div data-reveal>
            <p class="section-label">Kepengurusan</p>
            <h2 class="section-title">Struktur Organisasi</h2>
        </div>
        <div class="mt-6 grid gap-6 sm:mt-8 sm:grid-cols-3 sm:gap-8">
            <div>
                <h3 class="mb-5 text-xl font-bold tracking-tight text-brand-ink">Pembina</h3>
                @forelse($pembinas->take(1) as $pembina)
                    <x-hmve-person :person="$pembina" data-reveal />
                @empty
                    <p class="text-muted">Belum ada data pembina.</p>
                @endforelse
            </div>
            <div class="sm:col-span-2">
                <h3 class="mb-5 text-xl font-bold tracking-tight text-brand-ink">Ketua & Wakil Himpunan</h3>
                <div class="grid gap-4 sm:grid-cols-2 sm:gap-8" data-reveal-group>
                    @forelse($pimpinans as $pimpinan)
                        <x-hmve-person :person="$pimpinan" data-reveal />
                    @empty
                        <p class="text-muted">Belum ada data pimpinan.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    <section id="unit" class="site-content site-spacing" data-unit-gallery aria-label="Biro dan Divisi">
        <div class="mb-7 flex items-end justify-between gap-4" data-reveal>
            <div>
                <p class="section-label">Unit HMVE</p>
                <h2 class="section-title">Biro & Divisi</h2>
            </div>
            <div class="flex shrink-0 gap-2" data-unit-controls hidden>
                <button type="button" class="gallery-button" aria-controls="unit-list" aria-label="Unit sebelumnya">
                    <x-hmve-icon name="left" />
                </button>
                <button type="button" class="gallery-button" aria-controls="unit-list" aria-label="Unit berikutnya">
                    <x-hmve-icon name="right" />
                </button>
            </div>
        </div>
        @if($units->isNotEmpty())
            <div id="unit-list" class="unit-list">
                @foreach($units as $unit)
                    <a href="{{ route('unit.detail', $unit->slug) }}" class="group flex min-w-0 snap-start flex-col rounded-3xl border border-line p-6 transition hover:border-brand-ink hover:bg-mint sm:p-7">
                        <div class="flex items-center justify-between gap-3">
                            <span class="rounded-full bg-mint px-4 py-1.5 text-sm font-semibold text-brand-ink group-hover:bg-page">{{ $unit->kategori }}</span>
                            <span class="grid size-10 place-items-center rounded-full bg-hmve text-white transition group-hover:bg-accent group-hover:text-forest">
                                <x-hmve-icon name="up-right" />
                            </span>
                        </div>
                        <h3 class="mt-5 text-2xl font-bold tracking-tight">{{ $unit->nama }}</h3>
                        <p class="mt-3 mb-5 line-clamp-4 text-sm leading-relaxed text-muted">{{ $unit->deskripsi }}</p>
                        @if($unitLeaders->get($unit->id)?->isNotEmpty())
                            <div class="mb-5 grid gap-4 border-t border-line pt-5">
                                @foreach($unitLeaders->get($unit->id) as $leader)
                                    <x-hmve-person :person="$leader" compact />
                                @endforeach
                            </div>
                        @endif
                        <span class="mt-auto flex items-center gap-2 text-sm font-bold text-brand-ink">Lihat Anggota <x-hmve-icon name="right" class="size-4" /></span>
                    </a>
                @endforeach
            </div>
        @else
            <p class="text-muted">Belum ada Biro atau Divisi.</p>
        @endif
    </section>

    <section id="arsip-kabinet" class="site-frame site-spacing rounded-[1.75rem] bg-mint py-10 lg:py-16" aria-labelledby="judul-arsip">
        <div class="site-content">
            <div data-reveal>
                <p class="section-label">Riwayat Kepengurusan</p>
                <h2 id="judul-arsip" class="section-title">Arsip Kabinet</h2>
            </div>
            <div class="mt-6 grid gap-4" data-reveal-group>
                @forelse($cabinets as $cabinet)
                    <a href="{{ route('cabinet.detail', $cabinet['periode']) }}" data-reveal
                       class="group flex min-w-0 flex-col gap-5 rounded-3xl border border-line bg-page p-4 transition-colors hover:border-brand-ink sm:flex-row sm:items-center sm:gap-7 sm:p-5">
                        @if(!empty($cabinet['foto']))
                            <img src="{{ asset($cabinet['foto']) }}" alt="" loading="lazy" class="aspect-video w-full shrink-0 rounded-2xl bg-mint object-contain sm:w-44 lg:w-60">
                        @else
                            <span class="circuit-pattern hidden aspect-video w-44 shrink-0 place-items-center rounded-2xl text-white sm:grid lg:w-60">
                                <x-hmve-icon name="people" class="size-12" />
                            </span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <span class="inline-block rounded-full bg-accent px-3 py-1 text-xs font-bold text-forest">Periode {{ $cabinet['periode'] }}</span>
                            <h3 class="mt-3 text-2xl font-bold tracking-tight lg:text-3xl">{{ $cabinet['nama'] }}</h3>
                            @if(!empty($cabinet['ketua']))
                                <p class="mt-2 text-sm text-muted">Ketua Himpunan · {{ $cabinet['ketua'] }}</p>
                            @endif
                        </div>
                        <span class="flex items-center gap-2 text-sm font-bold text-brand-ink sm:pr-3">
                            Lihat kabinet <x-hmve-icon name="right" class="size-4 transition-transform group-hover:translate-x-1" />
                        </span>
                    </a>
                @empty
                    <p class="text-muted">Belum ada arsip kabinet yang diterbitkan.</p>
                @endforelse
            </div>
        </div>
    </section>
@endsection

@section('footer')
    <footer id="kontak" class="site-frame site-spacing mb-5 rounded-[1.75rem] bg-forest text-white">
        <div class="site-content">
            <div class="grid grid-cols-2 gap-x-4 gap-y-7 py-8 text-sm leading-relaxed sm:gap-9 sm:py-12 lg:grid-cols-[1.4fr_1fr_1fr_1.25fr] lg:py-16">
                <div class="max-sm:col-span-full">
                    <x-hmve-brand />
                    <p class="mt-4 max-w-72 text-white/85">{{ \Illuminate\Support\Str::limit($siteContent?->sejarah ?: 'Himpunan Mahasiswa Vokasi Elektro-Elektronika Universitas Negeri Yogyakarta.', 180) }}</p>
                    <div class="mt-5 flex flex-wrap gap-2 empty:hidden"><x-hmve-socials :content="$siteContent" /></div>
                </div>
                <div>
                    <h2 class="mb-4 text-lg font-bold text-accent">Informasi</h2>
                    <ul class="grid gap-3">
                        <li><a href="#top">Beranda</a></li>
                        @if($hasProfile)
                            <li><a href="#tentang">Profil HMVE</a></li>
                        @endif
                        @if($publications->isNotEmpty())
                            <li><a href="#publikasi">Kabar & Kegiatan</a></li>
                        @endif
                        <li><a href="#struktur">Struktur Organisasi</a></li>
                    </ul>
                </div>
                <div>
                    <h2 class="mb-4 text-lg font-bold text-accent">Tautan HMVE</h2>
                    <ul class="grid gap-3">
                        <li><a href="#struktur">Pembina & Pimpinan</a></li>
                        <li><a href="#unit">Biro & Divisi</a></li>
                        <li><a href="#arsip-kabinet">Arsip Kabinet</a></li>
                        @if($showJoin)
                            <li><a href="{{ route('join') }}">Bergabung dengan HMVE</a></li>
                        @endif
                    </ul>
                </div>
                <div class="max-sm:col-span-full">
                    <h2 class="mb-4 text-lg font-bold text-accent">Hubungi Kami</h2>
                    <ul class="grid gap-3">
                        @if($siteContent?->contact_email)
                            <li><a href="mailto:{{ $siteContent->contact_email }}">{{ $siteContent->contact_email }}</a></li>
                        @endif
                        @if($siteContent?->contact_phone)
                            <li><a href="tel:{{ $siteContent->contact_phone }}">{{ $siteContent->contact_phone }}</a></li>
                        @endif
                        @if($siteContent?->contact_address)
                            <li class="whitespace-pre-line">{{ $siteContent->contact_address }}</li>
                        @endif
                        @if(!$siteContent?->contact_email && !$siteContent?->contact_phone && !$siteContent?->contact_address)
                            <li>Kontak belum tersedia.</li>
                        @endif
                    </ul>
                </div>
            </div>
            <div class="flex items-center justify-between gap-5 border-t border-white/20 py-6 text-xs sm:text-sm">
                <x-hmve-credit class="text-accent" />
                <a href="#top" aria-label="Kembali ke atas" class="grid size-11 shrink-0 place-items-center rounded-full bg-accent text-forest hover:bg-white">
                    <x-hmve-icon name="down" class="rotate-180" />
                </a>
            </div>
        </div>
    </footer>
@endsection
