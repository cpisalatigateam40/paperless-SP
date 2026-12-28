@extends('layouts.app')

@section('content')
    <div class="container-fluid">
        <x-audit-banner />
        <div class="card shadow">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                <h5 class="mb-2 mb-lg-0 mr-3" style="color: #552f93;">
                    <i class="fas fa-user-shield "></i>
                    Verifikasi Proses Pembuatan Emulsi
                </h5>

                <div class="audit-toolbar d-flex flex-row flex-wrap align-items-center">
                    {{-- SEARCH --}}
                    <form method="GET" action="{{ route('report_emulsion_makings.audit') }}"
                        class="audit-search d-flex flex-row flex-wrap align-items-center ">

                        <input type="text" name="search"
                            class="form-control form-control-sm  audit-search-input"
                            placeholder="Cari shift, pembuat..." value="{{ request('search') }}">

                        <select name="per_page" class="form-control form-control-sm  audit-per-page"
                            onchange="this.form.submit()">
                            @foreach([5, 10, 25] as $n)
                                <option value="{{ $n }}" {{ request('per_page', 5) == $n ? 'selected' : '' }}>
                                    {{ $n }} / halaman
                                </option>
                            @endforeach
                        </select>

                        <button type="submit" class="btn btn-sm btn-outline-primary ">Cari</button>

                        @if(request('search') || request('per_page'))
                            <a href="{{ route('report_emulsion_makings.audit') }}"
                                class="btn btn-sm btn-danger" title="Reset Filter">Reset</a>
                        @endif
                    </form>

                    <div class="audit-bulk-wrap ">
                        <x-audit-bulk-auto route-prefix="report_emulsion_makings" />
                    </div>

                    @hasanyrole('admin|superadmin|SPV QC')
                    <a href="{{ route('report_emulsion_makings.index') }}"
                        class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Data Operasional
                    </a>
                    @endhasanyrole
                </div>
            </div>

            <div class="card-body" style="padding-top: 1rem !important;">
                @if(session('success'))
                    <div id="success-alert" class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('info'))
                    <div id="info-alert" class="alert alert-info">{{ session('info') }}</div>
                @endif
                @if ($errors->any())
                    <div id="error-alert" class="alert alert-danger">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Tanggal</th>
                                <th>Shift</th>
                                <th>Waktu</th>
                                <th>Area</th>
                                <th>Kode Produksi</th>
                                <th>Ketidaksesuaian</th>
                                <th>Dibuat Oleh</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($records as $report)
                                @php
                                    $ketidaksesuaian = 0;
                                    if ($report->header) {
                                        $ketidaksesuaian += $report->header->details
                                            ->filter(fn($d) => $d->conformity === 'x')
                                            ->count();
                                        $ketidaksesuaian += $report->header->agings
                                            ->filter(
                                                fn($a) =>
                                                    $a->sensory_color === 'x'
                                                    || $a->sensory_texture === 'x'
                                                    || $a->emulsion_result === 'Tidak OK'
                                            )->count();
                                    }

                                    $user = auth()->user();
                                            $canEdit = ! $user->hasRole('auditor')
                                                && ($user->hasRole(['admin', 'SPV QC']) || $report->created_at->gt(now()->subHours(2)));
                                @endphp
                                <tr>
                                    <td>{{ $records->firstItem() + $loop->index }}</td>
                                    <td>{{ $report->date }}</td>
                                    <td>{{ $report->shift }}</td>
                                    <td>{{ $report->created_at->format('H:i') }}</td>
                                    <td>{{ optional($report->area)->name }}</td>
                                    <td>
                                        {{ $report->header->production_code ?? '-' }}
                                    </td>
                                    <td>{{ $ketidaksesuaian > 0 ? 'Ada' : '-' }}</td>
                                    <td>{{ $report->created_by }} <br>
                                        @if($report->is_audit && !auth()->user()?->hasRole('auditor'))
                                            <span class="badge bg-info" style="color: white;">Audit</span>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $user = auth()->user();
                                            $canManage = $user->hasAnyRole(['admin', 'superadmin', 'SPV QC']);
                                            $hasRules = method_exists($report, 'hasAuditNormalizeRules') && $report->hasAuditNormalizeRules();

                                            // ungu: masih ada ketidaksesuaian yang bisa diubah otomatis
                                            $showAuto = $canManage && $hasRules && $report->wouldNormalizeAudit();

                                            // kuning: sudah tidak ada yang perlu diubah otomatis
                                            $showEdit = ! $showAuto
                                                && $canEdit
                                                && ! $user->hasRole('auditor');
                                        @endphp

                                        {{-- Toggle Detail --}}
                                        <button class="btn btn-info btn-sm" data-bs-toggle="collapse"
                                            data-bs-target="#detail-{{ $report->id }}" title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
                                        </button>

                                        @if($showAuto)
                                            {{-- Edit Otomatis (ungu solid), redirect ke halaman edit --}}
                                            <form action="{{ route('report_emulsion_makings.auto-audit', $report->uuid) }}" method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Ubah semua ketidaksesuaian menjadi OK secara otomatis di data audit?')">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-audit-solid" title="Edit Otomatis (jadikan OK)">
                                                    <i class="fas fa-magic"></i>
                                                </button>
                                            </form>
                                        @elseif($showEdit)
                                            <a href="{{ $report->is_audit
                                                    ? route('report_emulsion_makings.edit', $report->uuid)
                                                    : route('report_emulsion_makings.copy-to-audit', $report->uuid) }}"
                                                class="btn btn-sm btn-warning"
                                                title="{{ $report->is_audit ? 'Edit Data Audit' : 'Salin & Edit Data Audit' }}">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        @endif

                                        {{-- Export PDF --}}
                                        <a href="{{ route('report_emulsion_makings.export-pdf', $report->uuid) }}"
                                            class="btn btn-outline-secondary btn-sm" target="_blank" title="Cetak PDF">
                                            <i class="fas fa-file-pdf"></i>
                                        </a>
                                    </td>
                                </tr>

                                {{-- DETAIL --}}
                                <tr class="collapse" id="detail-{{ $report->id }}">
                                    <td colspan="100%">
                                        <div class="table-responsive p-2">
                                            <table class="table table-sm table-bordered text-center">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 200px;" colspan="2">JENIS EMULSI</th>
                                                        @foreach($report->header->agings ?? [] as $aging)
                                                            <td colspan="2">{{ $report->header->emulsion_type ?? '-' }}</td>
                                                        @endforeach
                                                    </tr>
                                                    <tr>
                                                        <th colspan="2">KODE PRODUKSI</th>
                                                        @foreach($report->header->agings ?? [] as $aging)
                                                            <td colspan="2">{{ $report->header->production_code ?? '-' }}</td>
                                                        @endforeach
                                                    </tr>
                                                    <tr>
                                                        <th rowspan="2">BAHAN BAKU</th>
                                                        <th rowspan="2">Berat (kg)</th>
                                                    </tr>
                                                    <tr>
                                                        @foreach($report->header->agings ?? [] as $aging)
                                                            <th>Suhu (°C)</th>
                                                            <th>Kesesuaian Formula</th>
                                                        @endforeach
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($report->header->details ?? [] as $detail)
                                                        <tr>
                                                            <td>
                                                                @if($detail->isRawMaterial())
                                                                    {{ $detail->rawMaterial->material_name ?? '-' }}
                                                                @elseif($detail->isPremix())
                                                                    {{ $detail->premix->name ?? '-' }}
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                            <td>{{ $detail->weight ?? '-' }}</td>
                                                            @foreach($report->header->agings ?? [] as $idx => $aging)
                                                                @if($detail->aging_index == $idx)
                                                                    <td>{{ $detail->temperature ?? '-' }}</td>
                                                                    <td>{{ $detail->conformity ?? '-' }}</td>
                                                                @else
                                                                    <td>-</td>
                                                                    <td>-</td>
                                                                @endif
                                                            @endforeach
                                                        </tr>
                                                    @endforeach

                                                    <tr>
                                                        <td colspan="2">Waktu Awal Proses</td>
                                                        @foreach($report->header->agings ?? [] as $aging)
                                                            <td colspan="2">{{ $aging->start_aging ?? '-' }}</td>
                                                        @endforeach
                                                    </tr>
                                                    <tr>
                                                        <td colspan="2">Waktu Akhir Proses</td>
                                                        @foreach($report->header->agings ?? [] as $aging)
                                                            <td colspan="2">{{ $aging->finish_aging ?? '-' }}</td>
                                                        @endforeach
                                                    </tr>
                                                    <tr>
                                                        <td colspan="2">Sensori Warna</td>
                                                        @foreach($report->header->agings ?? [] as $aging)
                                                            <td colspan="2">{{ $aging->sensory_color ?? '-' }}</td>
                                                        @endforeach
                                                    </tr>
                                                    <tr>
                                                        <td colspan="2">Sensori Texture</td>
                                                        @foreach($report->header->agings ?? [] as $aging)
                                                            <td colspan="2">{{ $aging->sensory_texture ?? '-' }}</td>
                                                        @endforeach
                                                    </tr>
                                                    <tr>
                                                        <td colspan="2">Suhu Emulsi After Proses</td>
                                                        @foreach($report->header->agings ?? [] as $aging)
                                                            <td colspan="2">{{ $aging->temp_after ?? '-' }}</td>
                                                        @endforeach
                                                    </tr>
                                                    <tr>
                                                        <td colspan="2">Hasil emulsi (sensory)</td>
                                                        @foreach($report->header->agings ?? [] as $aging)
                                                            <td colspan="2">{{ $aging->emulsion_result ?? '-' }}</td>
                                                        @endforeach
                                                    </tr>
                                                </tbody>
                                            </table>

                                            {{-- Tambah detail: hanya salinan audit --}}
                                            @if($report->is_audit)
                                                @can('create report')
                                                    <div class="d-flex justify-content-end mt-2">
                                                        <a href="{{ route('report_emulsion_makings.add-detail', $report->uuid) }}"
                                                            class="btn btn-secondary btn-sm">
                                                            Tambah Detail
                                                        </a>
                                                    </div>
                                                @endcan
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center">Belum ada data.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    <div class="mt-3">
                        {{ $records->withQueryString()->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $(document).ready(function () {
            setTimeout(() => {
                $('#success-alert, #info-alert, #error-alert').fadeOut('slow');
            }, 3000);
        });
    </script>
@endsection