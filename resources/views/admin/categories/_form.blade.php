{{-- Form tambah/ubah kategori. Variabel: $category (Category), $action (URL). --}}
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

<form method="POST" action="{{ $action }}" class="bb-form" novalidate>
    @csrf
    @if ($category->exists)
        @method('PUT')
    @endif

    <div class="card bb-card">
        <div class="card-body p-4">
            <h2 class="h5 mb-3">Data kategori</h2>

            <div class="mb-3">
                <label for="nama" class="form-label">Nama kategori</label>
                <input type="text" id="nama" name="nama" value="{{ old('nama', $category->nama) }}" maxlength="60"
                       class="form-control @error('nama') is-invalid @enderror" required>
                @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="slug" class="form-label">Slug (otomatis dari nama)</label>
                <input type="text" id="slug" name="slug" value="{{ old('slug', $category->slug) }}" maxlength="80" autocomplete="off"
                       class="form-control @error('slug') is-invalid @enderror">
                @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="urutan" class="form-label">Urutan tampil</label>
                <input type="number" id="urutan" name="urutan" value="{{ old('urutan', $category->urutan) }}" min="1" max="999"
                       class="form-control @error('urutan') is-invalid @enderror" required>
                @error('urutan')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="tampil_di_menu" class="form-label">Tampil di menu</label>
                <select id="tampil_di_menu" name="tampil_di_menu" class="form-select">
                    <option value="1" @selected(old('tampil_di_menu', $category->tampil_di_menu ? '1' : '0') == '1')>Ya</option>
                    <option value="0" @selected(old('tampil_di_menu', $category->tampil_di_menu ? '1' : '0') == '0')>Tidak</option>
                </select>
            </div>

            <div class="mb-3">
                <label for="aktif" class="form-label">Status</label>
                <select id="aktif" name="aktif" class="form-select">
                    <option value="1" @selected(old('aktif', $category->aktif ? '1' : '0') == '1')>Aktif</option>
                    <option value="0" @selected(old('aktif', $category->aktif ? '1' : '0') == '0')>Nonaktif</option>
                </select>
            </div>

            <p class="small text-body-secondary mb-0">Kategori yang masih punya produk tidak bisa dihapus, hanya dinonaktifkan.</p>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-3">
        <a href="{{ route('internal.categories.index') }}" class="btn btn-outline-maroon">Batal</a>
        <button type="submit" class="btn btn-maroon">{{ $category->exists ? 'Simpan Perubahan' : 'Simpan Kategori' }}</button>
    </div>
</form>
