// location-geo.js 테스트 — 가짜 jQuery로 $.ajax 호출 옵션을 잡아 확인한다
// 실행: node tools/location_bcode/tests/location-geo.test.js
const fs = require('fs');
const vm = require('vm');
const assert = require('assert');
const path = require('path');

const src = fs.readFileSync(path.join(__dirname, '../../../resource/shop/common/js/location-geo.js'), 'utf8');

function run(ajaxImpl) {
  const calls = [];
  const $ = { ajax: function (opts) { calls.push(opts); if (ajaxImpl) ajaxImpl(opts); } };
  const window = { jQuery: $ };
  const ctx = { window: window, console: console, Array: Array };
  vm.runInNewContext(src, ctx);
  return { window: window, calls: calls };
}

// 1) 배열 파라미터는 addrs[]=a&addrs[]=b 꼴로 가야 PHP가 배열로 받는다 → traditional 옵션을 켜면 안 된다
{
  const r = run();
  let got;
  r.window.fetchLocationGeo(['서울특별시 강남구 역삼동', '인천광역시 검단구 당하동'], function (m) { got = m; });
  assert.strictEqual(r.calls.length, 1, 'ajax called once');
  assert.ok(!r.calls[0].traditional, 'traditional must not be true (PHP would receive only the last value)');
  assert.deepStrictEqual(r.calls[0].data.addrs, ['서울특별시 강남구 역삼동', '인천광역시 검단구 당하동']);
  assert.strictEqual(r.calls[0].timeout, 5000);
}

// 2) 성공 응답은 data를 그대로, 코드가 "00"이 아니면 null
{
  const r = run(function (o) { o.success({ code: '00', data: { a: { bcode: '1', lat: 1, lng: 2, step: 3 } } }); });
  let got;
  r.window.fetchLocationGeo(['a'], function (m) { got = m; });
  assert.deepStrictEqual(got, { a: { bcode: '1', lat: 1, lng: 2, step: 3 } });
}
{
  const r = run(function (o) { o.success({ code: '99', data: null }); });
  let got = 'unset';
  r.window.fetchLocationGeo(['a'], function (m) { got = m; });
  assert.strictEqual(got, null);
}

// 3) 요청 실패 → null, 빈 입력·문자열 입력 → null (ajax 호출 없음)
{
  const r = run(function (o) { o.error(); });
  let got = 'unset';
  r.window.fetchLocationGeo(['a'], function (m) { got = m; });
  assert.strictEqual(got, null);
}
{
  const r = run();
  let got = 'unset';
  r.window.fetchLocationGeo('x', function (m) { got = m; });
  assert.strictEqual(got, null);
  assert.strictEqual(r.calls.length, 0);
}

console.log('OK');
