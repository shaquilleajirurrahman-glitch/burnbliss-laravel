{{-- Kolom password dengan tombol tampil/sembunyi. Variabel: $name, $id, $placeholder, $autocomplete, $invalid. --}}
<div class="bb-pass">
    <input type="password" id="{{ $id }}" name="{{ $name }}" class="bb-field @if ($invalid ?? false) is-invalid @endif"
           placeholder="{{ $placeholder }}" autocomplete="{{ $autocomplete }}" required>
    <button type="button" class="bb-pass-toggle js-pass-toggle" aria-label="Tampilkan password" aria-pressed="false">
        <i class="bi bi-eye-slash" aria-hidden="true"></i>
    </button>
</div>
