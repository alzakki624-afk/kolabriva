import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE_URL = __ENV.BASE_URL || 'http://localhost:8080';
const HEALTH_PATH = __ENV.HEALTH_PATH || '/up';

export const options = {
  summaryTrendStats: ['avg', 'min', 'med', 'max', 'p(90)', 'p(95)', 'p(99)'],
  scenarios: {
    public_browse: {
      executor: 'ramping-vus',
      startVUs: 1,
      stages: [
        { duration: '30s', target: 25 },
        { duration: '60s', target: 100 },
        { duration: '30s', target: 0 },
      ],
      gracefulRampDown: '10s',
    },
  },
  thresholds: {
    http_req_failed: ['rate<0.02'],
    http_req_duration: ['p(95)<1500'],
    checks: ['rate>0.98'],
  },
};

export default function () {
  const landing = http.get(`${BASE_URL}/`, { tags: { route: 'landing' } });
  check(landing, { 'landing renders Kolabriva': (r) => r.status === 200 && r.body.includes('class="pub-landing"') });

  const health = http.get(`${BASE_URL}${HEALTH_PATH}`, { tags: { route: 'health' } });
  check(health, { 'health responds 200': (r) => r.status === 200 });

  sleep(1);
}
