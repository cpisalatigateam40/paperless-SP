@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <x-breadcrumb :items="[
        ['label' => 'Verifikasi Proses Pembuatan Kulit Siomay/Gyoza', 'url' => route('report_siomays.index')],
        ['label' => 'Tambah Data', 'url' => null],
    ]" />

    <div class="card shadow mb-4">
        <div class="card-header">
            <h5>Tambah Verifikasi Proses Pembuatan Kulit Siomay/Gyoza</h5>
        </div>
        <div class="card-body">
            <form action="{{ route('report_siomays.store') }}" method="POST">
                @csrf

                {{-- HEADER REPORT --}}
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="date" class="form-control"
                            value="{{ \Carbon\Carbon::today()->toDateString() }}" required>
                    </div>
                    <div class="col-md-6">
                        <label>Shift</label>
                        <input type="text" id="shift" name="shift" class="form-control" value="{{ session('shift_number') }}-{{ session('shift_group') }}" required>
                    </div>

                </div>

                <div class="row mb-3">
                    <div class="col-md-6 mb-3">
                        <label>Produk</label>
                        <select name="product_uuid" class="form-control select2-product" required>
                            <option value="">-- pilih produk --</option>
                            @foreach($products as $product)
                            <option value="{{ $product->uuid }}">{{ $product->product_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Gramase</label>
                        <input type="number" step="0.01" name="gramase" class="form-control"
                            placeholder="Masukkan gramase" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kode Produksi</label>
                        <input type="text" name="production_code" class="form-control production-code"
                        value="{{ old('production_code') }}"
                        autocomplete="off"
                        placeholder="Contoh: QK 27 801 AZ P"
                        pattern="[A-Z][A-L] (0[1-9]|[12][0-9]|3[01]) [0-9A-HO][0-9]{2} [A-Z0-9]{2} [A-Z0-9]"
                        title="Format: YM DD LNN XZ P, contoh QK 27 801 AZ P">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Waktu Start</label>
                        <input type="time" name="start_time" class="form-control"
                            value="{{ \Carbon\Carbon::now()->format('H:i') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Waktu Stop</label>
                        <input type="time" name="end_time" class="form-control"
                            value="{{ \Carbon\Carbon::now()->format('H:i') }}">
                    </div>
                </div>

                <h6 class="mt-4">Detail Proses</h6>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Pukul</label>
                        <input type="time" name="details[0][time]" class="form-control"
                            value="{{ \Carbon\Carbon::now()->format('H:i') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tahapan Proses</label>
                        <input type="text" name="details[0][process_step]" class="form-control">
                    </div>
                </div>

                {{-- RAW MATERIALS --}}
                <div id="raw-materials-wrapper">
                    <div class="row mb-2 raw-material-item">
                        <div class="col-md-4">
                            <label class="form-label">Bahan Baku</label>
                            <select name="details[0][raw_materials][0][raw_material_uuid]" class="form-control"
                                required>
                                <option value="">-- pilih bahan baku --</option>
                                @foreach($rawMaterials as $rm)
                                <option value="{{ $rm->uuid }}">{{ $rm->material_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Berat (kg)</label>
                            <input type="number" step="0.01" name="details[0][raw_materials][0][amount]"
                                class="form-control" placeholder="Berat (kg)">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label d-block">Sensory</label>
                            <div class="form-check form-check-inline">
                                <input type="radio" name="details[0][raw_materials][0][sensory]" value="OK"
                                    class="form-check-input" id="rm_sensory_ok_0" required checked>
                                <label class="form-check-label" for="rm_sensory_ok_0">OK</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input type="radio" name="details[0][raw_materials][0][sensory]" value="Tidak OK"
                                    class="form-check-input" id="rm_sensory_x_0" required>
                                <label class="form-check-label" for="rm_sensory_x_0">Tidak OK</label>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="button" class="btn btn-sm btn-secondary mb-3" onclick="addRawMaterial()">+ Tambah Bahan
                    Baku</button>



                {{-- DETAIL PROSES (1x input, bukan repeater) --}}





                <div class="row mb-2">
                    <div class="col-md-3 mb-3">
                        <label class="form-label d-block">Warna</label>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="details[0][color]" value="OK"
                                class="form-check-input" id="color_ok_0" required checked>
                            <label class="form-check-label" for="color_ok_0">OK</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="details[0][color]" value="Tidak OK"
                                class="form-check-input" id="color_x_0" required>
                            <label class="form-check-label" for="color_x_0">Tidak OK</label>
                        </div>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label d-block">Aroma</label>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="details[0][aroma]" value="OK"
                                class="form-check-input" id="aroma_ok_0" required checked>
                            <label class="form-check-label" for="aroma_ok_0">OK</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="details[0][aroma]" value="Tidak OK"
                                class="form-check-input" id="aroma_x_0" required>
                            <label class="form-check-label" for="aroma_x_0">Tidak OK</label>
                        </div>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label d-block">Rasa</label>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="details[0][taste]" value="OK"
                                class="form-check-input" id="taste_ok_0" required checked>
                            <label class="form-check-label" for="taste_ok_0">OK</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="details[0][taste]" value="Tidak OK"
                                class="form-check-input" id="taste_x_0" required>
                            <label class="form-check-label" for="taste_x_0">Tidak OK</label>
                        </div>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label d-block">Tekstur</label>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="details[0][texture]" value="OK"
                                class="form-check-input" id="texture_ok_0" required checked>
                            <label class="form-check-label" for="texture_ok_0">OK</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="details[0][texture]" value="Tidak OK"
                                class="form-check-input" id="texture_x_0" required>
                            <label class="form-check-label" for="texture_x_0">Tidak OK</label>
                        </div>
                    </div>
                </div>

                <div class="row mb-4 mt-4">
                    <div class="col-md-6">
                        <label class="form-label d-block">Mixing Paddle</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="details[0][mixing_paddle]" value="on"
                                id="mixingOn0">
                            <label class="form-check-label" for="mixingOn0">On</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="details[0][mixing_paddle]" value="off"
                                id="mixingOff0">
                            <label class="form-check-label" for="mixingOff0">Off</label>
                        </div>
                    </div>

                </div>

                <div class="row mb-2">

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Lama Proses (menit)</label>
                        <input type="number" step="0.01" name="details[0][duration]" class="form-control">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Pressure (Bar)</label>
                        <input type="number" step="0.01" name="details[0][pressure]" class="form-control">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Target Temperature (&deg;C)</label>
                        <input type="number" step="0.01" name="details[0][target_temperature]" class="form-control">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Actual Temperature (&deg;C)</label>
                        <input type="number" step="0.01" name="details[0][actual_temperature]" class="form-control">
                    </div>
                </div>


                <div class="row mb-2">
                    <div class="col-md-6">
                        <label class="form-label">Catatan</label>
                        <input type="text" name="details[0][notes]" class="form-control">
                    </div>
                </div>

                <div class="mt-3">
                    <a href="{{ url()->previous() }}" class="btn btn-secondary">Kembali</a>
                    <button type="submit" class="btn btn-success">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let rmIndex = 1;

function addRawMaterial() {
    let wrapper = document.getElementById('raw-materials-wrapper');
    let html = `
        <div class="row mb-2 raw-material-item">
            <div class="col-md-4">
                <select name="details[0][raw_materials][${rmIndex}][raw_material_uuid]" class="form-control" required>
                    <option value="">-- pilih bahan baku --</option>
                    @foreach($rawMaterials as $rm)
                        <option value="{{ $rm->uuid }}">{{ $rm->material_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <input type="number" step="0.01" name="details[0][raw_materials][${rmIndex}][amount]" class="form-control"
                       placeholder="Berat (kg)">
            </div>
            <div class="col-md-4">
                <label class="form-label d-block">Sensory</label>
                <div class="form-check form-check-inline">
                    <input type="radio" name="details[0][raw_materials][${rmIndex}][sensory]" value="OK"
                        class="form-check-input" id="rm_sensory_ok_${rmIndex}" required checked>
                    <label class="form-check-label" for="rm_sensory_ok_${rmIndex}">OK</label>
                </div>
                <div class="form-check form-check-inline">
                    <input type="radio" name="details[0][raw_materials][${rmIndex}][sensory]" value="Tidak OK"
                        class="form-check-input" id="rm_sensory_x_${rmIndex}" required>
                    <label class="form-check-label" for="rm_sensory_x_${rmIndex}">Tidak OK</label>
                </div>
            </div>
        </div>
        `;
    wrapper.insertAdjacentHTML('beforeend', html);
    rmIndex++;
}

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