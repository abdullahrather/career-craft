// Signed-in people browsing the app at the same time. Each virtual user signs in once with
// its own load-test account (php artisan careercraft:load-test-users), then opens the main
// pages in turn with a second's pause between them, as a person would.
//
//   docker compose run --rm k6 run /scripts/browse.js
//   docker compose run --rm -e USERS=40 k6 run /scripts/browse.js
import http from 'k6/http';
import { check, sleep } from 'k6';
import exec from 'k6/execution';

const BASE = __ENV.BASE_URL || 'http://app:8000';
const USERS = parseInt(__ENV.USERS || '20', 10);
const PAGES = ['/dashboard', '/applications', '/resumes', '/jobs', '/discover', '/insights', '/profile', '/settings'];

export const options = {
    // Each virtual user stays signed in across its rounds (k6 clears cookies by default).
    noCookiesReset: true,
    scenarios: {
        browse: {
            executor: 'ramping-vus',
            stages: [
                { duration: '30s', target: USERS },
                { duration: '1m', target: USERS },
                { duration: '15s', target: 0 },
            ],
        },
    },
    // The run fails when more than 1% of requests fail or pages get slow.
    thresholds: {
        http_req_failed: ['rate<0.01'],
        'http_req_duration{kind:page}': ['p(95)<1500'],
        checks: ['rate>0.99'],
    },
};

let signedIn = false;

/** The path of a URL, such as /dashboard. */
const path = (url) => url.replace(/^https?:\/\/[^/]+/, '').split('?')[0];

function signIn() {
    const form = http.get(`${BASE}/login`, { tags: { kind: 'sign-in' } });
    const token = form.html().find('input[name=_token]').attr('value');
    const res = http.post(`${BASE}/login`, { _token: token, email: `load-${__VU}@careercraft.test`, password: 'load-test-password' }, { tags: { kind: 'sign-in' } });
    if (!check(res, { 'signed in': (r) => r.status === 200 && path(r.url) === '/dashboard' })) {
        exec.test.abort(`load-${__VU}@careercraft.test couldn't sign in (status ${res.status}). Run php artisan careercraft:load-test-users ${USERS} first.`);
    }
    signedIn = true;
}

export default function () {
    if (!signedIn) {
        signIn();
    }
    for (const page of PAGES) {
        const res = http.get(`${BASE}${page}`, { tags: { kind: 'page', name: page } });
        check(res, { 'page loads': (r) => r.status === 200 && path(r.url) === page });
        sleep(1);
    }
}
