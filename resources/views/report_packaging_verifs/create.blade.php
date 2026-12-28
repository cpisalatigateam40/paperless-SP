@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <x-breadcrumb :items="[
        ['label' => 'Verifikasi Proses Pengemasan', 'url' => route('report_packaging_verifs.index')],
        ['label' => 'Tambah Data', 'url' => null],
    ]" />

    <div class="card shadow">
        <div class="card-header">
            <h4>Tambah Verifikasi Proses Pengemasan</h4>
        </div>

        <div class="card-body">
            <form id="form-packaging" method="POST" action="{{ route('report_packaging_verifs.store') }}"
                enctype="multipart/form-data">
                @csrf

                {{-- Tanggal & Shift --}}
                <div class="row mb-3">
                    <div class="col">
                        <label>Tanggal</label>
                        <input type="date" name="date" class="form-control"
                            value="{{ \Carbon\Carbon::today()->toDateString() }}" required>
                    </div>
                    <div class="col">
                        <label>Shift</label>
                        <input type="text" name="shift" class="form-control"
                            value="{{ session('shift_number') }}-{{ session('shift_group') }}" required>
                    </div>
                </div>

                <hr>
                <h5 class="mb-3"><strong>Detail Produk</strong></h5>

                <table class="table table-bordered">
                    <thead class="text-center">
                        <tr>
                            <th>Jam</th>
                            <th>Produk</th>
                            <th>Gramase</th>
                            <th>Kode Produksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <input type="time" name="details[0][time]" class="form-control"
                                    value="{{ \Carbon\Carbon::now()->format('H:i') }}">
                            </td>
                            <td>
                                <select name="details[0][product_uuid]" class="form-control select2-product">
                                    @foreach($products as $product)
                                    <option value="{{ $product->uuid }}">
                                        {{ $product->product_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <select name="details[0][gramase]" class="form-control gramase-select">
                                    <option></option>
                                </select>
                            </td>
                            <td>
                                <input type="text" name="details[0][production_code]" class="form-control production-code"
                                autocomplete="off"
                                placeholder="Contoh: QK 27 801 AZ P"
                                pattern="[A-Z][A-L] (0[1-9]|[12][0-9]|3[01]) [0-9A-HO][0-9]{2} [A-Z0-9]{2} [A-Z0-9]"
                                title="Format: YM DD LNN XZ P, contoh QK 27 801 AZ P">
                            </td>
                        </tr>
                    </tbody>
                </table>

                {{-- Upload Foto --}}
                <div class="card mt-3 mb-3">
                    <div class="card-header p-2">
                        <strong>Upload Foto</strong>
                    </div>
                    <div class="card-body p-2">
                        <div class="row">
                            <div class="col-md-4">
                                <label class="form-label">
                                    Upload MD BPOM, QR Code, Kode Produksi, dan Expire Date
                                </label>

                                <div class="d-flex" style="gap: .5rem;">
                                    <input type="file" name="details[0][upload_md_multi][]"
                                        class="form-control upload-md-multi" multiple accept="image/*" id="md-multi-input-0">

                                    <button type="button" class="btn btn-outline-secondary btn-camera-capture"
                                        data-target="md-multi-input-0" title="Ambil Foto">
                                        <i class="fas fa-camera"></i>
                                    </button>
                                </div>

                                {{-- Input tersembunyi khusus kamera --}}
                                <input type="file" accept="image/*" capture="environment"
                                    class="d-none camera-capture-input" data-target="md-multi-input-0">

                                <small class="text-muted d-block mt-3">
                                    <i class="fas fa-info-circle"></i>
                                    Silahkan pilih upload foto atau langsung buka akses kamera melalui tombol bericon kamera (Format: JPG, JPEG, PNG) &bull;
                                </small>

                                <div class="invalid-feedback-custom text-danger mt-1" style="font-size: 0.85rem; display: none;"></div>
                                <div class="preview-md-multi mt-2 d-flex flex-wrap" style="gap: 10px;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- In Cutting --}}
                <div class="card mb-3">
                    <div class="card-header p-2"><strong>In Cutting</strong></div>
                    <div class="card-body p-2">
                        <label class="small d-block">Pilih Salah Satu</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="details[0][checklist][in_cutting]"
                                value="Manual" required>
                            <label class="form-check-label">Manual</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="details[0][checklist][in_cutting]"
                                value="Mesin">
                            <label class="form-check-label">Mesin</label>
                        </div>
                    </div>
                </div>

                {{-- Proses Pengemasan --}}
                <div class="card mb-3">
                    <div class="card-header p-2"><strong>Proses Pengemasan</strong></div>
                    <div class="card-body p-2">
                        <label class="small d-block">Pilih Salah Satu</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="details[0][checklist][packaging]"
                                value="Thermoformer" required>
                            <label class="form-check-label">Thermoformer</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="details[0][checklist][packaging]"
                                value="Manual">
                            <label class="form-check-label">Manual</label>
                        </div>
                    </div>
                </div>

                {{-- Sampling Kemasan --}}
                <div class="card mb-3">
                    <div class="card-header p-2"><strong>Sampling Kemasan</strong></div>
                    <div class="card-body p-2">
                        <div class="row">
                            <div class="col-md-4">
                                <label class="small">Jumlah Sampling</label>
                                <input type="number" name="details[0][checklist][sampling_amount]" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="small">Satuan</label>
                                <select name="details[0][checklist][unit]" class="form-control">
                                    <option value="kemasan">kemasan</option>
                                    <option value="pack">pack</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="small">Hasil Sampling</label>
                                <select name="details[0][checklist][sampling_result]" class="form-control">
                                    <option value="OK">OK</option>
                                    <option value="Tidak OK">Tidak OK</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Sealing Condition --}}
                <div class="card mb-3">
                    <div class="card-header p-2"><strong>Hasil Sealing: Kondisi Seal</strong></div>
                    <div class="card-body p-2">
                        <div class="row">
                            @for($i=1; $i<=5; $i++) <div class="col-md-2 mb-2">
                                <label class="small">Kondisi Seal {{ $i }}</label>
                                <select name="details[0][checklist][sealing_condition_{{ $i }}]" class="form-control">
                                    <option value="OK">OK</option>
                                    <option value="Tidak OK">Tidak OK</option>
                                </select>
                        </div>
                        @endfor
                    </div>
                </div>
        </div>

        {{-- Sealing Vacuum --}}
        <div class="card mb-3">
            <div class="card-header p-2"><strong>Hasil Sealing: Vacuum</strong></div>
            <div class="card-body p-2">
                <div class="row">
                    @for($i=1; $i<=5; $i++) <div class="col-md-2 mb-2">
                        <label class="small">Vacuum {{ $i }}</label>
                        <select name="details[0][checklist][sealing_vacuum_{{ $i }}]" class="form-control">
                            <option value="OK">OK</option>
                            <option value="Tidak OK">Tidak OK</option>
                        </select>
                </div>
                @endfor
            </div>
        </div>
    </div>

    {{-- Panjang Produk Per Pcs --}}
    <div class="card mb-3">
        <div class="card-header p-2"><strong>Panjang Produk Per Pcs</strong></div>
        <div class="card-body p-2">
            <div class="row mb-2">
                <div class="col-md-2">
                    <label class="small">Standar</label>
                    <input type="text" name="details[0][checklist][standard_long_pcs]" class="form-control">
                </div>
            </div>
            <div class="row">
                @for($i=1; $i<=5; $i++) <div class="col-md-2 mb-2">
                    <label class="small">Aktual {{ $i }}</label>
                    <input type="number" step="0.01" name="details[0][checklist][actual_long_pcs_{{ $i }}]"
                        class="form-control actual-input">
            </div>
            @endfor
            <div class="col-md-2">
                <label class="small">Rata-Rata Panjang</label>
                <input type="number" step="0.01" name="details[0][checklist][avg_long_pcs]" class="form-control"
                    id="avg-long-pcs" readonly>
            </div>
        </div>
    </div>
    </div>

    {{-- Berat Produk Per Pcs --}}
    <div class="card mb-3">
        <div class="card-header p-2"><strong>Berat Produk Per Pcs</strong></div>
        <div class="card-body p-2">
            <div class="row mb-2">
                <div class="col-md-2">
                    <label class="small">Standar</label>
                    <input type="text" name="details[0][checklist][standard_weight_pcs]" class="form-control">
                </div>
            </div>
            <div class="row">
                @for($i=1; $i<=5; $i++) <div class="col-md-2 mb-2">
                    <label class="small">Aktual {{ $i }}</label>
                    <input type="number" step="0.01" name="details[0][checklist][actual_weight_pcs_{{ $i }}]"
                        class="form-control actual-input-wpcs">
            </div>
            @endfor
            <div class="col-md-2">
                <label class="small">Rata-Rata Berat</label>
                <input type="number" step="0.01" name="details[0][checklist][avg_weight_pcs]" class="form-control"
                    id="avg-weight-pcs" readonly>
            </div>
        </div>
    </div>
    </div>

{{-- Isi Per-Pack --}}
<!-- <div class="card mb-3">
    <div class="card-header p-2"><strong>Isi Per-Pack</strong></div>
    <div class="card-body p-2">
        <div class="row">
            @for($i=1; $i<=5; $i++) <div class="col-md-2 mb-2">
                <label class="small">Aktual {{ $i }}</label>
                <input type="number" name="details[0][checklist][content_per_pack_{{ $i }}]" class="form-control">
        </div>
        @endfor
    </div>
</div> -->
<div class="card mb-3">
    <div class="card-header p-2 d-flex justify-content-between align-items-center">
        <strong>Isi Per-Pack</strong>
        <button type="button" class="btn btn-sm btn-outline-primary" id="btn-add-pack">
            <i class="fas fa-plus"></i> Tambah Pack
        </button>
    </div>
    <div class="card-body p-2">
        <div class="row" id="content-per-pack-container">
            {{-- Row pertama, tanpa tombol hapus --}}
            <div class="col-md-2 mb-2 pack-item">
                <label class="small">Aktual 1</label>
                <input type="number" name="details[0][checklist][content_per_pack_json][]"
                    class="form-control" placeholder="0">
            </div>
        </div>
    </div>
</div>
{{-- Berat Produk Per Pack --}}
<div class="card mb-3">
    <div class="card-header p-2"><strong>Berat Produk Per Pack</strong></div>
    <div class="card-body p-2">
        <div class="row mb-2">
            <div class="col-md-2">
                <label class="small">Standar</label>
                <input type="text" name="details[0][checklist][standard_weight]" class="form-control">
            </div>
        </div>
        <div class="row">
            @for($i=1; $i<=5; $i++) <div class="col-md-2 mb-2">
                <label class="small">Aktual {{ $i }}</label>
                <input type="number" step="0.01" name="details[0][checklist][actual_weight_{{ $i }}]"
                    class="form-control actual-input-w">
        </div>
        @endfor
        <div class="col-md-2">
            <label class="small">Rata-Rata Berat</label>
            <input type="number" step="0.01" name="details[0][checklist][avg_weight]" class="form-control"
                id="avg-weight" readonly>
        </div>
    </div>
</div>
</div>

{{-- Verifikasi MD & Keterangan --}}
<div class="card mb-3">
    <div class="card-body p-2">
        <div class="row">
            <!-- <div class="col-md-6">
                <label class="small">Hasil Verifikasi MD</label>
                <select name="details[0][checklist][verif_md]" class="form-control">
                    <option value="OK">OK</option>
                    <option value="Tidak OK">Tidak OK</option>
                </select>
            </div> -->
            <div class="col-md-12">
                <label class="small">Keterangan</label>
                <input type="text" name="details[0][checklist][notes]" class="form-control">
            </div>
        </div>
    </div>
</div>

<div class="d-flex" style="gap: .4rem;">
    <a href="{{ url()->previous() }}" class="btn btn-secondary">Kembali</a>
    <button type="submit" class="btn btn-success">Simpan</button>
</div>
</div>



@if ($errors->has('upload'))
<div class="alert alert-danger mt-3">
    <i class="fas fa-exclamation-circle"></i>
    {{ $errors->first('upload') }}
</div>
@endif



</form>
</div>{{-- end card-body --}}
</div>{{-- end card --}}
</div>{{-- end container-fluid --}}
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function() {

    // ===== Rata-rata Panjang Pcs =====
    const actualLongInputs = document.querySelectorAll('.actual-input');
    const avgLongInput = document.getElementById('avg-long-pcs');

    function calcAvgLong() {
        let sum = 0,
            count = 0;
        actualLongInputs.forEach(i => {
            const v = parseFloat(i.value);
            if (!isNaN(v)) {
                sum += v;
                count++;
            }
        });
        avgLongInput.value = count > 0 ? (sum / count).toFixed(2) : '';
    }
    actualLongInputs.forEach(i => i.addEventListener('input', calcAvgLong));

    // ===== Rata-rata Berat Pcs =====
    const actualWpcsInputs = document.querySelectorAll('.actual-input-wpcs');
    const avgWpcsInput = document.getElementById('avg-weight-pcs');

    function calcAvgWpcs() {
        let sum = 0,
            count = 0;
        actualWpcsInputs.forEach(i => {
            const v = parseFloat(i.value);
            if (!isNaN(v)) {
                sum += v;
                count++;
            }
        });
        avgWpcsInput.value = count > 0 ? (sum / count).toFixed(2) : '';
    }
    actualWpcsInputs.forEach(i => i.addEventListener('input', calcAvgWpcs));

    // ===== Rata-rata Berat Pack =====
    const actualWInputs = document.querySelectorAll('.actual-input-w');
    const avgWInput = document.getElementById('avg-weight');

    function calcAvgW() {
        let sum = 0,
            count = 0;
        actualWInputs.forEach(i => {
            const v = parseFloat(i.value);
            if (!isNaN(v)) {
                sum += v;
                count++;
            }
        });
        avgWInput.value = count > 0 ? (sum / count).toFixed(2) : '';
    }
    actualWInputs.forEach(i => i.addEventListener('input', calcAvgW));

    // ===== Compress & Validasi Upload File =====
    const MAX_SIZE_MB = 2;
    const MAX_FILES = 10;
    const MAX_SIZE_BYTES = MAX_SIZE_MB * 1024 * 1024;
    const COMPRESS_QUALITY = 0.5; // 45% kualitas JPEG

    // Fungsi compress 1 file gambar
    function compressImage(file, quality) {
        return new Promise((resolve) => {
            if (!file.type.startsWith('image/')) {
                resolve(file);
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                const img = new Image();
                img.onload = function() {
                    const canvas = document.createElement('canvas');

                    // Resize jika dimensi > 1280px
                    let width = img.width;
                    let height = img.height;
                    const MAX_DIMENSION = 1024;
                    if (width > MAX_DIMENSION || height > MAX_DIMENSION) {
                        if (width > height) {
                            height = Math.round((height * MAX_DIMENSION) / width);
                            width = MAX_DIMENSION;
                        } else {
                            width = Math.round((width * MAX_DIMENSION) / height);
                            height = MAX_DIMENSION;
                        }
                    }

                    canvas.width = width;
                    canvas.height = height;
                    canvas.getContext('2d').drawImage(img, 0, 0, width, height);

                    canvas.toBlob((blob) => {
                        resolve(new File([blob], file.name.replace(/\.[^.]+$/,
                            '.jpg'), {
                            type: 'image/jpeg',
                            lastModified: Date.now(),
                        }));
                    }, 'image/jpeg', quality);
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    // Fungsi handle perubahan input file
    async function handleFileChange(input) {
        const files = Array.from(input.files);
        // const errorBox = input.parentElement.querySelector('.invalid-feedback-custom');
        // const preview = input.parentElement.querySelector('.preview-md-multi');
        const errorBox = input.closest('.col-md-4').querySelector('.invalid-feedback-custom');
        const preview = input.closest('.col-md-4').querySelector('.preview-md-multi');

        errorBox.style.display = 'none';
        errorBox.innerHTML = '';
        preview.innerHTML = '';

        // Validasi jumlah file
        if (files.length > MAX_FILES) {
            errorBox.classList.remove('text-info');
            errorBox.classList.add('text-danger');
            errorBox.innerText = `Maksimal ${MAX_FILES} file yang diizinkan.`;
            errorBox.style.display = 'block';
            input.value = '';
            return;
        }

        // Tampilkan loading
        errorBox.classList.remove('text-danger');
        errorBox.classList.add('text-info');
        errorBox.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengompresi gambar...';
        errorBox.style.display = 'block';

        // Compress semua file
        const compressedFiles = await Promise.all(
            files.map(file => compressImage(file, COMPRESS_QUALITY))
        );

        // Sembunyikan loading
        errorBox.style.display = 'none';
        errorBox.classList.remove('text-info');
        errorBox.classList.add('text-danger');

        // Validasi ukuran setelah compress
        let errors = [];
        compressedFiles.forEach(function(file) {
            if (file.size > MAX_SIZE_BYTES) {
                const fileSizeMB = (file.size / 1024 / 1024).toFixed(2);
                errors.push(
                    `"${file.name}" (${fileSizeMB} MB) masih melebihi ${MAX_SIZE_MB} MB setelah dikompresi.`
                );
            }
        });

        if (errors.length > 0) {
            errorBox.innerHTML = errors.join('<br>');
            errorBox.style.display = 'block';
            input.value = '';
            return;
        }

        // Replace files di input dengan hasil compress
        const dataTransfer = new DataTransfer();
        compressedFiles.forEach(file => dataTransfer.items.add(file));
        input.files = dataTransfer.files;

        // Preview hasil compress
        compressedFiles.forEach(function(file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const wrapper = document.createElement('div');
                wrapper.style.cssText = 'display: inline-block; text-align: center;';

                const img = document.createElement('img');
                img.src = e.target.result;
                img.style.cssText =
                    'width: 80px; height: 80px; object-fit: cover; border-radius: 6px; border: 1px solid #dee2e6; display: block;';

                const sizeLabel = document.createElement('small');
                sizeLabel.style.cssText = 'font-size: 10px; color: #6c757d;';
                sizeLabel.innerText = (file.size / 1024).toFixed(0) + ' KB';

                wrapper.appendChild(img);
                wrapper.appendChild(sizeLabel);
                preview.appendChild(wrapper);
            };
            reader.readAsDataURL(file);
        });
    }

    // Pasang event ke semua input upload
    document.querySelectorAll('.upload-md-multi').forEach(function(input) {
        input.addEventListener('change', function() {
            handleFileChange(this);
        });
    });

    // ===== Ambil Foto via Kamera =====
    document.querySelectorAll('.btn-camera-capture').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const targetId = this.dataset.target;
            const captureInput = document.querySelector(`.camera-capture-input[data-target="${targetId}"]`);
            if (captureInput) captureInput.click();
        });
    });

    function renderMdMultiPreview(input) {
        const preview = input.closest('.col-md-4').querySelector('.preview-md-multi');
        preview.innerHTML = '';
        Array.from(input.files).forEach(function(file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const wrapper = document.createElement('div');
                wrapper.style.cssText = 'display: inline-block; text-align: center;';

                const img = document.createElement('img');
                img.src = e.target.result;
                img.style.cssText = 'width: 80px; height: 80px; object-fit: cover; border-radius: 6px; border: 1px solid #dee2e6; display: block;';

                const sizeLabel = document.createElement('small');
                sizeLabel.style.cssText = 'font-size: 10px; color: #6c757d;';
                sizeLabel.innerText = (file.size / 1024).toFixed(0) + ' KB';

                wrapper.appendChild(img);
                wrapper.appendChild(sizeLabel);
                preview.appendChild(wrapper);
            };
            reader.readAsDataURL(file);
        });
    }

    document.querySelectorAll('.camera-capture-input').forEach(function(captureInput) {
        captureInput.addEventListener('change', async function() {
            if (this.files.length === 0) return;

            const targetId = this.dataset.target;
            const mainInput = document.getElementById(targetId);
            if (!mainInput) return;

            const existingFiles = Array.from(mainInput.files);

            if (existingFiles.length >= MAX_FILES) {
                const errorBox = mainInput.closest('.col-md-4').querySelector('.invalid-feedback-custom');
                errorBox.classList.remove('text-info');
                errorBox.classList.add('text-danger');
                errorBox.innerText = `Maksimal ${MAX_FILES} file yang diizinkan.`;
                errorBox.style.display = 'block';
                this.value = '';
                return;
            }

            // Kompres hasil jepretan kamera
            const compressed = await compressImage(this.files[0], COMPRESS_QUALITY);

            // Gabungkan dengan file yang sudah ada di input utama (upload/gallery + jepretan sebelumnya)
            const dataTransfer = new DataTransfer();
            existingFiles.forEach(f => dataTransfer.items.add(f));
            dataTransfer.items.add(compressed);
            mainInput.files = dataTransfer.files;

            // Reset input kamera supaya bisa dipakai jepret ulang
            this.value = '';

            renderMdMultiPreview(mainInput);
        });
    });

    // ===== Blokir Submit jika masih ada file > 2MB =====
    document.getElementById('form-packaging').addEventListener('submit', function(e) {
        let hasError = false;
        let errorFiles = [];

        document.querySelectorAll('input[type="file"]').forEach(function(input) {
            Array.from(input.files).forEach(function(file) {
                if (file.size > MAX_SIZE_BYTES) {
                    hasError = true;
                    const fileSizeMB = (file.size / 1024 / 1024).toFixed(2);
                    errorFiles.push(`${file.name} (${fileSizeMB} MB)`);
                }
            });
        });

        if (hasError) {
            e.preventDefault();
            e.stopPropagation();
            alert('❌ File berikut masih melebihi batas 2 MB:\n\n' + errorFiles.join('\n') +
                '\n\nSilakan hapus dan pilih ulang file.');
        }
    });

    // ===== Isi Per-Pack dinamis (JSON) =====
    const packContainer = document.getElementById('content-per-pack-container');
    const btnAddPack    = document.getElementById('btn-add-pack');

    function getPackCount() {
        return packContainer.querySelectorAll('.pack-item').length;
    }

    function updateLabels() {
        packContainer.querySelectorAll('.pack-item').forEach(function(item, idx) {
            item.querySelector('label').textContent = 'Aktual ' + (idx + 1);
        });
    }

    btnAddPack.addEventListener('click', function () {
        const index = getPackCount() + 1;

        const col = document.createElement('div');
        col.className = 'col-md-2 mb-2 pack-item';
        col.innerHTML = `
            <label class="small">Aktual ${index}</label>
            <div class="input-group">
                <input type="number"
                    name="details[0][checklist][content_per_pack_json][]"
                    class="form-control" placeholder="0">
                <button type="button" class="btn btn-outline-danger btn-remove-pack" title="Hapus">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        packContainer.appendChild(col);
    });

    packContainer.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('.btn-remove-pack');
        if (!removeBtn) return;

        removeBtn.closest('.pack-item').remove();
        updateLabels();
    });

    const gramaseUrl = @json(route('report_packaging_verifs.getGramaseOptions'));

function loadGramase(sel, mode) {
    const row        = sel.closest('tr');
    const productSel = row.querySelector('.select2-product');
    const date       = document.querySelector('input[name="date"]').value;

    const keepVal  = mode === 'keep' ? sel.value : '';
    const keepText = mode === 'keep' && sel.selectedOptions[0] ? sel.selectedOptions[0].text : '';
    const token    = sel._token = Symbol();

    const render = function (opts) {
        if ($(sel).data('select2')) $(sel).select2('destroy');
        sel.innerHTML = '<option></option>';
        opts.forEach(o => sel.add(new Option(o.text, o.value)));

        if (keepVal) {
            if (![...sel.options].some(o => o.value === keepVal)) {
                sel.add(new Option(keepText || keepVal, keepVal));
            }
            sel.value = keepVal;
        } else if (opts.length === 1) {
            sel.value = opts[0].value;
        }

        $(sel).select2({
            width: '100%', tags: true, allowClear: true, placeholder: 'Gramase',
            createTag: p => {
                const t = $.trim(p.term).replace(',', '.');
                return /^\d+(\.\d+)?$/.test(t) ? { id: t, text: t } : null;
            },
        });
    };

    if (!productSel.value) { render([]); return; }

    fetch(gramaseUrl + '?' + new URLSearchParams({ product_uuid: productSel.value, date: date }))
            .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(opts => { if (sel._token === token) render(opts); })
            .catch(err => { console.error(err); if (sel._token === token) render([]); });
    }

    document.querySelectorAll('.gramase-select').forEach(sel => loadGramase(sel, 'reset'));

    $('.select2-product').on('change', function () {
        loadGramase(this.closest('tr').querySelector('.gramase-select'), 'reset');
    });
    $('input[name="date"]').on('change', function () {
        document.querySelectorAll('.gramase-select').forEach(sel => loadGramase(sel, 'keep'));
    });

});

function formatProdCode(value) {
    const raw = value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 10);

    return [raw.slice(0, 2), raw.slice(2, 4), raw.slice(4, 7), raw.slice(7, 9), raw.slice(9)]
        .filter(Boolean)
        .join(' ');
}

document.addEventListener('input', function (e) {
    if (!e.target.classList.contains('production-code')) return;

    const input = e.target;
    const before = input.value.slice(0, input.selectionStart).replace(/[^A-Za-z0-9]/g, '').length;
    input.value = formatProdCode(input.value);

    // pertahankan posisi kursor saat mengedit di tengah
    let pos = 0, count = 0;
    while (pos < input.value.length && count < before) {
        if (input.value[pos] !== ' ') count++;
        pos++;
    }
    input.setSelectionRange(pos, pos);
});
</script>
@endsection