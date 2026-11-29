<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index()
    {
        return OrderResource::collection(Order::with(['client', 'items.product.category'])->orderByDesc('id')->paginate(10));
    }

    public function show(Order $order)
    {
        return new OrderResource($order->load(['client', 'items.product.category']));
    }

    public function store(StoreOrderRequest $r, OrderService $service)
    {
        return (new OrderResource($service->create($r->validated())))->additional(['message' => 'Order created successfully'])->response()->setStatusCode(201);
    }

    public function update(Request $r, Order $order)
    {
        $v = $r->validate(['status' => 'required|in:pending,paid,shipped,cancelled']);
        $order->update($v);

        return new OrderResource($order->load(['client', 'items.product.category']));
    }
}
