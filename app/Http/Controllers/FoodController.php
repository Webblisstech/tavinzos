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
        if (stripos($brand->name, 'binance') !== false) {
            return view('food.binance', compact('brand'));
        }

        return view('food.create', compact('brand'));
    }

    public function generate(Request $request, FoodBrand $brand)
    {
        $data = $request->validate([
            'mode'     => 'nullable|in:withdrawal,deposit,balance',
            'theme'    => 'nullable|in:dark,light',
            'balance'  => 'nullable|string|max:30',
            'coin'     => 'nullable|string|max:20',
            'quantity' => 'nullable|string|max:50',
            'network'  => 'nullable|string|max:50',
            'fee'      => 'nullable|string|max:50',
            'to'       => 'nullable|string|max:255',
            'from'     => 'nullable|string|max:255',
            'date'     => 'nullable|string|max:30',
            'txid'     => 'nullable|string|max:100',
        ]);

        if (stripos($brand->name, 'binance') !== false) {
            return view('food.show-binance', compact('brand', 'data'));
        }

        return view('food.show', compact('brand', 'data'));
    }
}