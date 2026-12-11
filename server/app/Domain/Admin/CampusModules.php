<?php

namespace App\Domain\Admin;

use App\Models\User;
use App\Models\FeatureCover;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class CampusModules
{
    private const DEFINITIONS = [
        'ai' => ['Studio AI', 'Susun kerangka, bagi peran, dan rencanakan tugas bersama asisten.', 10],
        'explore' => ['Jelajahi proyek', 'Temukan proyek dan peluang yang membutuhkan keahlianmu.', 20],
        'projects' => ['Proyek saya', 'Kelola tim, pekerjaan, dan kemajuan proyekmu.', 30],
        'people' => ['Teman', 'Temukan teman lintas prodi dan bangun koneksi.', 40],
        'portfolio' => ['Portofolio', 'Simpan karya dan rekam kontribusimu.', 50],
        'features' => ['Fitur kampus', 'Buka layanan dan formulir yang diterbitkan kampus.', 60],
        'notifications' => ['Notifikasi', 'Lihat kabar terbaru tentang akun dan kegiatanmu.', 70],
    ];

    public function defaults(string $key): array
    {
        abort_unless(isset(self::DEFINITIONS[$key]), 404);
        [$title, $description, $position] = self::DEFINITIONS[$key];
        return compact('title', 'description', 'position') + ['state' => 'active'];
    }

    public function rows(User $user): Builder
    {
        return DB::connection('pgsql')->table('campus_modules')->where('tenant_id', $user->current_tenant_id);
    }

    /** Runs inside the caller's tenant transaction. Missing overrides inherit the installed defaults. */
    public function catalog(User $user, bool $adminImages = false): array
    {
        $overrides = DB::table('campus_modules as m')->where('m.tenant_id', $user->current_tenant_id)
            ->leftJoin('campus_feature_covers as c', fn ($join) => $join->on('c.tenant_id','=','m.tenant_id')->on('c.module_key','=','m.module_key'))
            ->get(['m.module_key','m.title','m.description','m.position','m.state','c.image_version','c.image_alt_text'])->keyBy('module_key');
        $modules = [];
        foreach (array_keys(self::DEFINITIONS) as $key) {
            $row = $overrides->get($key);
            $settings = $row ? (array) $row : $this->defaults($key);
            $visible = $settings['state'] === 'active' || $adminImages;
            $settings['image_url'] = $visible ? FeatureCover::url($row?->image_version, $adminImages) : null;
            $settings['image_alt_text'] = $visible ? $row?->image_alt_text : null;
            unset($settings['module_key'], $settings['image_version']);
            $modules[$key] = ['key' => $key, 'path' => '/app/'.$key, 'enabled' => $settings['state'] === 'active'] + $settings;
        }
        uasort($modules, fn ($a, $b) => [$a['position'], $a['key']] <=> [$b['position'], $b['key']]);
        return $modules;
    }

    public function allows(User $user, array $keys): bool
    {
        $unavailable = $this->rows($user)->whereIn('module_key', $keys)->where('state','!=','active')->count();
        return $unavailable < count($keys) || $user->canAdminister();
    }
}
