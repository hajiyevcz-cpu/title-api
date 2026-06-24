<?php

namespace App\Http\Controllers;

use App\Services\TileParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PriceController extends Controller
{
    public function __construct(private readonly TileParserService $parser)
    {
    }

    public function show(Request $request): JsonResponse
    {
        $request->validate([
            'factory'    => 'required|string|max:100',
            'collection' => 'required|string|max:100',
            'article'    => 'required|string|max:200',
        ]);

        $factory    = $request->input('factory');
        $collection = $request->input('collection');
        $article    = $request->input('article');

        try {
            $price = $this->parser->getPrice($factory, $collection, $article);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }

        if ($price === null) {
            return response()->json(['error' => 'Price not found on the page'], 404);
        }

        return response()->json([
            'price'      => $price,
            'factory'    => $factory,
            'collection' => $collection,
            'article'    => $article,
        ]);
    }
}
