<?php

namespace Tests\Feature;

use App\Support\ScriptEnv;
use App\Support\Settings;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * 1.3 moved the technical names to the pk95proxapps scheme. Installations from before keep
 * working: old environment variables, artisan names, stored settings and script output.
 */
class Pk95NamesTest extends FeatureTestCase
{
    public function test_old_environment_variables_are_still_read(): void
    {
        putenv('PROXAPPS_VERSION=3.1.0');
        putenv('PROXAPPS_CATALOG=/srv/old-catalog');
        try {
            $legacy = require config_path('pk95proxapps.php');
            putenv('PK95PROXAPPS_VERSION=3.2.0');
            $both = require config_path('pk95proxapps.php');
        } finally {
            putenv('PROXAPPS_VERSION');
            putenv('PROXAPPS_CATALOG');
            putenv('PK95PROXAPPS_VERSION');
        }
        $this->assertSame('3.1.0', $legacy['version']);
        $this->assertSame('/srv/old-catalog', $legacy['catalog_dir']);
        $this->assertSame('3.2.0', $both['version'], 'the current name wins');
    }

    public function test_old_artisan_names_still_work(): void
    {
        $commands = Artisan::all();
        foreach (['recover', 'auto-update', 'setup-token'] as $name) {
            $this->assertArrayHasKey("pk95proxapps:{$name}", $commands);
            $this->assertArrayHasKey("proxapps:{$name}", $commands, "alias proxapps:{$name}");
        }
        $this->assertSame(0, Artisan::call('proxapps:recover'));
    }

    public function test_stored_default_tags_move_to_the_new_tag(): void
    {
        $migration = require database_path('migrations/2026_12_12_000000_pk95proxapps_default_tags.php');

        Settings::put('default_tags', 'proxapps;web;pk95');
        $migration->up();
        $this->assertSame('pk95proxapps;web;pk95', Settings::get('default_tags'));
        $migration->up(); // runs once in practice; a second run changes nothing
        $this->assertSame('pk95proxapps;web;pk95', Settings::get('default_tags'));
        $migration->down();
        $this->assertSame('proxapps;web;pk95', Settings::get('default_tags'));

        Settings::put('default_tags', 'web');
        $migration->up();
        $this->assertSame('web', Settings::get('default_tags'), 'other tags stay as they are');

        DB::table('settings')->where('key', 'default_tags')->delete();
        $migration->up();
        $this->assertNull(DB::table('settings')->where('key', 'default_tags')->value('value'));
        $this->assertSame('pk95proxapps', Settings::get('default_tags'), 'default of a fresh install');
    }

    public function test_script_output_lines_with_either_prefix_are_recognised(): void
    {
        $re = '~^'.ScriptEnv::LINE_RE.'VAR:([A-Z][A-Z0-9_]{0,40})=(.*)$~D';
        $this->assertSame(1, preg_match($re, 'PK95PROXAPPS_VAR:ACCESS_URL=http://192.0.2.5/'));
        $this->assertSame(1, preg_match($re, 'PROXAPPS_VAR:ACCESS_URL=http://192.0.2.5/'));
        $this->assertSame(0, preg_match($re, 'XPROXAPPS_VAR:ACCESS_URL=x'));
        $this->assertSame(0, preg_match($re, 'echo PK95PROXAPPS_VAR:ACCESS_URL=x'));

        $this->assertSame(['PK95PROXAPPS_IP' => '192.0.2.5', 'PROXAPPS_IP' => '192.0.2.5'],
            ScriptEnv::vars(['IP' => '192.0.2.5']));
    }
}
