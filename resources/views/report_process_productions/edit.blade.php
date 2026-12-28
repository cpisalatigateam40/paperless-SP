@extends('layouts.app')

@php
    $auditMode = $report->is_audit || request()->boolean('audit');
@endphp

@section('content')
<div class="container-fluid">
    @if ($report->is_audit)
        <x-audit-banner />
    @endif

    <x-breadcrumb :items="[
        [
            'label' => $auditMode ? 'Verifikasi Proses Mixing, Chopping, dan Emulsifying (Audit)' : 'Verifikasi Proses Mixing, Chopping, dan Emulsifying',
            'url'   => $auditMode ? route('report_process_productions.audit') : route('report_process_productions.index'),
        ],
        ['label' => 'Edit Data', 'url' => null],
    ]" />
    <div class="card shadow">
        <div class="card-header">
            <h4>Edit Verifikasi Proses Mixing, Chopping, dan Emulsifying</h4>
        </div>
        <div class="card-body">

            @php
            $detail = $report->detail->first();
            @endphp

            <form action="{{ route('report_process_productions.update', $report->uuid) }}" method="POST">
                @csrf
                @method('PUT')

                {{-- HEADER --}}
                <div class="row">
                    <div class="mb-3 col-md-6">
                        <label>Tanggal</label>
                        <input type="date" name="date" class="form-control" value="{{ old('date', $report->date) }}"
                            required>
                    </div>

                    <div class="mb-3 col-md-6">
                        <label>Shift</label>
                        <input type="text" name="shift" class="form-control" value="{{ old('shift', $report->shift) }}"
                            required>
                    </div>
                </div>

                <hr>

                {{-- DETAIL PRODUK --}}
                <h5 class="mt-4 font-weight-bold">Detail Produk</h5>

                <div class="row mb-4">
                    <div class="col-md-12">
                        <label>Produk</label>
                        <select name="product_uuid" id="product-select" class="form-control select2" required>
                            <option value="">-- Pilih Produk --</option>
                            @foreach ($products as $product)
                            <option value="{{ $product->uuid }}"
                                {{ old('product_uuid', $detail->product_uuid) == $product->uuid ? 'selected' : '' }}>
                                {{ $product->product_name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Gramase</label>
                        <input type="number" step="0.01" name="gramase" class="form-control"
                            value="{{ old('gramase', $detail->gramase) }}">
                    </div>
                    <div class="col-md-6">
                        <label>Kode Produksi</label>
                        <input type="text" name="production_code" class="form-control production-code"
                        autocomplete="off"
                        value="{{ old('production_code', $detail->production_code) }}"
                        placeholder="Contoh: QK 27 801 AZ P"
                        title="Format: YM DD LNN XZ P, contoh QK 27 801 AZ P">
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label>Formula</label>
                        <select name="formula_uuid" id="formula-select" class="form-control">
                            <option value="">-- Pilih Formula --</option>
                            @foreach($formulas as $formula)
                            <option value="{{ $formula->uuid }}"
                                {{ old('formula_uuid', $detail->formula_uuid) == $formula->uuid ? 'selected' : '' }}>
                                {{ $formula->formula_name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label>Waktu Mixing</label>
                        <input type="text" name="mixing_time" class="form-control"
                            value="{{ old('mixing_time', $detail->mixing_time) }}">
                    </div>

                    <div class="col-md-6">
                        <label>Nama Mesin Mixer/Chopper</label>
                        <input type="text" name="machine_name" class="form-control" placeholder="Nama Mesin Mixer/Chopper"
                            value="{{ old('machine_name', $detail->machine_name) }}">
                    </div>
                </div>

                <hr>

                {{-- ITEM FORMULASI --}}
                <h5 class="mt-4 font-weight-bold">Item Formulasi</h5>
                <div id="formulation-container" data-current-formula="{{ $detail->formula_uuid }}">
                    @foreach($detail->items as $item)
                    <div class="border p-2 mb-2">
                        <p><strong>{{ $item->material_name ?? $item->formulation?->rawMaterial?->material_name ?? $item->formulation?->premix?->name ?? '-' }}</strong>
                        </p>
                        <p class="text-muted mb-2">Standard: <strong class="standard-weight">{{ $item->formulation?->weight }}</strong> kg</p>
                        <input type="hidden" name="formulation_uuids[]" value="{{ $item->formulation_uuid }}">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <input type="number" step="0.00001" name="actual_weight[{{ $item->formulation_uuid }}]"
                                    class="form-control actual-weight"
                                    data-standard="{{ $item->formulation?->weight }}"
                                    value="{{ old('actual_weight.'.$item->formulation_uuid, $item->actual_weight) }}"
                                    placeholder="Berat Aktual (kg)">
                            </div>
                            <div class="col-md-4 mb-3">
                                <select name="sensory[{{ $item->formulation_uuid }}]" class="form-control sensory-select">
                                    <option value="">-- Pilih --</option>
                                    <option value="OK"
                                        {{ old('sensory.'.$item->formulation_uuid, $item->sensory) == 'OK' ? 'selected' : '' }}>
                                        OK</option>
                                    <option value="Tidak OK"
                                        {{ old('sensory.'.$item->formulation_uuid, $item->sensory) == 'Tidak OK' ? 'selected' : '' }}>
                                        Tidak OK</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                @php
                                    $savedValue = ($item->source_type && $item->source_uuid)
                                        ? $item->source_type . ':' . $item->source_uuid
                                        : $item->prod_code;
                                @endphp
                                <select name="prod_code[{{ $item->formulation_uuid }}]"
                                        class="form-control prod-code-select"
                                        data-material="{{ $item->formulation?->raw_material_uuid ?? $item->formulation?->premix_uuid }}"
                                        data-name="{{ $item->material_name ?? $item->formulation?->rawMaterial?->material_name ?? $item->formulation?->premix?->name }}"
                                        data-selected="{{ $savedValue }}"
                                        data-selected-text="{{ $item->prod_code }}">
                                    <option></option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <input type="number" step="0.1" name="temperature[{{ $item->formulation_uuid }}]"
                                    class="form-control"
                                    value="{{ old('temperature.'.$item->formulation_uuid, $item->temperature) }}"
                                    placeholder="Suhu (℃)">
                            </div>
                            <div class="col-md-4 mb-3">
                                <input type="text" name="keterangan[{{ $item->formulation_uuid }}]"
                                    class="form-control"
                                    value="{{ old('keterangan.'.$item->formulation_uuid, $item->keterangan) }}"
                                    placeholder="Keterangan">
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>


                <h5 class="mt-4 font-weight-bold">Hasil Proses</h5>
                <div class="row mb-4">
                    <div class="col-md-6">
                        <label>Hasil Penggilingan</label>
                        <input type="text" name="hasil_penggilingan" class="form-control"
                            value="{{ old('hasil_penggilingan', $detail->hasil_penggilingan) }}">
                    </div>
                    <div class="col-md-6">
                        <label>Hasil Pencampuran</label>
                        <input type="text" name="hasil_pencampuran" class="form-control"
                            value="{{ old('hasil_pencampuran', $detail->hasil_pencampuran) }}">
                    </div>
                </div>

                <h5 class="mt-4 font-weight-bold">Penggunaan Rework</h5>
                <div class="row mt-4">
                    <div class="mb-3 col-md-3">
                        <label>Rework (kg)</label>
                        <input type="number" step="0.001" name="rework_kg" class="form-control"
                            value="{{ old('rework_kg', $detail->rework_kg) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Produk Rework</label>
                        <select name="rework_product_uuid" class="form-control select2">
                            <option value="">-- Pilih Produk Rework --</option>
                            @foreach ($products as $product)
                            <option value="{{ $product->uuid }}"
                                {{ old('rework_product_uuid', $detail->rework_product_uuid) == $product->uuid ? 'selected' : '' }}>
                                {{ $product->product_name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3 col-md-3">
                        <label>Rework (%)</label>
                        <input type="number" step="0.01" name="rework_percent" class="form-control"
                            value="{{ old('rework_percent', $detail->rework_percent) }}">
                    </div>
                    <div class="mb-3 col-md-3">
                        <label>Total Bahan (kg)</label>
                        <input type="number" step="0.01" name="total_material" class="form-control"
                            value="{{ old('total_material', $detail->total_material) }}">
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-md-12">
                        <label>Catatan After Rework</label>
                        <textarea name="detail_notes" class="form-control" rows="2">{{ old('detail_notes', $detail->notes) }}</textarea>
                    </div>
                </div>

                <hr>

                {{-- EMULSIFYING --}}
                <h5 class="mt-4 font-weight-bold">Emulsifying</h5>
                <div class="row mb-3">
                    <div class="col">
                        <label>Suhu Standar Campuran (°C)</label>
                        <input type="text" name="standard_mixture_temp" class="form-control"
                            value="{{ old('standard_mixture_temp', $detail->emulsifying->standard_mixture_temp) }}">
                    </div>
                    <div class="col">
                        <label>Suhu Aktual 1 (°C)</label>
                        <input type="number" step="0.1" name="actual_mixture_temp_1" id="actual_mixture_temp_1"
                            class="form-control"
                            value="{{ old('actual_mixture_temp_1', $detail->emulsifying->actual_mixture_temp_1) }}">
                    </div>
                    <div class="col">
                        <label>Suhu Aktual 2 (°C)</label>
                        <input type="number" step="0.1" name="actual_mixture_temp_2" id="actual_mixture_temp_2"
                            class="form-control"
                            value="{{ old('actual_mixture_temp_2', $detail->emulsifying->actual_mixture_temp_2) }}">
                    </div>
                    <div class="col">
                        <label>Suhu Aktual 3 (°C)</label>
                        <input type="number" step="0.1" name="actual_mixture_temp_3" id="actual_mixture_temp_3"
                            class="form-control"
                            value="{{ old('actual_mixture_temp_3', $detail->emulsifying->actual_mixture_temp_3) }}">
                    </div>
                    <div class="col">
                        <label>Rata-rata Suhu (°C)</label>
                        <input type="text" name="average_mixture_temp" id="average_mixture_temp" class="form-control"
                            value="{{ old('average_mixture_temp', $detail->emulsifying->average_mixture_temp) }}"
                            readonly>
                    </div>
                </div>

                {{-- SENSORIK --}}
                <h5 class="mt-4 font-weight-bold">Sensorik</h5>
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label class="form-label d-block">Homogenitas</label>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="homogeneous" value="OK"
                                class="form-check-input" id="homogeneous_ok"
                                {{ old('homogeneous', $detail->sensoric->homogeneous) == 'OK' ? 'checked' : '' }}>
                            <label class="form-check-label" for="homogeneous_ok">OK</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="homogeneous" value="Tidak OK"
                                class="form-check-input" id="homogeneous_tidak_ok"
                                {{ old('homogeneous', $detail->sensoric->homogeneous) == 'Tidak OK' ? 'checked' : '' }}>
                            <label class="form-check-label" for="homogeneous_tidak_ok">Tidak OK</label>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label d-block">Kekentalan</label>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="stiffness" value="OK"
                                class="form-check-input" id="stiffness_ok"
                                {{ old('stiffness', $detail->sensoric->stiffness) == 'OK' ? 'checked' : '' }}>
                            <label class="form-check-label" for="stiffness_ok">OK</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="stiffness" value="Tidak OK"
                                class="form-check-input" id="stiffness_tidak_ok"
                                {{ old('stiffness', $detail->sensoric->stiffness) == 'Tidak OK' ? 'checked' : '' }}>
                            <label class="form-check-label" for="stiffness_tidak_ok">Tidak OK</label>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label d-block">Aroma</label>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="aroma" value="OK"
                                class="form-check-input" id="aroma_ok"
                                {{ old('aroma', $detail->sensoric->aroma) == 'OK' ? 'checked' : '' }}>
                            <label class="form-check-label" for="aroma_ok">OK</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="aroma" value="Tidak OK"
                                class="form-check-input" id="aroma_tidak_ok"
                                {{ old('aroma', $detail->sensoric->aroma) == 'Tidak OK' ? 'checked' : '' }}>
                            <label class="form-check-label" for="aroma_tidak_ok">Tidak OK</label>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label d-block">Benda Asing</label>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="foreign_object" value="Tidak Terdeteksi"
                                class="form-check-input" id="foreign_object_ok"
                                {{ old('foreign_object', $detail->sensoric->foreign_object) == 'Tidak Terdeteksi' ? 'checked' : '' }}>
                            <label class="form-check-label" for="foreign_object_ok">Tidak Terdeteksi</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="foreign_object" value="Terdeteksi"
                                class="form-check-input" id="foreign_object_x"
                                {{ old('foreign_object', $detail->sensoric->foreign_object) == 'Terdeteksi' ? 'checked' : '' }}>
                            <label class="form-check-label" for="foreign_object_x">Terdeteksi</label>
                        </div>
                    </div>
                </div>

                {{-- TUMBLING --}}
                <h5 class="mt-4 font-weight-bold">Tumbling</h5>
                <div class="row">
                    <div class="mb-3 col-md-4">
                        <label>Proses Tumbling</label>
                        <input type="text" name="tumbling_process" class="form-control"
                            value="{{ old('tumbling_process', $detail->tumbling->tumbling_process) }}">
                    </div>
                     <div class="mb-3 col-md-4">
                        <label>Lama Proses (Menit)</label>
                        <input type="number" step="1" name="process_duration" class="form-control" placeholder="mis: 3"
                            value="{{ old('process_duration', $detail->tumbling->process_duration) }}">
                    </div>
                    <div class="mb-3 col-md-4">
                        <label>Suhu Akhir Tumbling (°C)</label>
                        <input type="number" step="0.1" name="final_temperature" class="form-control" placeholder="mis: 12.5"
                            value="{{ old('final_temperature', $detail->tumbling->final_temperature) }}">
                    </div>
                </div>


                {{-- AGING --}}
                <h5 class="mt-4 font-weight-bold">Aging</h5>
                <div class="row">
                    <div class="mb-3 col-md-6">
                        <label>Proses Aging</label>
                        <input type="text" name="aging_process" class="form-control"
                            value="{{ old('aging_process', $detail->aging->aging_process) }}">
                    </div>
                    <div class="mb-3 col-md-6">
                        <label>Hasil Stuffing</label>
                        <input type="text" name="stuffing_result" class="form-control"
                            value="{{ old('stuffing_result', $detail->aging->stuffing_result) }}">
                    </div>
                </div>

                <h5 class="mt-4 font-weight-bold">Catatan</h5>
                <div class="mb-3">
                    <label>Catatan Umum</label>
                    <textarea name="report_notes" class="form-control" rows="3">{{ old('report_notes', $report->notes) }}</textarea>
                </div>

                <a href="{{ url()->previous() }}" class="btn btn-secondary mt-3">Kembali</a>
                <button type="submit" class="btn {{ $report->is_audit ? 'btn-audit' : 'btn-success' }} mt-3">
                    @if ($report->is_audit)
                        <i class="fas fa-user-shield"></i> Update Data Audit
                    @else
                        Update
                    @endif
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
// ===== Hitung rata-rata suhu otomatis =====
function hitungRataRataSuhu() {
    const temp1 = parseFloat(document.getElementById('actual_mixture_temp_1').value) || 0;
    const temp2 = parseFloat(document.getElementById('actual_mixture_temp_2').value) || 0;
    const temp3 = parseFloat(document.getElementById('actual_mixture_temp_3').value) || 0;

    const jumlah = [temp1, temp2, temp3].filter(t => t > 0).length;
    const total = temp1 + temp2 + temp3;

    const rataRata = jumlah > 0 ? (total / jumlah).toFixed(2) : '';
    document.getElementById('average_mixture_temp').value = rataRata;
}

function esc(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
}

function loadProdCodeOptions() {
    const selects = document.querySelectorAll('.prod-code-select:not([data-ready])');
    if (!selects.length) return;

    const params = new URLSearchParams();
    selects.forEach(s => params.append('material_uuids[]', s.dataset.material));
    selects.forEach(s => params.append('names[' + s.dataset.material + ']', s.dataset.name || ''));   // <-- baru
    params.append('date', document.querySelector('input[name="date"]').value);

    fetch(@json(route('report_process_productions.getProdCodeOptions')) + '?' + params)
        .then(r => {
            if (!r.ok) throw new Error('prod-code-options HTTP ' + r.status);
            return r.json();
        })
        .then(map => {
            selects.forEach(sel => {
                (map[sel.dataset.material] || []).forEach(o => sel.add(new Option(o.text, o.value)));

                // pertahankan nilai tersimpan walau di luar rentang tanggal
                const saved = sel.dataset.selected;
                if (saved) {
                    if (![...sel.options].some(o => o.value === saved)) {
                        sel.add(new Option(sel.dataset.selectedText || saved, saved));
                    }
                    sel.value = saved;
                }

                $(sel).select2({ tags: true, width: '100%', placeholder: 'Kode Produksi', allowClear: true });
                sel.dataset.ready = '1';
            });
        })
        .catch(err => console.error(err));
}

['actual_mixture_temp_1', 'actual_mixture_temp_2', 'actual_mixture_temp_3'].forEach(id => {
    document.getElementById(id).addEventListener('input', hitungRataRataSuhu);
});

// ===== Auto isi standard saat berat aktual kosong & cek toleransi sensory =====
function initActualWeightListeners() {
    const weightInputs = document.querySelectorAll('.actual-weight');

    weightInputs.forEach(input => {
        if (input.dataset.bound === "true") return;

        const standard = parseFloat(input.dataset.standard);
        const sensorySelect = input.closest('.row').querySelector('.sensory-select');

        function updateSensoryBasedOnWeight() {
            const actual = parseFloat(input.value);
            if (isNaN(actual) || !sensorySelect) {
                if (sensorySelect) sensorySelect.value = "";
                return;
            }

            const deviation = Math.abs(actual - standard);
            const tolerance = standard * 0.05;

            sensorySelect.value = deviation <= tolerance ? 'OK' : 'Tidak OK';
        }

        input.addEventListener('input', updateSensoryBasedOnWeight);
        input.dataset.bound = "true";
    });
}

// Bind listener untuk item yang sudah ada dari database saat halaman pertama kali load
document.addEventListener('DOMContentLoaded', function () {
    initActualWeightListeners();
    loadProdCodeOptions();
});

// ===== Ganti Produk -> reload daftar Formula =====
document.getElementById('product-select').addEventListener('change', function() {
    const productUuid = this.value;
    const formulaSelect = document.getElementById('formula-select');
    const container = document.getElementById('formulation-container');
    const getFormulasUrl = @json(route('report_process_productions.getFormulas', ['productUuid' => 'PRODUCT_UUID_PLACEHOLDER']));

    formulaSelect.innerHTML = '<option value="">-- Pilih Formula --</option>';
    container.innerHTML = '';

    if (!productUuid) return;

    fetch(getFormulasUrl.replace('PRODUCT_UUID_PLACEHOLDER', productUuid))
        .then(res => res.json())
        .then(data => {
            data.formulas.forEach(formula => {
                const opt = document.createElement('option');
                opt.value = formula.uuid;
                opt.textContent = formula.formula_name;
                formulaSelect.appendChild(opt);
            });
        });
});

// ===== Ganti Formula -> reload Item Formulasi =====
document.getElementById('formula-select').addEventListener('change', function() {
    const formulaUuid = this.value;
    const container = document.getElementById('formulation-container');
    const getFormulationsUrl = @json(route('report_process_productions.getFormulations', ['formulaUuid' => 'FORMULA_UUID_PLACEHOLDER']));

    container.innerHTML = '';

    if (!formulaUuid) return;

    fetch(getFormulationsUrl.replace('FORMULA_UUID_PLACEHOLDER', formulaUuid))
        .then(res => res.json())
        .then(data => {
            if (data.raw_materials.length) {
                container.insertAdjacentHTML('beforeend', `<h6><strong>A. BAHAN BAKU</strong></h6>`);
                data.raw_materials.forEach((fm, index) => {
                    container.insertAdjacentHTML('beforeend', buildItemHtml(fm, index));
                });
            }

            if (data.premixes.length) {
                container.insertAdjacentHTML('beforeend', `<h6 class="mt-4"><strong>B. PREMIX / BAHAN TAMBAHAN</strong></h6>`);
                data.premixes.forEach((fm, index) => {
                    container.insertAdjacentHTML('beforeend', buildItemHtml(fm, index));
                });
            }

            initActualWeightListeners();
            loadProdCodeOptions();
        });
});

function buildItemHtml(fm, index) {
    const name = fm.raw_material?.material_name ?? fm.premix?.name ?? '-';
    return `
        <div class="border p-2 mb-2">
            <p><strong>${index + 1}. ${name}</strong></p>
            <p class="text-muted mb-2">Standard: <strong class="standard-weight">${fm.weight}</strong> kg</p>
            <input type="hidden" name="formulation_uuids[]" value="${fm.uuid}">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <input type="number"
                        step="0.00001"
                        name="actual_weight[${fm.uuid}]"
                        class="form-control actual-weight"
                        placeholder="Berat Aktual (kg)"
                        data-standard="${fm.weight}"
                        value="${fm.weight}">
                </div>
                <div class="col-md-4 mb-3">
                    <select name="sensory[${fm.uuid}]" class="form-control sensory-select">
                        <option value="OK">OK</option>
                        <option value="Tidak OK">Tidak OK</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <select name="prod_code[${fm.uuid}]" class="form-control prod-code-select"
                            data-material="${fm.raw_material_uuid || fm.premix_uuid}"
                            data-name="${esc(name)}">
                        <option></option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <input type="number" step="0.1" name="temperature[${fm.uuid}]" class="form-control" placeholder="Suhu (℃)">
                </div>
                <div class="col-md-4 mb-3">
                    <input type="text" name="keterangan[${fm.uuid}]" class="form-control" placeholder="Keterangan">
                </div>
            </div>
        </div>`;
}

const PROD_CODE_PATTERN = '[A-Z][A-L] (0[1-9]|[12][0-9]|3[01]) [0-9A-HO][0-9]{2} [A-Z0-9]{2} [A-Z0-9]';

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
    input.setAttribute('pattern', PROD_CODE_PATTERN); // wajib hanya untuk kode yang diubah

    let pos = 0, count = 0;
    while (pos < input.value.length && count < before) {
        if (input.value[pos] !== ' ') count++;
        pos++;
    }
    input.setSelectionRange(pos, pos);
});
</script>
@endsection