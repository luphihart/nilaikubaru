<?php

namespace App\Jobs;

use App\Enums\StatusSnbp;
use App\Models\SnbpSetting;
use App\Services\Ranking\RankingSemesterService;
use App\Services\Ranking\RankingSnbpService;
use App\Services\Snbp\StatusEligibleService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class HitungUlangRankingJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $tahunAjaranId,
        public readonly int $semester,
    ) {}

    public function handle(
        RankingSemesterService $rankingSemesterService,
        RankingSnbpService $rankingSnbpService,
        StatusEligibleService $statusEligibleService,
    ): void {
        $rankingSemesterService->hitungUlang($this->tahunAjaranId, $this->semester);

        // Hitung ulang ranking SNBP pada periode SNBP yang belum final (R-SNBP-06)
        $settingsAktif = SnbpSetting::where('status', '!=', StatusSnbp::Final)->get();
        foreach ($settingsAktif as $setting) {
            $rankingSnbpService->hitungUlang($setting->tahun_ajaran_id);
            $statusEligibleService->sinkronkanPenanda($setting);
        }
    }
}
