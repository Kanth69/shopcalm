<div class="text-center p-4 py-5">
    @if(!empty($sticker))
        <img src="{{ $sticker }}"
             alt="{{ $title }}"
             class="mx-auto d-block mb-3"
             style="width: clamp(135px, 20vw, 175px); max-width: 100%; height: auto; filter: drop-shadow(0 8px 16px rgba(15, 23, 42, 0.08));">
    @else
        <i class="bi {{ $icon }} display-4 text-muted"></i>
    @endif
    <h5 class="mt-2 fw-bold text-dark">{{ $title }}</h5>
    <p class="text-muted small mx-auto mb-3" style="max-width: 340px;">{{ $message }}</p>
    @if(isset($button_text) && isset($button_url))
        <a href="{{ $button_url }}" class="btn btn-dark rounded-3 px-4 py-2 fw-semibold">{{ $button_text }}</a>
    @endif
</div>
