<?php

namespace Starmile\PartnerSdk\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Starmile\PartnerSdk\Client;
use Starmile\PartnerSdk\Enum\OrderStatus;
use Starmile\PartnerSdk\Enum\Scope;
use Starmile\PartnerSdk\Configuration;
use Starmile\PartnerSdk\Resource\V2\Returns;
use Starmile\PartnerSdk\Tests\Support\FakeHttpClient;

final class V2Test extends TestCase
{
    public function testCreateSendsTheItemsPayloadToTheV2PathAndUnwrapsData()
    {
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueJson(201, array('data' => array(
            'tracking_number' => 'STM000123',
            'order_id' => 'PO-1001',
            'duplicate' => false,
            'region_status' => 'not_applicable',
            'items' => array(array('item_id' => 'BOX-1', 'merchant_tracking' => 'MT-1')),
        )));

        $created = $this->client($http)->v2()->orders()->create(array(
            'service_id' => 7,
            'order_id' => 'PO-1001',
            'customer_email' => 'buyer@example.com',
            'items' => array(array(
                'item_id' => 'BOX-1',
                'merchant_tracking' => 'MT-1',
                'products' => array(array('name' => 'Shoes')),
            )),
        ));

        $this->assertSame('STM000123', $created['tracking_number']);
        $this->assertSame('PO-1001', $created['order_id']);
        $this->assertSame('BOX-1', $created['items'][0]['item_id']);
        // No per-box Starmile tracking exists on v2 — the key is simply absent.
        $this->assertArrayNotHasKey('parcel_id', $created['items'][0]);

        $last = $http->lastRequest();
        $this->assertStringContainsString('/api/v2/orders', $last['url']);
        $body = $http->lastJsonBody();
        $this->assertSame('BOX-1', $body['items'][0]['item_id']);
    }

    public function testReturnsCreatePostsTheRequestToTheV2ReturnsPathAndUnwrapsData()
    {
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueJson(201, array('data' => array(
            'tracking_number' => 'STM000777',
            'return_id' => 'RET-1001',
            'status' => 'return_requested',
            'duplicate' => false,
            'region_status' => 'mapped',
            'original_tracking_number' => null,
            'return_tracking_number' => null,
        )));

        $created = $this->client($http)->v2()->returns()->create(array(
            'return_id' => 'RET-1001',
            'customer_first_name' => 'Ali',
            'customer_last_name' => 'Mammadov',
            'customer_phone' => '+994501234567',
            'pickup_address' => 'Nizami st. 10',
            'parent_region' => 'AZ',
            'region' => 'NASIMI',
            'products' => array(array('name' => 'Sneakers', 'quantity' => 1)),
        ));

        $this->assertSame('STM000777', $created['tracking_number']);
        $this->assertSame(OrderStatus::RETURN_REQUESTED, $created['status']);
        $this->assertFalse($created['duplicate']);

        $last = $http->lastRequest();
        $this->assertSame('POST', $last['method']);
        $this->assertStringContainsString('/api/v2/returns', $last['url']);
        $this->assertSame('RET-1001', $http->lastJsonBody()['return_id']);
    }

    public function testReturnsCreateSendsThePudoDropoffMethod()
    {
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueJson(201, array('data' => array(
            'tracking_number' => 'STM000778',
            'return_id' => 'RET-1002',
            'status' => 'return_requested',
            'duplicate' => false,
            'region_status' => 'mapped',
            'return_method' => 'pudo_dropoff',
            'original_tracking_number' => null,
            'return_tracking_number' => null,
        )));

        $created = $this->client($http)->v2()->returns()->create(array(
            'return_id' => 'RET-1002',
            'customer_first_name' => 'Ali',
            'customer_last_name' => 'Mammadov',
            'customer_phone' => '+994501234567',
            'pickup_address' => 'Nizami st. 10',
            'parent_region' => 'AZ',
            'region' => 'NASIMI',
            'return_method' => Returns::METHOD_PUDO_DROPOFF,
            'products' => array(array('name' => 'Sneakers', 'quantity' => 1)),
        ));

        $this->assertSame('pudo_dropoff', $http->lastJsonBody()['return_method']);
        $this->assertSame(Returns::METHOD_PUDO_DROPOFF, $created['return_method']);
        $this->assertSame('courier', Returns::METHOD_COURIER);
    }

    public function testStatusPoolPollsTheV2PathAndPages()
    {
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueJson(200, array(
            'data' => array(
                array('cursor' => 11, 'tracking_number' => 'STM1', 'order_id' => 'PO-1', 'item_id' => null, 'status' => 'received_at_hub'),
            ),
            'next_cursor' => 11,
            'has_more' => true,
        ));
        $http->queueJson(200, array('data' => array(), 'next_cursor' => 11, 'has_more' => false));

        $rows = iterator_to_array($this->client($http)->v2()->statusPool()->each(0));

        $this->assertCount(1, $rows);
        $this->assertSame('PO-1', $rows[0]['order_id']);

        $last = $http->lastRequest();
        $this->assertStringContainsString('/api/v2/partner/changes', $last['url']);
    }

    public function testStatusPoolHandsOverTheConsolidationMaster()
    {
        $group = array(
            'master_order_id' => 'BF-1-2',
            'master_tracking_number' => 'CMX7287468806',
            'group_order_ids' => array('BF-1-2', 'BF-1-1'),
        );

        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueJson(200, array(
            'data' => array(
                array('cursor' => 20, 'tracking_number' => 'CMX3278584145', 'order_id' => 'BF-1-1', 'item_id' => null, 'status' => 'received_at_hub', 'consolidation' => null),
                array('cursor' => 21, 'tracking_number' => 'CMX3278584145', 'order_id' => 'BF-1-1', 'item_id' => null, 'status' => OrderStatus::CONSOLIDATED, 'consolidation' => $group),
            ),
            'next_cursor' => 21,
            'has_more' => false,
        ));

        $rows = iterator_to_array($this->client($http)->v2()->statusPool()->each(0));

        $this->assertNull($rows[0]['consolidation']);
        $this->assertSame($group, $rows[1]['consolidation']);
        $this->assertSame('BF-1-2', $rows[1]['consolidation']['master_order_id']);
    }

    public function testAddItemPostsToTheV2ItemsCollection()
    {
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueJson(201, array('data' => array(
            'tracking_number' => 'STM-0YB4KQ2N',
            'order_id' => 'PO-1',
            'item' => array('item_id' => 'BOX-3', 'merchant_tracking' => 'CN773300012345'),
        )));

        $result = $this->client($http)->v2()->orders()->addItem('PO-1', array(
            'item_id' => 'BOX-3',
            'merchant_tracking' => 'CN773300012345',
            'products' => array(array('name' => 'Ceramic mug')),
        ));

        $call = $http->lastRequest();
        $this->assertSame('POST', $call['method']);
        $this->assertStringContainsString('/api/v2/orders/PO-1/items', $call['url']);
        $this->assertStringNotContainsString('/items/', $call['url']); // the collection, not one item
        $this->assertSame('STM-0YB4KQ2N', $result['tracking_number']);
        $this->assertSame('BOX-3', $result['item']['item_id']);
    }

    public function testSplitPostsToTheV2OrderSplitPathWithItemIds()
    {
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueJson(201, array('data' => array(
            'tracking_number' => 'STM-7QD1XW8A',
            'order_id' => 'PO-1-B',
            'source_order_id' => 'PO-1',
            'items' => array(
                array('item_id' => 'BOX-2', 'merchant_tracking' => 'CN773300012345'),
                array('item_id' => 'BOX-3', 'merchant_tracking' => 'CN773300012346'),
            ),
        )));

        $result = $this->client($http)->v2()->orders()->split('PO-1', array('BOX-2', 'BOX-3'), 'PO-1-B', 'ships separately');

        $call = $http->lastRequest();
        $this->assertSame('POST', $call['method']);
        $this->assertStringContainsString('/api/v2/orders/PO-1/split', $call['url']);
        $this->assertStringNotContainsString('/items/', $call['url']);
        $this->assertSame(array('item_ids' => array('BOX-2', 'BOX-3'), 'new_order_id' => 'PO-1-B', 'reason' => 'ships separately'), $http->lastJsonBody());
        // The v2 wire: the new order's Starmile ref is tracking_number; order_id echoes new_order_id.
        $this->assertSame('STM-7QD1XW8A', $result['tracking_number']);
        $this->assertSame('PO-1-B', $result['order_id']);
        $this->assertSame('BOX-2', $result['items'][0]['item_id']);
        $this->assertSame('BOX-3', $result['items'][1]['item_id']);
    }

    public function testSubOrderManagementUsesTheV2SubOrderPaths()
    {
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueJson(200, array('data' => array('weight_grams' => 900)));
        $http->queueJson(200, array('data' => array('status' => 'cancelled')));
        $http->queueJson(200, array('data' => array('status' => 'cancelled')));

        $client = $this->client($http);

        $client->v2()->orders()->updateItem('PO-1', 'BOX-1', array('weight_grams' => 900));
        $requests = array($http->lastRequest());

        $client->v2()->orders()->cancelItem('PO-1', 'BOX-1', 'damaged');
        $requests[] = $http->lastRequest();

        $client->v2()->orders()->cancel('PO-1');
        $requests[] = $http->lastRequest();

        $this->assertStringContainsString('/api/v2/orders/PO-1/items/BOX-1', $requests[0]['url']);
        $this->assertSame('PATCH', $requests[0]['method']);
        $this->assertStringContainsString('/api/v2/orders/PO-1/items/BOX-1/cancel', $requests[1]['url']);
        $this->assertStringContainsString('/api/v2/orders/PO-1/cancel', $requests[2]['url']);
    }

    public function testCatalogueAndEventsHitTheV2Paths()
    {
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueJson(200, array('data' => array()));
        $http->queueJson(200, array('result' => 'accepted'));

        $client = $this->client($http);
        $client->v2()->catalogue()->services();
        $servicesUrl = $http->lastRequest();

        $client->v2()->events()->reportEvent('parcel.delivered', 'STM1', 'evt-1');
        $eventsUrl = $http->lastRequest();

        $this->assertStringContainsString('/api/v2/services', $servicesUrl['url']);
        $this->assertStringContainsString('/api/v2/partner/events', $eventsUrl['url']);
    }

    public function testDeliveryCodeIsAddressedByYourOwnOrderReference()
    {
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueJson(200, array('data' => array(
            'tracking_number' => 'CMX0000012345',
            'order_id' => 'PO-10294',
            'delivery_code' => '4821',
            'status' => 'active',
        )));

        $code = $this->client($http)->v2()->orders()->deliveryCode('PO-10294');

        $this->assertSame('4821', $code['delivery_code']);
        $this->assertSame('active', $code['status']);

        $call = $http->lastRequest();
        $this->assertSame('GET', $call['method']);
        $this->assertStringContainsString('/api/v2/orders/delivery-code?order_id=PO-10294', $call['url']);
        // Exactly one reference goes on the wire.
        $this->assertStringNotContainsString('tracking_number', $call['url']);
    }

    public function testDeliveryCodeCanBeAddressedByTheStarmileTrackingNumber()
    {
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueJson(200, array('data' => array(
            'tracking_number' => 'CMX0000012345',
            'order_id' => 'PO-10294',
            'delivery_code' => null,
            // Not an error: the organization does not use delivery codes, so
            // there is nothing for the caller to show.
            'status' => 'not_required',
        )));

        $code = $this->client($http)->v2()->orders()->deliveryCodeByTrackingNumber('CMX0000012345');

        $this->assertNull($code['delivery_code']);
        $this->assertSame('not_required', $code['status']);

        $call = $http->lastRequest();
        $this->assertStringContainsString('/api/v2/orders/delivery-code?tracking_number=CMX0000012345', $call['url']);
        $this->assertStringNotContainsString('order_id', $call['url']);
    }

    public function testOrderDetailIsAddressedByYourOwnOrderReference()
    {
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueJson(200, array('data' => array(
            'tracking_number' => 'CMX0000012345',
            'order_id' => 'PO-10294',
            'status' => 'sorted',
            // The group's master: the order every status is reported under after packing.
            'consolidation' => array(
                'required' => true,
                'consolidated_at' => '2026-10-03T09:10:00+00:00',
                'package_sealed_at' => '2026-10-03T09:12:00+00:00',
                'master_order_id' => 'PO-10294',
                'master_tracking_number' => 'CMX0000012345',
                'group_order_ids' => array('PO-10294', 'PO-10295'),
            ),
            // ORDER-LEVEL: the carton's numbers, and when the scale last saw it.
            'dimensions' => array(
                'weight_grams' => 2350,
                'volumetric_weight_grams' => 4000,
                'chargeable_weight_grams' => 4000,
                'length_mm' => 400,
                'width_mm' => 300,
                'height_mm' => 200,
                'volume_cm3' => 24000,
                'measured_at' => '2026-10-03T09:10:00+00:00',
            ),
            // Contents only: no status and no dimensions of their own.
            'items' => array(
                array('item_id' => 'BOX-1', 'merchant_tracking' => 'MT-0001', 'package_type' => 'fragile', 'products' => array(
                    array('name' => 'Running shoes', 'hs_code' => '640411', 'quantity' => 1, 'unit_price' => '50.00', 'currency' => 'USD', 'weight_grams' => 900, 'description' => null),
                )),
            ),
        )));

        $detail = $this->client($http)->v2()->orders()->detail('PO-10294');

        $this->assertSame('sorted', $detail['status']);
        $this->assertSame('PO-10294', $detail['consolidation']['master_order_id']);
        $this->assertSame(array('PO-10294', 'PO-10295'), $detail['consolidation']['group_order_ids']);
        $this->assertSame(4000, $detail['dimensions']['chargeable_weight_grams']);
        $this->assertSame('BOX-1', $detail['items'][0]['item_id']);
        $this->assertArrayNotHasKey('status', $detail['items'][0]);

        $call = $http->lastRequest();
        $this->assertSame('GET', $call['method']);
        $this->assertStringContainsString('/api/v2/orders/detail?order_id=PO-10294', $call['url']);
        // Exactly one reference goes on the wire.
        $this->assertStringNotContainsString('tracking_number', $call['url']);
    }

    public function testOrderDetailCanBeAddressedByTheStarmileTrackingNumber()
    {
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueJson(200, array('data' => array(
            'tracking_number' => 'CMX0000012345',
            'order_id' => 'PO-10294',
            'status' => 'waiting_for_arrival',
            // Not measured yet: the weights are still the partner's declaration.
            'dimensions' => array('weight_grams' => 1200, 'volumetric_weight_grams' => null, 'chargeable_weight_grams' => 1200, 'length_mm' => null, 'width_mm' => null, 'height_mm' => null, 'volume_cm3' => null, 'measured_at' => null),
            'items' => array(),
        )));

        $detail = $this->client($http)->v2()->orders()->detailByTrackingNumber('CMX0000012345');

        $this->assertNull($detail['dimensions']['measured_at']);

        $call = $http->lastRequest();
        $this->assertStringContainsString('/api/v2/orders/detail?tracking_number=CMX0000012345', $call['url']);
        $this->assertStringNotContainsString('order_id', $call['url']);
    }

    public function testV2LabelUsesTheV2Vocabulary()
    {
        // On v2, `order_id` is YOUR reference and `tracking_number` is ours —
        // everywhere, including here. v1 overloaded `order_id` with the Starmile
        // number; that meaning is gone from v2.
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueRaw(200, '%PDF-1.7', array('Content-Type' => 'application/pdf'));
        $http->queueRaw(200, '%PDF-1.7', array('Content-Type' => 'application/pdf'));

        $client = $this->client($http);

        $client->v2()->orders()->labelByTrackingNumber('CMX0000012345');
        $byTracking = $http->lastRequest();

        $client->v2()->orders()->labelByOrderId('PO-10294');
        $byOrderId = $http->lastRequest();

        $this->assertStringContainsString('tracking_number=CMX0000012345', $byTracking['url']);
        $this->assertStringNotContainsString('order_id', $byTracking['url']);

        $this->assertStringContainsString('order_id=PO-10294', $byOrderId['url']);
        $this->assertStringNotContainsString('tracking_number', $byOrderId['url']);
    }

    public function testDeliveryCodeAndPodAreSeparateScopes()
    {
        // The split, pinned: holding the proof-of-delivery grant must not imply
        // holding the key to a handover that has not happened yet.
        $this->assertNotSame(Scope::DELIVERY_CODE_READ, Scope::POD_READ);
        $this->assertContains(Scope::DELIVERY_CODE_READ, Scope::all());
        $this->assertContains(Scope::POD_READ, Scope::all());
    }

    public function testProofOfDeliveryReturnsRawPdfBytes()
    {
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueRaw(200, '%PDF-1.7 pod', array('Content-Type' => 'application/pdf'));

        $pdf = $this->client($http)->v2()->orders()->proofOfDelivery('PO-10294');

        $this->assertSame('%PDF-1.7 pod', $pdf);

        $call = $http->lastRequest();
        $this->assertStringContainsString('/api/v2/orders/pod?order_id=PO-10294', $call['url']);
        $this->assertSame('application/pdf', $call['headers']['Accept']);
        // Narrowing is opt-in; an un-narrowed call must not send an empty box ref.
        $this->assertStringNotContainsString('merchant_tracking', $call['url']);
    }

    public function testProofOfDeliveryCanBeNarrowedToOneBox()
    {
        $http = new FakeHttpClient();
        $http->queueJson(200, array('access_token' => 'tok', 'expires_in' => 3600));
        $http->queueRaw(200, '%PDF-1.7', array('Content-Type' => 'application/pdf'));

        $this->client($http)->v2()->orders()
            ->proofOfDeliveryByTrackingNumber('CMX0000012345', 'MT-0001');

        $call = $http->lastRequest();
        $this->assertStringContainsString('tracking_number=CMX0000012345', $call['url']);
        $this->assertStringContainsString('merchant_tracking=MT-0001', $call['url']);
        $this->assertStringNotContainsString('order_id', $call['url']);
    }

    private function client(FakeHttpClient $http)
    {
        return new Client(new Configuration('id', 'secret', array('http_client' => $http, 'max_attempts' => 1)));
    }
}
