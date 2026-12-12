<?php

namespace App\Support;

/**
 * Environment variables ProxApps hands to the scripts it runs in a container
 * (base provisioning, install.sh, update.sh).
 */
class ScriptEnv
{
    public const PREFIX = 'PK95PROXAPPS_';

    /** Prefix from before 1.3: still set, so older custom catalogs keep working. */
    public const LEGACY_PREFIX = 'PROXAPPS_';

    /** Start of the output lines a script sends back (…SECRET:KEY=value, …VAR:KEY=value). */
    public const LINE_RE = '(?:PK95)?PROXAPPS_';

    /**
     * ['IP' => '192.0.2.5'] → ['PK95PROXAPPS_IP' => '192.0.2.5', 'PROXAPPS_IP' => '192.0.2.5'].
     *
     * @param  array<string, string>  $vars
     * @return array<string, string>
     */
    public static function vars(array $vars): array
    {
        $env = [];
        foreach ($vars as $name => $value) {
            $env[self::PREFIX.$name] = $value;
            $env[self::LEGACY_PREFIX.$name] = $value;
        }

        return $env;
    }
}
