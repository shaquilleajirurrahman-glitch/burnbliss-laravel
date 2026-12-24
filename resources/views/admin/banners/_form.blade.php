{{-- Form tambah/ubah banner Beranda. Variabel: $banner (Banner), $action (URL). --}}
@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Periksa kembali isian Anda:</strong>
        <ul class="mb-0 mt-1 small">
            @foreach (collect($errors->all())->unique()->take(6) as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="bb-form" novalidate>
    @csrf
    @if ($banner->exists)
        @method('PUT')
    @endif

    <div class="card bb-card">
        <div class="card-body p-4">
            <h2 class="h5 mb-3">Data banner</h2>

            <div class="mb-3">
                <label for="judul" class="form-label">Judul banner</label>
                <input type="text" id="judul" name="judul" value="{{ old('judul', $banner->judul) }}" maxlength="60"
                       class="form-control @error('judul') is-invalid @enderror" required>
                @error('judul')
                    <div class="invalid-feedback">{{ $message }}</div>
                @else
                    <div class="form-text">Tampil sebagai label kecil di slide dan nama tab di bawahnya, mis. "Cerita Kami".</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="judul_besar" class="form-label">Judul besar (opsional)</label>
                <input type="text" id="judul_besar" name="judul_besar" value="{{ old('judul_besar', $banner->judul_besar) }}" maxlength="100"
                       class="form-control @error('judul_besar') is-invalid @enderror">
                @error('judul_besar')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="deskripsi" class="form-label">Deskripsi (opsional)</label>
                <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="255"
                          class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $banner->deskripsi) }}</textarea>
                @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="teks_tombol" class="form-label">Teks tombol</label>
                <input type="text" id="teks_tombol" name="teks_tombol" value="{{ old('teks_tombol', $banner->teks_tombol) }}" maxlength="40"
                       class="form-control @error('teks_tombol') is-invalid @enderror" required>
                @error('teks_tombol')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="tautan" class="form-label">Tautan</label>
                <select id="tautan" name="tautan" class="form-select @error('tautan') is-invalid @enderror">
                    @foreach (\App\Models\Banner::TAUTAN as $tautan)
                        <option value="{{ $tautan }}" @selected(old('tautan', $banner->tautan) === $tautan)>{{ $tautan }}</option>
                    @endforeach
                </select>
                @error('tautan')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="urutan" class="form-label">Urutan tampil</label>
                <input type="number" id="urutan" name="urutan" value="{{ old('urutan', $banner->urutan) }}" min="1" max="999"
                       class="form-control @error('urutan') is-invalid @enderror" required>
                @error('urutan')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="mulai_tayang" class="form-label">Mulai tayang</label>
                <input type="date" id="mulai_tayang" name="mulai_tayang" value="{{ old('mulai_tayang', $banner->mulai_tayang?->toDateString()) }}"
                       class="form-control @error('mulai_tayang') is-invalid @enderror" required>
                @error('mulai_tayang')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="aktif" class="form-label">Status</label>
                <select id="aktif" name="aktif" class="form-select">
                    <option value="1" @selected(old('aktif', $banner->aktif ? '1' : '0') == '1')>Aktif</option>
                    <option value="0" @selected(old('aktif', $banner->aktif ? '1' : '0') == '0')>Nonaktif</option>
                </select>
            </div>

            <div class="mb-2">
                <label for="gambar" class="form-label">Gambar banner</label>
                @if ($banner->exists && $banner->gambar_url)
                    <div class="mb-2"><img src="{{ $banner->gambar_url }}" alt="Gambar banner saat ini" class="rounded border" style="height: 90px; width: auto;"></div>
                @endif
                <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp"
                       class="form-control @error('gambar') is-invalid @enderror">
                @error('gambar')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <p class="small text-body-secondary mb-0">JPG, PNG, atau WebP · Maks. 2 MB. Rasio 16:9 disarankan. Banner nonaktif tidak tampil di Beranda.</p>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-3">
        <a href="{{ route('internal.banners.index') }}" class="btn btn-outline-maroon">Batal</a>
        <button type="submit" class="btn btn-maroon">{{ $banner->exists ? 'Simpan Perubahan' : 'Simpan Banner' }}</button>
    </div>
</form>
