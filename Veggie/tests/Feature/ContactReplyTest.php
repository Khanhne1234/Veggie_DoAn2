<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\ContactController;
use App\Models\Contact;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactReplyTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_contacts_are_available_only_to_authorized_admin(): void
    {
        $contact = Contact::create(['full_name' => 'Khách hàng', 'phone_number' => '0123456789',
            'email' => 'customer@example.com', 'message' => 'Xin chào', 'is_replied' => false]);
        $role = Role::firstOrCreate(['name' => 'staff']);
        $admin = User::create(['name' => 'Nhân viên', 'email' => 'staff@example.test',
            'password' => 'unused', 'status' => 'active', 'role_id' => $role->id]);
        $this->actingAs($admin, 'admin')->getJson(route('admin.contacts.live'))->assertForbidden();
        $permission = Permission::firstOrCreate(['name' => 'manage_contacts']);
        $role->permissions()->attach($permission);
        $this->actingAs($admin->fresh(), 'admin');
        $this->get(route('admin.contacts.index'))->assertOk()->assertSee('data-live-contact-replied', false);
        $this->getJson(route('admin.contacts.live'))->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('contacts.0.id', $contact->id)
            ->assertJsonPath('contacts.0.is_replied', false);
        $contact->update(['is_replied' => true]);
        $this->getJson(route('admin.contacts.live'))->assertJsonPath('contacts.0.is_replied', true);
    }

    public function test_reply_uses_selected_contacts_saved_email_not_the_submitted_address(): void
    {
        Event::fake([MessageSent::class]);
        $contact = Contact::create([
            'full_name' => 'Khách hàng',
            'phone_number' => '0123456789',
            'email' => 'customer@example.com',
            'message' => 'Xin chào',
            'is_replied' => false,
        ]);

        $response = app(ContactController::class)->reply(Request::create('/admin/contact/reply', 'POST', [
            'contact_id' => $contact->id,
            'email' => 'wrong@example.com',
            'message' => 'Xin chào khách hàng',
        ]));

        $this->assertTrue($response->getData()->success);
        $this->assertTrue((bool) $contact->fresh()->is_replied);
        Event::assertDispatched(MessageSent::class, function (MessageSent $event) {
            $recipients = $event->message->getTo();

            return count($recipients) === 1 && $recipients[0]->getAddress() === 'customer@example.com';
        });
    }

    public function test_failed_mail_submission_does_not_mark_contact_as_replied(): void
    {
        $contact = Contact::create([
            'full_name' => 'Khách hàng',
            'phone_number' => '0123456789',
            'email' => 'customer@example.com',
            'message' => 'Xin chào',
            'is_replied' => false,
        ]);
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('Mail error'));

        $response = app(ContactController::class)->reply(Request::create('/admin/contact/reply', 'POST', [
            'contact_id' => $contact->id,
            'message' => 'Xin chào khách hàng',
        ]));

        $this->assertFalse($response->getData()->success);
        $this->assertFalse((bool) $contact->fresh()->is_replied);
    }
}
