<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;

class ClientController extends Controller
{
    public function index()
    {
        return ClientResource::collection(Client::orderBy('id')->paginate(10));
    }

    public function store(ClientRequest $r)
    {
        return (new ClientResource(Client::create($r->validated())))->response()->setStatusCode(201);
    }

    public function show(Client $client)
    {
        return new ClientResource($client->load('orders.items.product'));
    }

    public function update(ClientRequest $r, Client $client)
    {
        $client->update($r->validated());

        return new ClientResource($client);
    }

    public function destroy(Client $client)
    {
        $client->delete();

        return response()->noContent();
    }
}
