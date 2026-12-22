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
        if (is_string($request->input('code'))) {
            $request->merge(['code' => strtoupper(trim($request->input('code')))]);
        }
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/', 'unique:discount_codes,code'],
            'type' => ['required', Rule::in(['fixed', 'percent'])],
            'value' => ['required', 'numeric', 'gt:0', 'max:9999999999', Rule::when($request->input('type') === 'percent', ['max:100'])],
            'usage_limit' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ], [
            'code.required' => 'Vui lòng nhập mã giảm giá.',
            'code.string' => 'Mã giảm giá phải là chuỗi ký tự.',
            'code.max' => 'Mã giảm giá không được dài quá 50 ký tự.',
            'code.regex' => 'Mã giảm giá chỉ được chứa chữ cái, chữ số, dấu gạch dưới và dấu gạch ngang.',
            'code.unique' => 'Mã giảm giá này đã tồn tại.',
            'type.required' => 'Vui lòng chọn hình thức giảm.',
            'type.in' => 'Hình thức giảm không hợp lệ.',
            'value.required' => 'Vui lòng nhập giá trị giảm.',
            'value.numeric' => 'Giá trị giảm phải là số.',
            'value.gt' => 'Giá trị giảm phải lớn hơn 0.',
            'value.max' => $request->input('type') === 'percent'
                ? 'Giá trị giảm theo phần trăm không được vượt quá 100%.'
                : 'Giá trị giảm không được vượt quá 9.999.999.999 đồng.',
            'usage_limit.required' => 'Vui lòng nhập tổng lượt sử dụng.',
            'usage_limit.integer' => 'Tổng lượt sử dụng phải là số nguyên.',
            'usage_limit.min' => 'Tổng lượt sử dụng phải ít nhất là 1.',
            'usage_limit.max' => 'Tổng lượt sử dụng không được vượt quá 1.000.000.000.',
            'starts_at.required' => 'Vui lòng nhập thời gian bắt đầu.',
            'starts_at.date' => 'Thời gian bắt đầu không hợp lệ.',
            'ends_at.required' => 'Vui lòng nhập thời gian kết thúc.',
            'ends_at.date' => 'Thời gian kết thúc không hợp lệ.',
            'ends_at.after' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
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
