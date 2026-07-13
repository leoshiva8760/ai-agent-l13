<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Look up products by name (or SKU) and return details including stock quantity.
     */
    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $query = trim($validated['message']);

        $containsAll = (bool) preg_match('/\ball\b/i', $query);

        $products = Product::query()
            ->with('category:id,name')
            ->where('is_active', true)
            ->when(!$containsAll, function ($queryBuilder) use ($query) {
                $queryBuilder->where(function ($builder) use ($query) {
                    $builder
                        ->where('name', 'like', "%{$query}%")
                        ->orWhere('sku', 'like', "%{$query}%");
                });
            })
            ->orderBy('name')
            ->limit(10)
            ->get();

        if ($products->isEmpty()) {
            return response()->json([
                'text' => "No product found matching \"{$query}\". Try a product name like \"Wireless Earbuds Pro\" or \"Clean Code\".",
                'products' => [],
            ]);
        }

        $payload = $products->map(fn (Product $product) => [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'description' => $product->description,
            'price' => (float) $product->price,
            'quantity' => (int) $product->stock,
            'category' => $product->category?->name,
            'in_stock' => $product->stock > 0,
        ]);

        $text = $payload->map(function (array $product) {
            $availability = $product['in_stock']
                ? "{$product['quantity']} in stock"
                : 'Out of stock';

            return implode("\n", [
                "Product: {$product['name']}",
                "SKU: {$product['sku']}",
                'Category: '.($product['category'] ?? 'N/A'),
                "Price: \${$product['price']}",
                "Quantity available: {$availability}",
                'Description: '.($product['description'] ?? 'N/A'),
            ]);
        })->implode("\n\n---\n\n");

        return response()->json([
            'text' => $text,
            'products' => $payload,
        ]);
    }
}
