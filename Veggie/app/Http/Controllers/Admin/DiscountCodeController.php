<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiscountCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DiscountCodeController extends Controller
{
    public function index()
    {
        return view('admin.pages.discounts', ['discounts' => DiscountCode::with('creator')->latest()->paginate(20)]);
    }

    public function store(Request $request)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/', 'unique:discount_codes,code'],
            'type' => ['required', Rule::in(['fixed', 'percent'])],
            'value' => ['required', 'numeric', 'gt:0', 'max:9999999999', Rule::when($request->input('type') === 'percent', ['max:100'])],
            'usage_limit' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);
        $data['created_by'] = Auth::guard('admin')->id();
        DiscountCode::create($data);
        return redirect()->route('admin.discounts.index')->with('success', 'Đã phát hành mã giảm giá.');
    }

    public function deactivate(DiscountCode $discount)
    {
        $discount->update(['active' => false]);
        return redirect()->route('admin.discounts.index')->with('success', 'Đã ngừng mã giảm giá.');
    }
}
