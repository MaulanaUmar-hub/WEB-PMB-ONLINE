{{-- Input kata sandi dengan tombol lihat/sembunyikan. Variabel: $id, $name, $label, $placeholder, $autocomplete. --}}
<div class="auth-field">
    <label for="{{ $id }}">{{ $label }} <span class="auth-required">*</span></label>
    <div class="auth-password">
        <input id="{{ $id }}" type="password" name="{{ $name }}" placeholder="{{ $placeholder }}"
               autocomplete="{{ $autocomplete }}" required @class(['is-invalid' => $errors->has($name)])>
        <button type="button" data-toggle-password="{{ $id }}" aria-label="Tampilkan {{ strtolower($label) }}" aria-pressed="false">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
                <path class="auth-password__slash" d="M4 4l16 16"/>
            </svg>
        </button>
    </div>
    @error($name)
        <p class="auth-error" role="alert">{{ $message }}</p>
    @enderror
</div>
