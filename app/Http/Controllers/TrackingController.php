<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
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
        $shipments = Shipment::where('user_id', Auth::id())
            ->latest()
            ->get();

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

        $apiData = $response->json('data', []);
        $trackingId = $apiData['tracking_id'] ?? null;

        if (!$trackingId) {
            return back()->withInput()->with('status', 'Shipment created but no tracking ID returned.');
        }

        // Save to our database
        Shipment::create([
            'user_id'                 => Auth::id(),
            'tracking_id'             => $trackingId,
            'status'                  => $apiData['status'] ?? 'pending',
            'sender_name'             => $data['sender_name'],
            'sender_email'            => $data['sender_email'],
            'sender_address'          => $data['sender_address'],
            'sender_contact'          => $data['sender_contact'] ?? null,
            'dispatch_location'       => $data['dispatch_location'],
            'receiver_name'           => $data['receiver_name'],
            'receiver_address'        => $data['receiver_address'],
            'receiver_email'          => $data['receiver_email'] ?? null,
            'receiver_contact'        => $data['receiver_contact'] ?? null,
            'destination'             => $data['destination'],
            'carrier_key'             => $data['carrier_key'],
            'carrier_name'            => $apiData['carrier']['name'] ?? null,
            'package_description'     => $data['package_description'],
            'weight'                  => $data['weight'],
            'quantity'                => $data['quantity'],
            'shipment_mode'           => $data['shipment_mode'],
            'payment_mode'            => $data['payment_mode'],
            'dispatch_date'           => $data['dispatch_date'],
            'estimated_delivery_date' => $data['estimated_delivery_date'],
            'delivery_time'           => $data['delivery_time'],
            'api_response'            => $apiData,
        ]);

        return redirect()
            ->route('tracking.show', $trackingId)
            ->with('status', 'Shipment created successfully.');
    }

    public function show(string $trackingId)
    {
        $shipment = Shipment::where('tracking_id', $trackingId)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('tracking.show', compact('shipment'));
    }
}