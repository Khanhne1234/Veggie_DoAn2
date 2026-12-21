<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_send_multiple_contacts_with_same_details(): void
    {
        $data = ['name' => 'Khách hàng', 'email' => 'customer@example.com',
            'phone' => '0900000000', 'message' => 'Xin tư vấn'];
        $this->postJson(route('contact.send'), $data)->assertOk();
        $this->postJson(route('contact.send'), $data)->assertOk();
        $this->assertDatabaseCount('contacts', 2);
    }

    public function test_contact_requires_a_message(): void
    {
        $this->postJson(route('contact.send'), ['name' => 'Khách hàng', 'email' => 'customer@example.com',
            'phone' => '0900000000', 'message' => ''])->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->assertDatabaseCount('contacts', 0);
    }
}
