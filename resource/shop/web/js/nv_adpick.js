/* 광고구매 입력 부품 (PC): 펼침 목록·시간표·달력·지역 3단 선택 — 원래 입력칸 값은 그대로 두고 change 이벤트로 알림 */
(function () {
  var tr = function (x) { return typeof window.t === 'function' ? window.t(x) : x; };
  var ARW = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>';
  var CK = '<svg class="ck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function fire(el) { el.dispatchEvent(new Event('change', { bubbles: true })); }
  function closeAll(except) {
    [].forEach.call(document.querySelectorAll('.nv-dd.is-open'), function (d) { if (d !== except) d.classList.remove('is-open'); });
  }
  function shell(el, cls) {
    var dd = document.createElement('div');
    dd.className = 'nv-dd ' + cls;
    el.parentNode.insertBefore(dd, el);
    dd.appendChild(el);
    return dd;
  }
  function toggle(dd, open, onOpen) {
    closeAll(dd);
    var o = open === undefined ? !dd.classList.contains('is-open') : open;
    if (o && onOpen) onOpen();
    dd.classList.toggle('is-open', o);
  }

  // 공고·이력서 선택: 원래 select는 숨기고 펼침 목록으로
  function select(sel, opt) {
    opt = opt || {};
    var dd = shell(sel, 'is-sel');
    dd.insertAdjacentHTML('beforeend', '<button type="button" class="nv-dd-btn"></button><div class="nv-dd-pop"></div>');
    var btn = dd.querySelector('.nv-dd-btn'), pop = dd.querySelector('.nv-dd-pop');
    function paint() {
      var i = sel.selectedIndex, o = sel.options[i];
      btn.innerHTML = '<span class="tx' + (o && o.value === '' ? ' ph' : '') + '">' + esc(o ? o.text : '') + '</span>' + ARW;
      var items = [].filter.call(sel.options, function (op) { return op.value !== ''; });
      pop.innerHTML = '<p class="nv-dd-head">' + esc(opt.head ? opt.head(items.length) : '') + '</p>' +
        (items.length ? items.map(function (op) {
          var sub = opt.sub ? opt.sub(op.value) : '';
          return '<button type="button" class="nv-dd-opt' + (op.selected ? ' is-sel' : '') + '" data-v="' + esc(op.value) + '"><span class="tx"><b>' + esc(op.text) + '</b>' + (sub ? '<small>' + esc(sub) + '</small>' : '') + '</span>' + CK + '</button>';
        }).join('') : '<p class="nv-rg-none">' + esc(opt.empty || '') + '</p>');
      [].forEach.call(pop.querySelectorAll('[data-v]'), function (b) {
        b.onclick = function () { sel.value = b.getAttribute('data-v'); fire(sel); paint(); dd.classList.remove('is-open'); };
      });
    }
    btn.onclick = function (e) { e.stopPropagation(); toggle(dd, undefined, paint); };
    pop.onclick = function (e) { e.stopPropagation(); };
    sel.addEventListener('change', paint);
    paint();
    return { paint: paint };
  }

  // 시작 시간: 0~23시 시간표
  function hour(sel) {
    var dd = shell(sel, 'is-hour');
    dd.insertAdjacentHTML('beforeend', '<button type="button" class="nv-dd-btn"></button><div class="nv-dd-pop"></div>');
    var btn = dd.querySelector('.nv-dd-btn'), pop = dd.querySelector('.nv-dd-pop');
    function paint() {
      var o = sel.options[sel.selectedIndex];
      btn.innerHTML = '<span class="tx">' + esc(o ? o.text : '') + '</span>' + ARW;
      pop.innerHTML = '<p class="nv-dd-head">' + tr('시작 시간') + '</p><div class="nv-dd-hours">' + [].map.call(sel.options, function (op, k) {
        return '<button type="button" data-i="' + k + '" class="' + (k === sel.selectedIndex ? 'is-sel' : '') + '">' + esc(op.text) + '</button>';
      }).join('') + '</div>';
      [].forEach.call(pop.querySelectorAll('[data-i]'), function (b) {
        b.onclick = function () { sel.selectedIndex = +b.getAttribute('data-i'); fire(sel); paint(); dd.classList.remove('is-open'); };
      });
    }
    btn.onclick = function (e) { e.stopPropagation(); toggle(dd); };
    pop.onclick = function (e) { e.stopPropagation(); };
    sel.addEventListener('change', paint);
    paint();
  }

  // 시작일 달력: 오늘 이전은 막고 고른 날만 동그라미
  function date(inp) {
    var dd = shell(inp, 'is-date');
    inp.readOnly = true;
    dd.insertAdjacentHTML('beforeend', '<div class="nv-dd-pop"></div>');
    var pop = dd.querySelector('.nv-dd-pop'), T = new Date(), view = null;
    T.setHours(0, 0, 0, 0);
    function key(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
    function val() { var p = String(inp.value).split('-'), d = new Date(+p[0], (+p[1] || 1) - 1, +p[2] || 1); return isNaN(d.getTime()) ? new Date(T) : d; }
    if (val() < T) inp.value = key(T);
    var W = [tr('일'), tr('월'), tr('화'), tr('수'), tr('목'), tr('금'), tr('토')];
    function paint() {
      var sel = val(), first = new Date(view.getFullYear(), view.getMonth(), 1), start = new Date(first);
      start.setDate(1 - first.getDay());
      var h = '<div class="nv-cal-h"><button type="button" class="nv-cal-nav" data-m="-1" aria-label="' + tr('이전 달') + '">' + ARW + '</button><b>' + view.getFullYear() + '.' + ('0' + (view.getMonth() + 1)).slice(-2) + '</b><button type="button" class="nv-cal-nav r" data-m="1" aria-label="' + tr('다음 달') + '">' + ARW + '</button></div>';
      h += '<div class="nv-cal-g">' + W.map(function (w, i) { return '<span class="nv-cal-w' + (i === 0 ? ' sun' : i === 6 ? ' sat' : '') + '">' + w + '</span>'; }).join('');
      for (var i = 0; i < 42; i++) {
        var d = new Date(start); d.setDate(start.getDate() + i);
        var c = 'nv-cal-d';
        if (d.getMonth() !== view.getMonth()) c += ' out';
        if (d < T) c += ' off';
        if (d.getTime() === T.getTime()) c += ' today';
        if (d.getTime() === sel.getTime()) c += ' sel';
        if (d.getDay() === 0) c += ' sun';
        h += '<button type="button" class="' + c + '" data-k="' + key(d) + '"' + (d < T ? ' disabled' : '') + '>' + d.getDate() + '</button>';
      }
      pop.innerHTML = h + '</div>';
      [].forEach.call(pop.querySelectorAll('.nv-cal-nav'), function (b) {
        b.onclick = function () { view = new Date(view.getFullYear(), view.getMonth() + +b.getAttribute('data-m'), 1); paint(); };
      });
      [].forEach.call(pop.querySelectorAll('.nv-cal-d:not([disabled])'), function (b) {
        b.onclick = function () { inp.value = b.getAttribute('data-k'); fire(inp); dd.classList.remove('is-open'); };
      });
    }
    inp.addEventListener('click', function (e) {
      e.stopPropagation();
      toggle(dd, undefined, function () { var v = val(); view = new Date(v.getFullYear(), v.getMonth(), 1); paint(); });
    });
    pop.onclick = function (e) { e.stopPropagation(); };
  }

  // 지역 목록 (사이트 location_data, 한 번 받은 목록은 다시 받지 않음)
  var cache = {};
  function loc(params, done) {
    var k = JSON.stringify(params);
    if (cache[k]) { done(cache[k]); return; }
    jQuery.ajax({ url: params.search_keyword ? '/common_proc/get_location_search' : '/common_proc/get_location_data', type: 'post', data: params, dataType: 'json' })
      .done(function (r) { var list = (r && r.code === '00' && r.data) ? r.data : []; cache[k] = list; done(list); })
      .fail(function () { done([]); });
  }
  // 시·도 순서: 서울·경기·인천부터 (이름 앞부분으로 맞춤, 목록에 없는 이름은 뒤로)
  var SIDO_ORDER = ['서울', '경기', '인천', '강원', '대전', '세종', '충청남', '충남', '충청북', '충북', '부산', '울산', '경상남', '경남', '경상북', '경북', '대구', '전남광주', '광주', '전라남', '전남', '전북', '전라북', '제주'];
  function sidoRank(n) {
    for (var i = 0; i < SIDO_ORDER.length; i++) if (String(n).indexOf(SIDO_ORDER[i]) === 0) return i;
    return 99;
  }
  function short(v) { return typeof window.fRemoveBigAdrJS === 'function' ? window.fRemoveBigAdrJS(v) : v; }

  // 광고지역: 시·도 → 시·군·구 → 읍·면·동으로 고르거나 검색, 잠기면(점프업) 공고 지역 그대로
  function area(inp, opt) {
    opt = opt || {};
    var dd = shell(inp, 'is-area');
    inp.readOnly = true;
    inp.removeAttribute('onclick');
    dd.insertAdjacentHTML('beforeend', '<span class="nv-dd-arw">' + ARW + '</span><div class="nv-dd-pop"><div class="nv-rg-find"><input type="text" placeholder="' + tr('지역명 검색 예) 정왕동, 남동구') + '" autocomplete="off"></div><div class="nv-rg-def"></div><div class="nv-rg-body"></div></div>');
    var pop = dd.querySelector('.nv-dd-pop'), find = dd.querySelector('.nv-rg-find input'), body = dd.querySelector('.nv-rg-body'), defBox = dd.querySelector('.nv-rg-def');
    var vs = '', vg = '', seq = 0;
    function pick(v) { inp.value = v; fire(inp); dd.classList.remove('is-open'); }
    function li(label, attr, on) { return '<button type="button" class="nv-rg-i' + (on ? ' on' : '') + '" ' + attr + '>' + esc(label) + '</button>'; }
    function paintDef() {
      var def = inp.getAttribute('data-def') || '';
      defBox.style.display = def ? '' : 'none';
      defBox.innerHTML = '<span>' + tr('공고 지역') + '</span><b>' + esc(def) + '</b>' + (inp.value === def ? '<em>' + tr('선택됨') + '</em>' : '<button type="button">' + tr('기본으로') + '</button>');
      var rs = defBox.querySelector('button');
      if (rs) rs.onclick = function () { pick(def); };
    }
    function cols() {
      var my = ++seq;
      var html = function (c1, c2, c3) {
        return '<div class="nv-rg-cols"><div><p class="nv-dd-head">' + tr('시·도') + '</p><div class="nv-rg-c">' + c1 + '</div></div><div><p class="nv-dd-head">' + tr('시·군·구') + '</p><div class="nv-rg-c">' + c2 + '</div></div><div><p class="nv-dd-head">' + tr('읍·면·동') + '</p><div class="nv-rg-c">' + c3 + '</div></div></div>';
      };
      loc({ step: 1 }, function (sidos) {
        if (my !== seq) return;
        sidos = sidos.slice().sort(function (x, y) { return sidoRank(x.sido_name) - sidoRank(y.sido_name); });
        var c1 = sidos.map(function (r) { return li(r.sido_name, 'data-s="' + esc(r.sido_name) + '"', r.sido_name === vs); }).join('');
        var hint = function (t) { return '<p class="nv-rg-none sm">' + t + '</p>'; };
        if (!vs) { body.innerHTML = html(c1, '', hint(tr('시·도를 고르세요'))); bind(); return; }
        loc({ step: 2, sido_name: vs }, function (gus) {
          if (my !== seq) return;
          gus = gus.filter(function (r) { return r.gugun_name; });
          var c2 = gus.length ? gus.map(function (r) { return li(r.gugun_name, 'data-g="' + esc(r.gugun_name) + '"', r.gugun_name === vg); }).join('') : li(vs + ' ' + tr('전체'), 'data-v="' + esc(vs) + '"', false);
          if (!vg) { body.innerHTML = html(c1, c2, hint(gus.length ? tr('시·군·구를 고르세요') : '')); bind(); return; }
          loc({ step: 3, sido_name: vs, gugun_name: vg }, function (dongs) {
            if (my !== seq) return;
            var c3 = dongs.map(function (r) { var v = short(vs + ' ' + vg + ' ' + r.b_dong_name); return li(r.b_dong_name, 'data-v="' + esc(v) + '"', v === inp.value); }).join('') || hint(tr('읍·면·동이 없어요'));
            body.innerHTML = html(c1, c2, c3);
            bind();
          });
        });
      });
    }
    function search(w) {
      var my = ++seq;
      loc({ search_keyword: w }, function (rows) {
        if (my !== seq) return;
        rows = rows.filter(function (r) { return +r.step >= 2; });
        body.innerHTML = '<div class="nv-rg-res"><p class="nv-dd-head">' + tr('검색 결과') + ' ' + rows.length + '</p>' +
          (rows.length ? rows.slice(0, 60).map(function (r) { var v = short(r.search_b_dong); return li(v, 'data-v="' + esc(v) + '"', v === inp.value); }).join('') : '<p class="nv-rg-none">' + tr('찾는 지역이 없어요.') + '</p>') + '</div>';
        bind();
      });
    }
    function bind() {
      [].forEach.call(body.querySelectorAll('[data-s]'), function (b) { b.onclick = function () { vs = b.getAttribute('data-s'); vg = ''; cols(); }; });
      [].forEach.call(body.querySelectorAll('[data-g]'), function (b) { b.onclick = function () { vg = b.getAttribute('data-g'); cols(); }; });
      [].forEach.call(body.querySelectorAll('[data-v]'), function (b) { b.onclick = function () { pick(b.getAttribute('data-v')); }; });
      [].forEach.call(body.querySelectorAll('.nv-rg-c .on'), function (e) { var c = e.parentNode; c.scrollTop = Math.max(0, e.offsetTop - c.offsetTop - 80); });
    }
    var timer = null;
    find.oninput = function () {
      clearTimeout(timer);
      var w = find.value.trim();
      timer = setTimeout(function () { if (w) search(w); else cols(); }, 250);
    };
    inp.addEventListener('click', function (e) {
      e.stopPropagation();
      if (dd.classList.contains('is-lock')) return;
      toggle(dd, undefined, function () { find.value = ''; paintDef(); cols(); });
    });
    pop.onclick = function (e) { e.stopPropagation(); };
    return {
      lock: function (on) { dd.classList.toggle('is-lock', !!on); if (on) dd.classList.remove('is-open'); },
      setDefault: function (v) { inp.setAttribute('data-def', v || ''); }
    };
  }

  document.addEventListener('click', function () { closeAll(null); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(null); });

  window.NvAdPick = { select: select, hour: hour, date: date, area: area };
})();
