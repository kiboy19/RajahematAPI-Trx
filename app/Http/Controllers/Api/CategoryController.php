<?php // app/Http/Controllers/Api/CategoryController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller {
  public function index() {
    return Category::orderBy('name')->get();
  }
  public function store(Request $request) {
    $data = $request->validate(['name' => 'required|string|unique:categories,name']);
    return Category::create($data);
  }
}
