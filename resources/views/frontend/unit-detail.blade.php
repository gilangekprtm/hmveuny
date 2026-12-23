@extends('frontend.layout')

@section('title', 'Anggota '.$unit->nama.' - HMVE')

@section('navigation')
    <x-hmve-theme-toggle />
    <a href="{{ route('home') }}#struktur" class="site-button bg-hmve text-white hover:bg-forest">
        <x-hmve-icon name="left" /> Struktur
    </a>
@endsection

@section('content')
    <header class="site-frame relative isolate overflow-hidden rounded-[1.75rem] bg-hmve py-12 text-white lg:py-20">
        <div class="circuit-pattern absolute inset-0 -z-20" aria-hidden="true"></div>
        <div class="absolute inset-0 -z-10 bg-linear-to-r from-forest to-hmve/15"></div>
        <div class="site-content">
            <p class="font-semibold tracking-wide text-accent">{{ $unit->kategori }} HMVE</p>
            <h1 class="mt-3 text-4xl font-bold tracking-tight sm:text-6xl">{{ $unit->nama }}</h1>
            <p class="mt-5 max-w-3xl leading-relaxed whitespace-pre-line">{{ $unit->deskripsi }}</p>
        </div>
    </header>
    <section class="site-content site-spacing" aria-label="Foto bersama {{ $unit->nama }}" data-reveal>
        @if($unit->foto_bersama)
            <img src="{{ asset($unit->foto_bersama) }}" alt="Foto bersama {{ $unit->nama }}" class="max-h-[38rem] w-full rounded-3xl bg-mint object-contain">
        @else
            <p class="rounded-3xl bg-mint p-6 text-center text-muted">Foto bersama {{ $unit->nama }} belum tersedia</p>
        @endif
    </section>

    <div class="site-content site-spacing mb-16">
        <p class="section-label">Pengurus dan Anggota</p>
        <h2 class="section-title">Kepala & Wakil Kepala</h2>
        <div class="mt-7 grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
            @forelse($kepala->concat($wakil) as $member)
                <x-hmve-person :person="$member" :full-photo="$unit->kategori === 'Biro'" data-reveal />
            @empty
                <p class="col-span-full text-muted">Data kepala dan wakil belum tersedia.</p>
            @endforelse
        </div>

        <h2 class="section-title mt-14">Staff</h2>
        <div class="mt-7 grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
            @forelse($staff as $member)
                <x-hmve-person :person="$member" :full-photo="$unit->kategori === 'Biro'" description data-reveal />
            @empty
                <p class="col-span-full text-muted">Belum ada staff terdaftar untuk unit ini.</p>
            @endforelse
        </div>
    </div>
@endsection
