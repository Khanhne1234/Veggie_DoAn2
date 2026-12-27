<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\Controller;
use App\Models\ShippingAddress;
use App\Models\Order;
use App\Models\PaypalPaymentAttempt;
use App\Models\User;
use App\Services\LocationDirectory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function index()
    {
        $user = User::findOrFail(Auth::id());
        $addresses = ShippingAddress::where('user_id', Auth::id())->get();
        $orders = Order::where('user_id', $user->id)->orderBy('created_at', 'desc')->get();
        return view('clients.pages.account', compact('user', 'addresses', 'orders'));
    }
    public function update(Request $request)
    {
        $request->validate([
            'ltn_name' => 'required|string|max:255',
            'ltn_phone' => 'nullable|string|max:20',
            'ltn_address' => 'nullable|string|max:255',
            'ltn_email' => 'required|email|max:255|unique:users,email,' . Auth::id(),
            'ltn_avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = User::findOrFail(Auth::id());
        $user->name = $request->input('ltn_name');
        $user->phone_number = $request->input('ltn_phone');
        $user->address = $request->input('ltn_address');

        // Handle avatar upload.
        if ($request->hasFile('ltn_avatar')) {
            // Xóa avatar cũ nếu có
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            // Lưu avatar mới
            $file = $request->file('ltn_avatar');
            $filename = time() . '_' . uniqid() . '_' . $file->getClientOriginalName();
            // Lưu file vào thư mục 'avatars' trong storage/app/public
            $path = $file->storeAs('avatars', $filename, 'public');
            $user->avatar = $path;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật thông tin tài khoản thành công.',
            'avatar' => asset('storage/' . $user->avatar) // Trả về URL của avatar mới nếu có,
        ]);
    }
    public function showChangePasswordForm()
    {
        return view('clients.pages.change-password');
    }
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:8|confirmed',
        ]);

        $userId = Auth::id();
        if (!$userId) {
            return redirect()->route('login');
        }

        $user = User::findOrFail($userId);

        // Kiểm tra mật khẩu hiện tại
        if (!Hash::check($request->current_password, $user->password)) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mật khẩu hiện tại không đúng.',
                ], 422);
            }

            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không đúng.']);
        }

        // Cập nhật mật khẩu mới
        $user->password = Hash::make($request->new_password);
        $user->save();

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Mật khẩu đã được đổi thành công.',
            ]);
        }

        return redirect()->route('account')->with('success', 'Mật khẩu đã được đổi thành công.');
    }

    public function addAddress(Request $request, LocationDirectory $locations)
    {
        $details = $this->validatedAddressDetails($request, $locations);
        $address = DB::transaction(function () use ($request, $details) {
            $user = User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();
            if ($request->boolean('default')) {
                ShippingAddress::where('user_id', $user->id)->update(['default' => false]);
            }

            return ShippingAddress::create($details + [
                'user_id' => $user->id,
                'default' => $request->boolean('default'),
            ]);
        });
        return response()->json([
            'success' => true,
            'message' => 'Địa chỉ đã được thêm thành công.',
            'address' => $address->only(['id', 'full_name', 'city']),
            'redirect_url' => $request->input('return_to') === 'checkout'
                ? route('checkout', ['address_id' => $address->id])
                : null,
        ]);
    }

    private function validatedAddressDetails(Request $request, LocationDirectory $locations): array
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string|max:255',
            'location_version' => ['required', Rule::in(['v1', 'v2']), Rule::in([config('locations.version', 'v2')])],
            'province_code' => ['required', 'regex:/^\d{1,10}$/'],
            'district_code' => ['nullable', 'required_if:location_version,v1', 'prohibited_if:location_version,v2', 'regex:/^\d{1,10}$/'],
            'ward_code' => ['required', 'regex:/^\d{1,10}$/'],
            'default' => 'nullable|boolean',
            'return_to' => 'nullable|in:checkout',
        ]);

        $province = collect($locations->provinces($data['location_version']))->firstWhere('code', $data['province_code']);
        if (!$province) {
            throw ValidationException::withMessages(['province_code' => 'Tỉnh/thành phố không hợp lệ.']);
        }
        $district = null;
        if ($data['location_version'] === 'v1') {
            $district = collect($locations->districts($data['province_code']))->firstWhere('code', $data['district_code']);
            if (!$district) {
                throw ValidationException::withMessages(['district_code' => 'Quận/huyện không thuộc tỉnh/thành phố đã chọn.']);
            }
        }
        $wardParent = $district ? $data['district_code'] : $data['province_code'];
        $ward = collect($locations->wards($data['location_version'], $wardParent))->firstWhere('code', $data['ward_code']);
        if (!$ward) {
            throw ValidationException::withMessages(['ward_code' => 'Phường/xã không thuộc địa phương đã chọn.']);
        }

        $formattedAddress = implode(', ', array_filter(
            [$data['address'], $ward['name'], $district['name'] ?? null],
            fn ($part) => $part !== null && $part !== ''
        ));
        if (mb_strlen($formattedAddress) > 255) {
            throw ValidationException::withMessages(['address' => 'Địa chỉ quá dài, vui lòng rút gọn thông tin số nhà và đường.']);
        }

        return [
            'full_name' => $data['full_name'],
            'phone' => $data['phone'],
            'address' => $formattedAddress,
            'city' => $province['name'],
            'location_version' => $data['location_version'],
            'province_code' => (string) $province['code'],
            'province_name' => $province['name'],
            'district_code' => $district['code'] ?? null,
            'district_name' => $district['name'] ?? null,
            'ward_code' => (string) $ward['code'],
            'ward_name' => $ward['name'],
            'street_address' => $data['address'],
        ];
    }

    public function updateAddressDetails(Request $request, $id, LocationDirectory $locations)
    {
        // Check ownership before calling the external directory.
        ShippingAddress::where('user_id', Auth::id())->findOrFail($id);
        $details = $this->validatedAddressDetails($request, $locations);

        $address = DB::transaction(function () use ($id, $details) {
            $user = User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();
            $address = ShippingAddress::where('user_id', $user->id)->lockForUpdate()->findOrFail($id);
            $snapshot = json_encode($address->only(['full_name', 'phone', 'address', 'city']), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $orders = Order::where('shipping_address_id', $address->id)->whereNull('shipping_address_snapshot')->lockForUpdate()->get();
            foreach ($orders as $order) {
                $order->update(['shipping_address_snapshot' => $snapshot]);
            }
            $address->update($details);

            return $address;
        });

        return response()->json([
            'success' => true,
            'message' => 'Địa chỉ đã được cập nhật thành công.',
            'redirect_url' => $request->input('return_to') === 'checkout'
                ? route('checkout', ['address_id' => $address->id])
                : null,
        ]);
    }

    public function updateAddress(Request $request, $id)
    {
        DB::transaction(function () use ($id) {
            $user = User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();
            $address = ShippingAddress::where('user_id', $user->id)->lockForUpdate()->findOrFail($id);
            ShippingAddress::where('user_id', $user->id)->update(['default' => false]);
            $address->update(['default' => true]);
        });
        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Địa chỉ đã được cập nhật thành công.']);
        }

        return redirect()->route('account')->with('success', 'Đã đặt địa chỉ mặc định thành công.');
    }

    public function deleteAddress(Request $request, $id)
    {
        $deleted = DB::transaction(function () use ($id) {
            $user = User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();
            $address = ShippingAddress::where('user_id', $user->id)->lockForUpdate()->findOrFail($id);
            if (Order::where('shipping_address_id', $address->id)->exists()
                || PaypalPaymentAttempt::where('address_id', $address->id)
                    ->whereIn('status', ['capturing', 'unknown', 'needs_review'])->exists()) {
                return false;
            }

            $address->delete();
            return true;
        });
        if (!$deleted) {
            $message = 'Không thể xóa địa chỉ đang được sử dụng trong đơn hàng hoặc giao dịch thanh toán đang xử lý.';
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }
            return redirect()->route('account')->with('error', $message);
        }
        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Địa chỉ đã được xóa thành công.']);
        }

        return redirect()->route('account')->with('success', 'Địa chỉ đã được xóa thành công.');
    }
}
