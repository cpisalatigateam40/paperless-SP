@php
$isMasterData =
Request::is(
'users*',
'area*',
'section*',
'rooms*',
'fragile-item*',
'sharp-tools*',
'scales*',
'thermometers*',
'products*',
'raw-material*',
'premixes*',
'formulas*',
'standard-stuffers*',
'maurer-standards*',
'fessman-standards*',
'master-checklist-items*',
'master-smoke-houses*',
'steamer-standards*',
'form-numbers*',
'metal_detectors*',
'master-boiling-tank-standard*',
'master-pasteurs*',
'master_waterbaths*'
);
$isAccessControl = Request::is('roles*') || Request::is('permissions*');
$isMeatPrep =
Request::is('report-rm-arrivals*') ||
Request::is('report-premixes*') ||
Request::is('report-metal-detectors*') ||
Request::is('report-weight-stuffers*') ||
Request::is('report-emulsion-makings*') ||
Request::is('report-siomays*') ||
Request::is('report-thawings*') ||
Request::is('report-process-productions*');

$isCooking =
Request::is('report-smoke-houses*') ||
Request::is('report-maurer-cookings*') ||
Request::is('report-fessman-cookings*') ||
Request::is('report-baso-cookings*') ||
Request::is('report-rtg-steamers*') ||
Request::is('report-sauces*') ||
Request::is('report-boiling-tank*') ||
Request::is('report_steamer_cookings*');
$isPacking =
Request::is('report-lab-samples*') ||
Request::is('report-md-products*') ||
Request::is('report-retain-samples*') ||
Request::is('report-product-verifs*') ||
Request::is('report-tofu-verifs*') ||
Request::is('report-prod-loss-vacums*') ||
Request::is('report-packaging-verifs*') ||
Request::is('report-startup-labels*');
$isPasteurizing =
Request::is('report-pasteurs*') ||
Request::is('report-waterbaths*');
$isCartoning =
Request::is('report-freez-packagings*');
$isNonProses = Request::is([
'report-re-cleanliness*',
'storage-rm-cleanliness*',
'process-area-cleanliness*',
'report-conveyor-cleanliness*',
'report-chlorine-residues*',
'report-fragile-item*',
'report-scales*',
'report-sharp-tools*',
'report-changeover-cleanings*',
'report-mt-cleans*',
'report-alat-verifications*',
'gmp*'
]);
$isKetidaksesuaian = Request::is([
'report-production-nonconformities*',
'report-foreign-objects*',
'report-md-rejects*'
]);
$isAudit = Request::is([
'report-audit-packing-primers*'
]);

// Auditor: link report diarahkan ke halaman audit (xxx.audit) kalau route-nya ada
$isAuditor = (bool) session('is_auditor');

// Mode audit: halaman index audit, edit dengan ?audit=1, atau halaman yang menampilkan <x-audit-banner>
// Role auditor tidak memakai tema ungu
$auditMode = ! $isAuditor && (
    \Illuminate\Support\Str::endsWith((string) Route::currentRouteName(), '.audit')
    || request()->boolean('audit')
    || (bool) \Illuminate\Support\Facades\View::shared('auditMode', false)
);

// Tema ungu: role auditor ATAU sedang di mode audit
$purpleTheme = $isAuditor || $auditMode;

// Link report ke halaman audit jika user auditor ATAU sedang di mode audit
$goAudit = $isAuditor || $auditMode;

$reportLink = function (string $indexRoute) use ($goAudit) {
    if ($goAudit) {
        $auditRoute = \Illuminate\Support\Str::replaceLast('.index', '.audit', $indexRoute);
        if (Route::has($auditRoute)) {
            return route($auditRoute);
        }
    }
    return route($indexRoute);
};
@endphp

<style>
.collapse-item {
    white-space: normal !important;
    word-wrap: break-word !important;
    overflow-wrap: break-word !important;
    margin-bottom: .2rem !important;
}

.collapse-inner {
    overflow: hidden !important;
    padding: 0.5rem !important;
}

#sidebarSuggestions {
    position: absolute;
    width: 19%;
    z-index: 9999;
    background: white;
    border: 1px solid #ddd;
    border-radius: 0.25rem;
}

.sidebar-logo {
    max-width: 80%;
    max-height: 3rem;
    object-fit: contain;
}

/* ===== Mode audit: sidebar ungu ===== */
#accordionSidebar.audit-mode {
    background: linear-gradient(180deg, #6f42c1 0%, #4c2882 100%) !important;
}
#accordionSidebar.audit-mode .collapse-inner {
    background: #F9F7FC !important;
}
#accordionSidebar.audit-mode .collapse-item {
    color: #4c2882 !important;
}
#accordionSidebar.audit-mode .collapse-item:hover {
    background: #e4d6f7 !important;
}
#accordionSidebar.audit-mode .collapse-item.active {
    color: #fff !important;
    background: #6f42c1 !important;
}
#accordionSidebar.audit-mode .sidebar-divider {
    border-top-color: rgba(255, 255, 255, .2);
}
#accordionSidebar.audit-mode .nav-item.active > .nav-link {
    font-weight: 700;
}
#accordionSidebar.audit-mode #sidebarToggle {
    background-color: rgba(255, 255, 255, .2);
}

/* ===== Mode audit: latar halaman putih keunguan ===== */
body.audit-mode-page,
body.audit-mode-page #content-wrapper,
body.audit-mode-page #content {
    background: #F9F7FC !important;
}
body.audit-mode-page .card {
    background: #fff;
    border: 1px solid #e9ddf8;
    box-shadow: 0 4px 18px rgba(111, 66, 193, .10) !important;
}
/* body.audit-mode-page .card-header {
    background: #f3ecfc !important;
    border-bottom: 1px solid #e4d6f7;
} */
body.audit-mode-page .table thead th {
    background: #efe6fb;
    border-color: #e1d2f5;
}
body.audit-mode-page .table-bordered td,
body.audit-mode-page .table-bordered th {
    border-color: #ebe1f8;
}
</style>

<!-- Sidebar -->
<ul class="navbar-nav bg-primary sidebar sidebar-dark accordion {{ $purpleTheme ? 'audit-mode' : '' }}" id="accordionSidebar">

    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="{{ url('/dashboard') }}">
        @if ($isAuditor)
            <img src="{{ asset('storage/image/logo.png') }}" alt="Logo" class="sidebar-logo">
            <div class="sidebar-brand-text ml-2">Paperless SP</div>
        @else
            <div class="sidebar-brand-text mx-3">
                @if ($auditMode)
                    <i class="fas fa-user-shield mr-1"></i> Mode Audit
                @else
                    Paperless SP
                @endif
            </div>
        @endif
    </a>

    <hr class="sidebar-divider my-0">

    <li class="nav-item active">
        <a class="nav-link" href="/dashboard">
            <i class="fas fa-fw fa-tachometer-alt"></i>
            <span>Dashboard</span></a>
    </li>

    <hr class="sidebar-divider">
@unless($isAuditor)
    <div class="sidebar-heading">
        Database
    </div>

    @can('view master data')
    <li class="nav-item {{ $isMasterData ? 'active' : '' }}">
        <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseTwo"
            aria-expanded="{{ $isMasterData ? 'true' : 'false' }}" aria-controls="collapseTwo">
            <i class="fas fa-database"></i>
            <span>Master data</span>
        </a>
        <div id="collapseTwo" class="collapse {{ $isMasterData ? 'show' : '' }}" aria-labelledby="headingTwo"
            data-parent="#accordionSidebar">
            <div class="soft-salmon py-2 collapse-inner rounded">
                <a class="collapse-item {{ Request::is('area*') ? 'active' : '' }}"
                    href="{{ route('areas.index') }}">Area</a>
                <a class="collapse-item {{ Request::is('section*') ? 'active' : '' }}"
                    href="{{ route('sections.index') }}">Section</a>
                <a class="collapse-item {{ Request::is('rooms*') ? 'active' : '' }}"
                    href="{{ route('rooms.index') }}">Ruangan, Mesin, dan Peralatan</a>
                <a class="collapse-item {{ Request::is('fragile-item*') ? 'active' : '' }}"
                    href="{{ route('fragile-item.index') }}">Barang Mudah Pecah</a>
                <a class="collapse-item {{ Request::is('scales*') ? 'active' : '' }}"
                    href="{{ route('scales.index') }}">Timbangan</a>
                <a class="collapse-item {{ Request::is('thermometers*') ? 'active' : '' }}"
                    href="{{ route('thermometers.index') }}">Thermometer</a>
                <a class="collapse-item {{ Request::is('products*') ? 'active' : '' }}"
                    href="{{ route('products.index') }}">Produk</a>
                <a class="collapse-item {{ Request::is('raw-material*') ? 'active' : '' }}"
                    href="{{ route('raw-materials.index') }}">Raw Material</a>
                <a class="collapse-item {{ Request::is('premixes*') ? 'active' : '' }}"
                    href="{{ route('premixes.index') }}">Bahan penunjang & Premix</a>
                <a class="collapse-item {{ Request::is('formulas*') ? 'active' : '' }}"
                    href="{{ route('formulas.index') }}">Formulasi</a>
                <a class="collapse-item {{ Request::is('master-checklist-items*') ? 'active' : '' }}"
                    href="{{ route('master_checklist_items.index') }}">Item Pergantian Produk</a>
                <a class="collapse-item {{ Request::is('master-smoke-houses*') ? 'active' : '' }}"
                    href="{{ route('master-smoke-houses.index') }}">Master Cooking Smoke Houses</a>
                <a class="collapse-item {{ Request::is('master-boiling-tank-standard*') ? 'active' : '' }}"
                    href="{{ route('master_boiling_tank_standards.index') }}">Master Boiling Tank</a>
                <a class="collapse-item {{ Request::is('steamer-standards*') ? 'active' : '' }}"
                    href="{{ route('steamer-standards.index') }}">Master Steamer</a>
                <a class="collapse-item {{ Request::is('form-numbers*') ? 'active' : '' }}"
                    href="{{ route('form-numbers.index') }}">Nomor Form</a>
                <a class="collapse-item {{ Request::is('metal_detectors*') ? 'active' : '' }}"
                    href="{{ route('metal_detectors.index') }}">Metal Detector</a>
                <a class="collapse-item {{ Request::is('master-pasteurs*') ? 'active' : '' }}"
                    href="{{ route('master_pasteurs.index') }}">Master Pasteurisasi Retort Chamber</a>
                <a class="collapse-item {{ Request::is('master_waterbaths*') ? 'active' : '' }}"
                    href="{{ route('master_waterbaths.index') }}">Master Pasteurisasi Waterbath</a>
            </div>
        </div>
    </li>
    @endcan

    <!-- access control -->
    @can('user view')
    <li class="nav-item {{ $isAccessControl ? 'active' : '' }}">
        <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseThree"
            aria-expanded="{{ $isAccessControl ? 'true' : 'false' }}" aria-controls="collapseThree">
            <i class="fas fa-wrench"></i>
            <span>Access Control</span>
        </a>
        <div id="collapseThree" class="collapse {{ $isAccessControl ? 'show' : '' }}" aria-labelledby="headingTwo"
            data-parent="#accordionSidebar">
            <div class="soft-salmon py-2 collapse-inner rounded">
                <a class="collapse-item {{ Request::is('roles*') ? 'active' : '' }}"
                    href="{{ route('roles.index') }}">Role</a>
                <a class="collapse-item {{ Request::is('permissions*') ? 'active' : '' }}"
                    href="{{ route('permissions.index') }}">Permission</a>
            </div>
        </div>
    </li>
    @endcan

    <!-- Divider -->
    <hr class="sidebar-divider">

@endunless

    <div class="p-2 mb-3">
        <div class="input-group input-group-sm">
            <div class="input-group-prepend">
                <span class="input-group-text bg-white border-right-0">
                    <i class="fas fa-search text-muted"></i>
                </span>
            </div>
            <input type="text" id="sidebarSearch" class="form-control border-left-0" placeholder="Cari Menu...">
        </div>
        <div id="sidebarSuggestions" class="list-group mt-1" style="max-height:300px; overflow-y:auto; display:none;">
        </div>
    </div>

    <hr class="sidebar-divider">

    <div class="sidebar-heading mt-3">
        Report
    </div>

    <li class="nav-item {{ $isMeatPrep ? 'active' : '' }}">
        <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapsePagesMeatPrep"
            aria-expanded="{{ $isMeatPrep ? 'true' : 'false' }}" aria-controls="collapsePagesMeatPrep">
            <i class="fas fa-drumstick-bite"></i>
            <span>Meat Preparation</span>
        </a>
        <div id="collapsePagesMeatPrep" class="collapse {{ $isMeatPrep ? 'show' : '' }}" aria-labelledby="headingPages"
            data-parent="#accordionSidebar">
            <div class="soft-salmon py-2 collapse-inner rounded">
                <a class="collapse-item {{ Request::is('report-rm-arrivals*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_rm_arrivals.index') }}">
                    Verifikasi Bahan Baku dan Bahan Penunjang
                </a>
                <!-- <a class="collapse-item {{ Request::is('report-premixes*') ? 'active' : '' }}"
                    href="{{ route('report-premixes.index') }}">
                    Pemeriksaan Premix
                </a> -->
                <a class="collapse-item {{ Request::is('report-emulsion-makings*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_emulsion_makings.index') }}">
                    Verifikasi Proses Pembuatan Emulsi
                </a>
                @if (!in_array(auth()->user()->area?->name, ['Cikande 1', 'Cikande 2', 'Cikande 3']))
                    <a class="collapse-item {{ Request::is('report-metal-detectors*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_metal_detectors.index') }}">
                        Verifikasi Kinerja Metal Detector Adonan
                    </a>
                @endif
                <a class="collapse-item {{ Request::is('report-process-productions*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_process_productions.index') }}">
                    Verifikasi Proses Mixing, Chopping, dan Emulsifying
                </a>
                <a class="collapse-item {{ Request::is('report-weight-stuffers*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_weight_stuffers.index') }}">
                    Verifikasi Proses Stuffing
                </a>

                <a class="collapse-item {{ Request::is('report-siomays*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_siomays.index') }}">
                    Verifikasi Proses Pembuatan Kulit Siomay/Gyoza
                </a>

                <a class="collapse-item {{ Request::is('report-thawings*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_thawings.index') }}">
                    Verifikasi Proses Thawing
                </a>

            </div>
        </div>
    </li>

    <li class="nav-item {{ $isCooking ? 'active' : '' }}">
        <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapsePagesCooking"
            aria-expanded="{{ $isCooking ? 'true' : 'false' }}" aria-controls="collapsePagesCooking">
            <i class="fas fa-fire"></i>
            <span>Cooking</span>
        </a>
        <div id="collapsePagesCooking" class="collapse {{ $isCooking ? 'show' : '' }}" aria-labelledby="headingPages"
            data-parent="#accordionSidebar">
            <div class="soft-salmon py-2 collapse-inner rounded">
                <a class="collapse-item {{ Request::is('report-smoke-houses*') ? 'active' : '' }}"
                    href="{{ $reportLink('report-smoke-houses.index') }}">
                    Verifikasi Proses Pemasakan di Smoke House
                </a>
                <a class="collapse-item {{ Request::is('report_steamer_cookings*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_steamer_cookings.index') }}">
                    Verifikasi Proses Pemasakan di Steamer
                </a>
                <!-- <a class="collapse-item {{ Request::is('report-baso-cookings*') ? 'active' : '' }}"
                    href="{{ route('report_baso_cookings.index') }}">
                    Verifikasi Proses Pemasakan di Boiling Tank
                </a> -->
                <a class="collapse-item {{ Request::is('report-boiling-tank*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_boiling_tanks.index') }}">
                    Verifikasi Proses Pemasakan di Boiling Tank
                </a>
                <a class="collapse-item {{ Request::is('report-sauces*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_sauces.index') }}">
                    Verifikasi Proses Pemasakan di Steam Kettle
                </a>
            </div>
        </div>
    </li>

    <li class="nav-item {{ $isPacking ? 'active' : '' }}">
        <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapsePagesPacking"
            aria-expanded="{{ $isPacking ? 'true' : 'false' }}" aria-controls="collapsePagesPacking">
            <i class="fas fa-box-open"></i>
            <span>Packing</span>
        </a>
        <div id="collapsePagesPacking" class="collapse {{ $isPacking ? 'show' : '' }}" aria-labelledby="headingPages"
            data-parent="#accordionSidebar">
            <div class="soft-salmon py-2 collapse-inner rounded">
                <a class="collapse-item {{ Request::is('report-packaging-verifs*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_packaging_verifs.index') }}">
                    Verifikasi Proses Pengemasan
                </a>

                <a class="collapse-item {{ Request::is('report-md-products*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_md_products.index') }}">
                    Verifikasi Kinerja Metal Detector Produk
                </a>

                <a class="collapse-item {{ Request::is('report-tofu-verifs*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_tofu_verifs.index') }}">
                    Verifikasi Hasil Produksi Tofu
                </a>

                <a class="collapse-item {{ Request::is('report-lab-samples*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_lab_samples.index') }}">
                    Form Pengambilan Sample
                </a>

                @if (auth()->user()->area?->name !== 'Bandung')
                    <a class="collapse-item {{ Request::is('report-startup-labels*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_startup_labels.index') }}">
                        Verifikasi Labelisasi Start-Up
                    </a>
                @endif
            </div>
        </div>
    </li>

    <li class="nav-item {{ $isPasteurizing ? 'active' : '' }}">
        <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapsePagesPasteurizing"
            aria-expanded="{{ $isPasteurizing ? 'true' : 'false' }}" aria-controls="collapsePagesPasteurizing">
            <i class="fas fa-fire"></i>
            <span>Pasteurizing</span>
        </a>
        <div id="collapsePagesPasteurizing" class="collapse {{ $isPasteurizing ? 'show' : '' }}"
            aria-labelledby="headingPages" data-parent="#accordionSidebar">
            <div class="soft-salmon py-2 collapse-inner rounded">
                <a class="collapse-item {{ Request::is('report-pasteurs*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_pasteurs.index') }}">
                    Verifikasi Proses Pasteurisasi Produk di Retort Chamber
                </a>

                <a class="collapse-item {{ Request::is('report-waterbaths*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_waterbaths.index') }}">
                    Verifikasi Proses Pasteurisasi Produk di Waterbath
                </a>
            </div>
        </div>
    </li>

    <li class="nav-item {{ $isCartoning ? 'active' : '' }}">
        <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapsePagesCartoning"
            aria-expanded="{{ $isCartoning ? 'true' : 'false' }}" aria-controls="collapsePagesCartoning">
            <i class="fas fa-box"></i>
            <span>Cartoning</span>
        </a>
        <div id="collapsePagesCartoning" class="collapse {{ $isCartoning ? 'show' : '' }}"
            aria-labelledby="headingPages" data-parent="#accordionSidebar">
            <div class="soft-salmon py-2 collapse-inner rounded">
                <a class="collapse-item {{ Request::is('report-freez-packagings*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_freez_packagings.index') }}">
                    Verifikasi Proses Pembekuan, Pengemasan Sekunder, dan Release Produk
                </a>
            </div>
        </div>
    </li>

    <li class="nav-item {{ $isNonProses ? 'active' : '' }}">
        <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapsePagesProdNonProd"
            aria-expanded="{{ $isNonProses ? 'true' : 'false' }}" aria-controls="collapsePagesProdNonProd">
            <i class="fas fa-clipboard-check"></i>
            <span>Verifikasi Non Proses</span>
        </a>
        <div id="collapsePagesProdNonProd" class="collapse {{ $isNonProses ? 'show' : '' }}"
            aria-labelledby="headingPages" data-parent="#accordionSidebar">
            <div class="soft-salmon py-2 collapse-inner rounded">

                <a class="collapse-item {{ Request::is('storage-rm-cleanliness*') ? 'active' : '' }}"
                    href="{{ $reportLink('cleanliness.index') }}">
                    Verifikasi Kondisi Ruang Penyimpanan Bahan Baku dan Bahan Penunjang
                </a>

                <a class="collapse-item {{ Request::is('process-area-cleanliness*') ? 'active' : '' }}"
                    href="{{ $reportLink('process-area-cleanliness.index') }}">
                    Verifikasi Kesesuaian Area Proses Produksi
                </a>

                <!-- <a class="collapse-item {{ Request::is('gmp-employee*') ? 'active' : '' }}"
                    href="{{ route('gmp-employee.index') }}">
                    Verifikasi Penerapan GMP Karyawan & Sanitasi Area
                </a> -->

                <a class="collapse-item {{ Request::is('gmp*') ? 'active' : '' }}"
                    href="{{ $reportLink('gmp.index') }}">
                    Verifikasi Penerapan GMP Karyawan & Sanitasi Area
                </a>

                <a class="collapse-item {{ Request::is('report-fragile-item*') ? 'active' : '' }}"
                    href="{{ $reportLink('report-fragile-item.index') }}">
                    Pemeriksaan Barang Mudah Pecah (Glass & Brittle Plastic)
                </a>

                <a class="collapse-item {{ Request::is('report-re-cleanliness*') ? 'active' : '' }}"
                    href="{{ $reportLink('report-re-cleanliness.index') }}">
                    Pemeriksaan Kondisi Ruangan, Mesin, dan Peralatan
                </a>

                <!-- <a class="collapse-item {{ Request::is('report-scales*') ? 'active' : '' }}"
                    href="{{ route('report-scales.index') }}">
                    Verifikasi Alat Ukur
                </a> -->
                <a class="collapse-item {{ Request::is('report-alat-verifications*') ? 'active' : '' }}"
                    href="{{ $reportLink('report-alat-verifications.index') }}">
                    Verifikasi Alat Ukur
                </a>
                <a class="collapse-item {{ Request::is('report-changeover-cleanings*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_changeover_cleanings.index') }}">
                    Pemeriksaan Kebersihan Setelah Change-Over
                </a>
                <a class="collapse-item {{ Request::is('report-mt-cleans*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_mt_cleans.index') }}">
                    Pemeriksaan Kebersihan Magnet Trap
                </a>

            </div>
        </div>
    </li>

    <li class="nav-item {{ $isKetidaksesuaian ? 'active' : '' }}">
        <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapsePagesketidaksesuaian"
            aria-expanded="{{ $isKetidaksesuaian ? 'true' : 'false' }}" aria-controls="collapsePagesketidaksesuaian">
            <i class="fas fa-exclamation-triangle"></i>
            <span>Verifikasi dan Penanganan Ketidaksesuaian</span>
        </a>
        <div id="collapsePagesketidaksesuaian" class="collapse {{ $isKetidaksesuaian ? 'show' : '' }}"
            aria-labelledby="headingPages" data-parent="#accordionSidebar">
            <div class="soft-salmon py-2 collapse-inner rounded">
                <a class="collapse-item {{ Request::is('report-production-nonconformities*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_production_nonconformities.index') }}">
                    Laporan Ketidaksesuaian Proses Produksi
                </a>

                <a class="collapse-item {{ Request::is('report-foreign-objects*') ? 'active' : '' }}"
                    href="{{ $reportLink('report-foreign-objects.index') }}">
                    Pemeriksaan Kontaminasi Benda Asing
                </a>

                <a class="collapse-item {{ Request::is('report-md-rejects*') ? 'active' : '' }}"
                    href="{{ $reportLink('report_md_rejects.index') }}">
                    Pemeriksaan Produk Reject Metal Detector
                </a>
            </div>
        </div>
    </li>

@unless($isAuditor)
    @hasanyrole('admin|superadmin|Produksi|SPV QC|auditor')
    <li class="nav-item {{ $isAudit ? 'active' : '' }}">
        <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapsePagesaudit"
            aria-expanded="{{ $isAudit ? 'true' : 'false' }}" aria-controls="collapsePagesaudit">
            <i class="fas fa-clipboard-check"></i>
            <span>Audit</span>
        </a>
        <div id="collapsePagesaudit" class="collapse {{ $isAudit ? 'show' : '' }}" aria-labelledby="headingPages"
            data-parent="#accordionSidebar">
            <div class="soft-salmon py-2 collapse-inner rounded">
                <a class="collapse-item {{ Request::is('report-audit-packing-primers*') ? 'active' : '' }}"
                    href="{{ route('report_audit_packing_primers.index') }}">
                    Checklist Audit Kepatuhan Proses Packing Primer
                </a>
            </div>
        </div>
    </li>
    @endhasanyrole
@endunless

    @hasanyrole('admin|superadmin|Produksi|SPV QC|auditor')
    <li class="nav-item {{ Request::is('traceability*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('traceability.index') }}">
            <i class="fas fa-fw fa-search-location"></i>
            <span>Traceability</span></a>
    </li>
    @endhasanyrole

    <!-- Divider -->
    <hr class="sidebar-divider d-none d-md-block">

    <!-- Sidebar Toggler (Sidebar) -->
    <div class="text-center d-none d-md-inline">
        <button class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>
</ul>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('sidebarSearch');
    const suggestionsBox = document.getElementById('sidebarSuggestions');

    // Ambil semua link menu sidebar yang ingin dicari
    const menuItems = Array.from(document.querySelectorAll('.collapse-item'));

    searchInput.addEventListener('input', function() {
        const keyword = this.value.toLowerCase().trim();
        suggestionsBox.innerHTML = '';

        if (keyword.length === 0) {
            suggestionsBox.style.display = 'none';
            return;
        }

        // Filter menu berdasarkan keyword
        const filtered = menuItems.filter(item => item.textContent.toLowerCase().includes(keyword));

        if (filtered.length === 0) {
            suggestionsBox.style.display = 'none';
            return;
        }

        // Buat suggestion
        filtered.forEach(item => {
            const suggestion = document.createElement('a');
            suggestion.href = item.href;
            suggestion.className = 'list-group-item list-group-item-action';
            suggestion.textContent = item.textContent.trim();
            suggestionsBox.appendChild(suggestion);
        });

        suggestionsBox.style.display = 'block';
    });

    // Opsional: hide suggestions saat klik di luar
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
            suggestionsBox.style.display = 'none';
        }
    });

    @if ($purpleTheme)
        document.body.classList.add('audit-mode-page');
    @endif
});
</script>