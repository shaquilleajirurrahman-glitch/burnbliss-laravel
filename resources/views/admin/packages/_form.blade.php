{{-- Form tambah/ubah paket bundling. Variabel: $package (Package), $variants (varian per produk), $action (URL). --}}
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
    @if ($package->exists)
        @method('PUT')
    @endif

    <div class="card bb-card">
        <div class="card-body p-4">
            <h2 class="h5 mb-3">Data paket</h2>

            <div class="mb-3">
                <label for="nama" class="form-label">Nama paket</label>
                <input type="text" id="nama" name="nama" value="{{ old('nama', $package->nama) }}"
                       class="form-control @error('nama') is-invalid @enderror" maxlength="120" required>
                @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="deskripsi" class="form-label">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="2000"
                          class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $package->deskripsi) }}</textarea>
                @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="isi" class="form-label">Isi paket</label>
                <textarea id="isi" name="isi" rows="3" maxlength="1000"
                          class="form-control @error('isi') is-invalid @enderror" required>{{ old('isi', $package->isi) }}</textarea>
                @error('isi')
                    <div class="invalid-feedback">{{ $message }}</div>
                @else
                    <div class="form-text">Satu baris untuk satu butir isi, mis. "1 Pastry (Croissant / Pain au Chocolat / Egg Tart)".</div>
                @enderror
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="harga" class="form-label">Harga paket (Rp)</label>
                    <input type="number" id="harga" name="harga" value="{{ old('harga', $package->harga) }}" min="0" step="500"
                           class="form-control @error('harga') is-invalid @enderror" required>
                    @error('harga')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="harga_normal" class="form-label">Harga satuan / normal (Rp)</label>
                    <input type="number" id="harga_normal" name="harga_normal" value="{{ old('harga_normal', $package->harga_normal) }}" min="0" step="500"
                           class="form-control @error('harga_normal') is-invalid @enderror" required>
                    @error('harga_normal')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @else
                        <div class="form-text">Jumlah harga bila dibeli satuan. Selisihnya tampil sebagai "Hemat".</div>
                    @enderror
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="badge" class="form-label">Label (opsional)</label>
                    <input type="text" id="badge" name="badge" value="{{ old('badge', $package->badge) }}"
                           class="form-control @error('badge') is-invalid @enderror" maxlength="30" placeholder="mis. Paling laris">
                    @error('badge')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @else
                        <div class="form-text">Kosong = otomatis "Hemat Rp ...".</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label for="aktif" class="form-label">Status</label>
                    <select id="aktif" name="aktif" class="form-select @error('aktif') is-invalid @enderror">
                        <option value="1" @selected(old('aktif', $package->aktif ? '1' : '0') == '1')>Aktif</option>
                        <option value="0" @selected(old('aktif', $package->aktif ? '1' : '0') == '0')>Nonaktif</option>
                    </select>
                </div>
            </div>
            <p class="small text-body-secondary">Harga berlaku untuk semua pengunjung. Kupon tidak berlaku untuk paket bundling.</p>

            @php($dipilih = collect(old('variant_ids', $package->variants->modelKeys()))->map(fn ($id) => (int) $id)->all())
            <fieldset class="mb-3">
                <legend class="form-label fs-6">Varian penentu ketersediaan (opsional)</legend>
                <div class="form-text mb-2">Paket tampil "Habis hari ini" dan tidak bisa dipesan pada tanggal ketika salah satu varian yang dicentang kehabisan stok atau kuota. Kosongkan bila paket selalu tersedia.</div>
                @error('variant_ids.*')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                <div class="border rounded-3 p-3 bg-white" style="max-height: 220px; overflow-y: auto;">
                    @foreach ($variants as $produk => $daftar)
                        <div class="fw-semibold small mt-1">{{ $produk }}</div>
                        @foreach ($daftar as $v)
                            <div class="form-check ms-2">
                                <input class="form-check-input" type="checkbox" name="variant_ids[]" value="{{ $v->id }}" id="variant-{{ $v->id }}" @checked(in_array($v->id, $dipilih, true))>
                                <label class="form-check-label small" for="variant-{{ $v->id }}">{{ $v->nama_varian }}</label>
                            </div>
                        @endforeach
                    @endforeach
                </div>
            </fieldset>

            <div class="mb-1">
                <label for="gambar" class="form-label">Foto paket</label>
                <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp"
                       class="form-control @error('gambar') is-invalid @enderror">
                @error('gambar')
                    <div class="invalid-feedback">{{ $message }}</div>
                @else
                    <div class="form-text">JPG, PNG, atau WebP · Maks. 2 MB{{ $package->exists ? ' · kosongkan jika tidak diganti' : '' }}</div>
                @enderror
                @if ($package->gambar_url)
                    <img src="{{ $package->gambar_url }}" alt="Foto paket saat ini" width="120" class="rounded-3 mt-2">
                @endif
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-3">
        <a href="{{ route('internal.packages.index') }}" class="btn btn-outline-maroon">Batal</a>
        <button type="submit" class="btn btn-maroon">Simpan Paket</button>
    </div>
</form>
