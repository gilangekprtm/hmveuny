@props(['person', 'compact' => false, 'description' => false, 'fullPhoto' => false])

<div {{ $attributes->class(['flex items-center gap-3' => $compact, 'min-w-0 max-sm:flex max-sm:items-center max-sm:gap-4' => ! $compact]) }}>
    <div @class([
        'grid shrink-0 place-items-center overflow-hidden bg-mint font-bold text-brand-ink',
        'size-11 rounded-full' => $compact,
        'person-portrait max-w-28 rounded-2xl sm:mb-4 sm:w-full sm:max-w-none sm:rounded-3xl' => ! $compact,
        'aspect-[3/4] w-1/3' => ! $compact && $fullPhoto && $person->image_url,
        'aspect-square w-1/4 text-3xl sm:aspect-[5/4] sm:text-4xl lg:text-6xl' => ! $compact && (! $fullPhoto || ! $person->image_url),
    ])>
        @if($person->image_url)
            <img src="{{ asset($person->image_url) }}" alt="{{ $person->nama }}" loading="lazy"
                 class="size-full {{ $fullPhoto ? 'object-contain p-1.5 sm:p-3' : 'object-cover object-top' }}">
        @else
            <span aria-hidden="true">{{ mb_strtoupper(mb_substr($person->nama, 0, 1)) }}</span>
        @endif
    </div>
    <div class="min-w-0 wrap-anywhere">
        <p class="font-bold tracking-tight {{ $compact ? 'text-sm' : 'text-lg lg:text-xl' }}">{{ $person->nama }}</p>
        <p class="mt-1 font-semibold text-brand-ink {{ $compact ? 'text-xs' : 'text-sm' }}">{{ $person->posisi ?? $person->jabatan }}</p>
        @if($person->prodi ?? null)
            <p class="mt-1 text-sm text-muted">{{ $person->prodi }}</p>
        @endif
        @if($description && $person->deskripsi)
            <p class="mt-3 text-sm leading-relaxed whitespace-pre-line text-muted">{{ $person->deskripsi }}</p>
        @endif
    </div>
</div>
