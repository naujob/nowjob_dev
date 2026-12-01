<?= getCachCss(RES_PATH . "/css/m_list_v2.css") ?>
<?= getCachCss(RES_PATH . "/css/m_card_v2.css") ?>
<?= getCachCss(RES_PATH . "/css/m_detail_v2.css") ?>
<?= getCachCss(RES_PATH . "/css/m_job_post_v2.css") ?>
<style>
  /* 페이지 레이아웃 */
  .page-content {
    background: #fff;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    touch-action: pan-y;
  }

  .page-recruit {
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    touch-action: pan-y;
  }

  .current-area .btn {
    max-width: 100%;
    font-size: 1.8rem;
  }

  /* 검색 옵션 카테고리 */
  .search-option .categories .filter-tag-item {
    display: none;
  }

  .search-option .categories .filter-tag-item.on {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background-color: #fff;
    border-radius: 20px;
    padding: 5px 10px;
    font-size: 13px;
    color: #333;
    font-weight: 400;
    white-space: nowrap;
  }

  .search-option .categories .filter-tag-item input[type="checkbox"] {
    display: none;
  }

  .search-option .categories .filter-tag-item .cate {
    display: inline;
    color: #333;
  }

  .search-option .categories .filter-tag-item.on::after {
    content: '×';
    font-size: 14px;
    color: #999;
    margin-left: 2px;
    line-height: 1;
  }

  .search-option .categories {
    height: auto;
    margin-bottom: 10px;
  }

  /* 기업 상단 이미지 영역 */
  .comp-info {
    position: relative;
    height: 300px;
    width: 100%;
    margin-top: 25px;
    margin-bottom: 25px;
    ;

  }

  .comp-info .comp-img {
    position: absolute;
    width: 100%;
    height: 300px;
    border: 0;
    overflow: hidden;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
  }

  .comp-info .comp-img img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
  }

  .comp-info .comp-img .alt-text {
    display: none;
    width: 100%;
    height: 100%;
    text-align: center;
    line-height: 300px;
    font-size: 36px;
    font-weight: 700;
    color: #333;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .comp-info .comp-name {
    position: absolute;
    bottom: 20px;
    width: 100%;
    height: 24px;
    font-size: 24px;
    font-weight: 400;
    letter-spacing: 5px;
    text-align: center;
  }
</style>
<div class="page-recruit">
  <?php
  // 공통 상단 바: 채용목록과 같은 모양이 되도록 새 목록 디자인($list_v2)으로 그린다 (스타일은 m_list_v2.css)
  $list_v2 = true;
  include(APPPATH . 'views/mobile/_partial/main_visual_top_bar.php');
  ?>

  <div class="page-content">
    <div class="comp-info">
      <div class="comp-img">
        <img src="<?= $comp_thumb ?>" alt="<?= $comp_name ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
        <div class="alt-text"><?= $comp_name ?></div>
      </div>
    </div>
    <!-- 상세 검색 옵션 선택시: has-option 클래스 추가 -->
    <div class="search-option has-option">
      <style>
        .current-area {
          padding: 0.5rem 0 0.50rem;
        }

        .search-option.has-option .btn-option {
          top: 0.975rem;
        }
      </style>
      <?php /* 현재 위치 - 주석처리됨
      <div class="current-area">
        <div class="container">
          <a href="#changeArea" role="button" aria-haspopup="dialog" aria-controls="changeArea" class="btn js-toggle-panel addrName">전체</a>
          <!-- <?= $search_txt["searchAreaStr"]; ?> -->
        </div>
      </div>
      <!-- 선택된 카테고리 -->
      <div class="categories">
        <div class="container" id="tab_list">

        </div>
      </div>
      <a href="#advancedSearch" role="button" aria-haspopup="dialog" aria-controls="advancedSearch" class="btn-option js-toggle-panel"><span class="sr-text">상세검색 열기</span></a>
      */ ?>
    </div>

    <div class="section is-last">
      <div class="container">
        <h2 class="sr-text">채용공고</h2>
        <ol class="result-list result-list-card mlv2-rc" id="ajaxList" data-page="<?= $use_server_render ? 2 : 1 ?>" data-more="<?= ($use_server_render && $initial_total_count <= count($initial_recruits['list'])) ? 'N' : 'Y' ?>" data-ssr="<?= $use_server_render ? 'Y' : 'N' ?>"><?php $card_list = $use_server_render ? $initial_recruits['list'] : array(); include(APPPATH . 'views/mobile/_partial/recruit_list_card.php'); ?>
        </ol>
        <div id="ajaxEmpty" class="is-empty_v2" style="display:none;background:#F4F4F4;">
          <p>등록된 정보가 없습니다.</p>
        </div>
      </div>
    </div>

  </div><!-- //page-content -->
  <?php include_once(get_base_url() . '/application/shop/views/mobile/_layout/main_menu.php'); ?>
</div>

<div id="jobPostPopup" class="job-post-popup" data-state="closed"></div>

<?php include_once(get_base_url() . '/application/shop/views/mobile/_layout/popup_alarm.php'); ?>

<?php /* 채용공고 카드 템플릿 파셜 include */ ?>
<?php
$tpl_id = 'tpl_list';
$tpl_recomm_class = true;
$mm_type = $this->user->getUserType();
// 채용공고 카드는 서버 렌더(recruit_list_card)로 바뀌어 tpl_list 템플릿 include는 하지 않음
?>

<template id="tpl_category">
  <label class="filter-tag-item sm {{active}} btn-category">
    <input type="checkbox" name="filter" value="{{category_name}}">
    <span class="cate">{{category_name}}</span>
  </label>
</template>


<input type="hidden" name="resume_yn" value="<?= $resume == null ? "N" : "Y" ?>" />
<input type="hidden" name="mm_type" value="<?= $this->user->getUserType() ?>" />

<style>
  /* 채용공고 팝업 */
  #jobPostPopup {
    position: fixed;
    top: 0;
    bottom: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    background: #fff;
    overflow-y: auto;
    transform: translateX(100%);
    pointer-events: none;
  }

  /* 팝업 상태: data-state 속성으로 열림/닫힘 관리 (job_list.css와 동일 규칙) */
  #jobPostPopup[data-state="open"] {
    transform: none;
    pointer-events: auto;
  }

  /* 팝업 스타일 */
  #applypop {
    position: fixed;
    top: 200px;
    /* 적절한 위치로 조정 */
    right: -5%;
    transform: translateX(-50%);
    background-color: #1B9D7D;
    color: white;
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 100;
    white-space: nowrap;
    box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.2);
    z-index: 10;
    display: none;
    /* 초기에는 숨김 */
  }

  /* 팝업의 화살표 (아래쪽 삼각형) */
  #applypop::after {
    content: "";
    position: absolute;
    bottom: 18px;
    right: -29px;
    transform: translateX(-26%);
    border-width: 12px;
    border-style: solid;
    border-color: transparent transparent transparent #1B9D7D;
  }
</style>


<script>
  var ad_addr = <?= json_encode(isset($addr_info["ad_addr"]) ? $addr_info["ad_addr"] : "", JSON_UNESCAPED_UNICODE) ?>;
  var list_id = "#ajaxList";
  var list_empty_id = "#ajaxEmpty";
  var list_page = <?= $use_server_render ? 2 : 1 ?>;
  var list_loading = false;
  var search_addr = [];
  var searchAreaStr = "";
  var addrName = "";
  var comp_idx = "<?= $comp_idx ?>";
  var search_array = {
    category: "",
    work_type: "",
    week: "",
    price_type: "",
    sex: "",
    sage: "",
    eage: "",
  };

  var tab_list = [];
  tab_list.push({
    df: "카테고리",
    text: "",
    active: ""
  }); //2
  tab_list.push({
    df: "근무형태",
    text: "",
    active: ""
  }); //3
  tab_list.push({
    df: "근무요일",
    text: "",
    active: ""
  }); //4
  tab_list.push({
    df: "급여",
    text: "",
    active: ""
  }); //5
  tab_list.push({
    df: "성별",
    text: "",
    active: ""
  }); //6
  tab_list.push({
    df: "나이",
    text: "",
    active: ""
  }); //7

  $(document).on("click", ".btn-category", function() {
    $("#advancedSearch").addClass("on");
  });

  $(document).on("click", ".form-checkbox", function(e) {
    e.stopPropagation();
  });

  function initCashingData() {
    list_page = $(list_id).attr("data-page");
    showEmpty();
  }

  function initLoadData() {
    // 서버가 첫 화면 카드를 그렸으면 첫 AJAX를 건너뛰고 2페이지부터 스크롤로 이어 받는다
    if ($(list_id).attr("data-ssr") === "Y") {
      showEmpty();
      return;
    }
    getBoardList("");
  }

  function getBoardList(save_yn) {
    var params = {
      page: list_page,
      comp_idx: comp_idx,
      "search_addr[]": search_addr,
      addrName: addrName,
      searchAreaStr: searchAreaStr,
      category: search_array.category,
      work_type: search_array.work_type,
      week: search_array.week,
      price_type: search_array.price_type,
      sex: search_array.sex,
      sage: search_array.sage,
      eage: search_array.eage,
      render: "html",
    };

    if (save_yn === "Y") {
      $.ajax({
        url: "/recruit_proc/search_save_params2025",
        type: "post",
        data: params,
        traditional: false,
        dataType: "json",
        crossDomain: true,
        success: function(ret) {
          if (ret.code === "00") {
            //console.log('설정저장');
          }
        },
        error: function(xhr, status, error) {
          console.error("데이터 저장 오류:", error);
        }
      });
    }

    $.ajax({
      url: "/recruit_proc/getRecruitList",
      type: "post",
      data: params,
      traditional: false,
      dataType: "json",
      crossDomain: true,
      success: function(ret) {
        var cnt = (ret.data && ret.data.list_count) ? ret.data.list_count : 0;
        $(list_id).attr("data-more", cnt > 0 ? "Y" : "N");
        if (ret.code === "00" && ret.data && typeof ret.data.list_html === "string") {
          //console.log(ret);
          list_page++;
          $(list_id).attr("data-page", list_page);
          setTimeout(function() {
            showBoardList(ret.data.list_html);
          }, 0);

        }
      },
      error: function(xhr, status, error) {
        console.error("데이터 가져오기 오류:", error);
      }
    });
  }

  //데이터 보여주기
  function showBoardList(html) {
    $(list_id).append(html);
    showEmpty();
  }


 

  function showEmpty() {
    if ($(list_id).find("li").length == 0) {
      $(list_empty_id).show();
      $(list_id).hide();
    } else {
      $(list_id).show();
      $(list_empty_id).hide();
    }
  }

  // desc 클릭 시 채용공고 팝업 열기
  $(document).on('click', '.desc', function() {
    var rcIdx = $(this).closest('.content-li').data('rc_idx');
    if (rcIdx) {
      window.openJobPostPopup(rcIdx);
    }
  });

  $(window).scroll(function() {
    var $window = $(this);
    var scrollTop = $window.scrollTop() + $window.height();
    var windowHeight = $window.height();
    var documentHeight = $(list_id).height();

    if (list_loading == false) {
      if (scrollTop + 400 >= documentHeight) {
        if ($(list_id).attr('data-more') == "Y") {
          list_loading = true;
          setTimeout(function() {
            list_loading = false;
          }, 300);
          getBoardList("");
        }
      }
    }
  });

  // 채용공고 팝업 함수
  // inPlace=true: 이미 열린 팝업의 내용만 새 언어로 다시 받아 바꾼다 (언어 전환용: 닫기·열기 애니메이션 없이, 스크롤 위치 유지)
  window.openJobPostPopup = function(rcIdx, inPlace) {
    $.ajax({
      // 언어 전환 재요청(inPlace)은 조회수를 올리지 않도록 lang_refresh=1을 붙인다
      url: '/recruit/job_post/' + rcIdx + (inPlace ? '?lang_refresh=1' : ''),
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).done(function(rawHtml) {
      // 스타일시트가 준비된 뒤에 HTML을 넣는다 (CSS 없이 보이는 깜빡임 방지, m_lang_switch.js)
      window.hoistPopupStylesheets(rawHtml, function(html) {
      var popup = document.getElementById('jobPostPopup');
      // 바꾸기 전에 상세 본문의 스크롤 위치를 기억해 둔다 (제자리 갱신 후 복원)
      var prevBody = popup.querySelector('.jd-body');
      var prevScrollY = prevBody ? prevBody.scrollTop : 0;
      // 제자리 갱신이면 슬라이드 영역(이미 받은 이미지·초기화된 슬라이더)을 따로 떼어 둔다
      // 슬라이드는 언어와 무관하므로 새 HTML로 다시 그리면 이미지를 처음부터 다시 받게 된다
      var prevPhoto = inPlace ? popup.querySelector('.jd-photo') : null;
      // 지도도 언어와 무관하므로 같은 방식으로 떼어 둔다 (다시 그리면 지도 타일을 새로 받음)
      var prevMap = inPlace ? popup.querySelector('.jd-map') : null;
      popup.innerHTML = html;

      // 떼어 둔 슬라이드·지도 영역을 새 HTML의 같은 자리에 되돌려 끼운다 (노드를 그대로 옮기므로 슬라이더·확대·지도 기능도 유지됨)
      var sliderKept = false;
      if (prevPhoto) {
        var nextPhoto = popup.querySelector('.jd-photo');
        if (nextPhoto && nextPhoto.parentNode) {
          nextPhoto.parentNode.replaceChild(prevPhoto, nextPhoto);
          sliderKept = true;
        }
      }
      if (prevMap) {
        var nextMap = popup.querySelector('.jd-map');
        if (nextMap && nextMap.parentNode) {
          nextMap.parentNode.replaceChild(prevMap, nextMap);
        }
      }

      // 로드된 HTML 내 script 태그 실행
      var scripts = popup.querySelectorAll('script');
      var pendingScripts = 0;
      var sharePanelScriptLoaded = false;

      scripts.forEach(function(script) {
        if (script.src) {
          pendingScripts++;
          var newScript = document.createElement('script');
          newScript.src = script.src;
          newScript.async = script.async;

          // share-panel.js 로드 완료 후 initializeSharePanel() 호출
          if (script.src.indexOf('share-panel.js') !== -1) {
            newScript.onload = function() {
              sharePanelScriptLoaded = true;
              if (typeof initializeSharePanel === 'function') {
                initializeSharePanel();
              }
            };
            newScript.onerror = function() {
              console.error('[openJobPostPopup] share-panel.js 로드 실패');
              sharePanelScriptLoaded = true;
            };
          }

          newScript.onloadend = function() {
            pendingScripts--;
          };

          popup.appendChild(newScript);
        } else {
          var newScript = document.createElement('script');
          newScript.textContent = script.textContent;
          popup.appendChild(newScript);
        }
      });

      // 일반 열기일 때만: 열림 상태 기록, body 잠금, 슬라이드 열기 애니메이션 (제자리 갱신은 건너뜀)
      if (!inPlace) {
        // 팝업 열림 상태를 data-state로 기록 (뒤로가기 판정에서 사용)
        popup.setAttribute('data-state', 'open');
        document.body.style.overflow = 'hidden';
        sessionStorage.setItem('recruit_came_from_job_post', 'true');
        sessionStorage.setItem('recruit_highlight_rc_idx', rcIdx);

        // GSAP으로 팝업 열기 애니메이션
        gsap.fromTo('#jobPostPopup',
          {
            x: '100%'
          },
          {
            duration: 0.5,
            x: '0%',
            ease: "power1.out",
            pointerEvents: 'auto'
          }
        );
      } else {
        // 제자리 갱신이면 보던 스크롤 위치를 유지한다
        var nextBody = popup.querySelector('.jd-body');
        if (nextBody) nextBody.scrollTop = prevScrollY;
      }

      // 팝업 로드 후 이미지 lazy load 초기화
      if (typeof initLazyLoad === 'function') {
        initLazyLoad();
      }

      // 팝업 로드 후 keen-slider 초기화
      // 슬라이드 영역을 그대로 남겼다면 기존 슬라이더를 쓰므로 다시 만들지 않는다 (중복 초기화 방지)
      if (!sliderKept && typeof KeenSlider !== 'undefined') {
        new KeenSlider(".view-visual-slider .slider-wrap", {
          loop: true,
        }, [
          sliderDots,
          addActiveClass
        ]);
      }

      // 팝업 로드 후 이미지 확대 기능 초기화 (magnificPopup)
      if (!sliderKept && typeof jQuery !== 'undefined') {
        $('#jobPostPopup .view-visual-slider').magnificPopup({
          delegate: 'img',
          type: 'image',
          showCloseBtn: false,
          closeOnContentClick: true,
          gallery: {
            enabled: true,
            navigateByImgClick: false
          }
        });
      }

      // 팝업 로드 후 상세정보 확대/핀치줌 기능 초기화
      if (typeof window.initJobPostDescFeatures === 'function') {
        window.initJobPostDescFeatures();
      }
      });
    });
  };

  window.closeJobPostPopup = function(e) {
    if (e) e.preventDefault();

    // GSAP으로 팝업 닫기 애니메이션
    gsap.to('#jobPostPopup', {
      duration: 0.5,
      x: '100%',
      ease: "power1.out",
      pointerEvents: 'none',
      onComplete: function() {
        // 닫힘 상태를 data-state로 기록 후 내용 비우기
        $('#jobPostPopup').attr('data-state', 'closed').html('');
      }
    });

    document.body.style.overflow = 'auto';
    document.documentElement.style.overflow = 'auto';
  };

  window.isJobPostPopupOpen = function() {
    // data-state="open"이면 열려있는 것 (GSAP은 x 이동만 하므로 opacity로는 판단 불가)
    var popup = document.getElementById('jobPostPopup');
    return !!popup && popup.getAttribute('data-state') === 'open';
  };

  // 언어 스위치: 새로고침 없이 현재 화면을 새 언어로 다시 받아 .page-recruit 안만 교체한다
  // js/m_lang_switch.js 가 site_lang 쿠키를 바꾼 뒤 부르므로, 같은 주소를 받으면 서버가 새 언어로 그려 준다
  var langSwitchXhr = null; // 진행 중인 전환 요청 (연타하면 이전 요청을 취소)
  window.onLangSwitch = function(newLang, done) {
    var $box = $('.page-recruit');
    var keepScrollTop = $box.scrollTop();
    if (langSwitchXhr) { langSwitchXhr.abort(); langSwitchXhr = null; }

    // /zh 로 들어온 주소는 서버가 쿠키를 zh 로 되돌리므로 /zh 를 뗀 주소를 받는다
    var fetchUrl = (location.pathname.replace(/^\/zh(?=\/|$)/, '') || '/') + location.search;

    function finishLangSwitch() {
      if (typeof done === 'function') done();
    }

    langSwitchXhr = $.ajax({
      url: fetchUrl,
      type: 'get',
      dataType: 'html'
    }).done(function(html) {
      langSwitchXhr = null;
      var doc = new DOMParser().parseFromString(html, 'text/html');
      var next = doc.querySelector('.page-recruit');
      if (!next) { location.reload(); return; } // 예상과 다른 응답이면 기존처럼 새로고침

      // innerHTML 로 넣어 응답 안의 script 는 다시 실행하지 않는다 (jQuery .html() 은 실행하므로 쓰지 않음)
      $box[0].innerHTML = next.innerHTML;

      // 목록 상태를 새 화면에 맞춘다 (서버가 그린 첫 묶음 다음 페이지 번호, 로딩 잠금 해제)
      list_page = parseInt($(list_id).attr('data-page'), 10) || 1;
      list_loading = false;
      showEmpty();
      $box.scrollTop(keepScrollTop);
      if (typeof initLazyLoad === 'function') {
        initLazyLoad();
      }
      finishLangSwitch();
    }).fail(function(xhr) {
      langSwitchXhr = null;
      if (xhr.statusText === 'abort') return; // 새 전환 요청이 이전 요청을 취소한 경우
      location.reload();
    });
  };
</script>
<?php include_once(get_base_url() . '/application/shop/views/mobile/_layout/addr_popup2025_new.php'); ?>
<?php include_once(get_base_url() . '/application/shop/views/mobile/recruit/index_search.php'); ?>
<script>
  window.addEventListener('DOMContentLoaded', function() {
    const count = $('.selbtn').length;
    var addrNames = [];

    if ($('.selbtn').length > 0) {
      $('.selbtn').each(function() {
        const text = $(this).clone().children().remove().end().text().trim();
        addrNames.push(text);
      });
      addrName = addrNames.join(', ');
      $('.addrName').text(addrName).attr('data-selected', 'true');
    } else {
      addrName = '지역을 선택해 주세요';
      $('.addrName').text(addrName).attr('data-selected', 'false');
    }

    const searchArea = [];
    search_addr = [];

    $('.selbtn').each(function() {
      const addr = $(this).data('addr');
      const step = $(this).data('step');
      if (addr) {
        searchArea.push({
          addr: addr,
          step: step
        });
        search_addr.push(addr);
      }
    });
    searchAreaStr = JSON.stringify(searchArea);

    initCategory();
    initTabUi();

    var params = {
      cashing_id: "recruit_cashing",
      list_id: list_id,
      category_list_id: "#tab_list",
      scroll_obj: $(".page-recruit"),
      fn_cashing: initCashingData,
      fn_load: initLoadData,
    };
    $.CashingAjax(params);

    // iOS 스크롤 활성화
    $('body').css({
      'overflow': 'auto',
      'overflow-y': 'auto',
      '-webkit-overflow-scrolling': 'touch'
    });

    $('html').css({
      'overflow': 'auto',
      'overflow-y': 'auto'
    });

    // 스크롤 컨테이너에도 iOS 스크롤 적용
    ['.page-recruit', '.page-content'].forEach(function(selector) {
      var $container = $(selector);
      if ($container.length && $container.css('overflow') !== 'hidden') {
        $container.css({
          'overflow-y': 'auto',
          '-webkit-overflow-scrolling': 'touch',
          'touch-action': 'pan-y'
        });
      }
    });
  });
</script>
<?= getCashJs(RES_PATH . "/js/m_list_v2.js") ?>