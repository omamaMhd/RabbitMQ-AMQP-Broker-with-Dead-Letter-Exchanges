<?php

namespace App\Http\Controllers;

use App\Services\RabbitMqRouter;
use Illuminate\Http\Request;

class OrderBrokerController extends Controller
{
    protected $rabbitRouter;

    public function __construct(RabbitMqRouter $rabbitRouter)
    {
        $this->rabbitRouter = $rabbitRouter;
    }

    public function dispatchOrder(Request $request)
    {
        $request->validate([
            'payload' => 'required|string',
            'routing_key' => 'required|string' // مثل order.logistics أو order.billing
        ]);

        $payload = [
            'payload' => $request->input('payload'),
            'timestamp' => now()->toIso8601String()
        ];

        // إرسال الرسالة عبر السيرفس للـ Exchange
        $this->rabbitRouter->publishToExchange($request->input('routing_key'), $payload);

        return redirect()->back()->with('success', "Message with key '{$request->input('routing_key')}' dispatched to Exchange successfully!");
    }
    // أضيفي هذه الدالة في الكنترولر
    public function index()
    {
        return view('broker-dashboard');
    }
}