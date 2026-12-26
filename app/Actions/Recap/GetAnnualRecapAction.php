<?php

namespace App\Actions\Recap;

use App\Models\User;
use App\Services\Recap\AnnualRecapService;

class GetAnnualRecapAction
{
    public function __construct(
        private readonly AnnualRecapService $annualRecapService,
    ) {}

    public function execute(User $user, ?int $year = null): array
    {
        return $this->annualRecapService->build($user, $year);
    }
}
