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
            'label' => $auditMode ? 'Verifikasi Kinerja Metal Detector Produk (Audit)' : 'Verifikasi Kinerja Metal Detector Produk',
            'url'   => $auditMode ? route('report_md_products.audit') : route('report_md_products.index'),
        ],
        ['label' => 'Edit Data', 'url' => null],
    ]" />

    <div class="card shadow">
        <div class="card-header">
            <h4 class="mb-4">Edit Verifikasi Kinerja Metal Detector Produk</h4>
        </div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('report_md_products.update', $report->uuid) }}">
                @csrf
                @method('PUT')

                {{-- HEADER --}}
                <div class="row">
                    <div class="mb-3 col-md-6">
                        <label>Tanggal</label>
                        <input type="date" name="date" class="form-control" value="{{ $report->date->format('Y-m-d') }}"
                            required>
                    </div>
                    <div class="mb-3 col-md-6">
                        <label>Shift</label>
                        <input type="text" name="shift" class="form-control" value="{{ $report->shift }}" required>
                    </div>
                </div>

                <hr>
                <h5 class="mt-5">Detail Pemeriksaan</h5>
                @foreach ($report->details as $i => $detail)
                <div class="border rounded p-3 mb-3 detail-item">
                    <input type="hidden" name="details[{{ $i }}][uuid]" value="{{ $detail->uuid }}">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <strong>Pemeriksaan #<span class="detail-number">{{ $loop->iteration }}</span></strong>
                        <button type="button" class="btn btn-sm btn-danger btn-remove-detail">
                            <i class="fas fa-trash"></i> Hapus
                        </button>
                    </div>
                    <div class="mb-3">
                        <label>Waktu Pengecekan</label>
                        <input type="time" name="details[{{ $i }}][time]" class="form-control"
                            value="{{ \Carbon\Carbon::parse($detail->time)->format('H:i') }}">
                    </div>

                    <div class="mb-3">
                        <label>Nama Produk</label>
                        <select name="details[{{ $i }}][product_uuid]" class="form-control select2-product">
                            <option value="">-- Pilih Produk --</option>
                            <option value="test-pieces" {{ $detail->is_test_piece ? 'selected' : '' }}>Test Pieces</option>
                            @foreach ($products as $product)
                            <option value="{{ $product->uuid }}"
                                {{ !$detail->is_test_piece && $product->uuid == $detail->product_uuid ? 'selected' : '' }}>
                                {{ $product->product_name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Gramase</label>
                        @php
                            $linked   = $detail->source_type === 'packaging_verif' && $detail->source && !$detail->source->report?->is_audit;
                            $gramNum  = is_numeric($detail->gramase) ? (float) $detail->gramase : '';
                            $gramVal  = $linked && $gramNum !== '' ? 'packaging_verif:' . $detail->source_uuid : $gramNum;
                            $gramText = $linked && $gramNum !== '' ? $gramNum . ' gr — ' . $detail->production_code : $gramNum;
                        @endphp
                        <div class="mb-3">
                            <label class="form-label">Gramase (gr)</label>
                            <select name="details[{{ $i }}][gramase]" class="form-control gramase-select">
                                <option value=""></option>
                                @if ($gramVal !== '')
                                    <option value="{{ $gramVal }}" selected>{{ $gramText }}</option>
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="detail-row">
                        <div class="mb-3">
                            <label>Kode Produksi</label>
                            @php
                                $linked = $detail->source_type === 'packaging_verif' && $detail->source && !$detail->source->report?->is_audit;
                                $codeValue = $linked ? 'packaging_verif:' . $detail->source_uuid : $detail->production_code;
                            @endphp
                            <select name="details[{{ $i }}][production_code]" class="form-control production-code">
                                <option value=""></option>
                                @if ($detail->production_code)
                                    <option value="{{ $codeValue }}" selected>{{ $detail->production_code }}</option>
                                @endif
                            </select>
                        </div>

                        <div class="mb-3">
                            <label>Best Before</label>
                            <input type="date" name="details[{{ $i }}][best_before]" class="form-control best-before"
                                value="{{ $detail->best_before }}">
                        </div>
                        <div class="mb-3">
                            <label>No Program</label>
                            <input type="text"
                                name="details[{{ $i }}][program_number]"
                                class="form-control program-number"
                                value="{{ $detail->program_number }}">
                        </div>
                    </div>

                    <h6 class="mt-4">Hasil Pemeriksaan Verifikasi Specimen</h6>
                    <table class="table table-bordered text-center">
                        <thead>
                            <tr>
                                <th>Specimen</th>
                                <th>Depan (D)</th>
                                <th>Tengah (T)</th>
                                <th>Belakang (B)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                            $specimens = ['fe_1_5mm' => 'Fe 1.5 mm', 'non_fe_2mm' => 'Non Fe 2 mm', 'sus_2_5mm' => 'SUS
                            2.5 mm'];
                            $positions = ['d', 't', 'b'];
                            $posIndex = 0;
                            @endphp
                            @foreach ($specimens as $specimenKey => $specimenName)
                            <tr>
                                <td>{{ $specimenName }}</td>
                                @foreach ($positions as $posKey)
                                @php
                                $pos = $detail->positions->where('specimen', $specimenKey)->where('position',
                                $posKey)->first();
                                @endphp
                                <td>
                                    <input type="hidden" name="details[{{ $i }}][positions][{{ $posIndex }}][specimen]"
                                        value="{{ $specimenKey }}">
                                    <input type="hidden" name="details[{{ $i }}][positions][{{ $posIndex }}][position]"
                                        value="{{ $posKey }}">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio"
                                            name="details[{{ $i }}][positions][{{ $posIndex }}][status]" value="1"
                                            {{ $pos && $pos->status ? 'checked' : '' }}>
                                        <label class="form-check-label">OK</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio"
                                            name="details[{{ $i }}][positions][{{ $posIndex }}][status]" value="0"
                                            {{ $pos && !$pos->status ? 'checked' : '' }}>
                                        <label class="form-check-label">Tidak OK</label>
                                    </div>
                                </td>
                                @php $posIndex++; @endphp
                                @endforeach
                            </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="row">
                        <div class="mb-3 mt-3 col-md-4">
                            <label>Status (OK/NG)</label>
                            <select name="details[{{ $i }}][status]" class="form-control">
                                <option value="1" {{ $detail->status ? 'selected' : '' }}>OK</option>
                                <option value="0" {{ !$detail->status ? 'selected' : '' }}>NG</option>
                            </select>
                        </div>
                        <div class="mb-3 mt-3 col-md-4">
                            <label>Tindakan Koreksi</label>
                            <input type="text" name="details[{{ $i }}][corrective_action]" class="form-control"
                                value="{{ $detail->corrective_action }}">
                        </div>
                        <div class="mb-3 mt-3 col-md-4">
                            <label>Keterangan</label>
                            <input type="text" name="details[{{ $i }}][verification]" class="form-control"
                                value="{{ $detail->verification }}">
                        </div>
                    </div>
                </div>
                @endforeach

                <div class="row">
                    <div class="mb-3 col-md-12">
                        <label>Catatan</label>
                        <textarea name="notes" class="form-control" rows="2">{{ old('notes', $report->notes) }}</textarea>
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
function formatDateLocal(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function parseBatchCodeToDate(batchCode) {
    if (!batchCode || batchCode.length < 4) return null;

    const year = 2009 + (batchCode[0].toUpperCase().charCodeAt(0) - 'A'.charCodeAt(0));
    const month = batchCode[1].toUpperCase().charCodeAt(0) - 'A'.charCodeAt(0) + 1;
    const day = parseInt(batchCode.substring(2, 4), 10);

    if (isNaN(year) || month < 1 || month > 12 || isNaN(day) || day < 1 || day > 31) {
        return null;
    }

    return new Date(year, month - 1, day);
}

function calculateExpirationDate(batchCode, expirationMonths) {
    const productionDate = parseBatchCodeToDate(batchCode);
    if (!productionDate || isNaN(expirationMonths)) return null;

    const originalDay = productionDate.getDate();

    // mulai dari tanggal 1 supaya setMonth tidak meluber ke bulan berikutnya
    const expirationDate = new Date(productionDate.getFullYear(), productionDate.getMonth(), 1);
    expirationDate.setMonth(expirationDate.getMonth() + expirationMonths);

    const lastDay = new Date(expirationDate.getFullYear(), expirationDate.getMonth() + 1, 0).getDate();
    expirationDate.setDate(Math.min(originalDay, lastDay));

    return {
        production_date: formatDateLocal(productionDate),
        expiration_date: formatDateLocal(expirationDate)
    };
}

const getIndex = el => el.name.match(/details\[(\d+)\]/)[1];
const PFX = 'packaging_verif:';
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
    const result = match ? calculateExpirationDate(match[0].toUpperCase(), 24) : null;
    $code.closest('.detail-row').find('.best-before').val(result ? result.expiration_date : '');
}

function loadCodes(i, keep) {
    const $code = field(i, 'production_code');
    const $gram = field(i, 'gramase');
    const productUuid = field(i, 'product_uuid').val();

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

        if (!keep && rows.length === 1) {
            setSelect($code, rows[0].value);
            pairSelects(i, 'code');
            fillBestBefore($code);
        }
    };

    if (!productUuid || productUuid === 'test-pieces') { render([]); return; }
    if (!keep) render([]);

    $.get(@json(route('report_md_products.packaging_options')), {
        product_uuid: productUuid,
        date: $('input[name="date"]').val()
    }).done(render).fail(() => render([]));
}

$(function () {
    $('select.production-code').each(function () {
        const i = getIndex(this);
        initCodeSelect(i);
        loadCodes(i, true);
    });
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

// hapus baris detail
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.btn-remove-detail');
    if (!btn) return;

    const item = btn.closest('.detail-item');

    const removeItem = () => {
        item.remove();
        document.querySelectorAll('.detail-item .detail-number')
            .forEach((el, i) => el.textContent = i + 1);
    };

    const message = 'Detail pemeriksaan ini akan dihapus setelah Anda klik "Update". Lanjutkan?';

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
            if (result.isConfirmed) removeItem();
        });
    } else if (confirm(message)) {
        removeItem();
    }
});
</script>
@endsection