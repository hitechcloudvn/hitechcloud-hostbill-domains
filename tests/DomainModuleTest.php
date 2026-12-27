<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Tests;

use HiTechCloud\Reseller\HostBill\ClientFactory;
use HiTechCloud\Reseller\HostBill\Links;
use HiTechCloud\Reseller\HostBill\Settings;
use HiTechCloud\Reseller\Tests\Support\HostBillDb;
use HiTechCloud\Reseller\Tests\Support\MockApi;
use PHPUnit\Framework\TestCase;

/** Drives the HostBill Domain module hitechcloud_domains as HostBill would, against a mocked User API. */
final class DomainModuleTest extends TestCase
{
    private MockApi $api;

    protected function setUp(): void
    {
        HostBillDb::reset();
        Settings::forget();
        $this->api = new MockApi();
        ClientFactory::setTestHandler($this->api->handler(), static function (): void {
        });
        $this->api->on('GET /domain/order', ['tlds' => [
            ['id' => 11, 'tld' => '.com', 'periods' => [['period' => 1, 'register' => '300000', 'transfer' => '300000', 'renew' => '320000']]],
            ['id' => 12, 'tld' => '.vn', 'periods' => [['period' => 1, 'register' => '750000', 'transfer' => '0', 'renew' => '480000']]],
        ]]);
    }

    protected function tearDown(): void
    {
        ClientFactory::setTestHandler(null);
    }

    private function module(string $name = 'example.com', array $options = []): \hitechcloud_domains
    {
        $m = new \hitechcloud_domains();
        $m->setTestConfiguration(['API token' => 'hbuat_testtokentesttoken', 'Environment' => 'ote', 'Auto-pay' => '1', 'Registrant contacts' => '1']);
        $m->setTestState([
            'name' => $name,
            'period' => 1,
            'domain_id' => 31,
            'options' => $options + ['ns1' => 'ns5.hitechcloud.vn', 'ns2' => 'ns6.hitechcloud.vn'],
            'client_data' => ['id' => 5],
            'domain_contacts' => ['registrant' => ['firstname' => 'Test', 'lastname' => 'Reseller', 'email' => 'owner@example.com', 'address1' => '1 Street', 'city' => 'Ha Noi', 'country' => 'VN', 'phonenumber' => '+84.900000000', 'nationalid' => '001200000000']],
        ]);

        return $m;
    }

    public function testRegisterOrdersPaysAndMarksPending(): void
    {
        $this->api->on('POST /domain/lookup', ['status' => 'ok'])
            ->on('POST /contact', ['contact_id' => 801])
            ->on('POST /domain/order', ['order_num' => 'D1', 'invoice_id' => 5001, 'items' => [['id' => 700000031]]])
            ->on('POST /invoice/5001/credit', ['success' => true]);
        $m = $this->module();
        self::assertTrue($m->Register(), implode('; ', $m->getLastError()));
        self::assertSame('Pending Registration', $m->hbStatus);
        self::assertSame('001200000000', $this->api->bodyOf('POST /contact')['nationalid']);
        self::assertTrue($this->module()->Register());
        self::assertCount(1, array_filter($this->api->calls(), static fn ($c) => $c === 'POST /domain/order'));
    }

    public function testRegisterTakenDomainFails(): void
    {
        $this->api->on('POST /domain/lookup', ['status' => 'registered']);
        $m = $this->module();
        self::assertFalse($m->Register());
        self::assertSame('', $m->hbStatus);
    }

    public function testTransferSendsEpp(): void
    {
        $this->api->on('POST /contact', ['contact_id' => 801])
            ->on('POST /domain/order', ['order_num' => 'D2', 'invoice_id' => 5002, 'items' => [['id' => 700000032]]])
            ->on('POST /invoice/5002/credit', ['success' => true]);
        $m = $this->module('example.com', ['epp_code' => 'EPP-1']);
        self::assertTrue($m->Transfer());
        self::assertSame('Pending Transfer', $m->hbStatus);
        self::assertSame('EPP-1', $this->api->bodyOf('POST /domain/order')['epp']);
    }

    public function testManagement(): void
    {
        Links::save(Links::DOMAIN, 31, 'ote', ['remote_id' => 700000031]);
        $this->api->on('GET /domain/700000031/ns', ['nameservers' => ['ns5.hitechcloud.vn', 'ns6.hitechcloud.vn']])
            ->on('PUT /domain/700000031/ns', ['success' => true])
            ->on('GET /domain/700000031/reglock', ['reglock' => false])
            ->on('PUT /domain/700000031/reglock', ['success' => true])
            ->on('GET /domain/700000031/epp', ['epp_code' => 'ABC123'])
            ->on('GET /domain/700000031', ['details' => ['id' => 700000031, 'status' => 'Active', 'expires' => '2028-01-02']])
            ->on('POST /domain/700000031/renew', ['invoice_id' => 5003])
            ->on('POST /invoice/5003/credit', ['success' => true])
            ->on('GET /domain/700000031/dns', ['records' => [['id' => 0, 'name' => '@', 'type' => 'A', 'content' => '192.0.2.1']]]);
        self::assertSame(['ns5.hitechcloud.vn', 'ns6.hitechcloud.vn'], $this->module()->getNameServers());
        self::assertTrue($this->module()->updateNameServers());
        self::assertFalse($this->module()->getRegistrarLock());
        self::assertTrue($this->module('example.com', ['registrarLock' => '1'])->updateRegistrarLock());
        self::assertTrue($this->api->bodyOf('PUT /domain/700000031/reglock')['switch']);
        self::assertFalse($this->module()->updateRegistrarLock(), 'no wanted state → refused');
        self::assertSame('ABC123', $this->module()->getEppCode());
        self::assertSame(['status' => 'Active', 'expires' => '2028-01-02'], $this->module()->synchInfo());
        $m = $this->module();
        self::assertTrue($m->Renew());
        self::assertSame(1, $m->hbPeriods);
        self::assertCount(1, $this->module()->getDNSmanagement()['hosts']);
        self::assertFalse($this->module('example.vn', ['idprotection' => '1'])->updateIDProtection());
        self::assertFalse($this->module()->Delete());
    }

    public function testLookupAndPrices(): void
    {
        $this->api->on('POST /domain/lookup', ['status' => 'ok']);
        self::assertSame(['available' => true], $this->module()->lookupDomain('free', '.com'));
        $prices = $this->module()->getDomainPrices();
        self::assertSame('300000.00', $prices['VND']['.com'][1]['register']);
        self::assertSame('480000.00', $prices['VND']['.vn'][1]['renew']);
    }

    public function testRegistrarLockReadsUserApiRegistrarLockKey(): void
    {
        // Real User API shape of GET /domain/@id/reglock (userapi domain_reglock).
        Links::save(Links::DOMAIN, 31, 'ote', ['remote_id' => 700000031]);
        $this->api->on('GET /domain/700000031/reglock', ['success' => true, 'registrar_lock' => '1']);
        self::assertTrue($this->module()->getRegistrarLock());
    }
}
