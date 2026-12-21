<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\Controller;
use App\Mail\ActivationMail;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function Showregister()
    {
        return view('clients.pages.register');
    }

    public function register(Request $request)
    {
        $request->validate(
            [
                'name' => 'required|string|max:255',
                'email' => 'required|string|max:255|email',
                'password' => 'required|min:6',
            ],
            [
                'name.required' => 'Name là bắt buộc',
                'email.required' => 'Email là bắt buộc',
                'email.email' => 'Email phải là một địa chỉ email hợp lệ',
                'email.unique' => 'Email đã tồn tại',
                'password.required' => 'Password là bắt buộc',
                'password.min' => 'Password phải có ít nhất 6 ký tự',
            ]
        );

        $existEmail = User::where('email', $request->email)->first();
        if ($existEmail) {
            if ($existEmail->isPending()) {
                return redirect()->route('login')->with('toastr', [
                    'type' => 'warning',
                    'message' => 'Email này đã đăng ký nhưng chưa kích hoạt. Bạn có thể yêu cầu gửi lại email tại trang đăng nhập.',
                ]);
            }

            return redirect()->route('login')->with('toastr', [
                'type' => 'error',
                'message' => 'Email đã tồn tại!',
            ]);
        }

        $token = Str::random(64);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'status' => 'pending',
            'role_id' => Role::where('name', 'customer')->firstOrFail()->id,
            'activation_token' => $token,
        ]);

        try {
            Mail::to($user->email)->send(new ActivationMail($token, $user));
        } catch (\Throwable $exception) {
            report($exception);
            return redirect()->route('login')->with('toastr', [
                'type' => 'warning',
                'message' => 'Tài khoản đã được tạo nhưng chưa gửi được email kích hoạt. Bạn có thể yêu cầu gửi lại tại trang đăng nhập.',
            ]);
        }

        return redirect()->route('login')->with('toastr', [
            'type' => 'success',
            'message' => 'Đăng ký thành công! Vui lòng kiểm tra email và nhấn vào link kích hoạt để đăng nhập.',
        ]);
    }

    public function activate($token)
    {
        // The condition is checked in the update itself to avoid reactivating a
        // user whose status was changed by an administrator concurrently.
        $updated = User::where('activation_token', $token)
            ->where('status', 'pending')
            ->update(['status' => 'active', 'activation_token' => null]);

        if (!$updated) {
            return redirect()->route('login')->with('toastr', [
                'type' => 'error',
                'message' => 'Token không hợp lệ!',
            ]);
        }

        return redirect()->route('login')->with('toastr', [
            'type' => 'success',
            'message' => 'Tài khoản đã được kích hoạt thành công!',
        ]);
    }

    public function resendActivation(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255']);
        $user = User::where('email', $data['email'])->where('status', 'pending')->first();

        if ($user && $user->activation_token) {
            try {
                Mail::to($user->email)->send(new ActivationMail($user->activation_token, $user));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        // Do not disclose whether an email is registered or awaiting activation.
        return redirect()->route('login')->with('toastr', [
            'type' => 'info',
            'message' => 'Nếu địa chỉ có tài khoản chưa kích hoạt, yêu cầu gửi lại đã được tiếp nhận. Vui lòng kiểm tra hộp thư hoặc liên hệ cửa hàng nếu không nhận được.',
        ]);
    }

    public function Showlogin()
    {
        return view('clients.pages.login');
    }

    public function login(Request $request)
    {
        $request->validate(
            [
                'email' => 'required|email',
                'password' => 'required',
            ],
            [
                'email.required' => 'Email là bắt buộc',
                'email.email' => 'Email phải là một địa chỉ email hợp lệ',
                'password.required' => 'Password là bắt buộc',
            ]
        );

        if (Auth::attempt(['email' => $request->email, 'password' => $request->password, 'status' => 'active'])) {
            if (in_array(Auth::user()->role->name, ['customer'])) {
                $request->session()->regenerate();
                return redirect()->route('home')->with('toastr', [
                    'type' => 'success',
                    'message' => 'Đăng nhập thành công!',
                ]);
            }

            Auth::logout();

            return redirect()->route('login')->with('toastr', [
                'type' => 'error',
                'message' => 'Tài khoản của bạn không có quyền truy cập!',
            ]);
        }

        return redirect()->route('login')->with('toastr', [
            'type' => 'error',
            'message' => 'Thông tin đăng nhập không đúng hoặc tài khoản chưa được kích hoạt!',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('toastr', [
            'type' => 'success',
            'message' => 'Đăng xuất thành công!',
        ]);
    }
}
