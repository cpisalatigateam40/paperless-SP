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
                        <input type="number" 
                            step="0.01" 
                            name="details[{{ $i }}][gramase]" 
                            class="form-control"
                            value="{{ $detail->gramase }}"
                            placeholder="Masukkan gramase">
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

const indexOf = el => el.name.match(/details\[(\d+)\]/)[1];

function initCodeSelect($el) {
    $el.select2({
        tags: true,
        allowClear: true,
        width: '100%',
        placeholder: 'Pilih / ketik kode produksi'
    });
}

function loadCodes(index) {
    const $product = $(`select[name="details[${index}][product_uuid]"]`);
    const $code = $(`select[name="details[${index}][production_code]"]`);
    const productUuid = $product.val();

    // buang opsi lama, kecuali yang sedang terpilih dan opsi kosong
    $code.find('option:not(:selected)').filter((i, o) => o.value !== '').remove();

    if (!productUuid || productUuid === 'test-pieces') return;

    $.get(@json(route('report_md_products.packaging_options')), {
        product_uuid: productUuid,
        date: $('input[name="date"]').val()
    }, function (rows) {
        // abaikan respons kalau produk sudah diganti
        if ($product.val() !== productUuid) return;

        const currentValue = String($code.val() || '');
        const currentText = $code.find(':selected').text();
        const linked = currentValue.startsWith('packaging_verif:');

        rows.filter(r => r.value !== currentValue && !(linked && r.text === currentText))
            .forEach(r => $code.append(new Option(r.text, r.value, false, false)));
    });
}

$(function () {
    $('select.production-code').each(function () {
        initCodeSelect($(this));
        loadCodes(indexOf(this));
    });
});

// ganti produk: kosongkan kode, muat opsi baru
$(document).on('change', 'select[name$="[product_uuid]"]', function () {
    const index = indexOf(this);
    $(`select[name="details[${index}][production_code]"]`).val('').trigger('change');
    loadCodes(index);
});

// ganti tanggal: muat ulang opsi semua baris
$('input[name="date"]').on('change', function () {
    $('select[name$="[product_uuid]"]').each(function () {
        loadCodes(indexOf(this));
    });
});

// kode dipilih/diketik: hitung best before
$(document).on('change', 'select.production-code', function () {
    const match = $(this).find(':selected').text().match(/[A-Z]{2}\d{2}/i);
    const result = match ? calculateExpirationDate(match[0].toUpperCase(), 24) : null;
    $(this).closest('.detail-row').find('.best-before').val(result ? result.expiration_date : '');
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