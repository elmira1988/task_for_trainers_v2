<?php

namespace Dev\Site\Agents;

use Dev\Site\Services\LogService;

class Iblock
{
    public static function clearOldLogs(): string
    {
        LogService::clearOldLogs(10);

        return '\\' . __CLASS__ . '::' . __FUNCTION__ . '();';
    }
}
