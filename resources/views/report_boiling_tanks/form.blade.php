@extends('layouts.app')

@section('content')

<x-breadcrumb :items="[
    ['label' => 'Verifikasi Proses Pemasakan di Boiling Tank', 'url' => route('report_boiling_tanks.index')],
    ['label' => 'Tambah/Edit Data', 'url' => null],
]" />

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<form action="{{ $isEdit ? route('report_boiling_tanks.update', $report->uuid) : route('report_boiling_tanks.store') }}"
      method="POST" id="boilingTankForm">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="card mb-3">
        <div class="card-header fw-bold">Informasi Produk</div>
        <div class="card-body row g-3">
            <div class="col-md-6 mb-3">
                <label class="form-label">Hari, Tanggal</label>
                <input type="date" name="date" class="form-control"
                       value="{{ old('date', optional($report?->date)->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Shift</label>
                <input type="text" class="form-control"
                       value="{{ $report->shift ?? (session('shift_number') . '-' . session('shift_group')) }}">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Nama Produk</label>
                <select name="product_uuid" id="productSelect" class="form-select form-control" required>
                    <option value="">-- Pilih Produk --</option>
                    @foreach($products as $product)
                        <option value="{{ $product->uuid }}"
                            @selected(old('product_uuid', $report->product_uuid ?? null) == $product->uuid)>
                            {{ $product->product_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Kode Produk</label>
                @php $headerCode = old('product_code', $report->product_code ?? ''); @endphp
                <select name="product_code" id="headerCode" class="form-control">
                    <option value=""></option>
                    @if ($headerCode)
                        <option value="{{ $headerCode }}" selected>{{ $headerCode }}</option>
                    @endif
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Gramasi (gr)</label>
                @php $gram = old('gramasi', $report->gramasi ?? ''); @endphp
                <select name="gramasi" id="gramasi" class="form-control">
                    <option value=""></option>
                    @if ($gram !== '' && $gram !== null)
                        <option value="{{ (float) $gram }}" selected>{{ (float) $gram }}</option>
                    @endif
                </select>
            </div>
        </div>

        <div class="card-body row g-3 mb-3">
            <div class="col-12 col-md-4">
                <label class="form-label">Line Boiling Tank</label>
                <input type="text" name="line_boiling_tank" class="form-control"
                    value="{{ old('line_boiling_tank', $report->line_boiling_tank ?? '') }}" placeholder="mis: Line 1">
            </div>
            <div class="col-6 col-md-4">
                <label class="form-label">Waktu Proses - Start</label>
                <input type="time" id="waktuProsesStart" class="form-control"
                    value="{{ old('waktu_proses_start', $report->waktu_proses_start ?? '') }}">
                <input type="hidden" name="waktu_proses_start" id="waktuProsesStartHidden"
                    value="{{ old('waktu_proses_start', $report->waktu_proses_start ?? '') }}">
            </div>
            <div class="col-6 col-md-4">
                <label class="form-label">Waktu Proses - End</label>
                <input type="time" id="waktuProsesEnd" class="form-control"
                    value="{{ old('waktu_proses_end', $report->waktu_proses_end ?? '') }}">
                <input type="hidden" name="waktu_proses_end" id="waktuProsesEndHidden"
                    value="{{ old('waktu_proses_end', $report->waktu_proses_end ?? '') }}">
            </div>
        </div>
    </div>

    

    <div id="detailListContainer">
        @forelse(($report->details ?? []) as $detail)
            @include('report_boiling_tanks._detail_row', ['detail' => $detail, 'dKey' => $detail->uuid, 'report' => $report])
        @empty
            @include('report_boiling_tanks._detail_row', ['detail' => null, 'dKey' => 'new0', 'report' => $report])
        @endforelse
    </div>
    
    <button type="button" class="btn btn-sm btn-info mb-3" id="addDetailBtn">+ Tambah Detail Pemeriksaan</button>

    <div class="card mb-3">
        <div class="card-header fw-bold">Catatan & Dokumentasi</div>
        <div class="card-body">
            <label class="form-label">Catatan</label>
            <input type="text" name="link_kurva" class="form-control" placeholder="masukkan catatan">
        </div>
    </div>

    <div class="d-flex gap-2" style="gap: .4rem;">
        <a href="{{ route('report_boiling_tanks.index') }}" class="btn btn-secondary">Kembali</a>
        <button type="submit" name="action" value="draft" class="btn btn-warning">Simpan Draft</button>
        <button type="submit" name="action" value="finish" class="btn btn-success">Simpan & Selesaikan</button>
    </div>
</form>

{{-- Template untuk row Kode Produksi baru (di-clone via JS) --}}
<template id="detailRowTemplate">
    @include('report_boiling_tanks._detail_row', ['detail' => null, 'dKey' => '__DKEY__', 'report' => null])
</template>

{{-- Template untuk row Pemeriksaan baru (di-clone via JS) --}}
<template id="checkRowTemplate">
    @include('report_boiling_tanks._check_row', ['check' => null, 'dKey' => '__DKEY__', 'cKey' => '__CKEY__', 'checkNumber' => '__CNUM__', 'locked' => false])
</template>

@push('scripts')
<script src="{{ asset('js/report-boiling-tank-form.js') }}"></script>

<script>
const codeUrl = @json(route('report_boiling_tanks.prod_code_options'));
let codeRows = [];

function fillSelect($sel, linked) {
    $sel.find('option:not(:selected)').filter((i, o) => o.value !== '').remove();

    const cur  = String($sel.val() || '');
    const text = $sel.find(':selected').text();

    codeRows.forEach(r => {
        const value = linked ? r.value : r.text;
        if (value === cur || r.text === text) return;
        $sel.append(new Option(r.text, value, false, false));
    });
}

function setGramasi(value) {
    const $g = $('#gramasi');
    value = String(value);
    if (value && !$g.find('option').filter((i, o) => o.value === value).length) {
        $g.append(new Option(value, value));
    }
    $g.val(value).trigger('change.select2');
}

function fillGramOptions() {
    const $g = $('#gramasi');
    const current = String($g.val() || '');
    $g.find('option:not(:selected)').filter((i, o) => o.value !== '').remove();
    [...new Set(codeRows.map(r => r.gramase).filter(v => v != null))]
        .filter(v => String(v) !== current)
        .forEach(v => $g.append(new Option(v, v)));
}

function refreshCodes() {
    fillSelect($('#headerCode'), false);
    $('.detail-kode-produksi').each(function () { fillSelect($(this), true); });
    fillGramOptions();
}

function loadCodes() {
    const productUuid = $('#productSelect').val();
    if (!productUuid) { codeRows = []; refreshCodes(); return; }

    $.get(codeUrl, { product_uuid: productUuid, date: $('input[name="date"]').val() }, function (rows) {
        if ($('#productSelect').val() !== productUuid) return;
        codeRows = rows;
        refreshCodes();
    });
}

function initCodeSelects() {
    $('#headerCode, .detail-kode-produksi').each(function () {
        if ($(this).data('select2')) return;
        $(this).select2({ tags: true, allowClear: true, width: '100%', placeholder: 'Pilih / ketik kode' });
        fillSelect($(this), this.classList.contains('detail-kode-produksi'));
    });
}

$(function () {
    initCodeSelects();
    loadCodes();

    new MutationObserver(initCodeSelects)
        .observe(document.getElementById('detailListContainer'), { childList: true });

    $('#gramasi').select2({
        tags: true, allowClear: true, width: '100%', placeholder: 'Gramasi (gr)',
        createTag: p => {
            const t = $.trim(p.term);
            return /^\d+(\.\d+)?$/.test(t) ? { id: t, text: t } : null;
        }
    });
});

// hanya Kode Produk header yang mengisi gramasi
$('#headerCode').on('change', function () {
    const row = codeRows.find(r => r.text === this.value);
    setGramasi(row && row.gramase != null ? row.gramase : '');
});

$('#productSelect').on('change', function () {
    $('#headerCode, .detail-kode-produksi').val('').trigger('change.select2');
    setGramasi('');
    loadCodes();
});

$('input[name="date"]').on('change', loadCodes);
</script>
@endpush
@endsection