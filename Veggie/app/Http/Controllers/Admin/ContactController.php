<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index()
    {
        $contacts = Contact::orderBy('is_replied', 'asc')->orderBy('created_at', 'desc')->get();
        return view('admin.pages.contact', compact('contacts'));
    }

    public function live()
    {
        $contacts = Contact::orderBy('is_replied')->orderByDesc('created_at')->get()
            ->map(fn ($contact) => [
                'id' => $contact->id,
                'name' => $contact->full_name,
                'email' => $contact->email,
                'message' => $contact->message,
                'is_replied' => (bool) $contact->is_replied,
                'created_at' => $contact->created_at->format('h:i A d/m/Y'),
            ]);

        return response()->json(['contacts' => $contacts])->header('Cache-Control', 'private, no-store');
    }

    public function reply(Request $request)
    {
        $validated = $request->validate([
            'contact_id' => 'required|integer',
            'message' => 'required|string',
        ]);
        $contact = Contact::findOrFail($validated['contact_id']);
        $messageContent = $validated['message'];
        try {
            Mail::send('admin.email.contact_reply', ['messageContent' => $messageContent], function ($mail) use ($contact) {
                $mail->to($contact->email);
                $mail->subject('Phản hồi liên hệ từ Veggie Store');
            });
            $contact->update(['is_replied' => 1]);
            return response()->json([
                'success' => true,
                'message' => 'Đã gửi email tới máy chủ thư. Việc này chưa xác nhận khách hàng đã nhận được email.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Đã có lỗi xảy ra'
            ]);
        }
    }
}
