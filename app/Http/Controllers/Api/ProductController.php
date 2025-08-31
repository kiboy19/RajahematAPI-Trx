<?php // app/Http/Controllers/Api/ProductController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller {
  public function index(Request $request) {
    $search = $request->query('search');
    $categoryId = $request->query('category_id');
    $sort = $request->query('sort'); // price_asc | price_desc

    $q = Product::with('category')->when($search, function($qq) use ($search) {
      $like = "%{$search}%";
      $qq->where(function($w) use ($like) {
        $w->where('name', 'like', $like)
          ->orWhere('service_id', 'like', $like)
          ->orWhere('server_id', 'like', $like);
      });
    })->when($categoryId, fn($qq) => $qq->where('category_id', $categoryId));

    if ($sort === 'price_asc') $q->orderBy('sale_price', 'asc');
    else if ($sort === 'price_desc') $q->orderBy('sale_price', 'desc');
    else $q->orderBy('created_at','desc');

    return $q->paginate(10);
  }

  public function store(Request $request) {
    $data = $request->validate([
      'service_id' => 'required|string',
      'server_id'  => 'required|string',
      'category_id'=> 'required|exists:categories,id',
      'name'       => 'required|string',
      'cost_price' => 'required|numeric|min:0',
      'sale_price' => 'required|numeric|min:0',
      'qty'        => 'required|integer|min:0',
      'date'       => 'nullable|date',
      'status'     => 'required|in:active,inactive'
    ]);
    return Product::create($data);
  }

  public function show($id) {
    return Product::with('category')->findOrFail($id);
  }

  public function update(Request $request, $id) {
    $product = Product::findOrFail($id);
    $data = $request->validate([
      'service_id' => 'required|string',
      'server_id'  => 'required|string',
      'category_id'=> 'required|exists:categories,id',
      'name'       => 'required|string',
      'cost_price' => 'required|numeric|min:0',
      'sale_price' => 'required|numeric|min:0',
      'qty'        => 'required|integer|min:0',
      'date'       => 'nullable|date',
      'status'     => 'required|in:active,inactive'
    ]);
    $product->update($data);
    return $product->fresh('category');
  }

  public function destroy($id) {
    Product::findOrFail($id)->delete();
    return response()->json(['message'=>'Deleted']);
  }
}