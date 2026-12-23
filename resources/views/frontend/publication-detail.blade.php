@extends('frontend.layout')

@section('title', $publication->judul.' - HMVE')

@section('navigation')
    <x-hmve-theme-toggle />
    <a href="{{ route('home') }}#publikasi" class="site-button bg-hmve text-white hover:bg-forest">
        <x-hmve-icon name="left" /> Publikasi
    </a>
@endsection

@section('content')
    <article class="site-content max-w-5xl pt-8 pb-12 sm:pt-12">
        <header>
            <div class="flex flex-wrap items-center gap-4">
                <span class="rounded-full bg-accent px-4 py-2 text-xs font-bold text-forest">{{ $publication->kategori }}</span>
                @if($publication->tanggal)
                    <time datetime="{{ $publication->tanggal->format('Y-m-d') }}" class="flex items-center gap-2 text-sm font-medium text-muted">
                        <x-hmve-icon name="calendar" class="size-4" />
                        {{ $publication->tanggal->locale('id')->translatedFormat('d F Y') }}
                    </time>
                @endif
            </div>
            <h1 class="mt-5 text-4xl leading-tight font-bold tracking-tight text-balance sm:text-6xl">{{ $publication->judul }}</h1>
            @if(!empty($publication->dokumentasi))
                <a href="#dokumentasi" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-brand-ink hover:underline">
                    Lihat dokumentasi <x-hmve-icon name="down" class="size-4" />
                </a>
            @endif
        </header>

        @if($publication->image_url)
            <img src="{{ asset($publication->image_url) }}" alt="Sampul {{ $publication->judul }}"
                 class="mt-7 max-h-[34rem] w-full rounded-3xl bg-mint object-contain" fetchpriority="high">
        @endif

        <div class="mx-auto mt-8 max-w-3xl space-y-5 text-base leading-relaxed sm:text-lg sm:leading-loose">
            <p class="whitespace-pre-line {{ filled($publication->detail ?? null) ? 'text-lg font-semibold sm:text-xl' : '' }}">{{ $publication->deskripsi }}</p>
            @if(filled($publication->detail ?? null))
                <p class="whitespace-pre-line">{{ $publication->detail }}</p>
            @endif
        </div>

        @if(!empty($publication->dokumentasi))
            <section id="dokumentasi" class="mt-12 border-t border-line pt-8" aria-labelledby="judul-dokumentasi" data-photo-gallery>
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <h2 id="judul-dokumentasi" class="text-3xl font-bold tracking-tight">Dokumentasi</h2>
                    <span class="text-sm font-semibold text-brand-ink">{{ count($publication->dokumentasi) }} foto</span>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-3">
                    @foreach($publication->dokumentasi as $photo)
                        <a href="{{ asset($photo) }}" class="group relative grid aspect-[4/3] place-items-center rounded-2xl bg-mint p-2" data-gallery-photo>
                            <img src="{{ asset($photo) }}" alt="Dokumentasi {{ $publication->judul }} {{ $loop->iteration }}"
                                 class="absolute inset-0 size-full object-contain p-2" loading="lazy">
                            <span class="absolute right-2 bottom-2 grid size-8 place-items-center rounded-full bg-forest/80 text-white group-hover:bg-accent group-hover:text-forest">
                                <x-hmve-icon name="expand" class="size-4" />
                            </span>
                        </a>
                    @endforeach
                </div>
                <dialog aria-label="Dokumentasi {{ $publication->judul }}" class="m-auto w-[94vw] max-w-5xl rounded-3xl bg-page p-3 text-ink backdrop:bg-black/85 sm:p-5">
                    <img alt="" class="max-h-[calc(100dvh-8rem)] w-full rounded-xl bg-mint object-contain">
                    <div class="mt-3 flex items-center gap-2">
                        @if(count($publication->dokumentasi) > 1)
                            <button type="button" class="gallery-button" aria-label="Foto sebelumnya" data-previous><x-hmve-icon name="left" /></button>
                            <button type="button" class="gallery-button" aria-label="Foto berikutnya" data-next><x-hmve-icon name="right" /></button>
                        @endif
                        <span class="text-sm font-semibold tabular-nums" aria-live="polite" data-position></span>
                        <form method="dialog" class="ml-auto">
                            <button class="site-button cursor-pointer bg-hmve text-white" autofocus>Tutup</button>
                        </form>
                    </div>
                </dialog>
            </section>
        @endif
    </article>
@endsection
