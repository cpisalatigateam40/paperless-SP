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
            'label' => $auditMode ? 'Verifikasi Hasil Produksi Tofu (Audit)' : 'Verifikasi Hasil Produksi Tofu',
            'url'   => $auditMode ? route('report_tofu_verifs.audit') : route('report_tofu_verifs.index'),
        ],
        ['label' => 'Edit Data', 'url' => null],
    ]" />

    <form action="{{ route('report_tofu_verifs.update', $report->uuid) }}" method="POST">
        @csrf
        @method('PUT')

        {{-- HEADER --}}
        <div class="card mb-4">
            <div class="card-header">Edit Verifikasi Hasil Produksi Tofu</div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label>Tanggal</label>
                    <input type="date" name="date" class="form-control" value="{{ $report->date }}">
                </div>
                <div class="col-md-3">
                    <label>Shift</label>
                    <input type="text" name="shift" class="form-control" value="{{ $report->shift }}">
                </div>
            </div>
        </div>

        {{-- PRODUK ACCORDION --}}
        <!-- <div class="accordion" id="produkAccordion">
            @php
            $weights = ['under' => 'Under (< 11gr)', 'standard'=> 'Standard (11 - 13gr)', 'over' => 'Over (> 13gr)'];
                $defects = ['hole' => 'Berlubang', 'stain' => 'Noda', 'asymmetry' => 'Tidak Bulat Simetris', 'other' =>
                'Lain-lain', 'good' => 'Produk Bagus', 'note' => 'Keterangan'];
                $weightGroups = $report->weightVerifs->chunk(3);
                $defectGroups = $report->defectVerifs->chunk(6);
                @endphp

                @foreach ($report->productInfos as $i => $product)
                <div class="accordion-item mb-2">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed bg-primary text-white" type="button"
                            data-bs-toggle="collapse" data-bs-target="#produk{{ $i }}">
                            Produk #{{ $i + 1 }}
                        </button>
                    </h2>
                    <div id="produk{{ $i }}" class="accordion-collapse collapse" data-bs-parent="#produkAccordion">

                    </div>
                </div>
                @endforeach
        </div> -->

        <div class="accordion-body card shadow">
            <div class="card-body g-3">
                <input type="hidden" name="products[{{ $i }}][uuid]" value="{{ $product->uuid }}">
                <div class="detail-row row">
                    <div class="col-md-4">
                        <label>Kode Produksi</label>
                        @php
                            $linked = $product->source_type === 'smoke_house' && $product->source && !$product->source->report?->is_audit;
                            $codeValue = $linked ? 'smoke_house:' . $product->source_uuid : $product->production_code;
                        @endphp
                        <select name="products[{{ $i }}][production_code]" class="form-control production-code">
                            <option value=""></option>
                            @if ($product->production_code)
                                <option value="{{ $codeValue }}" selected>{{ $product->production_code }}</option>
                            @endif
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Best Before</label>
                        <input type="date" name="products[{{ $i }}][expired_date]" class="form-control best-before"
                            value="{{ $product->expired_date }}">
                    </div>
                    <div class="col-md-4">
                        <label>Jumlah Sampel (pcs)</label>
                        <input type="number" name="products[{{ $i }}][sample_amount]" class="form-control"
                            value="{{ $product->sample_amount }}">
                    </div>
                </div>
                
            </div>

            <hr class="my-3">
            <h6 style="margin-left: 2rem;"><strong>Hasil Pemeriksaan Berat</strong></h6>
            @php
            $weightVerifs = $weightGroups[$i]->keyBy('weight_category') ?? collect();
            @endphp
            @foreach ($weights as $key => $label)
            <div class="row mb-2 card-body">
                <div class="col-md-4">
                    <label>{{ $label }} - Turus</label>
                    <input type="number" name="products[{{ $i }}][weight_verifs][{{ $key }}][turus]"
                        class="form-control" value="{{ $weightVerifs[$key]->turus ?? '' }}">
                </div>
                <div class="col-md-4">
                    <label>{{ $label }} - Jumlah</label>
                    <input type="number" name="products[{{ $i }}][weight_verifs][{{ $key }}][total]"
                        class="form-control" value="{{ $weightVerifs[$key]->total ?? '' }}">
                </div>
                <div class="col-md-4">
                    <label>{{ $label }} - %</label>
                    <input type="number" step="0.01" name="products[{{ $i }}][weight_verifs][{{ $key }}][percentage]"
                        class="form-control" value="{{ $weightVerifs[$key]->percentage ?? '' }}">
                </div>
            </div>
            @endforeach

            <hr class="my-3">
            <h6 style="margin-left: 2rem;"><strong>Hasil Pemeriksaan Defect</strong></h6>
            @php
            $defectVerifs = $defectGroups[$i]->keyBy('defect_type') ?? collect();
            @endphp
            @foreach ($defects as $key => $label)
            <div class="row mb-2 card-body">
                <div class="col-md-4">
                    <label>{{ $label }} - Turus</label>
                    <input type="number" name="products[{{ $i }}][defect_verifs][{{ $key }}][turus]"
                        class="form-control" value="{{ $defectVerifs[$key]->turus ?? '' }}">
                </div>
                <div class="col-md-4">
                    <label>{{ $label }} - Jumlah</label>
                    <input type="number" name="products[{{ $i }}][defect_verifs][{{ $key }}][total]"
                        class="form-control" value="{{ $defectVerifs[$key]->total ?? '' }}">
                </div>
                <div class="col-md-4">
                    <label>{{ $label }} - %</label>
                    <input type="number" step="0.01" name="products[{{ $i }}][defect_verifs][{{ $key }}][percentage]"
                        class="form-control" value="{{ $defectVerifs[$key]->percentage ?? '' }}">
                </div>
            </div>
            @endforeach
        </div>

        <div class="mt-4 text-end">
            <a href="{{ url()->previous() }}" class="btn btn-secondary">Kembali</a>
            <button type="submit" class="btn {{ $report->is_audit ? 'btn-audit' : 'btn-success' }}">
                        @if ($report->is_audit)
                            <i class="fas fa-user-shield"></i> Update Data Audit
                        @else
                            Update
                        @endif
                    </button>
        </div>
    </form>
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


function loadCodes() {
    const $code = $('select.production-code');
    $code.find('option:not(:selected)').filter((i, o) => o.value !== '').remove();

    $.get(@json(route('report_tofu_verifs.prod_code_options')), {
        date: $('input[name="date"]').val()
    }, function (rows) {
        const value = String($code.val() || '');
        const text = $code.find(':selected').text();
        const linked = value.startsWith('smoke_house:');

        rows.filter(r => r.value !== value && !(linked && r.text === text))
            .forEach(r => $code.append(new Option(r.text, r.value, false, false)));
    });
}

$(function () {
    $('select.production-code').select2({ tags: true, allowClear: true, width: '100%', placeholder: 'Pilih / ketik kode produksi' });
    loadCodes();
});

$('input[name="date"]').on('change', loadCodes);

$(document).on('change', 'select.production-code', function () {
    const match = $(this).find(':selected').text().replace(/\s/g, '').match(/[A-Z]{2}\d{2}/i);
    const result = match ? calculateExpirationDate(match[0].toUpperCase(), 24) : null;
    $(this).closest('.detail-row').find('.best-before').val(result ? result.expiration_date : '');
});
</script>
@endsection


