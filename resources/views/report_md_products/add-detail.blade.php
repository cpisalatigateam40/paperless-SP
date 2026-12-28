@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <x-breadcrumb :items="[
        ['label' => 'Verifikasi Kinerja Metal Detector Produk', 'url' => route('report_md_products.index')],
        ['label' => 'Tambah Detail', 'url' => null],
    ]" />

    <div class="card shadow">
        <div class="card-header">
            <h4 class="mb-4">Tambah Detail ke Report Tanggal {{ \Carbon\Carbon::parse($report->date)->format('d-m-Y') }}
            </h4>
        </div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('report_md_products.store-detail', $report->uuid) }}">
                @csrf

                {{-- DETAIL --}}
                <div class="mb-3">
                    <label>Waktu Verifikasi</label>
                    <input type="time" name="details[0][time]" class="form-control"
                        value="{{ \Carbon\Carbon::now()->format('H:i') }}">
                </div>
                <div class=" mb-3">
                    <label>Nama Produk</label>
                    <select name="details[0][product_uuid]" class="form-control select2-product"
                        onchange="updateBestBefore(this, 0)">
                        <option value="">-- Pilih Produk --</option>
                        <option value="test-pieces" data-shelf-life="" data-created-at="">Test Pieces</option>
                        @foreach ($products as $product)
                        <option value="{{ $product->uuid }}" data-shelf-life="{{ $product->shelf_life }}"
                            data-created-at="{{ $product->created_at }}">
                            {{ $product->product_name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Gramase (gr)</label>
                    <select name="details[0][gramase]" class="form-control gramase-select" required>
                        <option value=""></option>
                    </select>
                </div>
                <div class="detail-row">
                    <div class="mb-3">
                        <label>Kode Produksi</label>
                        <select name="details[0][production_code]" class="form-control production-code">
                            <option value=""></option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Best Before</label>
                        <input type="date" name="details[0][best_before]" class="form-control best-before">
                    </div>
                    <div class="mb-3">
                        <label>No Program</label>
                        <input type="text"
                            name="details[0][program_number]"
                            class="form-control program-number"
                            placeholder="Masukkan program number">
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
                        $specimens = ['fe_1_5mm' => 'Fe 1.5 mm', 'non_fe_2mm' => 'Non Fe 2 mm', 'sus_2_5mm' => 'SUS 2.5
                        mm'];
                        $positions = ['d', 't', 'b'];
                        $posIdx = 0;
                        @endphp
                        @foreach ($specimens as $specimenKey => $specimenName)
                        <tr>
                            <td>{{ $specimenName }}</td>
                            @foreach ($positions as $posKey)
                            <td>
                                <input type="hidden" name="details[0][positions][{{ $posIdx }}][specimen]"
                                    value="{{ $specimenKey }}">
                                <input type="hidden" name="details[0][positions][{{ $posIdx }}][position]"
                                    value="{{ $posKey }}">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio"
                                        name="details[0][positions][{{ $posIdx }}][status]" value="1" checked>
                                    <label class="form-check-label">OK</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio"
                                        name="details[0][positions][{{ $posIdx }}][status]" value="0">
                                    <label class="form-check-label">Tidak OK</label>
                                </div>
                            </td>
                            @php $posIdx++; @endphp
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="row">
                    <div class="mb-3 mt-3 col-md-4">
                        <label>Status (OK/NG)</label>
                        <select name="details[0][status]" class="form-control">
                            <option value="1" selected>OK</option>
                            <option value="0">NG</option>
                        </select>
                    </div>
                    <div class="mb-3 mt-3 col-md-4">
                        <label>Tindakan Koreksi</label>
                        <input type="text" name="details[0][corrective_action]" class="form-control">
                    </div>
                    <div class="mb-3 mt-3 col-md-4">
                        <label>Keterangan</label>
                        <input type="text" name="details[0][verification]" class="form-control">
                    </div>
                </div>

                <a href="{{ route('report_md_products.index') }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-success">Simpan Detail</button>
            </form>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
function updateBestBefore(select, index) {
    let option = select.options[select.selectedIndex];
    let shelfLife = option.getAttribute('data-shelf-life');
    let createdAt = option.getAttribute('data-created-at');
    if (shelfLife && createdAt) {
        let createdDate = new Date(createdAt);
        createdDate.setMonth(createdDate.getMonth() + parseInt(shelfLife));

        let year = createdDate.getFullYear();
        let month = String(createdDate.getMonth() + 1).padStart(2, '0');
        let day = String(createdDate.getDate()).padStart(2, '0');

        let bestBeforeStr = `${year}-${month}-${day}`;
        document.querySelector(`input[name="details[${index}][best_before]"]`).value = bestBeforeStr;
    }
}
</script>

<script>
function formatDateLocal(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function parseBatchCodeToDate(batchCode) {
    if (!batchCode || batchCode.length < 4) {
        return null;
    }

    try {
        const yearChar = batchCode[0].toUpperCase();
        const baseYear = 2009;
        const year = baseYear + (yearChar.charCodeAt(0) - 'A'.charCodeAt(0));

        const monthChar = batchCode[1].toUpperCase();
        const month = (monthChar.charCodeAt(0) - 'A'.charCodeAt(0)) + 1;

        const day = parseInt(batchCode.substring(2, 4), 10);

        if (
            isNaN(year) ||
            isNaN(month) || month < 1 || month > 12 ||
            isNaN(day) || day < 1 || day > 31
        ) {
            return null;
        }

        return new Date(year, month - 1, day);
    } catch (e) {
        return null;
    }
}

function calculateExpirationDate(batchCode, expirationMonths) {
    const productionDate = parseBatchCodeToDate(batchCode);

    if (!productionDate || isNaN(expirationMonths)) {
        return null;
    }

    const originalDay = productionDate.getDate();

    let expirationDate = new Date(
        productionDate.getFullYear(),
        productionDate.getMonth(),
        originalDay
    );

    expirationDate.setMonth(expirationDate.getMonth() + expirationMonths);

    const lastDayOfNewMonth = new Date(
        expirationDate.getFullYear(),
        expirationDate.getMonth() + 1,
        0
    ).getDate();

    expirationDate.setDate(Math.min(originalDay, lastDayOfNewMonth));

    return {
        production_date: formatDateLocal(productionDate),
        expiration_date: formatDateLocal(expirationDate)
    };
}


document.addEventListener('input', function (e) {
    if (!e.target.classList.contains('production-code')) return;

    const row = e.target.closest('.detail-row');
    const bestBeforeInput = row.querySelector('.best-before');

    // ambil QA01
    const match = e.target.value.match(/([A-Z]{2}\d{2})/i);
    if (!match) {
        bestBeforeInput.value = '';
        return;
    }

    const batchCode = match[1].toUpperCase();
    const expirationMonths = 24;

    const result = calculateExpirationDate(batchCode, expirationMonths);
    bestBeforeInput.value = result ? result.expiration_date : '';
});

const PFX = 'packaging_verif:';
const isLinked = v => !!v && v.startsWith(PFX);
const field = (i, n) => $(`[name="details[${i}][${n}]"]`);
const rowIndex = el => el.name.match(/details\[(\d+)\]/)[1];
const hasOption = ($s, v) => $s.find('option').filter((i, o) => o.value === v).length > 0;

function setSelect($s, value, text) {
    if (value && !hasOption($s, value)) $s.append(new Option(text || value, value));
    $s.val(value).trigger('change.select2');
}

function initCodeSelect($code) {
    $code.select2({ tags: true, allowClear: true, width: '100%', placeholder: 'Pilih / ketik kode produksi' });
    field(rowIndex($code[0]), 'gramase').select2({
        tags: true, allowClear: true, width: '100%', placeholder: 'Gramase (gr)',
        createTag: p => {
            const t = $.trim(p.term);
            return /^\d+(\.\d+)?$/.test(t) ? { id: t, text: t } : null;
        }
    });
}

function fillBestBefore($code) {
    const match = $code.find(':selected').text().replace(/\s/g, '').match(/[A-Z]{2}\d{2}/i);
    const result = match ? calculateExpirationDate(match[0].toUpperCase(), 24) : null;
    $code.closest('.detail-row').find('.best-before').val(result ? result.expiration_date : '');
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
            src[r.value] = r.text;
            $code.append(new Option(r.text, r.value));
            if (r.gramase !== null) $gram.append(new Option(`${r.gramase} gr — ${r.text}`, r.value));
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
    $('select.production-code').each(function () { initCodeSelect($(this)); });
});

$(document).on('change', 'select[name$="[product_uuid]"]', function () {
    loadCodes(rowIndex(this), false);
});

$('input[name="date"]').on('change', function () {
    $('select[name$="[product_uuid]"]').each(function () { loadCodes(rowIndex(this), true); });
});

$(document).on('change', 'select.production-code', function () {
    pairSelects(rowIndex(this), 'code');
    fillBestBefore($(this));
});

$(document).on('change', 'select.gramase-select', function () {
    const i = rowIndex(this);
    const $code = field(i, 'production_code');
    const before = $code.find(':selected').text();
    pairSelects(i, 'gram');
    if ($code.find(':selected').text() !== before) fillBestBefore($code);
});

</script>
@endsection