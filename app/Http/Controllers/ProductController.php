<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Look up products by name/SKU, or return the lowest/highest priced item.
     */
    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $query = trim($validated['message']);
        $intent = $this->detectPriceIntent($query);

        $products = match ($intent) {
            'lowest' => $this->pricedProducts('asc', 1),
            'highest' => $this->pricedProducts('desc', 1),
            'all' => $this->activeProducts()->orderBy('name')->limit(20)->get(),
            default => $this->searchProducts($query),
        };

        if ($products->isEmpty()) {
            return response()->json([
                'text' => "No product found matching \"{$query}\". Try a product name, or ask for \"lowest price\" / \"highest price\".",
                'products' => [],
            ]);
        }

        $payload = $products->map(fn (Product $product) => $this->toPayload($product));

        $heading = match ($intent) {
            'lowest' => 'Lowest priced product:',
            'highest' => 'Highest priced product:',
            'all' => 'All active products:',
            default => null,
        };

        $text = $payload
            ->map(fn (array $product) => $this->formatProductText($product))
            ->implode("\n\n---\n\n");

        if ($heading) {
            $text = $heading."\n\n".$text;
        }

        return response()->json([
            'text' => $text,
            'products' => $payload,
            'intent' => $intent,
        ]);
    }

    /**
     * @return 'lowest'|'highest'|'all'|'search'
     */
    private function detectPriceIntent(string $query): string
    {
        $normalized = strtolower($query);

        if (preg_match('/\b(lowest|cheapest|min(?:imum)?|least expensive)\b/', $normalized)
            || preg_match('/\blowest\s+price\b/', $normalized)
            || preg_match('/\bcheap(?:est)?\b/', $normalized)) {
            return 'lowest';
        }

        if (preg_match('/\b(highest|most expensive|max(?:imum)?|costliest)\b/', $normalized)
            || preg_match('/\bhighest\s+price\b/', $normalized)
            || preg_match('/\bexpensive\b/', $normalized)) {
            return 'highest';
        }

        if (preg_match('/\ball\b/', $normalized) || preg_match('/\blist\b/', $normalized)) {
            return 'all';
        }

        return 'search';
    }

    private function activeProducts(): Builder
    {
        return Product::query()
            ->with('category:id,name')
            ->where('is_active', true);
    }

    /**
     * @return Collection<int, Product>
     */
    private function pricedProducts(string $direction, int $limit): Collection
    {
        return $this->activeProducts()
            ->orderBy('price', $direction)
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Product>
     */
    private function searchProducts(string $query): Collection
    {
        return $this->activeProducts()
            ->where(function (Builder $builder) use ($query) {
                $builder
                    ->where('name', 'like', "%{$query}%")
                    ->orWhere('sku', 'like', "%{$query}%");
            })
            ->orderBy('name')
            ->limit(10)
            ->get();
    }

    /**
     * @return array{
     *     id: int,
     *     name: string,
     *     sku: string,
     *     description: ?string,
     *     price: float,
     *     price_formatted: string,
     *     quantity: int,
     *     category: ?string,
     *     in_stock: bool
     * }
     */
    private function toPayload(Product $product): array
    {
        $price = (float) $product->price;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'description' => $product->description,
            'price' => $price,
            'price_formatted' => '$'.number_format($price, 2),
            'quantity' => (int) $product->stock,
            'category' => $product->category?->name,
            'in_stock' => $product->stock > 0,
        ];
    }

    /**
     * @param  array{
     *     name: string,
     *     sku: string,
     *     description: ?string,
     *     price_formatted: string,
     *     quantity: int,
     *     category: ?string,
     *     in_stock: bool
     * }  $product
     */
    private function formatProductText(array $product): string
    {
        $availability = $product['in_stock']
            ? "{$product['quantity']} in stock"
            : 'Out of stock';

        return implode("\n", [
            "Product: {$product['name']}",
            "SKU: {$product['sku']}",
            'Category: '.($product['category'] ?? 'N/A'),
            "Price: {$product['price_formatted']}",
            "Quantity available: {$availability}",
            'Description: '.($product['description'] ?? 'N/A'),
        ]);
    }
}
