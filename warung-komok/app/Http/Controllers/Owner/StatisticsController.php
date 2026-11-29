<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SalesStatisticsRequest;
use App\Models\Order;
use App\Services\SalesStatistics;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class StatisticsController extends Controller
{
    public function index(SalesStatisticsRequest $request, SalesStatistics $statistics): Response
    {
        Gate::authorize('viewStatistics', Order::class);

        return response()->view('owner.statistics.index', [
            'stats' => $statistics->summarize($request->period()),
        ])->header('Cache-Control', 'no-store, private');
    }
}
