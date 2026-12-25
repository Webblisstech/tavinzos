<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;

class TrackingController extends Controller
{
    protected function client()
    {
        return Http::withToken(config('services.expressline.key'))
            ->acceptJson()
            ->baseUrl(rtrim(config('services.expressline.base'), '/'));
    }

    public function index()
    {
        $response = $this->client()->get('/trackings', ['per_page' => 30]);

        if ($response->failed()) {
            return back()->with('status', $response->json('error.message') ?? 'Could not load shipments.');
        }

        $shipments = $response->json('data', []);

        return view('tracking.index', compact('shipments'));
    }

    public function create()
    {
        $carriers = $this->client()->get('/carriers')->json('data', []);

        return view('tracking.create', compact('carriers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'sender_name'             => 'required|string|max:120',
            'sender_email'            => 'required|email',
            'sender_address'          => 'required|string|max:255',
            'sender_contact'          => 'nullable|string',
            'dispatch_location'       => 'required|string|max:120',
            'receiver_name'           => 'required|string|max:120',
            'receiver_address'        => 'required|string|max:255',
            'receiver_email'          => 'nullable|email',
            'receiver_contact'        => 'nullable|string',
            'destination'             => 'required|string|max:120',
            'carrier_key'             => 'required|string',
            'package_description'     => 'required|string|max:500',
            'weight'                  => 'required|string',
            'quantity'                => 'required|integer|min:1',
            'shipment_mode'           => 'required|string',
            'payment_mode'            => 'required|string',
            'dispatch_date'           => 'required|date',
            'estimated_delivery_date' => 'required|date|after_or_equal:dispatch_date',
            'delivery_time'           => 'required|string',
        ]);

        $response = $this->client()
            ->withHeaders(['Idempotency-Key' => 'user-' . Auth::id() . '-' . now()->timestamp])
            ->post('/trackings', $data);

        if ($response->status() === 402) {
            return back()->withInput()->with('status', 'Insufficient Expresslinecargo wallet balance.');
        }

        if ($response->failed()) {
            $msg = $response->json('message') ?? $response->json('error.message') ?? 'Failed to create shipment.';
            return back()->withInput()->with('status', $msg);
        }

        $trackingId = $response->json('data.tracking_id');

        return redirect()
            ->route('tracking.show', $trackingId)
            ->with('status', 'Shipment created successfully.');
    }

    public function show(string $trackingId)
    {
        $response = $this->client()->get("/trackings/{$trackingId}");

        if ($response->status() === 404) {
            abort(404);
        }

        if ($response->failed()) {
            return back()->with('status', 'Could not load shipment.');
        }

        $shipment = $response->json('data');

        return view('tracking.show', compact('shipment'));
    }
}