<?php

namespace App\Domain\Admin;

use App\Services\ProjectInput;

/** The table, editable fields and actions are defined by the application. */
final class ResourceCatalog
{
    public const TABLES = [
        'users' => 'users', 'projects' => 'projects', 'tasks' => 'project_tasks',
        'comments' => 'project_comments', 'portfolio' => 'portfolio_records', 'reports' => 'user_reports',
    ];

    public static function definitions(): array
    {
        $field = static function (string $key, string $label, string $type = 'text', bool $required = true, array $options = []): array {
            return compact('key', 'label', 'type', 'required', 'options');
        };
        $resource = static fn (string $key, string $label, array $fields, array $actions = ['create','update','delete']) =>
            compact('key', 'label', 'fields', 'actions');
        $categories = [];
        foreach (ProjectInput::CATEGORIES as $value => $label) $categories[] = compact('value','label');

        return [
            'users' => $resource('users', 'Pengguna', [
                $field('name','Nama'), $field('email','Email','email') + ['immutable' => true],
                $field('password','Kata sandi awal','password') + ['createOnly' => true],
                $field('role','Peran','select', true, ['student','moderator','campus_admin']),
                $field('status','Akses kampus','select', true, ['active','suspended']),
            ]),
            'projects' => $resource('projects','Proyek', [
                $field('title','Judul proyek'), $field('summary','Ringkasan','textarea'),
                $field('description','Deskripsi','textarea'), $field('category','Kategori','select', true, $categories),
                $field('skills','Keahlian, pisahkan dengan koma'), $field('deadline','Tenggat','date',false),
            ]),
            'tasks' => $resource('tasks','Tugas', [
                $field('project_id','ID proyek','number') + ['immutable' => true],
                $field('title','Nama tugas'), $field('details','Rincian','textarea',false),
                $field('status','Status tugas','select',true,['todo','in_progress','review','blocked','done']),
                $field('due_at','Tenggat','date',false),
            ]),
            'comments' => $resource('comments','Komentar', [
                $field('project_id','ID proyek','number') + ['immutable' => true], $field('body','Isi komentar','textarea'),
            ]),
            'portfolio' => $resource('portfolio','Portofolio', [
                $field('user_id','ID pemilik','number') + ['immutable' => true],
                $field('title','Judul karya'), $field('description','Deskripsi','textarea'),
                $field('evidence_url','Tautan bukti','text',false),
            ]),
            'reports' => $resource('reports','Laporan', [
                $field('reason','Alasan laporan') + ['readonly' => true],
                $field('details','Keterangan pelapor','textarea',false) + ['readonly' => true],
                $field('status','Status keputusan','select',true,['reviewing','resolved','dismissed']),
                $field('note','Catatan untuk pelapor','textarea'),
            ], ['update']),
        ];
    }
}
