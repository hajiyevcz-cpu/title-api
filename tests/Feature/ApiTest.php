<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\TileParserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_price_endpoint_requires_all_params(): void
    {
        $response = $this->getJson('/api/price');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['factory', 'collection', 'article']);
    }

    public function test_price_endpoint_returns_correct_structure(): void
    {
        $this->mock(TileParserService::class, function ($mock) {
            $mock->shouldReceive('getPrice')
                ->with('marca-corona', 'arteseta', 'k263-arteseta-camoscio-s000628660')
                ->andReturn(59.99);
        });

        $response = $this->getJson('/api/price?factory=marca-corona&collection=arteseta&article=k263-arteseta-camoscio-s000628660');

        $response->assertStatus(200)
            ->assertJson([
                'price'      => 59.99,
                'factory'    => 'marca-corona',
                'collection' => 'arteseta',
                'article'    => 'k263-arteseta-camoscio-s000628660',
            ]);
    }

    public function test_price_endpoint_returns_404_when_not_found(): void
    {
        $this->mock(TileParserService::class, function ($mock) {
            $mock->shouldReceive('getPrice')->andReturn(null);
        });

        $response = $this->getJson('/api/price?factory=x&collection=y&article=z');

        $response->assertStatus(404);
    }
}

class OrderStatsTest extends TestCase
{
    use RefreshDatabase;

    private function seedOrders(): void
    {
        $dates = ['2023-01-15', '2023-01-20', '2023-02-10', '2024-03-05'];

        foreach ($dates as $date) {
            Order::create([
                'hash'        => md5($date . rand()),
                'token'       => str_repeat('a', 64),
                'name'        => 'Test order',
                'locale'      => 'en',
                'currency'    => 'EUR',
                'measure'     => 'm',
                'pay_type'    => 1,
                'status'      => 1,
                'create_date' => $date . ' 10:00:00',
            ]);
        }
    }

    public function test_stats_requires_group_by(): void
    {
        $response = $this->getJson('/api/orders/stats');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['group_by']);
    }

    public function test_stats_by_month_returns_correct_structure(): void
    {
        $this->seedOrders();

        $response = $this->getJson('/api/orders/stats?group_by=month&page=1&per_page=10');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'page',
                'per_page',
                'total',
                'pages',
                'group_by',
                'data' => [['period', 'total']],
            ]);
    }

    public function test_stats_by_year(): void
    {
        $this->seedOrders();

        $response = $this->getJson('/api/orders/stats?group_by=year');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertNotEmpty($data);
        $this->assertMatchesRegularExpression('/^\d{4}$/', $data[0]['period']);
    }

    public function test_stats_pagination(): void
    {
        $this->seedOrders();

        $response = $this->getJson('/api/orders/stats?group_by=day&page=1&per_page=2');

        $response->assertStatus(200);
        $this->assertLessThanOrEqual(2, count($response->json('data')));
    }
}

class OrderShowTest extends TestCase
{
    use RefreshDatabase;

    private function createOrder(): Order
    {
        return Order::create([
            'hash'        => md5(uniqid()),
            'token'       => str_repeat('b', 64),
            'name'        => 'Sample order',
            'locale'      => 'it',
            'currency'    => 'EUR',
            'measure'     => 'm',
            'pay_type'    => 1,
            'status'      => 1,
            'create_date' => now(),
        ]);
    }

    public function test_returns_order_by_id(): void
    {
        $order = $this->createOrder();

        $response = $this->getJson("/api/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJsonFragment(['id' => $order->id]);
    }

    public function test_returns_404_for_missing_order(): void
    {
        $response = $this->getJson('/api/orders/99999');

        $response->assertStatus(404);
    }
}

class SoapEndpointTest extends TestCase
{
    use RefreshDatabase;

    private function buildSoapRequest(string $name, string $email = ''): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://tile.expert/orders">
    <soap:Body>
        <tns:CreateOrder>
            <tns:name>{$name}</tns:name>
            <tns:email>{$email}</tns:email>
            <tns:locale>en</tns:locale>
            <tns:currency>EUR</tns:currency>
            <tns:measure>m</tns:measure>
            <tns:pay_type>1</tns:pay_type>
        </tns:CreateOrder>
    </soap:Body>
</soap:Envelope>
XML;
    }

    public function test_soap_creates_order(): void
    {
        $response = $this->call(
            'POST',
            '/api/soap',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'text/xml'],
            $this->buildSoapRequest('Test Order', 'test@example.com')
        );

        $response->assertStatus(200);
        $this->assertStringContainsString('CreateOrderResponse', $response->getContent());
        $this->assertDatabaseHas('orders', ['name' => 'Test Order', 'email' => 'test@example.com']);
    }

    public function test_soap_returns_fault_for_empty_body(): void
    {
        $response = $this->call(
            'POST',
            '/api/soap',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'text/xml'],
            ''
        );

        $response->assertStatus(400);
        $this->assertStringContainsString('Fault', $response->getContent());
    }

    public function test_wsdl_is_accessible(): void
    {
        $response = $this->getJson('/api/soap');

        $response->assertStatus(200);
    }
}
