
import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter } from 'k6/metrics';

// Configuration
const BASE_URL = __ENV.BASE_URL || 'http://localhost:8080/';
const REQUEST_PATH = __ENV.REQUEST_PATH || 'up';

const VUS = Number(__ENV.VUS || 500);
const ITERATIONS = Number(__ENV.ITERATIONS || 5);
const SLEEP_SECONDS = Number(__ENV.SLEEP_SECONDS || 15);

const EXPECTED_REQUESTS = VUS * ITERATIONS;

// Counters
const app1 = new Counter('requests_app1');
const app2 = new Counter('requests_app2');
const app3 = new Counter('requests_app3');

const unknown = new Counter('requests_unknown');
const failed = new Counter('failed_requests');

const statusCodes = {
  '0': new Counter('status_0'),
  '200': new Counter('status_200'),
  '301': new Counter('status_301'),
  '302': new Counter('status_302'),
  '403': new Counter('status_403'),
  '404': new Counter('status_404'),
  '429': new Counter('status_429'),
  '500': new Counter('status_500'),
  '502': new Counter('status_502'),
  '503': new Counter('status_503'),
  '504': new Counter('status_504'),
};

// k6 configuration
export const options = {
  scenarios: {
    simultaneous_requests: {
      executor: 'per-vu-iterations',
      vus: VUS,
      iterations: ITERATIONS,
      maxDuration: '15m',
    },
  },

  summaryTrendStats: [
    'avg',
    'med',
    'p(90)',
    'p(95)',
    'p(99)',
    'max',
  ],
};

// Docker container IPs
const servers = {
  '172.18.0.4': 'app1',
  '172.18.0.9': 'app2',
  '172.18.0.8': 'app3',
};

export default function () {

  // Send request
  const res = http.get(`${BASE_URL}${REQUEST_PATH}`, {
    redirects: 0,
    tags: {
      endpoint: 'load_balancing',
    },
  });

  // Read Nginx upstream header
  const upstreamHeader = Object.entries(res.headers)
    .find(([key]) => key.toLowerCase() === 'x-upstream-addr');

  const upstream = upstreamHeader
    ? upstreamHeader[1]
    : '';

  // Nginx may try multiple upstreams.
  // The last address is the final attempted/selected upstream.
  const upstreamAttempts = upstream
    .split(',')
    .map(address => address.trim())
    .filter(Boolean);

  const finalUpstream = upstreamAttempts.length
    ? upstreamAttempts[upstreamAttempts.length - 1]
    : '';

  // Count the HTTP status
  const status = String(res.status);

  if (statusCodes[status]) {
    statusCodes[status].add(1);
  }

  const httpSuccess = res.status === 200;
  const headerExists = finalUpstream !== '';

  // Count only successfully served requests
  let matched = false;

  if (httpSuccess && headerExists) {

    for (const [ip, name] of Object.entries(servers)) {

      if (finalUpstream.includes(ip)) {

        if (name === 'app1') app1.add(1);
        if (name === 'app2') app2.add(1);
        if (name === 'app3') app3.add(1);

        matched = true;
        break;
      }
    }
  }

  if (!matched) {
    unknown.add(1);
  }

  // Count failed requests
  if (!httpSuccess || !headerExists || !matched) {
    failed.add(1);

    console.log(JSON.stringify({
      status: res.status,
      upstream: upstream,
      error: res.error || '',
      error_code: res.error_code || 0,
    }));
  }

  check(res, {
    'HTTP status is 200': () => httpSuccess,
    'Upstream header exists': () => headerExists,
  });

  // Wait between requests.
  // This sleep is NOT included in http_req_duration.
  if (__ITER < ITERATIONS - 1) {
    sleep(SLEEP_SECONDS);
  }
}

// Final report
export function handleSummary(data) {

  const count = (name) =>
    data.metrics[name]?.values?.count || 0;

  const percentage = (n) =>
    EXPECTED_REQUESTS
      ? ((n / EXPECTED_REQUESTS) * 100).toFixed(2)
      : '0.00';

  const statusResults = Object.keys(statusCodes)
    .map(code => `${code}: ${count(`status_${code}`)}`);

  const lines = [
    '',
    '========== LOAD BALANCING RESULTS ==========',
    `Expected requests: ${EXPECTED_REQUESTS}`,
    `VUs: ${VUS}`,
    `Iterations per VU: ${ITERATIONS}`,
    `Pause between requests: ${SLEEP_SECONDS}s`,
    '',
    `app1: ${count('requests_app1')} (${percentage(count('requests_app1'))}%)`,
    `app2: ${count('requests_app2')} (${percentage(count('requests_app2'))}%)`,
    `app3: ${count('requests_app3')} (${percentage(count('requests_app3'))}%)`,
    `Unknown: ${count('requests_unknown')}`,
    `Failed requests: ${count('failed_requests')}`,
    '',
    `HTTP requests: ${data.metrics.http_reqs?.values?.count || 0}`,
    `Average HTTP duration: ${data.metrics.http_req_duration?.values?.avg?.toFixed(2) || 0} ms`,
    `P95 HTTP duration: ${data.metrics.http_req_duration?.values['p(95)']?.toFixed(2) || 0} ms`,
    '============================================',
    '',
    'HTTP Status Breakdown:',
    ...statusResults,
    '',
  ];

  return {
    stdout: lines.join('\n'),
  };
}
