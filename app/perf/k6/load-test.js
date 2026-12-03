
import http from 'k6/http';
import { check, sleep } from 'k6';
import { Trend, Counter } from 'k6/metrics';

const BASE =  'http://localhost:8080';
const LABEL = __ENV.LABEL || 'run';
const USERS = parseInt(__ENV.USERS || '50');
const USE_ETAG = (__ENV.USE_ETAG || '0') === '1';
const FIRST_USER = parseInt(__ENV.FIRST_USER || '1');
const PASSWORD = __ENV.PASSWORD || 'Perf@2026pass';

const API = `${BASE}/api`;
const names = ['catalog', 'categories', 'category_products', 'product_show', 'my_orders', 'user_data'];


const trends = {};
names.forEach((n) => (trends[n] = new Trend(`t_${n}`, true)));
const notModified = new Counter('responses_304');
const fullBodies = new Counter('responses_200');
const failed = new Counter('failed_checks');

export const options = {
  scenarios: {
    mixed_traffic: {
      executor: 'constant-vus',
      vus: parseInt(__ENV.VUS || '50'),
      duration: __ENV.DURATION || '60s',
    },
  },

  thresholds: Object.assign(
    {
      http_req_failed: ['rate<0.01'],
      http_req_duration: ['p(50)<1000000', 'p(95)<1000000', 'p(99)<1000000'],
    },
    ...names.map((n) => ({ [`t_${n}`]: ['p(50)<1000000', 'p(95)<1000000', 'p(99)<1000000'] }))
  ),
  summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'p(99)', 'max'],
};


export function setup() {
  const tokens = [];
  for (let i = 0; i < USERS; i++) {
    const n = FIRST_USER + i;
    const mobile = `+96393${String(n).padStart(7, '0')}`;
    const res = http.post(`${API}/auth/login`, JSON.stringify({ mobile, password: PASSWORD }), {
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    });
    const body = res.status === 200 ? res.json() : null;
    const token = body && body.data && (body.data.token || (body.data.data && body.data.data.token));
    if (!token) {
      throw new Error(`login failed for ${mobile}: HTTP ${res.status} ${String(res.body).slice(0, 200)}`);
    }
    tokens.push(token);
  }
  // Categories that exist, so we ask for real ids.
  const first = http.get(`${API}/users/products/categories`, { headers: auth(tokens[0]) });
  const cats = (first.json() || {}).data || [];
  const categoryIds = cats.map((c) => c.id).filter((x) => x !== undefined);
  // Product ids: take them from the catalog.
  const idx = http.get(`${API}/users/products`, { headers: auth(tokens[0]) });
  const productIds = [];
  ((idx.json() || {}).data || []).forEach((c) => (c.products || []).forEach((p) => productIds.push(p.id)));
  return { tokens, categoryIds: categoryIds.length ? categoryIds : [1], productIds: productIds.length ? productIds : [1] };
}

function auth(token) {
  return { Authorization: `Bearer ${token}`, Accept: 'application/json' };
}

// ETag memory: one per virtual user and URL.
const etags = {};

function get(name, url, token) {
  const headers = auth(token);
  if (USE_ETAG && etags[url]) headers['If-None-Match'] = etags[url];

  const res = http.get(url, { headers, tags: { endpoint: name } });
  trends[name].add(res.timings.duration);

  if (res.status === 304) {
    notModified.add(1);
    // 304 must have an empty body: that is the whole point of ETag.
    if (!check(res, { [`${name} 304 has no body`]: (r) => !r.body || r.body.length === 0 })) failed.add(1);
  } else {
    fullBodies.add(1);
    if (!check(res, { [`${name} status 200`]: (r) => r.status === 200 })) failed.add(1);
    const tag = res.headers['Etag'] || res.headers['ETag'];
    if (USE_ETAG && tag) etags[url] = tag;
  }
  return res;
}

function pick(list) {
  return list[Math.floor(Math.random() * list.length)];
}

export default function (data) {
  const token = data.tokens[(__VU - 1) % data.tokens.length];

  // Typical app session. The weights are an assumption (a browsing-heavy shop):
  // most traffic is the catalog, a smaller part is the user's own data.
  const r = Math.random();
  if (r < 0.25) {
    get('catalog', `${API}/users/products`, token);
  } else if (r < 0.40) {
    get('categories', `${API}/users/products/categories`, token);
  } else if (r < 0.60) {
    get('category_products', `${API}/users/products/products-by-category/${pick(data.categoryIds)}`, token);
  } else if (r < 0.75) {
    get('product_show', `${API}/users/products/${pick(data.productIds)}`, token);
  } else if (r < 0.90) {
    get('my_orders', `${API}/users/orders`, token);
  } else {
    get('user_data', `${API}/users/user-data`, token);
  }
  sleep(0.05 + Math.random() * 0.1); // think time
}

// Print a table of p50/p95/p99 and save it, so before/after can be compared.
export function handleSummary(data) {
  const row = (label, m) => {
    const v = (m && m.values) || {};
    const f = (x) => (x === undefined ? '    -' : x.toFixed(1).padStart(8));
    return `${label.padEnd(20)}${f(v.med)}${f(v['p(95)'])}${f(v['p(99)'])}${f(v.avg)}`;
  };
  const lines = [];
  lines.push(`\n=== ${LABEL}  (VUs=${__ENV.VUS || 50}, users=${USERS}, ETag=${USE_ETAG ? 'on' : 'off'}) ===`);
  lines.push('endpoint (ms)           p50     p95     p99     avg');
  lines.push(row('ALL REQUESTS', data.metrics['http_req_duration']));
  names.forEach((n) => lines.push(row(n, data.metrics[`t_${n}`])));
  const g = (k) => (data.metrics[k] ? data.metrics[k].values : {});
  lines.push(`requests/s: ${(g('http_reqs').rate || 0).toFixed(1)}   total: ${g('http_reqs').count}`);
  lines.push(`failed requests: ${((g('http_req_failed').rate || 0) * 100).toFixed(2)} %`);
  lines.push(`200 with body: ${g('responses_200').count || 0}   304 empty: ${g('responses_304').count || 0}`);
  lines.push(`data received: ${((g('data_received').count || 0) / 1024 / 1024).toFixed(1)} MB`);
  const text = lines.join('\n') + '\n';
  return {
    stdout: text,
    [`perf/results/${LABEL}.txt`]: text,
    [`perf/results/${LABEL}.json`]: JSON.stringify(data, null, 2),
  };
}
