<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 1.3 names ProxApps' own Proxmox tag "pk95proxapps". A stored "Standard-Tags" setting from
 * before still lists "proxapps"; swap that one entry, keep the user's other tags as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->swap('proxapps', 'pk95proxapps');
    }

    public function down(): void
    {
        $this->swap('pk95proxapps', 'proxapps');
    }

    private function swap(string $from, string $to): void
    {
        $raw = DB::table('settings')->where('key', 'default_tags')->value('value');
        if ($raw === null) {
            return; // never saved: the default from the config applies
        }
        $tags = preg_split('~[;,\s]+~', (string) json_decode($raw, true), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (! in_array($from, $tags, true)) {
            return;
        }
        $tags = array_values(array_unique(array_map(fn (string $t) => $t === $from ? $to : $t, $tags)));
        DB::table('settings')->where('key', 'default_tags')
            ->update(['value' => json_encode(implode(';', $tags), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    }
};
