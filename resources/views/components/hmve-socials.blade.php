@props(['content', 'labels' => false])

@foreach(['Instagram' => $content?->instagram_url, 'YouTube' => $content?->youtube_url, 'TikTok' => $content?->tiktok_url] as $platform => $url)
    @if($url)
        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="HMVE di {{ $platform }}"
           class="inline-flex min-h-10 min-w-10 items-center justify-center gap-2 rounded-full border border-current/20 text-sm font-semibold transition hover:bg-accent hover:text-forest {{ $labels ? 'px-4' : '' }}">
            <x-hmve-icon :name="$platform" />
            @if($labels) {{ $platform }} @endif
        </a>
    @endif
@endforeach
