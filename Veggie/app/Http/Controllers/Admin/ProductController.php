<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Intervention\Image\Facades\Image;

class ProductController extends Controller
{
    public function ShowFormAddProduct()
    {
        $categories = Category::all();
        return view('admin.pages.product-add', compact('categories'));
    }
    public function AddProduct(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required',
            'description' => 'required|string|max:255',
            'price' => 'required|numeric|min:0|max:99999999',
            'stock' => 'required|integer|min:0',
            'unit' => 'required|string|max:255',
            'images' => 'required|array',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
        ]);
        $slug = Str::slug($request->name) . '-' . time();
        //Create Product
        $product = Product::create([
            'name' => $request->name,
            'slug' => $slug,
            'category_id' => $request->category_id,
            'description' => $request->description,
            'price' => $request->price,
            'stock' => $request->stock ?? 0,
            'unit' => $request->unit ?? 'kg',
            'status' => 'in_stock',
        ]);
        //Handle Images
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $fileName = time() . '-' . uniqid() . '.' . $image->getClientOriginalExtension();
                $path = "upload/products/" . $fileName;
                $image->storeAs('upload/products', $fileName, 'public');
                ProductImage::create([
                    'product_id' => $product->id,
                    'image' => $path,
                ]);
            }
        }
        $product->save();
        return redirect()->route('admin.product.add')->with('success', 'Thêm sản phẩm thành công');
    }
    public function index()
    {
        $products = Product::with('category', 'firstImage')->get();
        return view('admin.pages.product', compact('products'));
    }

    public function editForm(Product $product)
    {
        $product->load('images');
        $categories = Category::all();
        return view('admin.partials.product-edit-modal', compact('product', 'categories'));
    }
    public function UpdateProduct(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:products,id',
            'name' => 'required|string|max:255',
            'category_id' => 'required',
            'description' => 'required|string|max:255',
            'price' => 'required|numeric|min:0|max:99999999',
            'stock' => 'required|integer|min:0|max:2147483647',
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
        ], [
            'stock.required' => 'Vui lòng nhập số lượng sản phẩm.',
            'stock.integer' => 'Số lượng sản phẩm phải là số nguyên.',
            'stock.min' => 'Số lượng sản phẩm không được nhỏ hơn 0.',
            'stock.max' => 'Số lượng sản phẩm vượt quá giới hạn cho phép.',
        ]);
        $product = Product::findOrFail($request->id);
        $product->update([
            'name' => $request->name,
            'category_id' => $request->category_id,
            'description' => $request->description,
            'price' => $request->price,
            'stock' => $request->stock ?? 0,
            'unit' => $request->unit ?? 'kg',
            'status' => 'in_stock',
        ]);
        //Handle Images
        if ($request->hasFile('images')) {
            $oldImage = ProductImage::where('product_id', $product->id)->get();
            foreach ($oldImage as $image) {
                Storage::disk('public')->delete($image->image);
            }
            //Delete oldImage record
            ProductImage::where('product_id', $product->id)->delete();
            foreach ($request->file('images') as $image) {
                $fileName = time() . '-' . uniqid() . '.' . $image->getClientOriginalExtension();
                $path = "upload/products/" . $fileName;
                $image->storeAs('upload/products', $fileName, 'public');
                ProductImage::create([
                    'product_id' => $product->id,
                    'image' => $path,
                ]);
            }
        }
        $product->save();
        return response()->json([
            'success' => true,
            'message' => 'Cập nhật sản phẩm thành công',
            'data' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'category_name' => $product->category->name,
                'description' => $product->description,
                'price' => $product->price,
                'stock' => $product->stock,
                'unit' => $product->unit,
                'status' => $product->status == 'in_stock' ? 'Còn hàng' : 'Hết hàng',
                'image_url' => $product->image_url,
                'images' => $product->images->map(fn($img) =>asset('storage/'.$img->image)),
            ],
        ]);
    }
    public function DeleteProduct(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);
        try {
            $product = DB::transaction(function () use ($request) {
                $product = Product::lockForUpdate()->findOrFail($request->product_id);
                if (DB::table('order_items')->where('product_id', $product->id)->exists()) {
                    return ['error' => 'Không thể xóa sản phẩm đã thuộc đơn hàng để bảo toàn lịch sử.'];
                }
                // A payment may already have captured funds while its reserved order
                // is being reconciled. Keep products until those reservations finish.
                $reservations = DB::table('paypal_payment_attempts')->whereIn('status', ['capturing', 'unknown', 'needs_review'])
                    ->pluck('reservation_snapshot');
                foreach ($reservations as $json) {
                    $snapshot = is_string($json) ? json_decode($json, true) : null;
                    if (!is_array($snapshot) || !isset($snapshot['items']) || !is_array($snapshot['items'])
                        || collect($snapshot['items'])->contains(fn ($item) => (int) ($item['product_id'] ?? 0) === (int) $product->id)) {
                        return ['error' => 'Chưa thể xóa sản phẩm đang được giữ cho giao dịch PayPal cần đối soát.'];
                    }
                }
                $images = $product->images->pluck('image')->all();
                $product->delete();
                return ['images' => $images];
            });
        } catch (QueryException $e) {
            return response()->json(['success' => false, 'message' => 'Không thể xóa sản phẩm đã thuộc đơn hàng.'], 409);
        }
        if (isset($product['error'])) {
            return response()->json(['success' => false, 'message' => $product['error']], 409);
        }

        // Lấy tất cả ảnh liên quan trước khi xóa
        foreach ($product['images'] as $image) {
            Storage::disk('public')->delete($image);
        }

        return response()->json([
            'success' => true,
            'message' => 'Xóa sản phẩm thành công',
        ]);
    }
}
