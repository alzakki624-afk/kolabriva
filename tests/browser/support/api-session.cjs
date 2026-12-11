const assert = require('node:assert/strict');
const {request} = require('playwright-core');

async function loginApi(base, account) {
    const session = await request.newContext({
        baseURL:base,
        extraHTTPHeaders:{Origin:base, Referer:base + '/app', Accept:'application/json'},
    });
    async function call(method, url, data) {
        const csrf = (await session.storageState()).cookies.find(cookie => cookie.name === 'XSRF-TOKEN');
        return session.fetch(url,{method,data,headers:csrf ? {'X-XSRF-TOKEN':decodeURIComponent(csrf.value)} : {}});
    }
    await session.get('/sanctum/csrf-cookie');
    assert.equal((await call('POST','/login',account)).status(),200);
    return {session,call};
}

module.exports = { loginApi };
