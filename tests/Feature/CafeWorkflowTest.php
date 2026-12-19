<?php

use App\Models\Customer;
use App\Models\DebtPayment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function signInOwner(): User
{
    $user = User::factory()->create();
    $user->update(['tenant_id' => $user->id]);
    test()->actingAs($user);

    return $user;
}

it('requires the owner to sign in before opening the cafe dashboard', function () {
    User::factory()->create();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('renders every cafe workspace page for the signed-in owner', function () {
    signInOwner();

    foreach (['dashboard', 'sales', 'customers', 'products', 'debts', 'expenses', 'reports', 'settings'] as $routeName) {
        $this->get(route($routeName))->assertOk();
    }
});

it('adds a service with a validated image directly from the new sale page', function () {
    signInOwner();
    Storage::fake('local');

    $this->post(route('sales.service.store'), [
        'name' => 'توصيل الطلب',
        'category' => 'service',
        'price' => 20,
        'image' => UploadedFile::fake()->image('delivery.jpg', 900, 700),
    ])->assertRedirect(route('sales'));

    $service = Product::where('name', 'توصيل الطلب')->firstOrFail();
    expect($service->category)->toBe('service')
        ->and($service->image)->toStartWith('product-images/');
    Storage::disk('local')->assertExists($service->image);

    $this->get(route('sales'))->assertOk()->assertSee('توصيل الطلب');
    $this->get(route('products.image', $service))->assertOk()->assertHeader('content-type', 'image/jpeg');
});

it('rejects non-image uploads when creating a service', function () {
    signInOwner();

    $this->from(route('sales'))->post(route('sales.service.store'), [
        'name' => 'توصيل الطلب',
        'category' => 'service',
        'price' => 20,
        'image' => UploadedFile::fake()->create('payload.exe', 10, 'application/octet-stream'),
    ])->assertRedirect(route('sales'))->assertSessionHasErrors('image');

    expect(Product::where('name', 'توصيل الطلب')->exists())->toBeFalse();
});

it('creates independent owner accounts through registration', function () {
    $this->post(route('setup.store'), [
        'name' => 'Cafe Owner',
        'email' => 'owner@example.test',
        'password' => 'a-long-unique-password',
        'password_confirmation' => 'a-long-unique-password',
    ])->assertRedirect(route('dashboard'));

    expect(User::count())->toBe(1);
    $this->post(route('register.store'), [
        'name' => 'Second Owner',
        'email' => 'second-owner@example.test',
        'password' => 'a-long-unique-password',
        'password_confirmation' => 'a-long-unique-password',
    ])->assertRedirect(route('dashboard'));
    expect(User::count())->toBe(2);
});

it('allows the owner to create an independent owner account', function () {
    signInOwner();

    $this->post(route('settings.users.store'), [
        'name' => 'Second Owner',
        'email' => 'second-owner@example.test',
        'password' => 'a-long-unique-password',
    ])->assertRedirect(route('settings'))->assertSessionHasNoErrors();

    $secondOwner = User::where('email', 'second-owner@example.test')->firstOrFail();
    expect($secondOwner->role)->toBe('owner')
        ->and($secondOwner->tenant_id)->toBe($secondOwner->id)
        ->and($secondOwner->is_active)->toBeTrue();
});

it('keeps café data separate between owner accounts', function () {
    $firstOwner = signInOwner();
    Product::create(['name' => 'First Owner Coffee', 'category' => 'hot', 'price' => 20, 'is_active' => true]);

    $secondOwner = User::factory()->create([
        'role' => 'owner',
        'tenant_id' => null,
    ]);
    $secondOwner->update(['tenant_id' => $secondOwner->id]);

    test()->actingAs($secondOwner);

    expect(Product::where('name', 'First Owner Coffee')->exists())->toBeFalse();
    Product::create(['name' => 'Second Owner Coffee', 'category' => 'hot', 'price' => 30, 'is_active' => true]);

    test()->actingAs($firstOwner);
    expect(Product::where('name', 'Second Owner Coffee')->exists())->toBeFalse()
        ->and(Product::where('name', 'First Owner Coffee')->exists())->toBeTrue();
});

it('prevents a cashier from creating team login accounts', function () {
    $cashier = User::factory()->create(['role' => 'cashier']);
    test()->actingAs($cashier);

    $this->post(route('settings.users.store'), [
        'name' => 'Unauthorized',
        'email' => 'unauthorized@example.test',
        'password' => 'a-long-unique-password',
        'role' => 'manager',
    ])->assertForbidden();

    expect(User::where('email', 'unauthorized@example.test')->exists())->toBeFalse();
});

it('publishes the installable app manifest and service worker', function () {
    $this->get('/manifest.webmanifest')->assertOk()->assertHeader('content-type', 'application/manifest+json');
    $this->get('/sw.js')->assertOk();
});

it('records a sale using server prices and persists its items', function () {
    signInOwner();
    $product = Product::create(['name' => 'Turkish coffee', 'category' => 'hot', 'price' => 25, 'is_active' => true]);
    $customer = Customer::create(['name' => 'Nadia']);

    $this->post(route('sales.store'), [
        'customer_id' => $customer->id,
        'payment_method' => 'cash',
        'items' => [['product_id' => $product->id, 'quantity' => 2]],
    ])->assertRedirect(route('sales'));

    $sale = Sale::with('items')->firstOrFail();
    expect((float) $sale->total)->toBe(50.0)
        ->and((float) $sale->paid)->toBe(50.0)
        ->and($sale->items)->toHaveCount(1)
        ->and($sale->items->first()->quantity)->toBe(2);
});

it('requires a customer for credit sales', function () {
    signInOwner();
    $product = Product::create(['name' => 'Tea', 'category' => 'hot', 'price' => 15, 'is_active' => true]);

    $this->from(route('sales'))->post(route('sales.store'), [
        'payment_method' => 'credit',
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
    ])->assertRedirect(route('sales'))->assertSessionHasErrors('customer_id');

    expect(Sale::count())->toBe(0);
});

it('applies a debt payment only up to the customer balance', function () {
    signInOwner();
    $customer = Customer::create(['name' => 'Mina']);
    $sale = Sale::create(['reference' => 'BN-TEST01', 'customer_id' => $customer->id, 'payment_method' => 'credit', 'total' => 40, 'paid' => 0]);

    $this->post(route('debt-payments.store', $customer), ['amount' => 50])->assertRedirect(route('debts'));

    expect((float) $sale->fresh()->paid)->toBe(40.0)
        ->and((float) DebtPayment::firstOrFail()->amount)->toBe(40.0);
});

it('escapes customer supplied content in the customer list', function () {
    signInOwner();
    Customer::create(['name' => '<script>alert(1)</script>']);

    $this->get(route('customers'))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});
