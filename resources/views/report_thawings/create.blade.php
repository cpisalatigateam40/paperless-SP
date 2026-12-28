@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <x-breadcrumb :items="[
        ['label' => 'Verifikasi Proses Thawing', 'url' => route('report_thawings.index')],
        ['label' => 'Tambah Data', 'url' => null],
    ]" />


    <div class="card shadow">
        <div class="card-header">
            <h4>Tambah Verifikasi Proses Thawing</h4>
        </div>

        <div class="card-body">

            <form action="{{ route('report_thawings.store') }}" method="POST">
                @csrf

                <div class="row mb-4">

                    <div class="col-md-6 mb-3">
                        <label>Tanggal</label>
                        <input type="date" name="date" class="form-control"
                            value="{{ old('date', now()->format('Y-m-d')) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label>Shift</label>
                        <input type="text" name="shift" class="form-control"
                            value="{{ session('shift_number') }}-{{ session('shift_group') }}" required>
                    </div>

                </div>

                <hr>

                <h5>Detail Pemeriksaan</h5>

                <div id="detail-wrapper">

                    <div class="detail-item card mb-3 p-3">

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label>Waktu Thawing Awal</label>
                                <input type="time" name="details[0][start_thawing_time]" class="form-control"
                                    value="{{ now()->format('H:i') }}">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label>Waktu Thawing Akhir</label>
                                <input type="time" name="details[0][end_thawing_time]" class="form-control"
                                    value="{{ now()->format('H:i') }}">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label d-block">Kondisi awal kemasan RM</label>
                                <div class="form-check form-check-inline">
                                    <input type="radio" name="details[0][package_condition]" value="utuh"
                                        class="form-check-input" id="package_condition_ok_0" checked>
                                    <label class="form-check-label" for="package_condition_ok_0">Utuh</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input type="radio" name="details[0][package_condition]" value="sobek"
                                        class="form-check-input" id="package_condition_x_0">
                                    <label class="form-check-label" for="package_condition_x_0">Sobek</label>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label>Nama Bahan Baku</label>
                                <select name="details[0][raw_material_uuid]" class="form-control select2">
                                    <option value="">Pilih RM</option>

                                    @foreach($rawMaterials as $rm)
                                    <option value="{{ $rm->uuid }}">
                                        {{ $rm->material_name }}
                                    </option>
                                    @endforeach

                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label>Kode Produksi</label>
                                <input type="text" name="details[0][production_code]" class="form-control production-code"
                                autocomplete="off"
                                placeholder="Contoh: QK 27 801 AZ P"
                                pattern="[A-Z][A-L] (0[1-9]|[12][0-9]|3[01]) [0-9A-HO][0-9]{2} [A-Z0-9]{2} [A-Z0-9]"
                                title="Format: YM DD LNN XZ P, contoh QK 27 801 AZ P">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label>Jumlah (kg)</label>
                                <input type="number" step="0.01" name="details[0][qty]" class="form-control">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label d-block">Kondisi Ruang</label>
                                <div class="form-check form-check-inline">
                                    <input type="radio" name="details[0][room_condition]" value="OK"
                                        class="form-check-input" id="room_condition_ok_0" checked>
                                    <label class="form-check-label" for="room_condition_ok_0">OK</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input type="radio" name="details[0][room_condition]" value="Tidak OK"
                                        class="form-check-input" id="room_condition_x_0">
                                    <label class="form-check-label" for="room_condition_x_0">Tidak OK</label>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label>Waktu Pemeriksaan</label>
                                <input type="time" name="details[0][inspection_time]" class="form-control"
                                    value="{{ now()->format('H:i') }}">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label>Suhu Ruang (°C)</label>
                                <input type="number" step="0.01" name="details[0][room_temp]" class="form-control">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label>Suhu Air Thawing (°C)</label>
                                <input type="number" step="0.01" name="details[0][water_temp]" class="form-control">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label>Suhu Produk (°C)</label>
                                <input type="number" step="0.01" name="details[0][product_temp]" class="form-control">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label d-block">Kondisi Produk</label>
                                <div class="form-check form-check-inline">
                                    <input type="radio" name="details[0][product_condition]" value="OK"
                                        class="form-check-input" id="product_condition_ok_0" checked>
                                    <label class="form-check-label" for="product_condition_ok_0">OK</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input type="radio" name="details[0][product_condition]" value="Tidak OK"
                                        class="form-check-input" id="product_condition_x_0">
                                    <label class="form-check-label" for="product_condition_x_0">Tidak OK</label>
                                </div>
                            </div>

                        </div>

                        <div class="text-end">
                            <button type="button" class="btn btn-danger remove-row">
                                Hapus
                            </button>
                        </div>

                    </div>

                </div>


                <button type="button" class="btn btn-info btn-sm mb-3" id="add-row">
                    Tambah Detail Pemeriksaan
                </button>

                <hr>

                <a href="{{ url()->previous() }}" class="btn btn-secondary">Kembali</a>

                <button class="btn btn-success">
                    Simpan
                </button>

            </form>

        </div>
    </div>
</div>
@endsection


@section('script')

<script>
let row = 1

$('#add-row').click(function() {

    let html = `
<div class="detail-item card mb-3 p-3">

<div class="row">

<div class="col-md-6 mb-3">
<label>Waktu Thawing Awal</label>
<input type="time" name="details[${row}][start_thawing_time]" class="form-control" value="{{ now()->format('H:i') }}">
</div>

<div class="col-md-6 mb-3">
<label>Waktu Thawing Akhir</label>
<input type="time" name="details[${row}][end_thawing_time]" class="form-control" value="{{ now()->format('H:i') }}">
</div>

<div class="col-md-6 mb-3">
    <label class="form-label d-block">Kondisi awal kemasan RM</label>
    <div class="form-check form-check-inline">
        <input type="radio" name="details[${row}][package_condition]" value="utuh"
            class="form-check-input" id="package_condition_ok_${row}" checked>
        <label class="form-check-label" for="package_condition_ok_${row}">Utuh</label>
    </div>
    <div class="form-check form-check-inline">
        <input type="radio" name="details[${row}][package_condition]" value="sobek"
            class="form-check-input" id="package_condition_x_${row}">
        <label class="form-check-label" for="package_condition_x_${row}">Sobek</label>
    </div>
</div>

<div class="col-md-6 mb-3">
<label>Nama Bahan Baku</label>
<select name="details[${row}][raw_material_uuid]" class="form-control select2">
<option value="">Pilih RM</option>

@foreach($rawMaterials as $rm)
<option value="{{ $rm->uuid }}">
{{ $rm->material_name }}
</option>
@endforeach

</select>
</div>

<div class="col-md-6 mb-3">
<label>Kode Produksi</label>
<input type="text" name="details[${row}][production_code]" class="form-control production-code"
    autocomplete="off"
    placeholder="Contoh: QK 27 801 AZ P"
    pattern="[A-Z][A-L] (0[1-9]|[12][0-9]|3[01]) [0-9A-HO][0-9]{2} [A-Z0-9]{2} [A-Z0-9]"
    title="Format: YM DD LNN XZ P, contoh QK 27 801 AZ P">
</div>

<div class="col-md-6 mb-3">
<label>Jumlah (kg)</label>
<input type="number" step="0.01" name="details[${row}][qty]" class="form-control">
</div>

<div class="col-md-6 mb-3">
    <label class="form-label d-block">Kondisi Ruang</label>
    <div class="form-check form-check-inline">
        <input type="radio" name="details[${row}][room_condition]" value="OK"
            class="form-check-input" id="room_condition_ok_${row}" checked>
        <label class="form-check-label" for="room_condition_ok_${row}">OK</label>
    </div>
    <div class="form-check form-check-inline">
        <input type="radio" name="details[${row}][room_condition]" value="Tidak OK"
            class="form-check-input" id="room_condition_x_${row}">
        <label class="form-check-label" for="room_condition_x_${row}">Tidak OK</label>
    </div>
</div>

<div class="col-md-6 mb-3">
<label>Waktu Pemeriksaan</label>
<input type="time" name="details[${row}][inspection_time]" class="form-control" value="{{ now()->format('H:i') }}">
</div>

<div class="col-md-6 mb-3">
<label>Suhu Ruang (°C)</label>
<input type="number" step="0.01" name="details[${row}][room_temp]" class="form-control">
</div>

<div class="col-md-6 mb-3">
<label>Suhu Air Thawing (°C)</label>
<input type="number" step="0.01" name="details[${row}][water_temp]" class="form-control">
</div>

<div class="col-md-6 mb-3">
<label>Suhu Produk (°C)</label>
<input type="number" step="0.01" name="details[${row}][product_temp]" class="form-control">
</div>

<div class="col-md-6 mb-3">
    <label class="form-label d-block">Kondisi Produk</label>
    <div class="form-check form-check-inline">
        <input type="radio" name="details[${row}][product_condition]" value="OK"
            class="form-check-input" id="product_condition_ok_${row}" checked>
        <label class="form-check-label" for="product_condition_ok_${row}">OK</label>
    </div>
    <div class="form-check form-check-inline">
        <input type="radio" name="details[${row}][product_condition]" value="Tidak OK"
            class="form-check-input" id="product_condition_x_${row}">
        <label class="form-check-label" for="product_condition_x_${row}">Tidak OK</label>
    </div>
</div>

</div>

<div class="text-end">
<button type="button" class="btn btn-danger remove-row">Hapus</button>
</div>

</div>
`

    $('#detail-wrapper').append(html)

    row++

})

$(document).on('click', '.remove-row', function() {
    $(this).closest('.detail-item').remove()
})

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