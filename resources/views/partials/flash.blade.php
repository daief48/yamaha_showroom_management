@foreach (['success' => 'success', 'error' => 'error', 'warning' => 'warning', 'info' => 'info', 'status' => 'success'] as $key => $type)
    @if (session($key) && is_string(session($key)))
        <div data-flash data-type="{{ $type }}" data-message="{{ session($key) }}" hidden></div>
    @endif
@endforeach
