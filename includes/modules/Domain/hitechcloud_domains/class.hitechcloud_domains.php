<?php

/**
 * HiTechCloud — HostBill Domain (registrar) module. Register, transfer and manage domains
 * through the HiTechCloud User API. Requires the core plugin
 * includes/modules/Other/hitechcloud_reseller (repository hitechcloud-hostbill-core).
 *
 * Not offered by the User API to a customer account, so refused with a clear error instead of
 * being faked: domain deletion, private nameservers (glue records), contact editing.
 */

if (!defined('MAINDIR')) {
    die('Access denied');
}

$hitechcloudCore = (defined('APPDIR_MODULES') ? rtrim(APPDIR_MODULES, '/\\') : dirname(__DIR__, 2)) . '/Other/hitechcloud_reseller/bootstrap.php';
if (is_file($hitechcloudCore)) {
    require_once $hitechcloudCore;
}
unset($hitechcloudCore);

use HiTechCloud\Reseller\HostBill\RegistrarModule;

#[\AllowDynamicProperties]
class hitechcloud_domains extends DomainModule
{
    public const CORE_MISSING = 'HiTechCloud core plugin is not installed: install hitechcloud-hostbill-core into includes/modules/Other/hitechcloud_reseller first.';

    protected $version = '0.1.1';

    protected $modname = 'HiTechCloud Domains';

    protected $description = 'Register, transfer and manage domains through the HiTechCloud User API (production or OTE sandbox). Needs the HiTechCloud Reseller plugin.';

    protected $commands = [
        self::CMD_REGISTER,
        self::CMD_TRANSFER,
        self::CMD_RENEW,
        self::CMD_EPP,
        self::CMD_DNS,
        'getNameServers',
        'updateNameServers',
        'getRegistrarLock',
        'updateRegistrarLock',
        'updateIDProtection',
        'getDomainPrices',
        'lookupDomain',
    ];

    protected $clientCommands = [
        self::CMD_EPP,
        self::CMD_DNS,
        'getNameServers',
        'updateNameServers',
    ];

    protected $configuration = [
        'API token' => ['value' => '', 'type' => 'password', 'default' => false, 'description' => 'Personal access token hbuat_… from my.hitechcloud.vn → API & MCP. Empty = token of the HiTechCloud Reseller plugin.'],
        'Environment' => ['value' => 'ote', 'type' => 'select', 'default' => ['ote', 'production'], 'description' => 'ote = sandbox (writes simulated); production = real registrations'],
        'Auto-pay' => ['value' => '1', 'type' => 'check', 'default' => true, 'description' => 'Pay upstream domain invoices from your HiTechCloud credit'],
        'Registrant contacts' => ['value' => '1', 'type' => 'check', 'default' => true, 'description' => 'Create an upstream contact from the HostBill registrant (needed for .vn); off = your account profile'],
        'Currency' => ['value' => 'VND', 'type' => 'input', 'default' => 'VND', 'description' => 'Currency of your HiTechCloud account, used for TLD prices'],
    ];

    /** @return bool */
    public function testConnection()
    {
        if (!$this->hcReady()) {
            return false;
        }
        try {
            RegistrarModule::client($this->hcParams())->get('/details');
        } catch (\HiTechCloud\Reseller\ApiError $e) {
            $this->addError('HiTechCloud: ' . $e->summary());

            return false;
        }

        return true;
    }

    /**
     * @return bool
     */
    public function Register()
    {
        return $this->hcOrder(false);
    }

    /**
     * @return bool
     */
    public function Transfer()
    {
        return $this->hcOrder(true);
    }

    /**
     * @return bool
     */
    public function Renew()
    {
        if (!$this->hcReady() || !$this->hcOk(RegistrarModule::renew($this->hcParams()))) {
            return false;
        }
        $this->addPeriod();
        $this->addDomain('Active');

        return true;
    }

    /**
     * @return bool
     */
    public function Delete()
    {
        $this->addError('HiTechCloud: the User API has no domain deletion. Turn off auto-renew in my.hitechcloud.vn or let the domain expire.');

        return false;
    }

    /**
     * @return list<string>|false
     */
    public function getNameServers()
    {
        if (!$this->hcReady()) {
            return false;
        }
        $r = RegistrarModule::getNameservers($this->hcParams());

        return isset($r['error']) ? $this->hcFail((string) $r['error']) : array_values($r);
    }

    /**
     * @return bool
     */
    public function updateNameServers()
    {
        return $this->hcReady() && $this->hcOk(RegistrarModule::saveNameservers($this->hcParams()));
    }

    /**
     * @return array<string, mixed>|false
     */
    public function synchInfo()
    {
        if (!$this->hcReady()) {
            return false;
        }
        $r = RegistrarModule::sync($this->hcParams());
        if (isset($r['error'])) {
            return $this->hcFail((string) $r['error']);
        }
        $out = [];
        if (!empty($r['transferredAway'])) {
            $out['status'] = 'TransferredOut';
        } elseif (!empty($r['expired'])) {
            $out['status'] = 'Expired';
        } elseif (!empty($r['active'])) {
            $out['status'] = 'Active';
        }
        if (!empty($r['expirydate'])) {
            $out['expires'] = $r['expirydate'];
        }

        return $out;
    }

    /**
     * @return string|false
     */
    public function getEppCode()
    {
        if (!$this->hcReady()) {
            return false;
        }
        $r = RegistrarModule::eppCode($this->hcParams());
        if (isset($r['error'])) {
            return $this->hcFail((string) $r['error']);
        }
        if (!empty($r['eppcode'])) {
            return (string) $r['eppcode'];
        }
        $this->addInfo('HiTechCloud: the transfer code was sent to the registrant e-mail.');

        return 'Sent to the registrant e-mail';
    }

    /**
     * @return bool
     */
    public function getRegistrarLock()
    {
        if (!$this->hcReady()) {
            return false;
        }
        $r = RegistrarModule::getLock($this->hcParams());

        return is_string($r) ? $r === 'locked' : $this->hcFail((string) ($r['error'] ?? 'unknown'));
    }

    /**
     * @return bool
     */
    public function updateRegistrarLock()
    {
        $wanted = null;
        foreach (['registrarLock', 'reglock', 'lock'] as $k) {
            if (isset($this->options[$k]) && $this->options[$k] !== '') {
                $wanted = in_array(strtolower((string) (is_array($this->options[$k]) ? ($this->options[$k]['value'] ?? '') : $this->options[$k])), ['1', 'on', 'yes', 'true', 'locked'], true);
                break;
            }
        }
        if ($wanted === null) {
            return $this->hcFail('HiTechCloud: the wanted lock state was not given');
        }

        return $this->hcReady() && $this->hcOk(RegistrarModule::saveLock($this->hcParams() + ['lockenabled' => $wanted ? 'locked' : 'unlocked']));
    }

    /**
     * @return bool
     */
    public function updateIDProtection()
    {
        $on = !empty($this->options['idprotection']) && !in_array((string) $this->options['idprotection'], ['0', 'off', 'false'], true);

        return $this->hcReady() && $this->hcOk(RegistrarModule::idProtect($this->hcParams() + ['protectenable' => $on]));
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getDNSmanagement()
    {
        if (!$this->hcReady()) {
            return false;
        }
        $r = RegistrarModule::getDns($this->hcParams());
        if (isset($r['error'])) {
            return $this->hcFail((string) $r['error']);
        }
        $hosts = [];
        foreach ($r as $i => $rec) {
            if (is_array($rec)) {
                $hosts[] = ['id' => (int) $i + 1, 'hostname' => $rec['hostname'], 'address' => $rec['address'], 'recordtype' => $rec['type'], 'priority' => $rec['priority'] === 'N/A' ? '' : (int) $rec['priority']];
            }
        }

        return ['hosts' => $hosts, 'records' => ['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'SRV', 'CAA', 'NS']];
    }

    /**
     * @return bool
     */
    public function updateDNSManagement()
    {
        $records = [];
        for ($i = 1; isset($this->options['HostName' . $i]) || isset($this->options['Address' . $i]); $i++) {
            $records[] = [
                'hostname' => (string) ($this->options['HostName' . $i] ?? ''),
                'type' => (string) ($this->options['RecordType' . $i] ?? 'A'),
                'address' => (string) ($this->options['Address' . $i] ?? ''),
                'priority' => (string) ($this->options['Priority' . $i] ?? ''),
            ];
        }

        return $this->hcReady() && $this->hcOk(RegistrarModule::saveDns($this->hcParams() + ['dnsrecords' => $records]));
    }

    /**
     * @param string $sld
     * @param string $tld
     * @param mixed $settings
     * @return array{available: bool}|false
     */
    public function lookupDomain($sld, $tld, $settings = null)
    {
        if (!$this->hcReady()) {
            return false;
        }
        try {
            $rows = RegistrarModule::checkAvailability($this->hcParams() + ['searchTerm' => $sld, 'tldsToInclude' => [$tld]]);
        } catch (\HiTechCloud\Reseller\ApiError $e) {
            return $this->hcFail($e->summary());
        }
        $row = $rows[0] ?? null;

        return $row === null || $row['available'] === null ? false : ['available' => $row['available']];
    }

    /** @return array<string, array<string, array<int, array<string, mixed>>>> cost prices by currency and TLD */
    public function getDomainPrices()
    {
        if (!$this->hcReady()) {
            return [];
        }
        $currency = strtoupper(trim((string) $this->hcCfg('Currency'))) ?: 'VND';
        $out = [];
        try {
            foreach ((new \HiTechCloud\Reseller\Catalog(RegistrarModule::client($this->hcParams())))->tlds() as $tld => $row) {
                foreach ($row['periods'] as $years => $p) {
                    $out[$currency][$tld][$years] = [
                        'period' => $years,
                        'register' => number_format($p['register'], 2, '.', ''),
                        'transfer' => number_format($p['transfer'], 2, '.', ''),
                        'renew' => number_format($p['renew'] > 0 ? $p['renew'] : $p['register'], 2, '.', ''),
                        'redemption' => number_format($p['redemption'], 2, '.', ''),
                    ];
                }
            }
        } catch (\HiTechCloud\Reseller\ApiError $e) {
            $this->addError('HiTechCloud: ' . $e->summary());
        }

        return $out;
    }

    /** @return array<string, mixed> normalised parameters for RegistrarModule */
    public function hcParams()
    {
        $contacts = is_array($this->domain_contacts) ? $this->domain_contacts : [];
        $client = is_array($this->client_data) ? $this->client_data : [];
        $reg = !empty($contacts['registrant']) && is_array($contacts['registrant']) ? $contacts['registrant'] : $client;
        $get = static function (array $c, string $k): string {
            $v = $c[$k] ?? '';
            if (is_array($v)) {
                $v = $v['value'] ?? reset($v);
            }

            return trim((string) $v);
        };
        $opt = function (string $k): string {
            $v = $this->options[$k] ?? '';
            if (is_array($v)) {
                $v = $v['value'] ?? reset($v);
            }

            return trim((string) $v);
        };
        $name = strtolower(trim((string) ($this->name ?: ($opt('sld') . '.' . ltrim($opt('tld'), '.'))), '.'));
        $years = (int) $opt('numyears') ?: (int) $this->period;
        $p = [
            'APIToken' => (string) $this->hcCfg('API token'),
            'Environment' => (string) $this->hcCfg('Environment'),
            'AutoPay' => $this->hcCfg('Auto-pay') ? 'on' : 'off',
            'CreateContacts' => $this->hcCfg('Registrant contacts') ? 'on' : 'off',
            'Currency' => (string) $this->hcCfg('Currency'),
            'domainid' => (int) $this->domain_id,
            'domainname' => $name,
            'regperiod' => max(1, min(10, $years)),
            'userid' => (int) ($client['id'] ?? ($client['client_id'] ?? 0)),
            'eppcode' => $opt('epp_code') !== '' ? $opt('epp_code') : $opt('eppcode'),
            'idprotection' => $opt('idprotection') !== '' && $opt('idprotection') !== '0',
            'firstname' => $get($reg, 'firstname'),
            'lastname' => $get($reg, 'lastname'),
            'companyname' => $get($reg, 'companyname'),
            'email' => $get($reg, 'email'),
            'address1' => $get($reg, 'address1'),
            'address2' => $get($reg, 'address2'),
            'city' => $get($reg, 'city'),
            'state' => $get($reg, 'state'),
            'postcode' => $get($reg, 'postcode'),
            'countrycode' => strtoupper($get($reg, 'country') ?: 'VN'),
            'phonenumber' => $get($reg, 'phonenumber'),
            'additionalfields' => ['nationalid' => $get($reg, 'nationalid'), 'birthday' => $get($reg, 'birthday'), 'gender' => $get($reg, 'gender'), 'taxid' => $get($reg, 'taxid')],
        ];
        for ($i = 1; $i <= 5; $i++) {
            $ns = $opt('ns' . $i);
            if ($ns !== '') {
                $p['ns' . $i] = strtolower(rtrim($ns, '.'));
            }
        }

        return $p;
    }

    private function hcOrder(bool $transfer): bool
    {
        if (!$this->hcReady() || !$this->hcOk(RegistrarModule::register($this->hcParams(), $transfer))) {
            return false;
        }
        $this->addDomain($transfer ? 'Pending Transfer' : 'Pending Registration');

        return true;
    }

    /** @return mixed */
    private function hcCfg(string $label)
    {
        $c = $this->configuration[$label] ?? [];
        $v = $c['value'] ?? '';
        if (($c['type'] ?? '') === 'check') {
            return !in_array(strtolower((string) (is_array($v) ? '' : $v)), ['', '0', 'off', 'false'], true);
        }
        if ($v === '' || is_array($v)) {
            $d = $c['default'] ?? '';
            $v = is_array($d) ? reset($d) : $d;
        }

        return $v;
    }

    /** @param array<int|string, mixed> $r */
    private function hcOk(array $r): bool
    {
        if (isset($r['error'])) {
            $this->addError('HiTechCloud: ' . $r['error']);

            return false;
        }

        return true;
    }

    /** @return false */
    private function hcFail(string $message)
    {
        $this->addError($message);

        return false;
    }

    private function hcReady(): bool
    {
        if (!class_exists(RegistrarModule::class)) {
            $this->addError(self::CORE_MISSING);

            return false;
        }

        return true;
    }
}
