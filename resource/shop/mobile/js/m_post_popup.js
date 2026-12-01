/* 채용·인재 상세를 옆에서 올라오는 팝업으로 (지도 화면 공용, 닫으면 보던 화면 그대로) */
(function () {
  var TYPES = {
    job: { id: 'jobPostPopup', cls: 'job-post-popup', url: '/recruit/job_post/', name: 'JobPost', keep: ['.jd-photo', '.jd-map'] },
    hr: { id: 'hrPostPopup', cls: 'hr-post-popup', url: '/resume/hr_post/', name: 'HrPost', keep: ['.hp-avatar'] }
  };

  function setup(type) {
    var c = TYPES[type];
    if (!c || typeof window['open' + c.name + 'Popup'] === 'function') return;
    var pushedKey = (type === 'job' ? 'jobPostHistoryPushed' : 'hrPostHistoryPushed');
    var pendingKey = '__pending' + c.name + 'Id';
    var bodyOverflow = '';

    var popup = document.getElementById(c.id);
    if (!popup) {
      popup = document.createElement('div');
      popup.id = c.id;
      popup.className = c.cls + ' m-post-popup';
      popup.setAttribute('data-state', 'closed');
      document.body.appendChild(popup);
    }

    function runScripts() {
      [].forEach.call(popup.querySelectorAll('script'), function (script) {
        var s = document.createElement('script');
        if (script.src) {
          if (document.querySelector('script[src="' + script.src + '"]')) {
            if (script.src.indexOf('share-panel.js') !== -1 && typeof window.initializeSharePanel === 'function') window.initializeSharePanel();
            return;
          }
          s.src = script.src;
          if (script.src.indexOf('share-panel.js') !== -1) {
            s.onload = function () { if (typeof window.initializeSharePanel === 'function') window.initializeSharePanel(); };
          }
        } else {
          s.textContent = script.textContent;
        }
        popup.appendChild(s);
      });
    }

    function initInside(kept) {
      if (typeof window.initLazyLoad === 'function') window.initLazyLoad();
      if (!kept && typeof window.KeenSlider !== 'undefined' && popup.querySelector('.view-visual-slider .slider-wrap')) {
        new KeenSlider('#' + c.id + ' .view-visual-slider .slider-wrap', { loop: true }, [window.sliderDots, window.addActiveClass].filter(Boolean));
      }
      if (!kept && window.jQuery && jQuery.fn.magnificPopup) {
        jQuery('#' + c.id + ' .view-visual-slider').magnificPopup({
          delegate: 'img', type: 'image', showCloseBtn: false, closeOnContentClick: true,
          gallery: { enabled: true, navigateByImgClick: false }
        });
      }
      if (typeof window.initJobPostDescFeatures === 'function') window.initJobPostDescFeatures();
    }

    window['open' + c.name + 'Popup'] = function (idx, inPlace) {
      var state = popup.getAttribute('data-state');
      if (!inPlace && state === 'closing') { window[pendingKey] = idx; return false; }
      if (popup.getAttribute('data-loading') === 'true') return false;
      if (!inPlace && state === 'open') return false;
      popup.setAttribute('data-loading', 'true');

      jQuery.ajax({
        url: c.url + idx + (inPlace ? '?lang_refresh=1' : ''),
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        timeout: 10000
      }).done(function (rawHtml) {
        var hoist = typeof window.hoistPopupStylesheets === 'function' ? window.hoistPopupStylesheets : function (h, cb) { cb(h); };
        hoist(rawHtml, function (html) {
          try {
            var prevBody = popup.querySelector('.jd-body');
            var prevY = prevBody ? prevBody.scrollTop : 0;
            var kept = inPlace ? c.keep.map(function (sel) { return popup.querySelector(sel); }) : [];
            popup.innerHTML = html;
            popup.setAttribute('data-loading', 'false');
            var anyKept = false;
            kept.forEach(function (node, i) {
              var next = node && popup.querySelector(c.keep[i]);
              if (next && next.parentNode) { next.parentNode.replaceChild(node, next); anyKept = true; }
            });
            runScripts();
            if (!inPlace) {
              bodyOverflow = document.body.style.overflow;
              document.body.style.overflow = 'hidden';
              history.pushState({ popup: true }, '', location.href);
              window[pushedKey] = true;
              popup.setAttribute('data-state', 'opening');
              gsap.fromTo(popup, { x: '100%' }, {
                duration: 0.5, x: '0%', ease: 'power1.out', clearProps: 'transform',
                onComplete: function () { popup.setAttribute('data-state', 'open'); }
              });
            }
            initInside(anyKept);
            if (inPlace) {
              var nextBody = popup.querySelector('.jd-body');
              if (nextBody) nextBody.scrollTop = prevY;
            }
          } catch (err) {
            popup.setAttribute('data-loading', 'false');
            if (window.BrowserLogger) BrowserLogger.error('[m_post_popup] ' + err);
          }
        });
      }).fail(function () {
        popup.setAttribute('data-loading', 'false');
        if (!inPlace && typeof window.commonAlert === 'function') {
          commonAlert(window.t ? t('정보를 불러오지 못했습니다. 잠시 후 다시 시도해주세요.') : '정보를 불러오지 못했습니다. 잠시 후 다시 시도해주세요.', function () {});
        }
      });
      return true;
    };

    // 닫기 버튼·앱 뒤로가기: 열 때 넣은 기록을 먼저 소비하고 popstate에서 닫는다
    window['close' + c.name + 'Popup'] = function (e) {
      if (e && e.preventDefault) e.preventDefault();
      if (window[pushedKey]) { history.back(); return; }
      window['__close' + c.name + 'PopupNow']();
    };

    window['__close' + c.name + 'PopupNow'] = function () {
      window[pushedKey] = false;
      [].forEach.call(popup.querySelectorAll('.layer-panel.on'), function (p) {
        if (typeof window.closePanel === 'function') window.closePanel(p);
      });
      popup.setAttribute('data-state', 'closing');
      gsap.to(popup, {
        duration: 0.5, x: '100%', ease: 'power1.out',
        onComplete: function () {
          popup.setAttribute('data-state', 'closed');
          popup.innerHTML = '';
          gsap.set(popup, { clearProps: 'transform' });
          var next = window[pendingKey];
          window[pendingKey] = null;
          if (next) window['open' + c.name + 'Popup'](next);
        }
      });
      document.body.style.overflow = bodyOverflow;
    };

    window['is' + c.name + 'PopupOpen'] = function () {
      var s = popup.getAttribute('data-state');
      return s === 'open' || s === 'opening';
    };

    window.addEventListener('popstate', function () {
      if (!window['is' + c.name + 'PopupOpen']()) return;
      var panels = popup.querySelectorAll('.layer-panel.on');
      if (panels.length) {
        [].forEach.call(panels, function (p) { if (typeof window.closePanel === 'function') window.closePanel(p); });
        if (window[pushedKey]) history.pushState({ popup: true }, '', location.href);
        return;
      }
      window['__close' + c.name + 'PopupNow']();
    });
  }

  window.MPostPopup = { setup: setup };
})();
