{{-- Tab Masuk | Daftar. $aktif: 'masuk' atau 'daftar'. --}}
<div class="bb-auth-tabs" role="tablist">
    <a href="{{ route('customer.login') }}" role="tab" @class(['active' => $aktif === 'masuk']) aria-selected="{{ $aktif === 'masuk' ? 'true' : 'false' }}">Masuk</a>
    <a href="{{ route('customer.register') }}" role="tab" @class(['active' => $aktif === 'daftar']) aria-selected="{{ $aktif === 'daftar' ? 'true' : 'false' }}">Daftar</a>
</div>
