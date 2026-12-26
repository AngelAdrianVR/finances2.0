<?php

namespace App\Http\Controllers;

use App\Actions\Recap\GetAnnualRecapAction;
use Illuminate\Http\Request;

class RecapController extends Controller
{
    public function __construct(
        private readonly GetAnnualRecapAction $getAnnualRecapAction,
    ) {}

    public function index(Request $request)
    {
        $year = $request->integer('year') ?: (int) now()->year;

        return inertia('Recap/Index', [
            'recap' => $this->getAnnualRecapAction->execute($request->user(), $year),
        ]);
    }
}
