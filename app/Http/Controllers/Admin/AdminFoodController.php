<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FoodBrand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminFoodController extends Controller
{
    public function index()
    {
        $brands = FoodBrand::latest()->get();
        return view('admin.food.index', compact('brands'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'  => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $request->only('name', 'price');

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('food-brands', 'public');
        }

        FoodBrand::create($data);

        return back()->with('status', 'Brand added.');
    }

    public function update(Request $request, FoodBrand $brand)
    {
        $request->validate([
            'name'  => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $request->only('name', 'price');

        if ($request->hasFile('image')) {
            if ($brand->image) {
                Storage::disk('public')->delete($brand->image);
            }
            $data['image'] = $request->file('image')->store('food-brands', 'public');
        }

        $brand->update($data);

        return back()->with('status', 'Brand updated.');
    }

    public function destroy(FoodBrand $brand)
    {
        if ($brand->image) {
            Storage::disk('public')->delete($brand->image);
        }
        $brand->delete();
        return back()->with('status', 'Brand removed.');
    }
}