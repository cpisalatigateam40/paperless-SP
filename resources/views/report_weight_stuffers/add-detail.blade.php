@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <x-breadcrumb :items="[
        ['label' => 'Verifikasi Proses Stuffing', 'url' => route('report_weight_stuffers.index')],
        ['label' => 'Tambah Detail', 'url' => null],
    ]" />

    <form action="{{ route('report_weight_stuffers.store-detail', $report->uuid) }}" method="POST" id="addDetailForm" enctype="multipart/form-data">
        @csrf

        {{-- Header info laporan --}}
        <div class="card shadow mb-4">
            <div class="card-header fw-bold">
                Tambah Detail — Laporan {{ $report->date }} Shift {{ $report->shift }}
            </div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label>Tanggal</label>
                    <input type="date" class="form-control" value="{{ $report->date }}" disabled>
                </div>
                <div class="col-md-2">
                    <label>Shift</label>
                    <input type="text" class="form-control" value="{{ $report->shift }}" disabled>
                </div>
            </div>
        </div>

        {{-- ============================================================
             DATA PRODUK & MESIN
        ============================================================ --}}
        <div class="card shadow mb-3">
            <div class="card-header fw-bold">Detail Produk</div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6 mb-3">
                        <label>Nama Produk</label>
                        <select name="details[0][product_uuid]" class="form-control select2-product" required>
                            <option value="">-- Pilih Produk --</option>
                            @foreach($products as $product)
                                @php $standard = $standards->where('product_uuid', $product->uuid)->first(); @endphp
                                <option value="{{ $product->uuid }}"
                                    @if($standard)
                                        data-weight-standard="{{ $standard->weight_max }}"
                                        data-long-min="{{ $standard->long_min }}"
                                        data-long-max="{{ $standard->long_max }}"
                                        data-diameter="{{ $standard->diameter }}"
                                    @endif>
                                    {{ $product->product_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label>Gramase (gr)</label>
                        <select name="details[0][gramase]" class="form-control gramase-select">
                            <option></option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Kode Produksi</label>
                        <select name="details[0][production_code]" class="form-control prod-code-select">
                            <option></option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label>Nama Mesin</label>
                        <select name="details[0][machine]" class="form-control" required>
                            <option value="">-- Pilih Mesin --</option>
                            <option value="townsend">Townsend</option>
                            <option value="hitech">Hitech</option>
                            <option value="vemag">Vemag</option>
                            <option value="vemag2">Vemag 2</option>
                            <option value="handtmann">Handtmann</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label>Waktu Proses</label>
                        <input type="time" name="details[0][time]" class="form-control"
                            value="{{ \Carbon\Carbon::now()->format('H:i') }}" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Diameter Casing (mm)</label>
                        <input type="number" name="details[0][cases][0][actual_case_2]" class="form-control" placeholder="mis: 26">
                    </div>
                    <div class="col-md-6">
                        <label>Stuffer Speed</label>
                        <input type="number"
                            name="details[0][stuffer_speed]"
                            class="form-control"
                            placeholder="mis: 180">
                    </div>
                </div>

                <h5 class="mt-5" style="font-weight: bold;">Berat per 3 pcs (gr)</h5>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label>Standar Berat</label>
                        <input type="text" name="details[0][weight_standard]" class="form-control" placeholder="mis: 204-209">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="fw-bold">Berat Aktual (gr)</label>
                    <div class="d-flex flex-wrap gap-2 weight-wrapper" id="weightWrapper" style="gap:.8rem">
                        @for ($i = 1; $i <= 3; $i++)
                        <div class="weight-item">
                            <label style="font-size:13px">Berat {{ $i }}</label>
                            <input type="number" step="0.01"
                                name="details[0][weights][0][actual_weight_{{ $i }}]"
                                class="form-control weight-input" style="width:100px" placeholder="0">
                        </div>
                        @endfor
                    </div>
                    <button type="button" class="btn btn-sm btn-secondary mt-2" id="addWeight">+ Tambah Berat</button>
                </div>
                <div class="row g-3 mt-1">
                    <div class="col-md-4 mb-3">
                        <label>Rata-rata Berat</label>
                        <input type="number" step="0.01" name="details[0][avg_weight]" class="form-control avg-weight" placeholder="terisi otomatis" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label d-block">Status</label>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="details[0][weight_status]" value="OK"
                                class="form-check-input" id="weight_status_ok_0" checked>
                            <label class="form-check-label" for="weight_status_ok_0">OK</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="details[0][weight_status]" value="NOT OK"
                                class="form-check-input" id="weight_status_x_0">
                            <label class="form-check-label" for="weight_status_x_0">NOT OK</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label>Tindakan Koreksi</label>
                        <textarea name="details[0][weight_corrective_action]" class="form-control" rows="1" placeholder="masukkan tindakan koreksi"></textarea>
                    </div>
                    <div class="col-md-4">
                        <label>Keterangan</label>
                        <textarea name="details[0][weight_notes]" class="form-control" rows="1" placeholder="masukkan keterangan"></textarea>
                    </div>
                </div>

                <h5 class="mt-5" style="font-weight: bold;">Panjang per pcs (mm)</h5>

                <div class="row g-3 mb-3">
                    <div class="col-md-4 mb-3">
                        <label>Standar Panjang</label>
                        <input type="text" name="details[0][long_standard]" class="form-control" placeholder="mis: 120-130">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="fw-bold">Panjang Aktual (mm)</label>
                    <div class="d-flex flex-wrap gap-2 long-wrapper" id="longWrapper" style="gap:.8rem">
                        @for ($i = 1; $i <= 3; $i++)
                        <div class="weight-item">
                            <label style="font-size:13px">Panjang {{ $i }}</label>
                            <input type="number" step="0.01"
                                name="details[0][weights][0][actual_long_{{ $i }}]"
                                class="form-control long-input" style="width:100px" placeholder="0">
                        </div>
                        @endfor
                    </div>
                    <button type="button" class="btn btn-sm btn-secondary mt-2" id="addLong">+ Tambah Panjang</button>
                </div>
                <div class="row g-3 mt-1">
                    <div class="col-md-4 mb-3">
                        <label>Rata-rata Panjang</label>
                        <input type="number" step="0.01" name="details[0][avg_long]" class="form-control avg-long" placeholder="terisi otomatis" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label d-block">Status</label>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="details[0][long_status]" value="OK"
                                class="form-check-input" id="long_status_ok_0" checked>
                            <label class="form-check-label" for="long_status_ok_0">OK</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="details[0][long_status]" value="NOT OK"
                                class="form-check-input" id="long_status_x_0">
                            <label class="form-check-label" for="long_status_x_0">NOT OK</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label>Tindakan Koreksi</label>
                        <textarea name="details[0][long_corrective_action]" class="form-control" rows="1" placeholder="masukkan tindakan koreksi"></textarea>
                    </div>
                    <div class="col-md-4">
                        <label>Keterangan</label>
                        <textarea name="details[0][long_notes]" class="form-control" rows="1" placeholder="masukkan keterangan"></textarea>
                    </div>
                </div>

                <h5 class="mt-5" style="font-weight: bold;">Berat Fla (gr)</h5>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label>Standar Berat Fla</label>
                        <input type="text" name="details[0][fla_standard]" class="form-control" placeholder="mis: 12-13">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="fw-bold">Berat Fla Aktual (gr)</label>
                    <div class="d-flex flex-wrap gap-2 fla-wrapper" id="flaWrapper" style="gap:.8rem">
                        @for ($i = 1; $i <= 3; $i++)
                        <div class="weight-item">
                            <label style="font-size:13px">Fla {{ $i }}</label>
                            <input type="number" step="0.01"
                                name="details[0][weights][0][actual_fla_{{ $i }}]"
                                class="form-control fla-input" style="width:100px" placeholder="0">
                        </div>
                        @endfor
                    </div>
                    <button type="button" class="btn btn-sm btn-secondary mt-2" id="addFla">+ Tambah Fla</button>
                </div>
                <div class="row g-3 mt-1">
                    <div class="col-md-4 mb-3">
                        <label>Rata-rata Fla</label>
                        <input type="number" step="0.01" name="details[0][avg_fla]" class="form-control avg-fla" placeholder="terisi otomatis" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label d-block">Status</label>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="details[0][fla_status]" value="OK"
                                class="form-check-input" id="fla_status_ok_0" checked>
                            <label class="form-check-label" for="fla_status_ok_0">OK</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="details[0][fla_status]" value="NOT OK"
                                class="form-check-input" id="fla_status_x_0">
                            <label class="form-check-label" for="fla_status_x_0">NOT OK</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label>Tindakan Koreksi</label>
                        <textarea name="details[0][fla_corrective_action]" class="form-control" rows="1" placeholder="masukkan tindakan koreksi"></textarea>
                    </div>
                    <div class="col-md-4">
                        <label>Keterangan</label>
                        <textarea name="details[0][fla_notes]" class="form-control" rows="1" placeholder="masukkan keterangan"></textarea>
                    </div>
                </div>

                <h5 class="mt-5" style="font-weight: bold;">Catatan & Dokumentasi</h5>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label>Catatan</label>
                        <input type="text" name="details[0][notes]" class="form-control" placeholder="masukkan catatan">
                    </div>
                    <div class="col-md-6">
                        <label>Dokumentasi</label>
                        <input type="file" name="details[0][documentation][]" class="form-control"
                            accept="image/*" multiple>
                    </div>
                </div>






            </div>
        </div>

        <div class="mt-3">
            <a href="{{ url()->previous() }}" class="btn btn-secondary">Kembali</a>
            <button type="submit" class="btn btn-success px-4">Simpan</button>
        </div>

    </form>
</div>
@endsection

@section('script')
<script>
'use strict';

const prodCodeUrl = @json(route('report_weight_stuffers.getProdCodeOptions'));
const reportDate  = @json(\Carbon\Carbon::parse($report->date)->toDateString());

const PFX = 'process_prod:';
const isLinked = v => !!v && v.startsWith(PFX);

const productSel = document.querySelector('.select2-product');
const codeSel    = document.querySelector('.prod-code-select');
const gramSel    = document.querySelector('.gramase-select');

let srcByValue = {};
let pairing = false;

function setValue(sel, value, text) {
    if (value && ![...sel.options].some(o => o.value === value)) {
        sel.add(new Option(text || value, value));
    }
    $(sel).val(value).trigger('change.select2');
}

// kode produksi dan gramase berpasangan: pilih salah satu, pasangannya ikut
function pairSelects(from) {
    if (pairing) return;
    pairing = true;

    const me    = from === 'code' ? codeSel : gramSel;
    const other = from === 'code' ? gramSel : codeSel;

    if (isLinked(me.value)) {
        if ([...other.options].some(o => o.value === me.value)) {
            setValue(other, me.value);
        } else if (isLinked(other.value)) {
            setValue(other, '');                 // sumber tanpa gramase
        }
    } else if (isLinked(other.value)) {
        if (from === 'gram') {
            // gramase diketik manual: kode jadi manual, teks kodenya dipertahankan
            const meta = srcByValue[other.value];
            setValue(other, meta ? meta.text : '', meta ? meta.text : '');
        } else {
            setValue(other, '');                 // kode manual: gramase ter-link dikosongkan
        }
    }

    pairing = false;
}

function loadProdCodes() {
    // abaikan respons lama bila produk diganti cepat-cepatan
    const token = codeSel._token = Symbol();

    const render = function (opts) {
        [codeSel, gramSel].forEach(function (s) {
            if ($(s).data('select2')) $(s).select2('destroy');
            s.innerHTML = '<option></option>';
        });

        srcByValue = {};
        opts.forEach(function (o) {
            codeSel.add(new Option(o.text, o.value));
            if (o.gramase !== null && o.gramase !== undefined) {
                gramSel.add(new Option(o.gramase + ' gr — ' + o.text, o.value));
            }
            srcByValue[o.value] = o;
        });

        if (opts.length === 1) codeSel.value = opts[0].value;   // hanya satu kode: pilih otomatis

        $(codeSel).select2({
            width: '100%', tags: true, placeholder: 'Kode Produksi', allowClear: true
        });

        $(gramSel).select2({
            width: '100%', tags: true, placeholder: 'Gramase (gr)', allowClear: true,
            createTag: function (params) {
                const term = params.term.trim();
                return /^\d+(\.\d+)?$/.test(term) ? { id: term, text: term } : null;
            }
        });

        pairSelects('code');
    };

    if (!productSel.value) { render([]); return; }

    fetch(prodCodeUrl + '?' + new URLSearchParams({ product_uuid: productSel.value, date: reportDate }))
        .then(function (r) {
            if (!r.ok) throw new Error('prod-code-options HTTP ' + r.status);
            return r.json();
        })
        .then(function (opts) { if (codeSel._token === token) render(opts); })
        .catch(function (err) { console.error(err); if (codeSel._token === token) render([]); });
}

// produk diganti -> muat ulang kode produksi dan gramase
$('.select2-product').on('change', loadProdCodes);

// pasangan kode produksi <-> gramase
$(codeSel).on('change', function () { pairSelects('code'); });
$(gramSel).on('change', function () { pairSelects('gram'); });

// render awal (mengaktifkan Select2 mode tags walau produk belum dipilih)
loadProdCodes();

// ---------------------------------------------------------------
// Tambah input aktual dinamis
// ---------------------------------------------------------------
function addInput(wrapperId, type, labelText) {
    const wrapper = document.getElementById(wrapperId);
    const count   = wrapper.querySelectorAll('input').length + 1;
    const div     = document.createElement('div');
    div.className = 'weight-item';
    div.innerHTML =
        '<label style="font-size:13px">' + labelText + ' ' + count + '</label>' +
        '<input type="number" step="0.01" ' +
            'name="details[0][weights][0][actual_' + type + '_' + count + ']" ' +
            'class="form-control ' + type + '-input" style="width:100px" placeholder="0">';
    wrapper.appendChild(div);
}

document.getElementById('addWeight').addEventListener('click', function () { addInput('weightWrapper', 'weight', 'Berat'); });
document.getElementById('addLong').addEventListener('click',   function () { addInput('longWrapper',   'long',   'Panjang'); });
document.getElementById('addFla').addEventListener('click',    function () { addInput('flaWrapper',    'fla',    'Fla'); });

// ---------------------------------------------------------------
// Hitung rata-rata otomatis
// ---------------------------------------------------------------
document.getElementById('addDetailForm').addEventListener('input', function (e) {
    if (!e.target.matches('input[type="number"]:not([readonly])')) return;

    [
        { cls: '.weight-input', avg: '.avg-weight' },
        { cls: '.long-input',   avg: '.avg-long'   },
        { cls: '.fla-input',    avg: '.avg-fla'    },
    ].forEach(function (cfg) {
        const inputs = document.querySelectorAll(cfg.cls);
        let sum = 0, count = 0;
        inputs.forEach(function (inp) {
            const v = parseFloat(inp.value);
            if (!isNaN(v)) { sum += v; count++; }
        });
        const avgEl = document.querySelector(cfg.avg);
        if (avgEl) avgEl.value = count ? (sum / count).toFixed(2) : '';
    });
});

// ---------------------------------------------------------------
// Compress gambar sebelum upload
// ---------------------------------------------------------------
function compressImage(file, quality) {
    return new Promise((resolve, reject) => {
        if (!file.type.startsWith('image/')) { resolve(file); return; }
        const reader = new FileReader();
        reader.onerror = () => reject(new Error('Gagal membaca: ' + file.name));
        reader.onload = function (e) {
            const img = new Image();
            img.onerror = () => reject(new Error('Format tidak didukung: ' + file.name));
            img.onload = function () {
                let w = img.width, h = img.height;
                const MAX = 1280;
                if (w > h) { if (w > MAX) { h *= MAX / w; w = MAX; } }
                else        { if (h > MAX) { w *= MAX / h; h = MAX; } }
                const canvas = document.createElement('canvas');
                canvas.width = w; canvas.height = h;
                canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                canvas.toBlob(function (blob) {
                    if (!blob) { reject(new Error('Gagal compress: ' + file.name)); return; }
                    resolve(new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' }));
                }, 'image/jpeg', quality);
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    });
}

// ---------------------------------------------------------------
// Submit: compress → kirim
// ---------------------------------------------------------------
document.getElementById('addDetailForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    for (const input of this.querySelectorAll('input[type="file"]')) {
        if (!input.files || !input.files.length) continue;
        const dt = new DataTransfer();
        for (const file of input.files) {
            let out;
            try   { out = await compressImage(file, 0.7); }
            catch { out = file; }
            dt.items.add(out);
        }
        input.files = dt.files;
    }
    this.submit();
});
</script>
@endsection