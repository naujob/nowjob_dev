/*
 * 등록일 기간 칩 공용 로직 (오늘 / 최근 일주일)
 * 쓰는 곳: 채용공고 목록(recruit/job_list.php), 인재정보 목록(resume/hr_list.php)
 *
 * 각 목록 페이지는 ListPeriod.install()로 자기 검색 조건(reg_days)을 읽고 쓰는 방법과
 * 재조회 방법만 알려 준다. 검색 팝업(keyword_search_popup.php)과 조건 칩 줄(m_list_v2.js)은
 * 이 파일이 window에 등록한 kwGetPeriod / kwPeriodLabel / kwApplyPeriod 를 호출한다.
 *
 * 날짜는 이 기기 날짜 기준 YYYY-MM-DD. 최근 일주일 = 오늘 포함 7일.
 */
(function () {
  "use strict";

  // Date를 YYYY-MM-DD 문자열로 바꾼다
  function ymdOf(d) {
    var m = d.getMonth() + 1, day = d.getDate();
    return d.getFullYear() + "-" + (m < 10 ? "0" + m : m) + "-" + (day < 10 ? "0" + day : day);
  }

  // 기간 값(all/today/week)을 reg_days 형식(YYYY-MM-DD~YYYY-MM-DD)으로 바꾼다. 전체는 ""
  function rangeOf(period) {
    var now = new Date();
    if (period === "today") return ymdOf(now) + "~" + ymdOf(now);
    if (period === "week") {
      var from = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 6);
      return ymdOf(from) + "~" + ymdOf(now);
    }
    return "";
  }

  // reg_days 값이 어떤 기간인지 돌려준다: all(전체) / today / week, 직접 지정한 다른 기간이면 ""
  function periodOf(regDays) {
    var r = regDays || "";
    if (!r) return "all";
    if (r === rangeOf("today")) return "today";
    if (r === rangeOf("week")) return "week";
    return "";
  }

  // 조건 칩 줄에 보일 글자 (한국어 원문, 화면 번역은 m_list_v2.js의 tr()이 한다). 전체·직접 지정이면 ""
  function labelOf(period) {
    return period === "today" ? "오늘 등록" : (period === "week" ? "최근 일주일 등록" : "");
  }

  // 주소의 reg 값을 맞춘다 (새로고침해도 같은 기간이 나오도록)
  function syncUrl(range) {
    var url = new URL(location.href);
    if (range) url.searchParams.set("reg", range); else url.searchParams.delete("reg");
    if (url.href !== location.href) history.replaceState(history.state, "", url.pathname + url.search + url.hash);
  }

  window.ListPeriod = {
    /**
     * 목록 페이지가 한 번 호출한다.
     * opt.getRegDays(): 지금 목록의 reg_days 값을 돌려준다
     * opt.setRegDays(range): 목록 조건의 reg_days 값을 바꾼다
     * opt.reload(): 목록을 처음부터 다시 받는다
     */
    install: function (opt) {
      // 사용자가 이 화면에서 고른 기간 {period, range}. 없으면(전체, 주소로 들어온 경우) null
      // range를 같이 기억해 두어, 자정이 지나도 "고른 기간"이 칩에 그대로 보이게 한다
      var chosen = null;

      // 검색 팝업의 기간 칩이 어느 칩을 누를지 정할 때 쓴다
      window.kwGetPeriod = function () {
        var regDays = opt.getRegDays();
        if (chosen && regDays === chosen.range) return chosen.period;
        return periodOf(regDays);
      };
      // 조건 칩 줄의 기간 칩 글자 (없으면 "" → 칩을 숨긴다)
      window.kwPeriodLabel = function () {
        return labelOf(window.kwGetPeriod());
      };
      // 기간을 바꾸고 목록을 다시 받는다 (reload가 false면 받지 않는다)
      window.kwApplyPeriod = function (period, reload) {
        var range = rangeOf(period);
        chosen = (period === "today" || period === "week") ? { period: period, range: range } : null;
        opt.setRegDays(range);
        syncUrl(range);
        if (typeof window.refreshSelRow === "function") window.refreshSelRow();
        if (reload !== false) opt.reload();
      };
      // 검색 팝업을 열 때 부른다: 자정이 지났으면 고른 기간(오늘 / 최근 일주일)을 새 날짜로 다시 맞추고 목록을 받는다
      window.kwPeriodCheck = function () {
        if (!chosen) return;
        var fresh = rangeOf(chosen.period);
        if (fresh === chosen.range) return;
        if (opt.getRegDays() !== chosen.range) return; // 그사이 다른 기간으로 바뀐 경우는 건드리지 않는다
        chosen.range = fresh;
        opt.setRegDays(fresh);
        syncUrl(fresh);
        if (typeof window.refreshSelRow === "function") window.refreshSelRow();
        opt.reload();
      };
    }
  };
})();
