@php
    $catalog = collect($workspaceModules ?? [])->keyBy('key');
    $canUse = fn ($key) => $moduleAdmin || ($catalog->get($key)['enabled'] ?? true);
    $limited = !$moduleAdmin && $catalog->contains(fn ($row) => !$row['enabled']);
    $available = $catalog->where('enabled', true);
    $featurePage = $page === 'features' && request()->route('slug') !== null;
    $projectPage = $page === 'workspace' && request()->filled('project');
    $titles = ['overview' => 'Ringkasan', 'explore' => 'Jelajahi proyek', 'projects' => 'Proyek saya', 'workspace' => 'Ruang proyek', 'people' => 'Teman kampus', 'portfolio' => 'Portofolio', 'notifications' => 'Notifikasi', 'settings' => 'Pengaturan', 'ai' => 'Studio AI', 'features' => 'Fitur kampus'];
    $descriptions = [
        'explore' => 'Temukan peran yang cocok dengan keahlian dan minatmu.',
        'projects' => 'Kelola proyek yang kamu pimpin atau ikuti.',
        'people' => 'Temukan teman satu minat atau rekan lintas program studi.',
        'portfolio' => 'Catatan kolaborasi, keahlian, dan bukti karyamu.',
        'notifications' => 'Undangan, progres proyek, dan permintaan teman.',
        'ai' => 'Rencanakan proyek bersama asisten Kolabriva.',
        'features' => 'Layanan yang diterbitkan oleh pengelola kampus.',
    ];
    $actions = ['explore' => 'Buat proyek', 'projects' => 'Buat proyek', 'portfolio' => 'Tambah karya', 'notifications' => 'Tandai semua dibaca', 'ai' => 'Percakapan baru'];
    $tabs = ['projects' => ['Semua', 'Saya kelola', 'Saya ikuti', 'Menunggu', 'Selesai'], 'workspace' => ['Ringkasan', 'Tim'], 'people' => ['Jelajahi', 'Teman saya', 'Permintaan'], 'notifications' => ['Semua', 'Belum dibaca']];
    if ($catalog->has($page) && !$featurePage) {
        $titles[$page] = $catalog[$page]['title'];
        $descriptions[$page] = $catalog[$page]['description'] ?? ($descriptions[$page] ?? '');
    }
    if (!$canUse('projects')) unset($actions['explore']);
    if ($featurePage) $actions['features'] = 'Tambah catatan';
    if (!$projectPage) unset($tabs['workspace']);
@endphp
<div class="wk-placeholder" data-skeleton="{{ $page }}" role="status">
    <span class="wk-sr">Memuat {{ $titles[$page] ?? 'ruang kerja' }}…</span>
    @if ($page === 'overview')
        <div class="wk-home" @if ($limited) data-reflow @endif aria-hidden="true" inert>
            @if ($limited && $available->isEmpty())
                <div class="wk-empty"><b><span class="sk-paint">Belum ada modul kampus yang aktif</span></b>
                    <p><span class="sk-paint">Profil dan pengaturan akun tetap dapat kamu kelola.</span></p>
                    <span class="wk-button"><span class="sk-paint">Buka pengaturan</span></span></div>
            @endif
            @if ($canUse('ai'))
            <section class="wk-ai-card" data-dashboard-section="ai">
                <header><i class="wk-ai-mark"></i><h2><span class="sk-paint">{{ $catalog->get('ai')['title'] ?? 'Studio AI' }}</span></h2></header>
                <div class="wk-ai-art sk-ai-art"></div>
                <div class="wk-ai-action"><p><span class="sk-paint">Ubah ide awalmu menjadi rencana kerja tim.</span></p><span class="wk-ai-open"><span class="sk-paint">Buka Studio AI</span></span></div>
                <div class="wk-ai-presets">@foreach (['Susun kerangka', 'Bagi peran', 'Rancang tugas'] as $intent) <a><i class="wk-icon"></i><span class="sk-paint">{{ $intent }}</span></a> @endforeach</div>
            </section>
            @endif
            @if ($canUse('projects'))
            <section class="wk-agenda" data-dashboard-section="agenda">
                <div class="wk-home-section-head"><i class="sk-heading"></i><i class="sk-tools"></i></div>
                <div class="wk-days">@for ($i = 0; $i < 7; $i++) <div class="wk-day"><i class="sk-day-label"></i><b></b></div> @endfor</div>
                <div class="wk-selection"><span class="sk-paint">Belum ada tenggat hari ini.</span></div>
            </section>
            @endif
            @if ($canUse('projects') || $canUse('explore'))
            <div class="wk-focus sk-focus" data-dashboard-section="focus"><i class="sk-heading"></i><i class="sk-line"></i><i class="sk-pill"></i></div>
            @endif
            @if (!$limited || $available->except(['ai'])->isNotEmpty())
            <section class="wk-discover" data-dashboard-section="discover">
                <div class="wk-home-section-head"><i class="sk-heading"></i></div>
                @if ($canUse('people') || $canUse('explore'))
                    <div class="wk-discover-list">
                        @if ($canUse('people')) <div class="wk-discover-card sk-photo"></div> @endif
                        @if ($canUse('explore')) <div class="wk-discover-card sk-photo"></div> @endif
                    </div>
                @endif
                <div class="wk-shortcuts">@foreach (['projects','projects','portfolio','notifications', ...($limited ? ['features'] : [])] as $key)
                    @if ($canUse($key)) <div class="wk-shortcut"><i class="sk-line"></i></div> @endif
                @endforeach</div>
            </section>
            @endif
            @if ($canUse('explore'))
            <section data-dashboard-section="projects" @isset($dashboardProjects) data-initial-projects="{{ json_encode($dashboardProjects, JSON_THROW_ON_ERROR) }}" @endisset>
                <div class="wk-home-section-head"><i class="sk-heading"></i></div>
                <div class="wk-recent">
                    @forelse ($dashboardProjects ?? [] as $project)
                        <div class="wk-recent-item glass">
                            <i class="wk-recent-icon"></i>
                            <div><small><span class="sk-paint">Kolaborasi</span></small>
                                <h3><span class="sk-paint">{{ $project['title'] }}</span></h3>
                                <span><span class="sk-paint">{{ data_get($project, 'owner.name') ?: 'Tim kampus' }}</span></span></div>
                            <i class="wk-icon"></i>
                        </div>
                    @empty
                        <div class="wk-empty">
                            <b><span class="sk-paint">Belum ada proyek terbuka</span></b>
                            <p><span class="sk-paint">Ajak teman bergabung dengan menerbitkan ide proyekmu.</span></p>
                            <button type="button" class="wk-button"><i class="wk-icon"></i><span class="sk-paint">Buat proyek</span></button>
                        </div>
                    @endforelse
                </div>
            </section>
            @endif
            @if ($canUse('projects'))
            <div class="wk-metrics glass" data-dashboard-section="activity">
                <div class="wk-home-section-head"><i class="sk-heading"></i><i class="sk-action"></i></div>
                <div class="wk-activity-quiet"><i class="sk-line"></i></div>
                <dl>
                    @foreach (['Proyek aktif', 'Proyek selesai', 'Tugas dan komentar', 'Proyek tuntas'] as $metric)
                        <div><dt>{{ $metric }}</dt><dd><i class="sk-count"></i></dd></div>
                    @endforeach
                </dl>
            </div>
            @endif
        </div>
    @else
        <div aria-hidden="true" inert>
            <div class="wk-heading sk-page-heading">
                <div>
                    <span class="wk-crumb"><i class="wk-icon"></i><span class="sk-paint">{{ $featurePage ? 'Fitur kampus' : 'Ruang kerja' }}</span></span>
                    <h1><span class="sk-paint">{{ $titles[$page] ?? 'Ruang kerja' }}</span></h1>
                    @if (isset($descriptions[$page])) <p><span class="sk-paint">{{ $descriptions[$page] }}</span></p> @endif
                    @if ($projectPage) <div class="sk-project-summary"><i class="sk-line"></i><i class="sk-summary"></i></div> @endif
                </div>
                @if (isset($actions[$page])) <span class="wk-button"><i class="wk-icon"></i><span class="sk-paint">{{ $actions[$page] }}</span></span> @endif
                @if ($projectPage) <div class="wk-toolbar"><i class="sk-action"></i><i class="sk-action"></i></div> @endif
            </div>
            @if (!$featurePage && !empty($catalog->get($page)['image_url']))
                <i class="wk-module-cover"></i>
            @endif
            @if (isset($tabs[$page]))
                <div class="{{ $page === 'people' ? 'wk-tabs' : 'wk-browse-tabs' }}">
                    @foreach ($tabs[$page] as $tab) <span class="wk-tab"><span class="sk-paint">{{ $tab }}</span></span> @endforeach
                </div>
            @endif
            @if ($page === 'explore' || ($page === 'people' && request('tab', 'discover') === 'discover'))
                <div class="wk-filters glass">
                    <div class="wk-search sk-search"><i class="sk-line"></i></div>
                    @if ($page === 'explore') <div class="sk-select"></div><div class="sk-select"></div> @endif
                    <span class="wk-button"><span class="sk-paint">{{ $page === 'people' ? 'Cari teman' : 'Cari' }}</span></span>
                    <div class="wk-filter-advanced"><span class="sk-disclosure"><span class="sk-paint">Filter dan urutan</span></span></div>
                </div>
            @endif
            @if ($page === 'portfolio')
                <div class="wk-profile glass sk-profile"><i class="sk-avatar"></i><i class="sk-line"></i></div>
            @endif
            @if ($page === 'workspace' && !$projectPage)
                <div class="wk-empty">
                    <b><span class="sk-paint">Pilih proyek terlebih dahulu</span></b>
                    <p><span class="sk-paint">Buka salah satu proyek untuk melihat ruang kerjanya.</span></p>
                    <span class="wk-button"><i class="wk-icon"></i><span class="sk-paint">Proyek saya</span></span>
                </div>
            @elseif ($page === 'features')
                <div class="wk-feature-grid">
                    @for ($i = 0; $i < 3; $i++)
                        <div class="wk-feature-record glass"><i class="wk-icon"></i><i class="sk-heading"></i><i class="sk-line"></i></div>
                    @endfor
                </div>
            @elseif (in_array($page, ['explore', 'projects', 'people', 'portfolio', 'settings']))
                <div class="{{ $page === 'settings' ? 'wk-settings' : 'wk-card-grid' }}">
                    @for ($i = 0; $i < ($page === 'settings' ? 3 : 4); $i++)
                        <div class="wk-list-card glass sk-card"><i class="sk-avatar"></i><i class="sk-heading"></i><i class="sk-line"></i><i class="sk-summary"></i></div>
                    @endfor
                </div>
            @elseif ($page === 'ai')
                <div class="wk-chat-layout" data-compact-history>
                    <div class="wk-chat glass">
                        <div class="wk-widget-head"><h2><span class="sk-paint">Percakapan baru</span></h2><i class="wk-icon"></i></div>
                        <div class="wk-chat-log" data-empty>
                            <div class="wk-chat-start">
                                <span></span><h3><span class="sk-paint">Apa yang ingin kamu kerjakan?</span></h3>
                                <div class="wk-toolbar">
                                    @foreach (['Susun kerangka', 'Bagi peran', 'Rancang tugas'] as $label)
                                        <span class="wk-button"><span class="sk-paint">{{ $label }}</span></span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="wk-chat-compose">
                            <div class="wk-field"><span><span class="sk-paint">Pesan</span></span><i class="sk-composer"></i></div>
                            <i class="sk-send"></i>
                        </div>
                        <small><span class="sk-paint">Pesan diproses oleh penyedia AI dan tersimpan di riwayat hingga dihapus. Periksa saran sebelum dipakai. Hindari data pribadi dan rahasia.</span></small>
                    </div>
                    <div class="wk-chat-history glass sk-stack"><i class="sk-heading"></i><i class="sk-line"></i></div>
                </div>
            @elseif ($page === 'notifications')
                <div class="wk-panel glass sk-stack"><i class="sk-heading"></i>@for ($i = 0; $i < 3; $i++) <i class="sk-message"></i> @endfor</div>
            @else
                <div class="wk-detail-layout">
                    @for ($i = 0; $i < 2; $i++) <div class="wk-panel glass sk-stack"><i class="sk-heading"></i><i class="sk-line"></i><i class="sk-summary"></i><i class="sk-message"></i></div> @endfor
                </div>
            @endif
        </div>
    @endif
</div>
