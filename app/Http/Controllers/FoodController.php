<?php

namespace App\Http\Controllers;

use App\Models\FoodBrand;
use Illuminate\Http\Request;

class FoodController extends Controller
{
    public function index()
    {
        $brands = FoodBrand::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('food.index', compact('brands'));
    }

    public function create(FoodBrand $brand)
    {
        // Use Binance-style template if the brand name contains "binance"
        if (stripos($brand->name, 'binance') !== false) {
            return view('food.binance', compact('brand'));
        }

        // Add more brand-specific templates here later if needed
        // if (stripos($brand->name, 'coinbase') !== false) {
        //     return view('food.coinbase', compact('brand'));
        // }

        return view('food.create', compact('brand'));
    }

    public function generate(Request $request, FoodBrand $brand)
    {
        $data = $request->validate([
            // Binance-style fields
            'coin'     => 'nullable|string|max:20',
            'quantity' => 'nullable|string|max:50',
            'network'  => 'nullable|string|max:50',
            'fee'      => 'nullable|string|max:50',
            'to'       => 'nullable|string|max:255',
            'from'     => 'nullable|string|max:255',

            // Generic fields (for other brands)
            'amount'         => 'nullable|numeric|min:0',
            'currency'       => 'nullable|string|max:10',
            'transaction_id' => 'nullable|string|max:100',
            'date'           => 'nullable|date',
            'note'           => 'nullable|string|max:255',
        ]);

        // Choose the show view based on brand
        if (stripos($brand->name, 'binance') !== false) {
            return view('food.show-binance', compact('brand', 'data'));
        }

        return view('food.show', compact('brand', 'data'));
    }
}