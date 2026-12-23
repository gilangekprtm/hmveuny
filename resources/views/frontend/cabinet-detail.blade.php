@extends('frontend.layout')

@section('title', $cabinet['nama'].' · '.$cabinet['periode'].' - HMVE')

@section('navigation')
    <x-hmve-theme-toggle />
    <a href="{{ route('home') }}#arsip-kabinet" class="site-button bg-hmve text-white hover:bg-forest">
        <x-hmve-icon name="left" /> <span>Arsip<span class="max-sm:sr-only"> Kabinet</span></span>
    </a>
@endsection

@section('content')
    <article class="site-content max-w-5xl pt-8 pb-12 sm:pt-12">
        <header>
            <p class="section-label">Periode {{ $cabinet['periode'] }}</p>
            <h1 class="text-4xl leading-tight font-bold tracking-tight text-balance sm:text-6xl">{{ $cabinet['nama'] }}</h1>
            @if(!empty($cabinet['foto']))
                <img src="{{ asset($cabinet['foto']) }}" alt="Foto bersama {{ $cabinet['nama'] }}"
                     class="mt-7 max-h-[36rem] w-full rounded-3xl bg-mint object-contain" fetchpriority="high">
            @endif
            @if(!empty($cabinet['deskripsi']))
                <p class="mt-6 max-w-3xl leading-relaxed whitespace-pre-line sm:text-lg">{{ $cabinet['deskripsi'] }}</p>
            @endif
        </header>

        <dl class="mt-8 grid gap-4 empty:hidden sm:grid-cols-[repeat(auto-fit,minmax(14rem,1fr))]">
            @foreach(['pembina' => 'Pembina', 'ketua' => 'Ketua Himpunan', 'wakil' => 'Wakil Ketua Himpunan'] as $key => $role)
                @if(!empty($cabinet[$key]))
                    <div class="rounded-2xl bg-mint p-6">
                        <dt class="text-sm font-semibold text-brand-ink">{{ $role }}</dt>
                        <dd class="mt-2 text-xl font-bold tracking-tight whitespace-pre-line">{{ $cabinet[$key] }}</dd>
                    </div>
                @endif
            @endforeach
        </dl>

        @foreach(['visi' => 'Visi', 'misi' => 'Misi'] as $key => $title)
            @if(!empty($cabinet[$key]))
                <section class="mt-9">
                    <h2 class="section-label">{{ $title }}</h2>
                    <p class="max-w-3xl leading-relaxed whitespace-pre-line">{{ $cabinet[$key] }}</p>
                </section>
            @endif
        @endforeach

        @if(!empty($cabinet['pengurus']))
            <section class="mt-12 border-t border-line pt-8">
                <h2 class="mb-6 text-3xl font-bold tracking-tight">Biro & Divisi</h2>
                <div class="grid gap-4 sm:grid-cols-2 sm:items-start">
                    @foreach($cabinet['pengurus'] as $group)
                        <details class="group rounded-2xl border border-line open:bg-mint" @if($loop->first) open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-2xl p-5 text-lg font-bold">
                                {{ $group['unit'] }}
                                <x-hmve-icon name="chevron" class="text-brand-ink group-open:rotate-180" />
                            </summary>
                            <p class="px-5 pb-5 leading-loose whitespace-pre-line text-muted">{{ $group['anggota'] }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
        @endif
    </article>
@endsection
