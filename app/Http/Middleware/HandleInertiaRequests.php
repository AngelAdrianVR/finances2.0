<?php

namespace App\Http\Middleware;

use App\Services\Recap\RecapWindow;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth.user.total_loan' => function () use ($request) {
                if ($request->user()) {
                    return $request->user()->getTotalLoansGiven();
                }

                return 0.0;
            },
            'recap' => function (RecapWindow $recapWindow) {
                return [
                    'available' => (bool) auth()->check() && $recapWindow->isOpen(),
                    'year' => (int) now()->year,
                ];
            },
        ]);
    }
}
