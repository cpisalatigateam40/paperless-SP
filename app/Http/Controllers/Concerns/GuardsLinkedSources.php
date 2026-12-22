<?php

namespace App\Http\Controllers\Concerns;

use App\Models\ItemDetailProd;
use App\Models\DetailWeightStuffer;
use App\Models\DetailSmokeHouse;
use App\Models\DetailPackagingVerif;
use App\Models\DetailMdProduct;
use App\Models\DetailBoilingTank;
use App\Models\DetailFreezPackaging;
use App\Models\TofuProductInfo;
use App\Models\SteamerCookingDetail;
use Illuminate\Validation\ValidationException;

trait GuardsLinkedSources
{
    protected function abortIfUsedInProduction(string $type, array $detailUuids): void
    {
        if (empty($detailUuids)) {
            return;
        }

        if (ItemDetailProd::usingSource($type, $detailUuids)->exists()) {
            throw ValidationException::withMessages([
                'details' => 'Ada baris yang sudah dipakai di Verifikasi Mixing/Chopping (QM 03) dan tidak bisa dihapus.',
            ]);
        }
    }

    protected function abortIfUsedInStuffing(array $processDetailUuids): void
    {
        if (empty($processDetailUuids)) {
            return;
        }

        if (DetailWeightStuffer::usingSource('process_prod', $processDetailUuids)->exists()) {
            throw ValidationException::withMessages([
                'details' => 'Data ini sudah dipakai di Verifikasi Proses Stuffing (QM 06) dan tidak bisa dihapus.',
            ]);
        }
    }

    protected function abortIfUsedInSmokeHouse(array $stufferDetailUuids): void
    {
        if (empty($stufferDetailUuids)) {
            return;
        }

        if (DetailSmokeHouse::usingSource('stuffer', $stufferDetailUuids)->exists()) {
            throw ValidationException::withMessages([
                'details' => 'Data ini sudah dipakai di Verifikasi Pemasakan Smoke House (QM 09) dan tidak bisa dihapus.',
            ]);
        }
    }

    protected function abortIfUsedInPackaging(array $detailUuids, string $sourceType = 'smoke_house'): void
    {
        if (empty($detailUuids)) {
            return;
        }

        if (DetailPackagingVerif::usingSource($sourceType, $detailUuids)->exists()) {
            throw ValidationException::withMessages([
                'details' => 'Data ini sudah dipakai di Verifikasi Proses Pengemasan (QM 14) dan tidak bisa dihapus.',
            ]);
        }
    }

    // GuardsLinkedSources, plus: use App\Models\DetailMdProduct;
    protected function abortIfUsedInMetalDetector(array $packagingDetailUuids): void
    {
        if (empty($packagingDetailUuids)) return;

        if (DetailMdProduct::usingSource('packaging_verif', $packagingDetailUuids)->exists()) {
            throw ValidationException::withMessages([
                'details' => 'Data ini sudah dipakai di Verifikasi Metal Detector (QM 15) dan tidak bisa dihapus.',
            ]);
        }
    }

    protected function abortIfUsedInFreezing(array $mdDetailUuids): void
    {
        if (empty($mdDetailUuids)) return;

        if (DetailFreezPackaging::usingSource('md_product', $mdDetailUuids)->exists()) {
            throw ValidationException::withMessages([
                'details' => 'Data ini sudah dipakai di Verifikasi Pembekuan & Pengemasan (QM 20) dan tidak bisa dihapus.',
            ]);
        }
    }

    protected function abortIfUsedInTofu(array $smokeHouseDetailUuids): void
    {
        if (empty($smokeHouseDetailUuids)) return;

        if (TofuProductInfo::usingSource('smoke_house', $smokeHouseDetailUuids)->exists()) {
            throw ValidationException::withMessages([
                'details' => 'Data ini sudah dipakai di Verifikasi Hasil Produksi Tofu (QM 17) dan tidak bisa dihapus.',
            ]);
        }
    }

    protected function abortIfUsedInBoilingTank(array $processDetailUuids): void
    {
        if (empty($processDetailUuids)) return;

        if (DetailBoilingTank::usingSource('process_prod', $processDetailUuids)->exists()) {
            throw ValidationException::withMessages([
                'details' => 'Data ini sudah dipakai di Verifikasi Pemasakan Boiling Tank (QM 11) dan tidak bisa dihapus.',
            ]);
        }
    }

    protected function abortIfUsedInSteamer(array $sourceUuids, string $sourceType = 'process_prod'): void
    {
        if (empty($sourceUuids)) return;

        if (SteamerCookingDetail::usingSource($sourceType, $sourceUuids)->exists()) {
            throw ValidationException::withMessages([
                'details' => 'Data ini sudah dipakai di Verifikasi Pemasakan di Steamer (QM 10) dan tidak bisa dihapus.',
            ]);
        }
    }
}