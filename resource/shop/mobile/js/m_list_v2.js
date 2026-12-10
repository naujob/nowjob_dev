/* 모바일 채용목록·인재목록 새 디자인 동작 (배너·추천 슬라이더·A.I 버튼·검색 조건 줄·상단 그림자) */
(function () {
  var pageType = document.getElementById('resumeStatusBanner') ? 'resume' : 'recruit';
  var NO_REGION = '지역을 선택해 주세요'; // '지역 미선택' 판단에 쓰는 값이라 번역하지 않는다

  // 화면 문구 번역 (i18n-core.js 의 window.t 사용, 없으면 원문 그대로)
  function tr(s) {
    return (typeof window.t === 'function') ? window.t(s) : s;
  }

  function each(list, fn) {
    Array.prototype.forEach.call(list, fn);
  }

  // 끝에 붙인 첫 장 복제본에 닿으면 소리 없이 처음으로 되돌림
  function loopBack(track, count, step) {
    if (Math.round(track.scrollLeft / step()) < count) return;
    track.style.scrollSnapType = 'none';
    track.style.scrollBehavior = 'auto';
    track.scrollLeft = track.scrollLeft - count * step();
    setTimeout(function () {
      track.style.scrollSnapType = '';
      track.style.scrollBehavior = '';
    }, 40);
  }

  // 상단 배너: 10초마다 다음 장, 손가락으로 넘김, 마지막 다음은 첫 장
  function initBanner() {
    var box = document.querySelector('.main-visual .visual-slider');
    var track = box ? box.querySelector('.mvb-track') : null;
    if (!track) return;
    var slides = track.querySelectorAll('.mvb-slide');
    var count = slides.length;
    if (count < 2) return;

    var clone = slides[0].cloneNode(true);
    clone.setAttribute('aria-hidden', 'true');
    clone.setAttribute('tabindex', '-1');
    clone.setAttribute('data-loop-clone', 'true'); // 언어 전환(m_lang_switch.js)이 서버 HTML과 비교할 때 이 복제본은 뺀다
    track.appendChild(clone);

    var dots = box.querySelectorAll('.mvb-dots i');
    var timer = null;
    var hold = false;
    var settle = null;
    var step = function () { return track.clientWidth || 1; };
    var index = function () { return Math.round(track.scrollLeft / step()); };

    track.addEventListener('scroll', function () {
      var cur = index() % count;
      each(dots, function (d, i) { d.classList.toggle('on', i === cur); });
      clearTimeout(settle);
      settle = setTimeout(function () { loopBack(track, count, step); }, 140);
    }, { passive: true });

    function next() {
      if (hold || document.hidden) return;
      track.scrollTo({ left: (index() + 1) * step(), behavior: 'smooth' });
    }

    function play() {
      clearInterval(timer);
      if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      timer = setInterval(next, 10000);
    }

    track.addEventListener('touchstart', function () { hold = true; }, { passive: true });
    track.addEventListener('touchend', function () { hold = false; play(); }, { passive: true });
    play();
  }

  // 추천기업·추천인재: 한 장씩 넘김, 끝에서 처음으로 이어짐, 점 표시
  function initRecommendSliders() {
    each(document.querySelectorAll('.hot-list'), function (list) {
      var track = list.querySelector('.slider-wrap');
      if (!track) return;
      var slides = track.querySelectorAll('.keen-slider__slide');
      var count = slides.length;
      var dots = list.querySelectorAll('.slider-dots .dot');
      var settle = null;
      var step = function () { return (track.clientWidth || 1) + 12; };
      if (count < 2) return;

      var clone = slides[0].cloneNode(true);
      clone.setAttribute('aria-hidden', 'true');
      clone.setAttribute('data-loop-clone', 'true'); // 언어 전환(m_lang_switch.js)이 서버 HTML과 비교할 때 이 복제본은 뺀다
      track.appendChild(clone);

      track.addEventListener('scroll', function () {
        var k = Math.round(track.scrollLeft / step());
        var cur = k >= count ? 0 : k;
        each(dots, function (d, i) { d.classList.toggle('active', i === cur); });
        clearTimeout(settle);
        settle = setTimeout(function () { loopBack(track, count, step); }, 140);
      }, { passive: true });

      each(dots, function (d, i) {
        d.addEventListener('click', function (e) {
          e.stopPropagation();
          track.scrollTo({ left: i * step(), behavior: 'smooth' });
        });
      });
    });
  }

  // A.I 매칭 버튼: 새 매칭이 있으면 펼침, AI 칩을 누르면 접고 펼침, 글자를 누르면 기존 이동(광고 동의 확인 포함)
  function initAiButton() {
    var link = document.getElementById('aiMatchLink');
    if (!link) return;
    var menu = link.closest ? link.closest('.profile-menu') : null;
    var hasMatch = !!menu && menu.getAttribute('data-badge') === 'true';
    var back = null;

    if (hasMatch) {
      setTimeout(function () { link.classList.remove('is-collapsed'); }, 350);
    }

    function arm() {
      clearTimeout(back);
      if (!hasMatch && !link.classList.contains('is-collapsed')) {
        back = setTimeout(function () { link.classList.add('is-collapsed'); }, 10000);
      }
    }

    (menu || link).addEventListener('click', function (e) {
      if (!e.target.closest || !e.target.closest('#aiMatchLink .ai-chip')) return;
      e.preventDefault();
      e.stopPropagation();
      link.classList.toggle('is-collapsed');
      arm();
    }, true);
  }

  // 언어 전환 스위치 동작은 js/m_lang_switch.js 로 옮김 (모든 모바일 화면 공통)

  // 스크롤하면 고정 검색 바 아래 그림자
  function initHeadShadow() {
    var root = document.documentElement;
    function update() {
      var y = window.pageYOffset || (document.scrollingElement || root).scrollTop || 0;
      root.classList.toggle('mlv2-scrolled', y > 4);
    }
    window.addEventListener('scroll', update, { passive: true });
    update();
  }

  // 검색 조건 한 줄: 지역 칩 + 조건 칩(×) + 초기화
  function initSelRow() {
    var bar = document.querySelector('.search-option');
    var row = document.getElementById('selRow');
    if (!bar || !row) return;
    var tabList = document.getElementById('tab_list');
    var regionList = document.getElementById('selected-regions-list');
    var lastSig = null;
    var queued = false;

    function readRegions() {
      var regions = Array.isArray(window.selectedRegions) ? window.selectedRegions : [];
      regions = regions.filter(function (r) { return typeof r === 'string' && r.trim() !== '' && r !== NO_REGION; });
      if (!regions.length && regionList && regionList.getAttribute('data-has-regions') === 'true') {
        each(regionList.querySelectorAll('.region-tag'), function (tag) {
          var label = tag.querySelector('span') || tag;
          var text = label.textContent.replace('×', '').trim();
          if (text) regions.push(text);
        });
      }
      return regions;
    }

    function readConds() {
      var conds = [];
      if (!tabList) return conds;
      each(tabList.querySelectorAll('.filter-tag-item.on'), function (tag) {
        var key = tag.getAttribute('data-filter-key') || (typeof window.inferFilterKeyFromTag === 'function' ? window.inferFilterKeyFromTag(tag) : '');
        var label = tag.querySelector('.cate') || tag;
        // 조건 값(한국어, 검색에 쓰는 값)은 그대로 두고 화면에 보이는 글자만 항목별로 번역
        var text = label.textContent.trim().split(/\s*,\s*/).map(tr).join('·');
        if (key && text) conds.push({ key: key, text: text });
      });
      return conds;
    }

    function updateEnd() {
      row.classList.toggle('is-end', row.scrollLeft + row.clientWidth >= row.scrollWidth - 2);
    }

    function button(cls, text) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = cls;
      if (text) b.appendChild(document.createTextNode(text));
      return b;
    }

    function render() {
      queued = false;
      var regions = readRegions();
      var conds = readConds();
      var kw = window.searchKeyword || '';
      // 등록일 기간 칩 글자 (오늘 등록 / 최근 일주일 등록, 전체면 '')
      var period = typeof window.kwPeriodLabel === 'function' ? window.kwPeriodLabel() : '';
      var on = regions.length > 0 || conds.length > 0 || kw !== '' || period !== '';
      bar.classList.toggle('is-sel', on);
      bar.classList.toggle('has-cond', conds.length > 0 || kw !== '' || period !== '');

      // 화면 언어(I18N_LANG)도 넣어, 언어를 바꾸면 칩 글자를 새 언어로 다시 그린다
      var sig = JSON.stringify([regions, conds, kw, period, window.I18N_LANG || '']);
      if (sig === lastSig) return;
      lastSig = sig;
      row.innerHTML = '';
      if (!on) return;

      var area;
      if (regions.length) {
        area = button('sel-area', regions[0]);
        if (regions.length > 1) {
          var more = document.createElement('em');
          more.textContent = ' ' + tr('외') + ' ' + (regions.length - 1);
          area.appendChild(more);
        }
        var x = document.createElement('i');
        x.className = 'sel-x';
        x.setAttribute('aria-label', tr('지역 삭제'));
        area.appendChild(x);
        row.appendChild(area);
      }

      // 검색어 칩 (검색 팝업에서 넣은 검색어, 누르면 지운다)
      if (kw) {
        var kwChip = button('sel-cond', '"' + kw + '"');
        kwChip.setAttribute('data-key', 'text');
        kwChip.setAttribute('aria-label', kw + ' ' + tr('검색어 삭제'));
        kwChip.appendChild(document.createElement('i'));
        row.appendChild(kwChip);
      }

      // 등록일 기간 칩 (누르면 기간을 전체로 되돌린다)
      if (period) {
        var periodChip = button('sel-cond', tr(period));
        periodChip.setAttribute('data-key', 'reg');
        periodChip.setAttribute('aria-label', tr(period) + ' ' + tr('조건 삭제'));
        periodChip.appendChild(document.createElement('i'));
        row.appendChild(periodChip);
      }

      conds.forEach(function (c) {
        var chip = button('sel-cond', c.text);
        chip.setAttribute('data-key', c.key);
        chip.setAttribute('aria-label', c.text + ' ' + tr('조건 삭제'));
        chip.appendChild(document.createElement('i'));
        row.appendChild(chip);
      });

      row.appendChild(button('sel-reset', tr('초기화')));
      row.scrollLeft = 0;
      updateEnd();
    }

    // 검색어가 바뀌었을 때 화면 밖 코드(job_list·hr_list)가 칩 줄을 다시 그리게 한다
    window.refreshSelRow = schedule;

    function schedule() {
      if (queued) return;
      queued = true;
      setTimeout(render, 0);
    }

    function removeAllRegions() {
      var regions = Array.isArray(window.selectedRegions) ? window.selectedRegions.slice() : [];
      if (!regions.length || typeof window.removeSelectedRegion !== 'function') return;
      if (regions.length > 1) {
        var area = [];
        try {
          area = JSON.parse(window.searchAreaStr || '[]') || [];
        } catch (e) {
          area = [];
        }
        window.selectedRegions = regions.slice(0, 1);
        window.searchAreaStr = JSON.stringify(area.slice(0, 1));
        if (Array.isArray(window.search_addr)) window.search_addr = window.search_addr.slice(0, 1);
      }
      window.removeSelectedRegion(0);
    }

    function resetAll() {
      var reset = document.getElementById('btnReset');
      if (!reset) return;
      if (typeof window.clearJobKeyword === 'function') window.clearJobKeyword(false); // 초기화 시 검색어도 지운다 (목록은 아래 초기화가 다시 받음)
      if (typeof window.kwClearInput === 'function') window.kwClearInput(); // 검색 팝업 입력창에 직접 쓴 글자도 지운다
      if (typeof window.kwApplyPeriod === 'function') window.kwApplyPeriod('all', false); // 기간도 전체로 (목록은 아래 초기화가 다시 받음)
      reset.click();
      if (pageType === 'resume') {
        var search = document.getElementById('btnSearch');
        if (search) search.click();
      } else {
        window.backupSearchState = null;
      }
    }

    row.addEventListener('click', function (e) {
      var t = e.target;
      if (t.closest('.sel-x')) {
        removeAllRegions();
        return;
      }
      if (t.closest('.sel-area')) {
        var areaBtn = document.querySelector('.search-option a.js-toggle-panel[aria-controls="advancedSearch"]');
        if (areaBtn) areaBtn.click();
        return;
      }
      var cond = t.closest('.sel-cond');
      if (cond) {
        if (cond.getAttribute('data-key') === 'text') {
          if (typeof window.clearJobKeyword === 'function') window.clearJobKeyword(true);
          return;
        }
        if (cond.getAttribute('data-key') === 'reg') {
          if (typeof window.kwApplyPeriod === 'function') window.kwApplyPeriod('all');
          return;
        }
        if (typeof window.removeFilterTag === 'function') window.removeFilterTag(cond.getAttribute('data-key'));
        return;
      }
      if (t.closest('.sel-reset')) resetAll();
    });
    row.addEventListener('scroll', updateEnd, { passive: true });

    if (window.MutationObserver) {
      var observer = new MutationObserver(schedule);
      if (tabList) observer.observe(tabList, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });
      if (regionList) observer.observe(regionList, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-has-regions'] });
    }
    // 언어 전환 때(새로고침 없이) 칩을 새 언어로 다시 그린다 (m_lang_switch.js 가 알린다)
    window.addEventListener('site-lang-change', schedule);
    window.addEventListener('site-lang-synced', schedule);
    render();
    setTimeout(schedule, 400);
  }

  function init() {
    initBanner();
    initRecommendSliders();
    initAiButton();
    initHeadShadow();
    initSelRow();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
