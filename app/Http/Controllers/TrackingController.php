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
            'sender_contact'          => 'required|string|max:50',
            'dispatch_location'       => 'required|string|max:120',
            'receiver_name'           => 'required|string|max:120',
            'receiver_address'        => 'required|string|max:255',
            'receiver_email'          => 'required|email',
            'receiver_contact'        => 'required|string|max:50',
            'destination'             => 'required|string|max:120',
            'carrier_key'             => 'required|string',
            'package_description'     => 'required|string|max:500',
            'weight'                  => 'required|string|max:20',
            'quantity'                => 'required|integer|min:1',
            'shipment_mode'           => 'required|string',
            'payment_mode'            => 'required|string',
            'dispatch_date'           => 'required|date',
            'estimated_delivery_date' => 'required|date|after_or_equal:dispatch_date',
            'delivery_time'           => 'required|string',
            'image'                   => 'nullable|image|mimes:jpg,jpeg,png|max:7168',
        ]);

        $payload = $request->except('image');

        $requestBuilder = $this->client()
            ->withHeaders(['Idempotency-Key' => 'user-' . Auth::id() . '-' . now()->timestamp]);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $response = $requestBuilder
                ->attach('image', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
                ->post('/trackings', $payload);
        } else {
            $response = $requestBuilder->post('/trackings', $payload);
        }

        if ($response->status() === 402) {
            return back()->withInput()->with('status', 'Insufficient Expresslinecargo wallet balance.');
        }

        if ($response->failed()) {
            $msg = $response->json('message')
                ?? $response->json('error.message')
                ?? 'Failed to create shipment.';
            return back()->withInput()->with('status', $msg);
        }

        $apiData = $response->json('data', []);
        $trackingId = $apiData['tracking_id'] ?? null;

        if (!$trackingId) {
            return back()->withInput()->with('status', 'Shipment created but no tracking ID returned.');
        }

        Shipment::create([
            'user_id'                 => Auth::id(),
            'tracking_id'             => $trackingId,
            'status'                  => $apiData['status'] ?? 'pending',
            'sender_name'             => $data['sender_name'],
            'sender_email'            => $data['sender_email'],
            'sender_address'          => $data['sender_address'],
            'sender_contact'          => $data['sender_contact'],
            'dispatch_location'       => $data['dispatch_location'],
            'receiver_name'           => $data['receiver_name'],
            'receiver_address'        => $data['receiver_address'],
            'receiver_email'          => $data['receiver_email'],
            'receiver_contact'        => $data['receiver_contact'],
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

        // Refresh latest status from API
        $apiResponse = $this->client()->get("/trackings/{$trackingId}");
        if ($apiResponse->successful()) {
            $apiData = $apiResponse->json('data', []);
            $shipment->update([
                'status' => $apiData['status'] ?? $shipment->status,
                'api_response' => $apiData,
            ]);
            $shipment->refresh();
        }

        return view('tracking.show', compact('shipment'));
    }

    public function statuses()
    {
        $response = $this->client()->get('/statuses');

        if ($response->failed()) {
            return response()->json(['error' => 'Could not load statuses'], 500);
        }

        return response()->json($response->json());
    }

    public function updateStatus(Request $request, string $trackingId)
    {
        $shipment = Shipment::where('tracking_id', $trackingId)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $data = $request->validate([
            'status'                  => 'required|string',
            'location'                => 'nullable|string|max:120',
            'note'                    => 'nullable|string|max:500',
            'occurred_at'             => 'nullable|date',
            'estimated_delivery_date' => 'nullable|date',
            'delivery_time'           => 'nullable|string',
        ]);

        $response = $this->client()->post("/trackings/{$trackingId}/updates", $data);

        if ($response->status() === 403) {
            return back()->with('status', 'You do not have permission to update shipments.');
        }

        if ($response->status() === 404) {
            return back()->with('status', 'Shipment not found on Expressline.');
        }

        if ($response->failed()) {
            $msg = $response->json('message')
                ?? $response->json('error.message')
                ?? 'Failed to update status.';
            return back()->with('status', $msg);
        }

        $apiData = $response->json('data', []);

        $shipment->update([
            'status' => $apiData['status'] ?? $data['status'],
            'api_response' => $apiData,
        ]);

        return back()->with('status', 'Status updated successfully.');
    }
}