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
            'label' => $auditMode ? 'Verifikasi Proses Pembekuan, Pengemasan Sekunder, dan Release Produk (Audit)' : 'Verifikasi Proses Pembekuan, Pengemasan Sekunder, dan Release Produk',
            'url'   => $auditMode ? route('report_freez_packagings.audit') : route('report_freez_packagings.index'),
        ],
        ['label' => 'Edit Data', 'url' => null],
    ]" />

    <div class="card shadow">
        <div class="card-header">
            <h4 class="mb-4">Edit Verifikasi Proses Pembekuan, Pengemasan Sekunder, dan Release Produk</h4>
        </div>

        <div class="card-body">
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <form id="reportFreezPackagingForm" action="{{ route('report_freez_packagings.update', $report->uuid) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row mb-5">
                    <div class="col-md-6">
                        <label>Tanggal</label>
                        <input type="date" name="date" class="form-control"
                            value="{{ \Carbon\Carbon::parse($report->date)->format('Y-m-d') }}">
                    </div>
                    <div class="col-md-6">
                        <label>Shift</label>
                        <input type="text" name="shift" class="form-control" value="{{ $report->shift }}">
                    </div>
                </div>

                <hr>

                <h5 class="mt-5">Detail Produk</h5>
                <div id="detail-container"></div>

                <div class="row">
                    <div class="col-md-12 mb-5">
                        <label>Catatan Laporan</label>
                        <textarea name="notes" class="form-control" rows="3"
                            placeholder="Masukkan catatan laporan...">{{ $report->notes }}</textarea>
                    </div>
                </div>

                <a href="{{ url()->previous() }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn {{ $report->is_audit ? 'btn-audit' : 'btn-success' }}">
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
let index = 0;
const productList = @json($products);

// amankan teks bebas sebelum dimasukkan ke HTML
const esc = v => String(v ?? '')
    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
    .replace(/>/g, '&gt;').replace(/"/g, '&quot;');

const sel = (a, b) => a === b ? 'selected' : '';

function renderProductOptions(selectedUuid = '') {
    return productList.map(p =>
        `<option value="${p.uuid}" ${sel(p.uuid, selectedUuid)}>${esc(p.product_name)}</option>`
    ).join('');
}

function renderCodeOption(detail) {
    if (!detail?.production_code) return '';

    const value = detail.source_type === 'md_product'
        ? 'md_product:' + detail.source_uuid
        : detail.production_code;

    return `<option value="${esc(value)}" selected>${esc(detail.production_code)}</option>`;
}

function renderGramOption(detail) {
    if (detail?.gramase === null || detail?.gramase === undefined || detail.gramase === '') return '';

    const num = Number(detail.gramase);
    const linked = detail.source_type === 'md_product';
    const value = linked ? 'md_product:' + detail.source_uuid : num;
    const text = linked ? `${num} gr — ${detail.production_code}` : num;

    return `<option value="${esc(value)}" selected>${esc(text)}</option>`;
}

function renderDocs(docs, field, i) {
    return (docs ?? []).map(doc => `
        <div class="col-md-2 mb-2">
            <div class="card">
                <a href="/storage/${doc.image}" target="_blank">
                    <img src="/storage/${doc.image}" class="img-thumbnail"
                        style="width:100%;height:120px;object-fit:cover;">
                </a>
                <div class="card-body p-1 text-center">
                    <input type="checkbox" name="details[${i}][${field}][]" value="${doc.uuid}">
                    <small>Hapus</small>
                </div>
            </div>
        </div>
    `).join('');
}

function addDetailRow(detail = null) {
    const container = document.getElementById('detail-container');
    const currentTime = new Date().toLocaleTimeString('it-IT', { hour: '2-digit', minute: '2-digit' });
    const freezing = detail?.freezing;
    const kartoning = detail?.kartoning;

    const temps = freezing?.actual_temps?.length ? freezing.actual_temps : [null];
    const tempsHtml = temps.map(temp => `
        <div class="input-group mb-2">
            <input type="number" step="0.0000001"
                name="details[${index}][freezing][actual_temps][]" class="form-control"
                value="${temp === null || temp === '' ? '' : Number(temp).toFixed(2)}">
        </div>
    `).join('');

    const html = `
<div class="card mb-4 p-3 border">
    <input type="hidden" name="details[${index}][uuid]" value="${detail?.uuid ?? ''}">

    <div class="d-flex justify-content-between align-items-center">
        <h6 style="font-weight:bold; margin-bottom:1rem;">Detail #${index + 1}</h6>
        <button type="button" class="btn btn-sm btn-danger" onclick="confirmRemoveDetail(this)">Hapus</button>
    </div>

    <div class="row detail-row">
        <div class="col-md-6 mb-3">
            <label>Produk</label>
            <select name="details[${index}][product_uuid]" class="form-control select2-product">
                <option value="">- Pilih Produk -</option>
                ${renderProductOptions(detail?.product_uuid ?? '')}
            </select>
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label">Gramase</label>
            <select name="details[${index}][gramase]" class="form-control gramase-select">
                <option value=""></option>
                ${renderGramOption(detail)}
            </select>
        </div>
        <div class="col-md-6 mb-3">
            <label>Kode Produksi</label>
            <select name="details[${index}][production_code]" class="form-control production-code">
                <option value=""></option>
                ${renderCodeOption(detail)}
            </select>
        </div>
        <div class="col-md-6">
            <label>Best Before</label>
            <input type="date" name="details[${index}][best_before]" class="form-control best-before"
                value="${String(detail?.best_before ?? '').slice(0, 10)}">
        </div>
    </div>

    <h6 class="mt-5 mb-3" style="font-weight:bold;">Pembekuan</h6>
    <div class="row mb-3">
        <div class="col-md-6">
            <label>Tipe Mesin</label>
            <select name="details[${index}][freezing][machine_type]" class="form-control">
                <option value="">Pilih Tipe Mesin</option>
                <option value="IQF" ${sel(freezing?.machine_type, 'IQF')}>IQF</option>
                <option value="ABF" ${sel(freezing?.machine_type, 'ABF')}>ABF</option>
            </select>
        </div>
        <div class="col-md-6">
            <label>Nama Mesin</label>
            <input type="text" name="details[${index}][freezing][iqf_machine]" class="form-control"
                placeholder="Nama Mesin IQF" value="${esc(freezing?.iqf_machine)}">
        </div>
    </div>
    <div class="row mt-2 mb-3">
        <div class="col-md-6">
            <label>Waktu Mulai</label>
            <input type="time" name="details[${index}][start_time]" class="form-control"
                value="${detail?.start_time ?? currentTime}">
        </div>
        <div class="col-md-6">
            <label>Waktu Akhir</label>
            <input type="time" name="details[${index}][end_time]" class="form-control"
                value="${detail?.end_time ?? currentTime}">
        </div>
    </div>
    <div class="row">
        <div class="col-md-6">
            <label>Standard Suhu Produk (°C)</label>
            <input type="number" step="0.0000001" name="details[${index}][freezing][standard_temp]"
                class="form-control" value="${freezing?.standard_temp ?? '-18'}">
        </div>
        <div class="col-md-6">
            <label>Suhu Aktual Produk (°C)</label>
            <div class="actual-temp-wrapper">${tempsHtml}</div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-6">
            <label>Suhu Room IQF/ABF (°C)</label>
            <input type="number" step="0.0000001" name="details[${index}][freezing][iqf_room_temp]"
                class="form-control" value="${freezing?.iqf_room_temp ?? ''}">
        </div>
        <div class="col-md-6 mb-3">
            <label>Catatan Pembekuan</label>
            <textarea name="details[${index}][freezing][notes]" class="form-control" rows="1"
                placeholder="Masukkan catatan...">${esc(freezing?.notes)}</textarea>
        </div>
        <div class="col-md-12 mb-3">
            <label>Dokumentasi Kemasan Primer</label>
            <input type="file" name="details[${index}][documentation][]" class="form-control"
                accept="image/*" multiple>
            <div class="row mt-2">${renderDocs(detail?.documentations, 'delete_documentations', index)}</div>
        </div>
        <div class="col-md-6 d-none">
            <label>Suhu Suction IQF (°C)</label>
            <input type="number" step="0.0000001" name="details[${index}][freezing][iqf_suction_temp]"
                class="form-control" value="${freezing?.iqf_suction_temp ?? ''}">
        </div>
    </div>

    <div class="row mt-3 d-none">
        <div class="col-md-6">
            <label>Durasi Display (menit)</label>
            <input type="number" name="details[${index}][freezing][freezing_time_display]" class="form-control"
                value="${freezing?.freezing_time_display ?? ''}">
        </div>
        <div class="col-md-6">
            <label>Durasi Aktual (menit)</label>
            <input type="number" name="details[${index}][freezing][freezing_time_actual]" class="form-control"
                value="${freezing?.freezing_time_actual ?? ''}">
        </div>
    </div>

    <h6 class="mt-5 mb-3" style="font-weight:bold;">Pengemasan Sekunder</h6>
    <div class="row">
        <div class="col-md-6">
            <label class="form-label">Kondisi Kemasan Sekunder</label>
            <select name="details[${index}][kartoning][carton_condition]" class="form-control">
                <option value="✓" ${sel(kartoning?.carton_condition, '✓')}>✓</option>
                <option value="x" ${sel(kartoning?.carton_condition, 'x')}>x</option>
            </select>
        </div>
        <div class="col-md-6">
            <label>Label Kemasan Sekunder</label>
            <select name="details[${index}][kartoning][label_condition]" class="form-control">
                <option value="">Pilih</option>
                <option value="OK" ${sel(kartoning?.label_condition, 'OK')}>OK</option>
                <option value="Tidak OK" ${sel(kartoning?.label_condition, 'Tidak OK')}>Tidak OK</option>
            </select>
        </div>
    </div>

    <input type="hidden" name="details[${index}][kartoning][carton_code]" value="${esc(kartoning?.carton_code)}">
    <input type="hidden" name="details[${index}][kartoning][carton_weight_actual]" value="${esc(kartoning?.carton_weight_actual)}">

    <div class="row mt-3">
        <div class="col-md-6">
            <label>Isi Per Kemasan Sekunder</label>
            <input type="number" name="details[${index}][kartoning][content_bag]" class="form-control"
                value="${kartoning?.content_bag ?? ''}">
        </div>
        <div class="col-md-6 mb-3">
            <label>Isi Per Inner *RTG</label>
            <input type="number" name="details[${index}][kartoning][content_rtg]" class="form-control"
                value="${kartoning?.content_rtg ?? ''}">
        </div>
        <div class="col-md-6">
            <label>Isi per binded *prod. binded</label>
            <input type="number" name="details[${index}][kartoning][content_binded]" class="form-control"
                value="${kartoning?.content_binded ?? ''}">
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-6">
            <label>Standar Berat Hasil Kartoning (kg)</label>
            <input type="text" name="details[${index}][kartoning][carton_weight_standard]" class="form-control"
                value="${esc(kartoning?.carton_weight_standard)}" placeholder="contoh: 12-13">
        </div>
    </div>

    <div class="row kartoning-group mt-3" data-index="${index}">
        ${[1, 2, 3, 4, 5].map(i => `
        <div class="col-md-2">
            <label>Berat Aktual Hasil Karton ${i}</label>
            <input type="number" step="0.01" name="details[${index}][kartoning][weight_${i}]"
                class="form-control weight-input" value="${kartoning?.['weight_' + i] ?? ''}">
        </div>`).join('')}
        <div class="col-md-2">
            <label>Rata-Rata Berat</label>
            <input type="number" step="0.01" name="details[${index}][kartoning][avg_weight]"
                class="form-control avg-weight" value="${kartoning?.avg_weight ?? ''}">
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-6 mb-3">
            <label>Catatan Pengemasan Sekunder</label>
            <textarea name="details[${index}][kartoning][notes]" class="form-control"
                rows="1">${esc(kartoning?.notes)}</textarea>
        </div>
        <div class="col-md-12 mb-3">
            <label>Dokumentasi Pengemasan Sekunder</label>
            <input type="file" name="details[${index}][kartoning_documentation][]" class="form-control"
                accept="image/*" multiple>
            <div class="row mt-2">${renderDocs(detail?.kartoning_documentations, 'delete_kartoning_documentations', index)}</div>
        </div>
    </div>

    <h6 class="mt-5 mb-3" style="font-weight:bold;">Status Produk</h6>
    <div class="row mt-4">
        <div class="col-md-6 mb-3">
            <label>Status Release</label>
            <select name="details[${index}][release_status]" class="form-control">
                <option value="">Pilih Status</option>
                <option value="Release" ${sel(detail?.release_status, 'Release')}>Release</option>
                <option value="Hold" ${sel(detail?.release_status, 'Hold')}>Hold</option>
            </select>
        </div>
        <div class="col-md-6">
            <label>Tindakan Perbaikan</label>
            <input type="text" name="details[${index}][corrective_action]" class="form-control"
                value="${esc(detail?.corrective_action)}">
        </div>
        <div class="col-md-6 mb-3">
            <label>Catatan Status Produk</label>
            <textarea name="details[${index}][notes]" class="form-control" rows="1">${esc(detail?.notes)}</textarea>
        </div>
        <div class="col-md-6 d-none">
            <label class="form-label">Verifikasi Setelah Tindakan Koreksi</label>
            <select name="details[${index}][verif_after]" class="form-control">
                <option value="✓" ${sel(detail?.verif_after, '✓')}>✓</option>
                <option value="x" ${sel(detail?.verif_after, 'x')}>x</option>
            </select>
        </div>
    </div>
</div>`;

    container.insertAdjacentHTML('beforeend', html);
    index++;
}

// ===== Best before dari kode produksi =====
function formatDateLocal(date) {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

function calculateExpirationDate(batchCode, months) {
    const year = 2009 + (batchCode.charCodeAt(0) - 65);
    const month = batchCode.charCodeAt(1) - 64;
    const day = parseInt(batchCode.substring(2, 4), 10);

    if (month < 1 || month > 12 || day < 1 || day > 31) return '';

    // mulai dari tanggal 1 supaya tidak meluber ke bulan berikutnya
    const exp = new Date(year, month - 1 + months, 1);
    const lastDay = new Date(exp.getFullYear(), exp.getMonth() + 1, 0).getDate();
    exp.setDate(Math.min(day, lastDay));

    return formatDateLocal(exp);
}

// ===== Dropdown kode produksi =====
const getIndex = el => el.name.match(/details\[(\d+)\]/)[1];
const PFX = 'md_product:';
const isLinked = v => !!v && v.startsWith(PFX);
const field = (i, n) => $(`[name="details[${i}][${n}]"]`);
const hasOption = ($s, v) => $s.find('option').filter((n, o) => o.value === v).length > 0;

function setSelect($s, value, text) {
    if (value && !hasOption($s, value)) $s.append(new Option(text || value, value));
    $s.val(value).trigger('change.select2');
}

function initCodeSelect(i) {
    field(i, 'production_code').select2({ tags: true, allowClear: true, width: '100%', placeholder: 'Pilih / ketik kode produksi' });
    field(i, 'gramase').select2({
        tags: true, allowClear: true, width: '100%', placeholder: 'Gramase (gr)',
        createTag: p => {
            const t = $.trim(p.term);
            return /^\d+(\.\d+)?$/.test(t) ? { id: t, text: t } : null;
        }
    });
}

function pairSelects(i, from) {
    const $code = field(i, 'production_code');
    const $gram = field(i, 'gramase');
    const $me = from === 'code' ? $code : $gram;
    const $other = from === 'code' ? $gram : $code;
    const me = $me.val() || '';
    const other = $other.val() || '';

    if (isLinked(me)) {
        if (hasOption($other, me)) setSelect($other, me);
        else if (isLinked(other)) setSelect($other, '');
    } else if (isLinked(other)) {
        if (from === 'gram') {
            const text = ($code.data('src') || {})[other] || $code.find(':selected').text();
            setSelect($code, text, text);
        } else {
            setSelect($gram, '');
        }
    }
}

function fillBestBefore($code) {
    const match = $code.find(':selected').text().replace(/\s/g, '').match(/[A-Z]{2}\d{2}/i);
    const result = match ? calculateExpirationDate(match[0].toUpperCase(), 24) : '';
    const value = typeof result === 'string' ? result : (result?.expiration_date ?? '');

    $code.closest('.detail-row').find('.best-before').val(value);
}

function loadCodes(i, keep) {
    const $product = field(i, 'product_uuid');
    const $code = field(i, 'production_code');
    const $gram = field(i, 'gramase');
    const productUuid = $product.val();

    const pick = $s => keep
        ? { v: $s.val() || '', t: $s.find(':selected').text() }
        : { v: '', t: '' };
    const kCode = pick($code);
    const kGram = pick($gram);

    const token = Symbol();
    $code.data('token', token);

    const render = rows => {
        if ($code.data('token') !== token) return;
        const src = {};
        $code.empty().append(new Option('', ''));
        $gram.empty().append(new Option('', ''));
        rows.forEach(r => {
            // kode sama dengan yang tersimpan: pakai link tersimpan, jangan dobel
            const value = isLinked(kCode.v) && r.text === kCode.t ? kCode.v : r.value;
            src[value] = r.text;
            $code.append(new Option(r.text, value));
            if (r.gramase !== null) {
                const label = value === kGram.v ? kGram.t : `${r.gramase} gr — ${r.text}`;
                $gram.append(new Option(label, value));
            }
        });
        $code.data('src', src);
        setSelect($code, kCode.v, kCode.t);
        setSelect($gram, kGram.v, kGram.t);

        if (keep && !$code.closest('.detail-row').find('.best-before').val()) {
            fillBestBefore($code);
        }

        if (!keep && rows.length === 1) {
            setSelect($code, rows[0].value);
            pairSelects(i, 'code');
            fillBestBefore($code);
        }
    };

    if (!productUuid) { render([]); return; }
    if (!keep) render([]);

    $.get(@json(route('report_freez_packagings.prod_code_options')), {
        product_uuid: productUuid,
        date: $('input[name="date"]').val()
    }).done(render).fail(() => render([]));
}

// ===== Berat rata-rata =====
function calcAvgWeight(el) {
    const group = el.closest('.kartoning-group');
    const values = [...group.querySelectorAll('.weight-input')]
        .map(input => parseFloat(input.value))
        .filter(v => !isNaN(v));

    group.querySelector('.avg-weight').value = values.length
        ? (values.reduce((a, b) => a + b, 0) / values.length).toFixed(2)
        : '';
}

function confirmRemoveDetail(btn) {
    const card = btn.closest('.card');
    const message = 'Detail produk ini akan dihapus setelah Anda klik "Update". Lanjutkan?';

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Hapus detail?',
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) card.remove();
        });
    } else if (confirm(message)) {
        card.remove();
    }
}

// ===== Render data lama & inisialisasi =====
const existingDetails = @json($details);
existingDetails.forEach(detail => addDetailRow(detail));

$('.select2-product').select2({
    placeholder: '-- Pilih Produk --',
    allowClear: true,
    width: '100%'
});

$('select.production-code').each(function () {
    const i = getIndex(this);
    initCodeSelect(i);
    loadCodes(i, true);
});

document.querySelectorAll('.kartoning-group').forEach(group => {
    const inputs = [...group.querySelectorAll('.weight-input')];
    if (inputs.some(input => input.value !== '')) calcAvgWeight(inputs[0]);
});

document.addEventListener('input', function (e) {
    if (e.target.classList.contains('weight-input')) calcAvgWeight(e.target);
});

$(document).on('change', 'select[name$="[product_uuid]"]', function () {
    const i = getIndex(this);
    field(i, 'production_code').val('').trigger('change');
    loadCodes(i, false);
});

$('input[name="date"]').on('change', function () {
    $('select[name$="[product_uuid]"]').each(function () { loadCodes(getIndex(this), true); });
});

$(document).on('change', 'select.production-code', function () {
    pairSelects(getIndex(this), 'code');
    fillBestBefore($(this));
});

$(document).on('change', 'select.gramase-select', function () {
    const i = getIndex(this);
    const $code = field(i, 'production_code');
    const before = $code.find(':selected').text();
    pairSelects(i, 'gram');
    if ($code.find(':selected').text() !== before) fillBestBefore($code);
});

// ===== Kompres & validasi upload =====
const MAX_SIZE_MB = 2;
const MAX_FILES = 10;

function compressImage(file, quality = 0.5) {
    return new Promise((resolve, reject) => {
        if (!file.type.startsWith('image/')) return resolve(file);

        const reader = new FileReader();
        reader.onerror = () => reject(new Error('Gagal membaca file: ' + file.name));
        reader.onload = e => {
            const img = new Image();
            img.onerror = () => reject(new Error('Format gambar tidak didukung: ' + file.name));
            img.onload = () => {
                const scale = Math.min(1, 1024 / Math.max(img.width, img.height));
                const canvas = document.createElement('canvas');
                canvas.width = img.width * scale;
                canvas.height = img.height * scale;
                canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);

                canvas.toBlob(blob => {
                    if (!blob) return reject(new Error('Gagal mengompres: ' + file.name));
                    resolve(new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' }));
                }, 'image/jpeg', quality);
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    });
}

document.getElementById('reportFreezPackagingForm').addEventListener('submit', async function (e) {
    e.preventDefault();

    const form = this;
    const button = form.querySelector('button[type="submit"]');
    const label = button.innerHTML;
    const fileInputs = form.querySelectorAll('input[type="file"]');
    const restore = () => { button.disabled = false; button.innerHTML = label; };

    for (const input of fileInputs) {
        if (input.files.length > MAX_FILES) {
            alert(`Maksimal ${MAX_FILES} foto per bagian dokumentasi.`);
            return;
        }
    }

    button.disabled = true;
    button.textContent = 'Mengompres & menyimpan...';

    try {
        for (const input of fileInputs) {
            if (!input.files.length) continue;

            const transfer = new DataTransfer();

            for (const file of input.files) {
                let processed = file;
                try {
                    processed = await compressImage(file);
                } catch (err) {
                    console.warn('Kompres gagal, pakai file asli:', file.name, err);
                }

                if (processed.size > MAX_SIZE_MB * 1024 * 1024) {
                    alert(`File "${file.name}" masih lebih dari ${MAX_SIZE_MB}MB setelah dikompres.`);
                    restore();
                    return;
                }

                transfer.items.add(processed);
            }

            input.files = transfer.files;
        }

        form.submit();
    } catch (err) {
        console.error(err);
        alert('Terjadi kesalahan saat memproses gambar.');
        restore();
    }
});
</script>
@endsection