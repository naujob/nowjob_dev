/* 광고구매 노출위치 미리보기: 상품별로 새 UI 화면을 작게 그려 내 공고·이력서 자리를 표시 */
(function () {
  var tr = function (x) { return typeof window.t === 'function' ? window.t(x) : x; };
  var IMG = '/resource/uploads/admin/';
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  var JOBS = [
    { img: 'ed08aa95d47195495debf3f15dc8db5b.jpeg', t: 'PCB 검사 생산직 주간 정규직', m: '경기 화성시 · 무관 · 20~50대', b: '', w: '주간', p: '월급', amt: '2,600,000원' },
    { img: '28be9c187db124c80c6d08c93905fc93.jpeg', t: '물류센터 피킹 상하차 단기', m: '인천 서구 · 무관 · 20~40대', b: 'c2', w: '주간 · 야간', p: '일급', amt: '135,000원' },
    { img: '1c84783b749ac77ee6caba039393a79a.jpg', t: '식품공장 포장 2교대 모집', m: '경기 안산시 · 무관 · 20~60대', b: 'c3', w: '2교대', p: '시급', amt: '12,000원' },
    { img: '6a383ba67dceba1ac7885f2f3b015118.jpeg', t: '자동차 부품 조립 야간', m: '충남 아산시 · 무관 · 20~50대', b: '', w: '야간', p: '월급', amt: '3,100,000원' }
  ];
  var PEOPLE = [
    { t: '생산직 주간 희망', m: '외국인 · 30대', a: '경기 시흥시', b: '', p: '월급' },
    { t: '물류 상하차 가능', m: '외국인 · 20대', a: '인천 서구', b: 'c2', p: '일급' },
    { t: '식품 포장 경력 3년', m: '내국인 · 40대', a: '경기 안산시', b: 'c3', p: '시급' },
    { t: '용접 자격증 보유', m: '외국인 · 30대', a: '충남 아산시', b: '', p: '월급' }
  ];
  var BADGE = { '': '생산', c2: '물류', c3: '식당' };
  function badge(b) { return '<span class="pv-badge ' + b + '">' + BADGE[b] + '</span>'; }
  function top(on) {
    return '<div class="pv-top"><span class="pv-logo">NOW <b>JOB</b></span><span class="pv-menu"><span class="' + (on === 'job' ? 'on' : '') + '">' + tr('채용정보') + '</span><span class="' + (on === 'hr' ? 'on' : '') + '">' + tr('인재정보') + '</span><span>' + tr('이벤트') + '</span></span></div>';
  }
  function pin(text, side) { return '<span class="pv-pin" style="' + side + ':0;top:-30px">' + text + '</span>'; }
  function sec(b, s) { return '<div class="pv-sec"><b>' + b + '</b><span>' + (s || '') + '</span></div>'; }
  function jobRow(o, me) {
    return '<div class="pv-row' + (me ? ' pv-me' : '') + '"><span class="pv-ph" style="background-image:url(' + IMG + o.img + ')"></span><div class="mn">' + badge(o.b) + '<p class="t">' + esc(o.t) + '</p><p class="m">' + esc(o.m) + '</p></div>' +
      '<div class="md">' + o.w + '</div><div class="p"><span>' + o.p + '</span><b>' + o.amt + '</b></div></div>';
  }
  function jobCards(list, meFirst) {
    return list.map(function (o, i) {
      return '<div' + (meFirst && i === 0 ? ' class="pv-me"' : '') + ' style="background-image:linear-gradient(180deg,rgba(15,90,69,0) 10%,rgba(15,90,69,.85) 55%,#146B53 100%),url(' + IMG + o.img + ')">' + badge(o.b) + '<p class="t">' + esc(o.t) + '</p><p class="m">' + esc(o.m.split(' · ')[0]) + '</p><p class="p">' + o.amt + '</p></div>';
    }).join('');
  }
  function personRow(q, me) {
    return '<div class="pv-row' + (me ? ' pv-me' : '') + '"><span class="pv-ph pv-av"></span><div class="mn">' + badge(q.b) + '<p class="t">' + esc(q.t) + '</p><p class="m">' + esc(q.m + ' · ' + q.a) + '</p></div>' +
      '<div class="md">' + tr('월~금') + '</div><div class="p"><span>' + q.p + '</span></div></div>';
  }
  function personCards(list, meFirst) {
    return list.map(function (q, i) {
      return '<div' + (meFirst && i === 0 ? ' class="pv-me"' : '') + '><span class="av"></span>' + badge(q.b) + '<p class="t">' + esc(q.t) + '</p><p class="m">' + esc(q.m) + '</p><span class="pt">' + q.p + '</span></div>';
    }).join('');
  }

  // opt: { code, title(내 공고·이력서 이름), area }
  function html(opt) {
    var c = opt.code, mineT = opt.title || '', area = opt.area || '';
    if (c === 'C001' || c === 'C002' || c === 'C003' || c === 'C004') {
      var mine = { img: '26a3c7ed1f6de3051edc15f11970b319.png', t: mineT || tr('내 채용공고'), m: (area || tr('공고 지역')) + ' · 무관 · 20~50대', b: '', w: '주간', p: '월급', amt: '2,800,000원' };
      if (c === 'C001') {
        return top('job') + '<div class="pv-body">' + sec(tr('추천공고'), tr('채용정보 맨 위')) +
          '<div class="pv-wrap">' + pin(tr('내 공고가 여기에 보여요'), 'left') + '<div class="pv-rv">' + jobCards([mine].concat(JOBS.slice(0, 3)), true) + '</div></div>' +
          '<div style="margin-top:18px">' + sec(tr('채용정보'), tr('최신순')) + '</div><div class="pv-list pv-fade">' + JOBS.slice(0, 2).map(function (o) { return jobRow(o); }).join('') + '</div></div>';
      }
      if (c === 'C002' || c === 'C003') {
        return top('job') + '<div class="pv-body">' + sec(tr('채용정보'), tr('최신순')) +
          '<div class="pv-wrap">' + pin((c === 'C002' ? tr('4시간') : tr('8시간')) + tr('마다 목록 맨 위로 올라가요'), 'right') + '<div class="pv-list">' + jobRow(mine, true) +
          '<div class="pv-list pv-fade">' + JOBS.map(function (o) { return jobRow(o); }).join('') + '</div></div></div></div>';
      }
      return top('') + '<div class="pv-body">' + sec(tr('추천공고'), tr('홈 화면')) + '<div class="pv-rv pv-fade">' + jobCards(JOBS, false) + '</div>' +
        '<div style="margin-top:18px">' + sec(tr('지금뜨는 업체'), '') + '</div><div class="pv-wrap">' + pin(tr('우리 회사가 여기에 보여요'), 'left') + '<div class="pv-cp">' +
        [{ t: tr('우리 회사'), m: tr('채용 중인 회사'), me: 1, c: '#1B9D7D' }, { t: '한빛오토텍', m: '자동차 부품 제조', c: '#2F5BD3' }, { t: '그린팜푸드', m: '식품 포장 전문', c: '#E07B00' }].map(function (q) {
          return '<div class="' + (q.me ? 'pv-me' : 'pv-fade') + '"><span class="lg" style="background:' + q.c + '"></span><div><p class="t">' + esc(q.t) + '</p><p class="m">' + esc(q.m) + '</p><span class="ch">' + tr('채용 중') + '</span></div></div>';
        }).join('') + '</div></div></div>';
    }
    var me = { t: mineT || tr('내 이력서'), m: tr('내 정보'), a: area || tr('희망 지역'), b: '', p: '월급' };
    if (c === 'M001') {
      return top('hr') + '<div class="pv-body">' + sec(tr('추천인재'), tr('인재정보 맨 위')) +
        '<div class="pv-wrap">' + pin(tr('내 이력서가 여기에 보여요'), 'left') + '<div class="pv-pp">' + personCards([me].concat(PEOPLE.slice(0, 3)), true) + '</div></div>' +
        '<div style="margin-top:18px">' + sec(tr('인재정보'), tr('최신순')) + '</div><div class="pv-list pv-fade">' + PEOPLE.slice(0, 2).map(function (q) { return personRow(q); }).join('') + '</div></div>';
    }
    return top('hr') + '<div class="pv-body">' + sec(tr('인재정보'), tr('최신순')) +
      '<div class="pv-wrap">' + pin((c === 'M002' ? tr('4시간') : tr('8시간')) + tr('마다 목록 맨 위로 올라가요'), 'right') + '<div class="pv-list">' + personRow(me, true) +
      '<div class="pv-list pv-fade">' + PEOPLE.map(function (q) { return personRow(q); }).join('') + '</div></div></div></div>';
  }

  function render(box, opt) { box.innerHTML = '<div class="pv">' + html(opt) + '</div>'; }
  window.NvAdPrev = { render: render };
})();
