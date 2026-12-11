import http from 'k6/http';
import {check, sleep, fail} from 'k6';
import exec from 'k6/execution';
import {Counter, Trend} from 'k6/metrics';

const base = (__ENV.BASE_URL || 'http://localhost:8080').replace(/\/$/, '');
const users = JSON.parse(__ENV.TEST_USERS_JSON || '[]');
const target = Number(__ENV.TEST_VUS || 100);
if (!Number.isInteger(target) || target < 1 || users.length < target || new Set(users.map(user => user.email)).size < target) {
    throw new Error('Siapkan satu akun uji terverifikasi yang unik untuk setiap VU.');
}

export const options = {
    noCookiesReset: true,
    summaryTrendStats: ['avg', 'min', 'med', 'max', 'p(90)', 'p(95)', 'p(99)'],
    scenarios: {
        dashboard: {
            executor: 'ramping-vus',
            startVUs: 0,
            stages: [
                {duration: `${target * 3}s`, target},
                {duration: __ENV.HOLD_DURATION || '90s', target},
                {duration: '15s', target: 0},
            ],
        },
    },
    thresholds: {
        http_req_failed: ['rate<0.02'],
        'http_req_duration{phase:dashboard}': ['p(95)<1500'],
        checks: ['rate>0.98'],
    },
};
const headers = {Accept: 'application/json', Origin: base, Referer: base + '/app'};
const fullCapacityReads = new Counter('full_capacity_dashboard_reads');
const fullCapacityDuration = new Trend('full_capacity_dashboard_duration', true);
const dashboardReads = [
    {path: '/api/user', time: new Trend('profile_duration', true)},
    {path: '/api/projects?per_page=12', time: new Trend('projects_duration', true)},
    {path: '/api/people', time: new Trend('people_duration', true)},
    {path: '/api/notifications', time: new Trend('notifications_duration', true)},
    {path: '/api/portfolio', time: new Trend('portfolio_duration', true)},
];
let authenticated = false;
function login(user) {
    const cookie = http.get(base + '/sanctum/csrf-cookie');
    const xsrf = cookie.cookies['XSRF-TOKEN']?.[0]?.value;
    if (!xsrf) exec.test.abort('Cookie CSRF belum diterima. Periksa konfigurasi sesi.');
    const result = http.post(base + '/login', JSON.stringify(user), {
        headers: {...headers, 'Content-Type': 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(xsrf)},
        tags: {phase: 'login'},
    });
    if (!check(result, {'login berhasil': response => response.status === 200})) {
        if (result.status === 429) sleep(60);
        else exec.test.abort('Login akun uji gagal dengan HTTP ' + result.status);
        fail('Batas permintaan login tercapai.');
    }
    authenticated = true;
}

export default function () {
    if (!authenticated) login(users[__VU - 1]);
    for (const {path, time} of dashboardReads) {
        const startedAtCapacity = exec.instance.vusActive === target;
        const response = http.get(base + path, {headers, tags: {phase: 'dashboard', route: path}});
        time.add(response.timings.duration);
        if (startedAtCapacity && exec.instance.vusActive === target) {
            fullCapacityReads.add(1);
            fullCapacityDuration.add(response.timings.duration);
        }
        check(response, {[path + ' berhasil']: reply => reply.status === 200});
    }
    sleep(5);
}
