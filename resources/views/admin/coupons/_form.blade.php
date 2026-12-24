{{-- Form tambah/ubah kupon. Variabel: $coupon (Coupon), $action (URL). --}}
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
    @if ($coupon->exists)
        @method('PUT')
    @endif

    <div class="card bb-card">
        <div class="card-body p-4">
            <h2 class="h5 mb-3">Data kupon</h2>

            <div class="mb-3">
                <label for="kode" class="form-label">Kode kupon</label>
                <input type="text" id="kode" name="kode" value="{{ old('kode', $coupon->kode) }}" maxlength="30" autocomplete="off"
                       class="form-control text-uppercase @error('kode') is-invalid @enderror" required>
                @error('kode')
                    <div class="invalid-feedback">{{ $message }}</div>
                @else
                    <div class="form-text">Huruf dan angka saja, mis. MANIS10. Otomatis huruf besar.</div>
                @enderror
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="jenis" class="form-label">Jenis diskon</label>
                    <select id="jenis" name="jenis" class="form-select @error('jenis') is-invalid @enderror">
                        @foreach (\App\Enums\CouponType::cases() as $jenis)
                            <option value="{{ $jenis->value }}" @selected(old('jenis', $coupon->jenis?->value) === $jenis->value)>{{ $jenis->label() }}</option>
                        @endforeach
                    </select>
                    @error('jenis')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="nilai" class="form-label">Nilai diskon</label>
                    <input type="number" id="nilai" name="nilai" value="{{ old('nilai', $coupon->nilai) }}" min="0"
                           class="form-control @error('nilai') is-invalid @enderror" required>
                    @error('nilai')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @else
                        <div class="form-text">Persen: 1-100. Nominal: jumlah rupiah.</div>
                    @enderror
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="min_belanja" class="form-label">Min. belanja (Rp)</label>
                    <input type="number" id="min_belanja" name="min_belanja" value="{{ old('min_belanja', $coupon->min_belanja) }}" min="0" step="500"
                           class="form-control @error('min_belanja') is-invalid @enderror" required>
                    @error('min_belanja')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @else
                        <div class="form-text">Dihitung dari produk non-paket saja.</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label for="berlaku_sampai" class="form-label">Berlaku sampai</label>
                    <input type="date" id="berlaku_sampai" name="berlaku_sampai" value="{{ old('berlaku_sampai', $coupon->berlaku_sampai?->toDateString()) }}"
                           class="form-control @error('berlaku_sampai') is-invalid @enderror" required>
                    @error('berlaku_sampai')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="batas_pemakaian" class="form-label">Batas pemakaian (kali)</label>
                    <input type="number" id="batas_pemakaian" name="batas_pemakaian" value="{{ old('batas_pemakaian', $coupon->batas_pemakaian) }}" min="0"
                           class="form-control @error('batas_pemakaian') is-invalid @enderror" required>
                    @error('batas_pemakaian')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @else
                        <div class="form-text">Isi 0 untuk tanpa batas. Tiap pelanggan hanya bisa memakai satu kupon sekali.</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label for="aktif" class="form-label">Status</label>
                    <select id="aktif" name="aktif" class="form-select">
                        <option value="1" @selected(old('aktif', $coupon->aktif ? '1' : '0') == '1')>Aktif</option>
                        <option value="0" @selected(old('aktif', $coupon->aktif ? '1' : '0') == '0')>Nonaktif</option>
                    </select>
                </div>
            </div>

            <p class="small text-body-secondary mb-0">Kupon tidak berlaku untuk paket bundling. Satu kupon per pesanan, hanya untuk pengguna yang sudah login.</p>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-3">
        <a href="{{ route('internal.coupons.index') }}" class="btn btn-outline-maroon">Batal</a>
        <button type="submit" class="btn btn-maroon">Simpan Kupon</button>
    </div>
</form>
