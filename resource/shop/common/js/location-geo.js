/**
 * 지역 팝업에서 고른 주소 문자열 → location_data의 법정동코드·좌표 조회
 *
 * window.fetchLocationGeo(addrs, callback)
 *   addrs    : 주소 문자열 배열 (최대 3개, 예: "서울특별시 강남구 역삼동")
 *   callback : function(map) — 성공 시 { "<주소>": { bcode, lat, lng, step } } (못 찾은 주소는 키 없음, 좌표 없으면 null)
 *              요청 실패·타임아웃(5초)·응답 코드가 "00"이 아니면 null → 호출한 쪽이 카카오 지오코더로 폴백한다
 * 예외는 모두 삼키고 null로 콜백한다. jQuery 필요.
 */
(function (window, $) {
  'use strict';

  window.fetchLocationGeo = function (addrs, callback) {
    var done = false;
    var finish = function (result) {
      if (done) return;
      done = true;
      try { callback(result); } catch (e) { console.log('[location-geo] 콜백 오류', e); }
    };
    try {
      if (!$ || !Array.isArray(addrs) || addrs.length === 0) {
        finish(null);
        return;
      }
      $.ajax({
        url: '/common_proc/get_location_geo',
        type: 'post',
        // traditional 옵션을 켜면 addrs=a&addrs=b 로 가서 PHP가 마지막 값 하나만 받는다. 반드시 addrs[]= 꼴로 보낸다
        data: { addrs: addrs.slice(0, 3) },
        dataType: 'json',
        timeout: 5000,
        success: function (ret) {
          if (ret && ret.code === '00' && ret.data && typeof ret.data === 'object') {
            finish(ret.data);
          } else {
            finish(null);
          }
        },
        error: function () { finish(null); }
      });
    } catch (e) {
      console.log('[location-geo] 요청 실패', e);
      finish(null);
    }
  };
})(window, window.jQuery);
