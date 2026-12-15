<?php

use App\Models\Medicine;
use App\Models\StockBatch;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Http;

it('renders the welcome landing page with AI health assistant and guest counter without embedded store catalog', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertSee('USM Hospital');
    $response->assertSee('Your health,');
    $response->assertSee('15/15 messages left')
        ->assertSee('MAX_GUEST_MSGS = 15;', false)
        ->assertSee('15 complimentary guest inquiries');
    $response->assertSee('Pharmacy Store');
    $response->assertSee('aria-label="Send message"', false);
    $response->assertDontSee('Showing 34 products');
});

it('renders the pharmacy storefront on its own dedicated page with public access and detail modals', function () {
    $medicine = Medicine::factory()->create();
    StockBatch::factory()->create(['medicine_id' => $medicine->id]);
    $response = $this->get(route('medicines'));

    $response->assertOk();
    $response->assertSee('USM Hospital Pharmacy');
    $response->assertSee('Product Catalog');
    $response->assertDontSee('You are browsing as a guest');
    $response->assertDontSee('Sign in to Inquire');
    $response->assertSee('View Details');
    $response->assertSee('Showing');
    $response->assertSee('products');
});

it('renders the pharmacy storefront with full access for authenticated users as well', function () {
    $user = User::factory()->create();
    $medicine = Medicine::factory()->create();
    StockBatch::factory()->create(['medicine_id' => $medicine->id]);

    $response = $this->actingAs($user)->get(route('medicines'));

    $response->assertOk();
    $response->assertDontSee('You are browsing as a guest');
    $response->assertDontSee('Sign in to Inquire');
    $response->assertSee('View Details');
});

it('shows active database products and real stock tiers without displaying inactive fixtures', function () {
    $medicine = Medicine::factory()->create(['name' => 'QA Live Product', 'reorder_level' => 20]);
    StockBatch::factory()->create(['medicine_id' => $medicine->id, 'quantity_remaining' => 8, 'expiry_date' => now()->addWeek()]);
    Medicine::factory()->create(['name' => 'QA Empty Product']);
    Medicine::factory()->create(['name' => 'QA Inactive Product', 'is_active' => false]);

    $this->get(route('medicines'))->assertOk()
        ->assertSee('QA Live Product')->assertSee('data-stock="8"', false)->assertSee('Low Stock')
        ->assertSee('QA Empty Product')->assertSee('Out of Stock')->assertDontSee('QA Inactive Product');
});

it('configures the AI assistant with OPD referral and clinic hours instead of clinical diagnosis', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertSee('Infirmary &amp; OPD Hours', false);
    $response->assertSee('Discounts &amp; Prescriptions', false);
    $response->assertSee('USM Hospital &amp; Infirmary Consultation Hours', false);
    $response->assertSee('8:00 AM &ndash; 5:00 PM', false);
    $response->assertDontSee('First aid help');
});

it('returns emergency guidance before processing any critical red flag', function (string $redFlag) {
    config(['services.gemini.api_key' => 'test-key']);
    Http::preventStrayRequests();
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([]),
    ]);

    $response = $this->postJson(route('chatbot.message'), ['message' => "I have {$redFlag}"]);

    $response->assertOk()
        ->assertJsonPath('source', 'emergency')
        ->assertJsonPath('emergency.name', 'USM Emergency Room')
        ->assertJsonPath('emergency.phone', '09164796137')
        ->assertJsonPath('emergency.availability', '24/7');

    expect($response->json('reply'))->toContain('immediate emergency care');

    Http::assertNothingSent();
})->with([
    'chest pain',
    'difficulty breathing',
    'severe bleeding',
    'loss of consciousness',
    'seizure',
    'choking',
    'stroke',
]);

it('appends the statutory advisory to local OTC medicine replies', function () {
    config(['services.gemini.api_key' => null]);
    $this->seed(DatabaseSeeder::class);

    $response = $this->postJson(route('chatbot.message'), ['message' => 'Magkano ang Paracetamol 500mg?']);

    $response->assertOk()->assertJsonPath('source', 'local');
    expect($response->json('reply'))->toContain(
        'This information is for general health literacy and does not constitute medical advice or a prescription. Please consult a licensed physician at the USM Hospital OPD.'
    );
});

it('appends the statutory advisory to Gemini replies discussing OTC medicines', function () {
    $this->seed(DatabaseSeeder::class);
    config(['services.gemini.api_key' => 'test-key']);
    Http::preventStrayRequests();
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'Paracetamol is an over-the-counter medicine available at our Pharmacy Store.'],
                        ],
                    ],
                ],
            ],
        ]),
    ]);

    $response = $this->postJson(route('chatbot.message'), ['message' => 'What is the price of Paracetamol?']);

    $response->assertOk()->assertJsonPath('source', 'gemini');
    expect($response->json('reply'))->toContain(
        'This information is for general health literacy and does not constitute medical advice or a prescription. Please consult a licensed physician at the USM Hospital OPD.'
    );

    Http::assertSentCount(1);
});

it('correctly answers specific medicine questions and refers symptoms via chatbot api endpoint', function () {
    $this->seed(DatabaseSeeder::class);

    // 1. Availability / Stock inquiry
    $resStock = $this->postJson(route('chatbot.message'), ['message' => 'may amoxyclav ba?']);
    $resStock->assertOk();
    $resStock->assertJsonFragment(['source' => 'local']);
    expect($resStock->json('reply'))
        ->toContain('Co-Amoxiclav 625mg')
        ->toContain('Pharmacy Store')
        ->toContain('Prescription-Only');

    // 2. "Gamot diba" classification inquiry
    $resClass = $this->postJson(route('chatbot.message'), ['message' => 'gamot diba ang amoxyclav?']);
    $resClass->assertOk();
    expect($resClass->json('reply'))
        ->toContain('Oo, ang Co-Amoxiclav')
        ->toContain('gamot (Antibiotic)')
        ->toContain('Pharmacy Store');

    // 3. Price inquiry
    $resPrice = $this->postJson(route('chatbot.message'), ['message' => 'magkano ang amoxyclav?']);
    $resPrice->assertOk();
    expect($resPrice->json('reply'))
        ->toContain('₱28.00')
        ->toContain('USM Students')
        ->toContain('Senior Citizens & PWD');

    // 4. Clinical symptom inquiry refused with OPD referral
    $resSymptom = $this->postJson(route('chatbot.message'), ['message' => 'masakit ang ulo ko anong gamot?']);
    $resSymptom->assertOk();
    expect($resSymptom->json('reply'))
        ->toContain('Hindi ako maaaring magbigay ng medical advice')
        ->toContain('USM Hospital & University Infirmary / Outpatient Department (OPD)')
        ->toContain('8:00 AM – 5:00 PM');
});

it('uses the statutory VAT-exempt senior discount calculation in chatbot and storefront data', function () {
    $medicine = Medicine::factory()->create([
        'name' => 'QA Five Peso Tablet',
        'unit_price' => 5.00,
        'is_active' => true,
    ]);
    StockBatch::factory()->create(['medicine_id' => $medicine->id, 'quantity_remaining' => 5]);

    $reply = $this->postJson(route('chatbot.message'), ['message' => 'Magkano ang QA Five Peso Tablet?'])
        ->assertOk()
        ->json('reply');

    expect($reply)->toContain('Senior Citizens & PWD')->toContain('₱3.57');

    $html = $this->get(route('medicines'))->assertOk()->getContent();
    expect($html)->toContain('data-senior-price="3.57"');
});
