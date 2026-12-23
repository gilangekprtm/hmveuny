@extends('frontend.layout')

@section('title', 'Bergabung dengan HMVE')

@section('content')
    <section class="site-frame relative isolate flex min-h-[72svh] items-center overflow-hidden rounded-[1.75rem] bg-hmve py-14 text-white">
        @if($siteContent?->hero_image)
            <img src="{{ asset($siteContent->hero_image) }}" alt="Foto bersama anggota HMVE" class="absolute inset-0 -z-20 size-full object-cover">
        @else
            <div class="circuit-pattern absolute inset-0 -z-20" aria-hidden="true"></div>
        @endif
        <div class="absolute inset-0 -z-10 bg-forest/75"></div>
        <div class="hero-copy mx-auto flex w-[88%] max-w-3xl flex-col items-center text-center">
            <p class="text-sm font-semibold tracking-wider text-accent">Himpunan Mahasiswa Vokasi <span class="whitespace-nowrap">Elektro-Elektronika</span></p>
            <h1 class="mt-5 text-4xl font-bold tracking-tight text-balance sm:text-6xl">{{ $siteContent?->join_title ?: 'Bergabung dengan HMVE' }}</h1>
            <p class="mt-6 max-w-2xl leading-relaxed whitespace-pre-line sm:text-lg">{{ $siteContent?->join_description ?: 'Tertarik belajar, berkarya, dan berkembang bersama mahasiswa elektro-elektronika? Hubungi HMVE untuk mendapatkan informasi pendaftaran anggota.' }}</p>

            @if($siteContent?->join_url)
                <a href="{{ $siteContent->join_url }}" target="_blank" rel="noopener noreferrer" class="site-button mt-8 bg-accent text-forest hover:bg-white">
                    {{ $siteContent->join_label ?: 'Daftar Sekarang' }} <x-hmve-icon name="up-right" />
                </a>
            @elseif($siteContent?->contact_email)
                <a href="mailto:{{ $siteContent->contact_email }}?subject={{ rawurlencode('Informasi pendaftaran anggota HMVE') }}" class="site-button mt-8 bg-accent text-forest hover:bg-white">
                    Hubungi HMVE <x-hmve-icon name="up-right" />
                </a>
            @else
                <p class="mt-8 text-sm">Informasi pendaftaran dapat diperoleh melalui kanal media sosial HMVE.</p>
            @endif

            <div class="mt-10 flex flex-wrap justify-center gap-3 empty:hidden"><x-hmve-socials :content="$siteContent" labels /></div>
        </div>
    </section>
@endsection
