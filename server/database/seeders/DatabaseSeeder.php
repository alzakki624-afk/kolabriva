<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $db = DB::connection('pgsql_migrator');
        $slug = config('app.tenant_slug');
        $existing = $db->table('tenants')->where('slug', $slug)->first();
        if ($existing) {
            $db->table('tenants')->where('id', $existing->id)->update([
                'name' => 'UIN Sultan Syarif Kasim Riau',
                'status' => 'active',
                'settings' => json_encode(['pilot' => true, 'timezone' => 'Asia/Jakarta'], JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);
            return;
        }
        $db->table('tenants')->insert([
            'public_id' => (string) Str::uuid(),
            'name' => 'UIN Sultan Syarif Kasim Riau',
            'slug' => $slug,
            'status' => 'active',
            'settings' => json_encode(['pilot' => true, 'timezone' => 'Asia/Jakarta'], JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
