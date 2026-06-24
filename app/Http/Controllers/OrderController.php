<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\ManticoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function __construct(private readonly ManticoreService $manticore)
    {
    }

    public function stats(Request $request): JsonResponse
    {
        $request->validate([
            'group_by' => 'required|in:day,month,year',
            'page'     => 'integer|min:1',
            'per_page' => 'integer|min:1|max:100',
        ]);

        $groupBy = $request->input('group_by');
        $page    = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 15);

        $format = match ($groupBy) {
            'day'   => '%Y-%m-%d',
            'month' => '%Y-%m',
            'year'  => '%Y',
        };

        $query = DB::table('orders')
            ->selectRaw("DATE_FORMAT(create_date, ?) as period, COUNT(*) as total", [$format])
            ->whereNotNull('create_date')
            ->groupByRaw("DATE_FORMAT(create_date, ?)", [$format])
            ->orderByRaw("DATE_FORMAT(create_date, ?) DESC", [$format]);

        $total   = $query->clone()->get()->count();
        $pages   = (int) ceil($total / $perPage);
        $results = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return response()->json([
            'page'     => $page,
            'per_page' => $perPage,
            'total'    => $total,
            'pages'    => $pages,
            'group_by' => $groupBy,
            'data'     => $results,
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $order = Order::with('articles')->find($id);

        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        return response()->json($order);
    }

    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q'        => 'required|string|min:2|max:200',
            'page'     => 'integer|min:1',
            'per_page' => 'integer|min:1|max:100',
        ]);

        $query   = $request->input('q');
        $page    = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 15);
        $offset  = ($page - 1) * $perPage;

        try {
            $results = $this->manticore->search($query, $perPage, $offset);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Search service unavailable'], 503);
        }

        return response()->json([
            'page'     => $page,
            'per_page' => $perPage,
            'query'    => $query,
            'data'     => $results,
        ]);
    }
}
