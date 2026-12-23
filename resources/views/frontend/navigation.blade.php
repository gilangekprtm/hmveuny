<div class="hidden items-center gap-4 text-sm font-semibold lg:flex xl:gap-9">
    <a href="#top" class="nav-home text-brand-ink" aria-current="page">Beranda</a>
    @if($hasProfile)
        <a href="#tentang" class="hover:text-brand-ink">Tentang</a>
    @endif
    <details class="group relative" data-nav-menu>
        <summary class="flex cursor-pointer list-none items-center gap-1 hover:text-brand-ink">
            Struktur <x-hmve-icon name="chevron" class="size-4 transition-transform group-open:rotate-180" />
        </summary>
        <div data-menu-panel class="nav-panel left-0 w-72">
            <a href="#struktur">Ringkasan Struktur</a>
            <a href="#arsip-kabinet">Arsip Kabinet</a>
            @foreach(['Biro' => $biros, 'Divisi' => $divisis] as $group => $items)
                @if($items->isNotEmpty())
                    <p class="nav-group">{{ $group }}</p>
                    @foreach($items as $item)
                        <a href="{{ route('unit.detail', $item->slug) }}">{{ $item->nama }}</a>
                    @endforeach
                @endif
            @endforeach
            @if($units->isEmpty())
                <p class="p-3 text-muted">Belum ada Biro atau Divisi.</p>
            @endif
        </div>
    </details>
    @if($publications->isNotEmpty())
        <a href="#publikasi" class="hover:text-brand-ink">Kegiatan</a>
    @endif
    @if($hasContact && $showJoin)
        <a href="#kontak" class="hover:text-brand-ink">Kontak</a>
    @endif
</div>

<div class="flex items-center gap-2 max-[22rem]:gap-1 sm:gap-3 xl:gap-5">
    @if($units->isNotEmpty())
        <search class="relative hidden lg:w-53 xl:w-72" data-unit-search>
            <label class="flex items-center gap-2 rounded-full bg-field px-4 py-3 text-muted focus-within:ring-2 focus-within:ring-brand-ink xl:gap-3 xl:px-5">
                <input type="search" placeholder="Cari biro atau divisi..." class="w-full min-w-0 text-sm focus:outline-none"
                       aria-label="Cari biro atau divisi" aria-controls="hasil-unit" autocomplete="off">
                <x-hmve-icon name="search" class="size-4.5" />
            </label>
            <div id="hasil-unit" class="nav-panel right-0 w-full" hidden>
                @foreach($units as $unit)
                    <a href="{{ route('unit.detail', $unit->slug) }}">{{ $unit->kategori }} {{ $unit->nama }}</a>
                @endforeach
                <p class="p-3 text-sm text-muted" role="status" hidden>Unit tidak ditemukan.</p>
            </div>
        </search>
    @endif

    <x-hmve-theme-toggle />

    @if($showJoin)
        <a class="site-button bg-hmve text-white hover:bg-forest" href="{{ route('join') }}">
            Bergabung <x-hmve-icon name="up-right" class="size-4 max-[24rem]:hidden" />
        </a>
    @elseif($hasContact)
        <a class="site-button bg-hmve text-white hover:bg-forest" href="#kontak">
            Kontak <x-hmve-icon name="down" class="size-4" />
        </a>
    @endif

    <details class="group lg:hidden" data-nav-menu>
        <summary class="grid size-11 cursor-pointer list-none place-items-center rounded-full bg-mint text-brand-ink">
            <span class="sr-only">Menu</span>
            <x-hmve-icon name="menu" class="group-open:hidden" />
            <svg class="hidden size-5 group-open:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="m5 5 14 14M19 5 5 19"/>
            </svg>
        </summary>
        <div data-menu-panel class="nav-panel right-0 mt-0 w-full sm:w-88">
            <a href="#top">Beranda</a>
            @if($hasProfile)
                <a href="#tentang">Profil HMVE</a>
            @endif
            <a href="#struktur">Struktur Organisasi</a>
            <a href="#arsip-kabinet">Arsip Kabinet</a>
            @if($publications->isNotEmpty())
                <a href="#publikasi">Kabar, Kegiatan & Karya</a>
            @endif
            @if($hasContact)
                <a href="#kontak">Kontak</a>
            @endif
            @if($showJoin)
                <a href="{{ route('join') }}">Bergabung</a>
            @endif
            @if($units->isNotEmpty())
                <p class="nav-group">Biro & Divisi</p>
                <div data-unit-search>
                    <input type="search" placeholder="Cari biro atau divisi..." class="mb-2 w-full rounded-xl bg-mint p-3 text-base"
                           aria-label="Cari biro atau divisi" aria-controls="unit-mobile" autocomplete="off" hidden>
                    <div id="unit-mobile">
                        @foreach($units as $unit)
                            <a href="{{ route('unit.detail', $unit->slug) }}">{{ $unit->kategori }} {{ $unit->nama }}</a>
                        @endforeach
                        <p class="p-3 text-sm text-muted" role="status" hidden>Unit tidak ditemukan.</p>
                    </div>
                </div>
            @endif
        </div>
    </details>
</div>
