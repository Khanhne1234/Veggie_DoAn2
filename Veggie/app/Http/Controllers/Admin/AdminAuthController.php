<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class AdminAuthController extends Controller
{
    public function ShowLoginForm(Request $request)
    {
        return view('admin.pages.login');
    }
    public function Login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ], [
            'email.required' => 'Nhập email của bạn.',
            'email.email' => 'Nhập địa chỉ email hợp lệ.',
            'password.required' => 'Nhập mật khẩu của bạn.',
            'password.min' => 'Mật khẩu cần ít nhất 6 ký tự.',
        ]);
        if (Auth::guard('admin')->attempt(['email' => $request->email, 'password' => $request->password])) {
            $user = Auth::guard('admin')->user();
            //check permission
            if ($user->role && in_array($user->role->name, ['admin', 'staff'], true)
                && !in_array($user->status, ['banned', 'deleted', 'suspended'], true)) {
                $request->session()->regenerate();
                return redirect()->intended(route('admin.dashboard'))->with('toastr', [
                    'type' => 'success',
                    'message' => 'Đăng nhập thành công',
                ]);
            }
            Auth::guard('admin')->logout();
            return back()->onlyInput('email')->withErrors([
                'email' => 'Tài khoản này không có quyền quản trị. Hãy dùng tài khoản khác.',
            ]);
        }
        return back()->onlyInput('email')->withErrors([
            'password' => 'Email hoặc mật khẩu không đúng. Kiểm tra email và nhập lại mật khẩu.',
        ]);
    }
    public function Logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login')->with('toastr', [
            'type' => 'success',
            'message' => 'Đã đăng xuất',
        ]);
    }
}
