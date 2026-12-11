<div class="pub-field">
    <label for="auth-{{ $name }}">{{ $label }}</label>
    <div class="pub-field-control">
        <input id="auth-{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}"
            @isset($min) minlength="{{ $min }}" @endisset
            @isset($max) maxlength="{{ $max }}" @endisset
            @if($type === 'email') autocapitalize="none" spellcheck="false" @endif
            @isset($placeholder) placeholder="{{ $placeholder }}" @endisset
            @isset($value) value="{{ $value }}" @endisset
            aria-describedby="error-{{ $name }}{{ !empty($help) ? ' hint-'.$name : '' }}" required>
        @if($type === 'password')
            <button class="pub-eye" type="button" aria-controls="auth-{{ $name }}" aria-pressed="false" aria-label="Tampilkan {{ strtolower($label) }}" data-eye>
                <svg width="19" height="19" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path d="M2 12s3.7-6.5 10-6.5S22 12 22 12s-3.7 6.5-10 6.5S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="pub-eye-slash" d="m3 3 18 18"/></svg>
            </button>
        @endif
    </div>
    @if(!empty($help))<small id="hint-{{ $name }}">{{ $help }}</small>@endif
    <span class="pub-field-error" id="error-{{ $name }}" hidden></span>
</div>
