<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductIndexRequest;
use App\Http\Requests\ProductStoreRequest;
use App\Http\Requests\ProductUpdateRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;

class ProductController extends Controller
{
    public function index(ProductIndexRequest $request)
    {
        $v = $request->validated();
        $q = Product::with('category')->search($v['name'] ?? $v['q'] ?? null);
        foreach (['price_min' => '>=', 'price_max' => '<='] as $key => $op) {
            if (isset($v[$key])) {
                $q->where('price', $op, $v[$key]);
            }
        }
        if (isset($v['category_id'])) {
            $q->where('category_id', $v['category_id']);
        }
        $allowed = ['id', 'name', 'price', 'stock', 'created_at'];
        $applied = [];
        foreach (explode(',', $v['sort'] ?? 'id') as $field) {
            $field = trim($field);
            if (in_array($field, $allowed, true) && ! in_array($field, $applied, true)) {
                $q->orderBy($field, $v['direction'] ?? 'asc');
                $applied[] = $field;
            }
        }
        if (! in_array('id', $applied, true)) {
            $q->orderBy('id');
        }

        return ProductResource::collection($q->paginate($v['per_page'] ?? 10)->withQueryString());
    }

    public function store(ProductStoreRequest $request)
    {
        return (new ProductResource(Product::create($request->validated())->load('category')))->response()->setStatusCode(201);
    }

    public function show(Product $product)
    {
        return new ProductResource($product->load('category'));
    }

    public function update(ProductUpdateRequest $request, Product $product)
    {
        $product->update($request->validated());

        return new ProductResource($product->load('category'));
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return response()->noContent();
    }
}
