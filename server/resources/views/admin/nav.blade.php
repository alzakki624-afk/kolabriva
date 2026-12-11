@foreach($sections as $key => [$label, $url, $path])
    <a href="{{ $url }}" @if($section === $key) aria-current="page" @endif><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $path }}"/></svg><span>{{ $label }}</span></a>
@endforeach
