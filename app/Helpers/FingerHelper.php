<?php

namespace App\Helpers;

use Rats\Zkteco\Lib\ZKTeco;

class FingerHelper
{
    public function init(string $ip, int $port = 4370): ZKTeco
    {
        return new ZKTeco($ip, $port);
    }

    public function getStatus(ZKTeco $zk): bool
    {
        try {
            $connected = (bool) $zk->connect();
            if ($connected) {
                $zk->disconnect();
            }

            return $connected;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function getStatusFormatted(ZKTeco $zk): string
    {
        return $this->getStatus($zk) ? 'Active' : 'Offline';
    }

    public function getSerial(ZKTeco $zk): ?string
    {
        $raw = $zk->serialNumber();
        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $afterEquals = strstr($raw, '=');
        $serial = $afterEquals !== false ? substr($afterEquals, 1) : $raw;
        $serial = trim($serial, " \t\n\r\0\x0B");

        return $serial !== '' ? $serial : null;
    }
}

