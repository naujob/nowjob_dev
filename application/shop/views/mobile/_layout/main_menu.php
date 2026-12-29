<?php
// 현재 URL 기반으로 nav 상태 사전 계산 (PHP 5.4 호환: isset 사용)
$_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';

// 지도 메뉴 label/href
$_map_label = (strpos($_uri, '/resume/hr_list') !== false) ? t('인재지도') : t('채용지도');
$_map_href  = (strpos($_uri, '/resume/hr_list') !== false) ? '/resume/hr_map' : '/recruit/job_map';

// 활성 메뉴 key 결정
if      (strpos($_uri, '/recruit/job_list') !== false) { $_active = 'recruit'; }
elseif  (strpos($_uri, '/resume/hr_list')   !== false) { $_active = 'resume';  }
elseif  (strpos($_uri, '/recruit/job_map')  !== false) { $_active = 'map';     }
elseif  (strpos($_uri, '/resume/hr_map')    !== false) { $_active = 'map';     }
elseif  (strpos($_uri, '/mypage')           !== false) { $_active = 'write';   }
elseif  (strpos($_uri, '/compage')          !== false) { $_active = 'write';   }
else                                                   { $_active = '';        }

// 아이콘 src 생성 헬퍼 (function_exists로 중복 방지)
if (!function_exists('_nav_icon_src')) {
    function _nav_icon_src($name, $active) {
        $suffix = ($name === $active) ? '_click_v2.png' : '_v2.png';
        return '/resource/shop/mobile/img/main_menu/' . $name . $suffix;
    }
}
// 하단 메뉴 선 아이콘 (선택된 칸은 CSS로 채움)
if (!function_exists('_nav_icon_svg')) {
    function _nav_icon_svg($name) {
        $paths = array(
            'recruit' => '<path class="f" d="M7 3h7l5 5v11a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path class="d" d="M14 3.5V8h4.5M8.8 12.5h6.4M8.8 16h4.2"/>',
            'resume' => '<path class="f" d="M12 3c4.97 0 9 3.7 9 8.25s-4.03 8.25-9 8.25c-1.1 0-2.15-.18-3.12-.52L4.2 20.8l1.25-3.7C3.92 15.6 3 13.5 3 11.25 3 6.7 7.03 3 12 3z"/><path class="d" d="M8.5 9.6h7M8.5 13.2h4.4"/>',
            'map' => '<path class="f" d="M12 21.2s-6.6-5.7-6.6-11.2a6.6 6.6 0 0 1 13.2 0c0 5.5-6.6 11.2-6.6 11.2z"/><circle class="d" cx="12" cy="10" r="2.4"/>',
            'login' => '<circle class="f" cx="12" cy="8" r="3.8"/><path class="f" d="M4.6 20.4c.7-3.8 3.7-6.1 7.4-6.1s6.7 2.3 7.4 6.1z"/>',
            'write' => '<path class="f" d="M6.5 3.5h11a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2h-11a2 2 0 0 1-2-2v-13a2 2 0 0 1 2-2z"/><path class="d" d="M12 8.3v7.4M8.3 12h7.4"/>',
        );
        return '<svg class="nav-ic" viewBox="0 0 24 24" width="31" height="31" aria-hidden="true">' . $paths[$name] . '</svg>';
    }
}
if (!function_exists('_nav_active')) {
    function _nav_active($name, $active) {
        return ($name === $active) ? 'data-active="true"' : 'data-active="false"';
    }
}

// 채용공고 등록 여부 확인 (COMP 사용자만)
// 주의: 이 데이터는 컨트롤러에서 전달되어야 함 (뷰에서는 데이터 렌더링만 담당)
$_show_recruit_bubble = isset($show_recruit_bubble) ? $show_recruit_bubble : false;
// 개인회원 본인의 노출 중인 이력서 ID 목록 (Layout.php가 서버에서 조회해 내려준다)
$_my_resume_ids = (isset($my_resume_idx_list) && is_array($my_resume_idx_list)) ? $my_resume_idx_list : [];
?>
<?= getCachCss("/resource/shop/mobile/css/m_nav_v2.css") ?>

<div class="bottom-nav">
  <!-- 비로그인 사용자 -->
  <?php if (!$this->user->isLogin()) { ?>
    <a href="/recruit/job_list" class="btn-nav-item" <?= _nav_active('recruit', $_active) ?>>
      <?= _nav_icon_svg('recruit') ?>
      <span><?= t('채용정보') ?></span>
    </a>
    <a href="/resume/hr_list" class="btn-nav-item" <?= _nav_active('resume', $_active) ?>>
      <?= _nav_icon_svg('resume') ?>
      <span><?= t('인재정보') ?></span>
    </a>
    <a href="<?= $_map_href ?>" class="btn-nav-item map-nav-item" <?= _nav_active('map', $_active) ?>>
      <?= _nav_icon_svg('map') ?>
      <span><?= $_map_label ?></span>
    </a>
    <a href="/member/login" class="btn-nav-item" <?= _nav_active('login', $_active) ?>>
      <?= _nav_icon_svg('login') ?>
      <span><?= t('로그인') ?></span>
    </a>

    <!-- 기업 로그인 사용자 -->
  <?php } else if ($this->user->getUserType() == "COMP") { ?>
    <a href="/recruit/job_list" class="btn-nav-item" <?= _nav_active('recruit', $_active) ?>>
      <?= _nav_icon_svg('recruit') ?>
      <span><?= t('채용정보') ?></span>
    </a>
    <a href="/resume/hr_list" class="btn-nav-item" <?= _nav_active('resume', $_active) ?>>
      <?= _nav_icon_svg('resume') ?>
      <span><?= t('인재정보') ?></span>
    </a>
    <a href="<?= $_map_href ?>" class="btn-nav-item map-nav-item" <?= _nav_active('map', $_active) ?>>
      <?= _nav_icon_svg('map') ?>
      <span><?= $_map_label ?></span>
    </a>
    <button type="button" id="btnRecruitWrite" class="btn-nav-item" <?= _nav_active('write', $_active) ?>>
      <?= _nav_icon_svg('write') ?>
      <span><?= t('채용공고등록') ?></span>
    </button>
    <!-- 채용공고 등록 안내 말풍선 (COMP) -->
    <?php if ($_show_recruit_bubble) { ?>
    <svg id="recruitBubble" class="nav-speech-bubble" data-visible="true" viewBox="0 0 500 150" xmlns="http://www.w3.org/2000/svg" style="position: absolute; bottom: 52px; left: calc(87.5% - 226px); right: auto; transform: none; width: 260px; height: auto; z-index: 200; cursor: pointer;">
      <rect x="20" y="15" width="460" height="75" rx="28" ry="28" fill="white" stroke="#57CCAF" stroke-width="2"/>
      <path d="M 401 90 L 441 90 L 421 120 Z" fill="white" stroke="#57CCAF" stroke-width="2"/>
      <text x="250" y="58" text-anchor="middle" font-size="30" font-weight="700" fill="#57CCAF" class="speech-text"><?= t('채용공고를 등록해주세요!') ?></text>
    </svg>
    <?php } ?>

    <!-- 개인 로그인 사용자 -->
  <?php } else if ($this->user->getUserType() == "MEM") { ?>
    <a href="/recruit/job_list" class="btn-nav-item" <?= _nav_active('recruit', $_active) ?>>
      <?= _nav_icon_svg('recruit') ?>
      <span><?= t('채용정보') ?></span>
    </a>
    <a href="/resume/hr_list" class="btn-nav-item" <?= _nav_active('resume', $_active) ?>>
      <?= _nav_icon_svg('resume') ?>
      <span><?= t('인재정보') ?></span>
    </a>
    <a href="<?= $_map_href ?>" class="btn-nav-item map-nav-item" <?= _nav_active('map', $_active) ?>>
      <?= _nav_icon_svg('map') ?>
      <span><?= $_map_label ?></span>
    </a>
    <button type="button" id="btnResumeWrite" class="btn-nav-item" <?= _nav_active('write', $_active) ?>>
      <?= _nav_icon_svg('write') ?>
      <span><?= t('이력서등록') ?></span>
    </button>
    <!-- 이력서 등록 안내 말풍선 (MEM): 표시 여부는 아래 스크립트가 서버 목록과 대조해 결정 -->
    <script>window.NOWJOB_MY_RESUME_IDS = <?= json_encode($_my_resume_ids) ?>;</script>
    <svg id="resumeRegisteredBubble" class="nav-speech-bubble" data-visible="false" viewBox="0 0 500 150" xmlns="http://www.w3.org/2000/svg" style="position: absolute; bottom: 52px; left: calc(87.5% - 226px); right: auto; transform: none; width: 260px; height: auto; z-index: 200; cursor: pointer;">
      <rect x="20" y="15" width="460" height="75" rx="28" ry="28" fill="white" stroke="#57CCAF" stroke-width="2"/>
      <path d="M 401 90 L 441 90 L 421 120 Z" fill="white" stroke="#57CCAF" stroke-width="2"/>
      <text x="250" y="58" text-anchor="middle" font-size="30" font-weight="700" fill="#57CCAF" class="speech-text"><?= t('이력서가 등록되었어요!') ?></text>
    </svg>
  <?php } ?>

</div>

<?= getCashJs("/resource/shop/mobile/js/m_nav_v2.js") ?>

<!-- 바텀시트 스타일 -->
<style>
  .bottom-nav {
    display: flex;
    justify-content: space-around;
    padding: 10px;
    height: 80px;
    position: fixed;
    bottom: -2px;
    left: 0;
    right: 0;
    z-index: 100;

  }

  .btn-nav-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    flex: 1 1 0;
    min-width: 0;
    width: auto;
    padding: 7px 0 6px;
    font-size: 0.7rem;
    color: #777;
    text-decoration: none;
    border: none;
    background: none;
    cursor: pointer;
    line-height: 1.2;
    gap: 4px;
    transition: color 0.2s;
  }

  .btn-nav-item img {
    width: 30px;
    height: 30px;
  }

  .btn-nav-item:active {
    color: #222;
  }

  /* 아이콘 겹침 래퍼: 기본/눌림 이미지를 같은 자리에 겹쳐 둠 */
  .nav-icon-stack {
    position: relative;
    display: block;
    width: 30px;
    height: 30px;
  }

  .nav-icon-stack img {
    position: absolute;
    top: 0;
    left: 0;
  }

  /* 눌림 상태: src를 바꾸지 않고 투명도로만 전환 (로딩 전 깨짐 방지) */
  .nav-icon-press {
    opacity: 0;
  }

  .btn-nav-item[data-pressed="true"] .nav-icon-press {
    opacity: 1;
  }

  .btn-nav-item[data-pressed="true"] .nav-icon-base {
    opacity: 0;
  }

  /* 활성 상태일 때 font 색상 진하게 */
  .btn-nav-item[data-active="true"] {
    color: #161616;
  }

  /* 말풍선 스타일 */
  /* 페이지별 svg 공통 규칙(예: .nv-mypage svg {display:block})보다 특이도를 높여 숨김 상태가 유지되도록 .bottom-nav로 한정 */
  .bottom-nav .nav-speech-bubble {
    display: none;
  }

  .bottom-nav .nav-speech-bubble[data-visible="true"] {
    display: block;
    animation: speechBubblePopIn 0.3s ease-out;
  }

  /* 위치는 left로 잡으므로 애니메이션은 크기/투명도만 변경 (translateX를 쓰면 등장 시 위치가 튐) */
  @keyframes speechBubblePopIn {
    0% {
      opacity: 0;
      transform: scale(0.8);
    }
    100% {
      opacity: 1;
      transform: scale(1);
    }
  }

</style>

<?php
// 공통 바텀시트 템플릿 로드
require_once __DIR__ . '/../_partial/bottom_sheet_template.php';

// 로그인 안내 바텀 시트 팝업
renderBottomSheet(
  'loginGuidePanel',
  t('로그인 안내'),
  '<p>' . t('로그인이 필요한 서비스입니다.') . '</p><p>' . t('로그인 하시겠습니까?') . '</p>',
  t('로그인 및 회원가입'),
  'btnLoginGuide',
  '',
  'bottom-sheet-content-container',
  'bottom-sheet-content-body'
);
?>

<?php
// 이력서 선택 바텀 시트 팝업
renderSelectBottomSheet(
  'resumeSelectPanel',
  t('이력서'),
  '<p>' . t('이력서 페이지로') . '<br>' . t('이동하시겠습니까?') . '</p>',
  t('이력서 목록'),
  'btnResumeListPanel',
  '',
  t('이력서 등록'),
  'btnResumeWritePanel',
  '',
  '',
  'bottom-sheet-content-body'
);

// 채용공고 선택 바텀 시트 팝업
renderSelectBottomSheet(
  'recruitSelectPanel',
  t('채용공고'),
  '<p>' . t('채용공고 페이지로') . '<br>' . t('이동하시겠습니까?') . '</p>',
  t('채용공고 목록'),
  'btnRecruitListPanel',
  '',
  t('채용공고 등록'),
  'btnRecruitWritePanel',
  '',
  '',
  'bottom-sheet-content-body'
);
?>

<script>
  // 로그인 안내 팝업 버튼 클릭 이벤트
  $(document).on('click', '#btnLoginGuide', function() {
    location.href = '/member/login';
  });

  // 이력서 선택 팝업 버튼 클릭 이벤트
  $(document).on('click', '#btnResumeListPanel', function() {
    location.href = "/mypage/resume_list";
  });

  $(document).on('click', '#btnResumeWritePanel', function() {
    // 이력서 최대 2개 제한 확인 (하단 메뉴 → 패널 → 등록 경로 공통)
    comAjax("/mypage_proc/resume_limit_check", {}, function(ret) {
      if (ret.code != "00") {
        commonAlert(ret.msg, function() {});
        return;
      }

      // 새 이력서 작성을 위해 임시저장 데이터 초기화
      // 새 이력서는 ru_idx가 0이므로 해당 키들을 삭제 (resume_write1 의 임시저장은 sessionStorage 에 있다)
      sessionStorage.removeItem("resume_draft_0_step1");
      sessionStorage.removeItem("resume_draft_0_step4");
      sessionStorage.removeItem("resume_from_preview");

      location.href = "/mypage/resume_write1";
    });
  });

  // 채용공고 선택 팝업 버튼 클릭 이벤트
  $(document).on('click', '#btnRecruitListPanel', function() {
    location.href = "/compage/recruit_list";
  });

  $(document).on('click', '#btnRecruitWritePanel', function() {
    // 새 채용공고 작성을 위해 임시저장 데이터 초기화
    // 새 채용공고는 rc_idx가 0이므로 해당 키들을 삭제
    localStorage.removeItem("recruit_draft_0_page1");
    localStorage.removeItem("recruit_draft_0_page2");
    localStorage.removeItem("recruit_draft_0_page3");
    localStorage.removeItem("recruit_draft_0_page4");
    localStorage.removeItem("recruit_draft_0_page5");

    location.href = "/compage/recruit_write1_1";
  });

  // 모든 바텀시트에 Swipe 기능 초기화 (initPanelSwipe는 main.js에서 정의됨)
  window.addEventListener('DOMContentLoaded', function() {
    initPanelSwipe('loginGuidePanel');
    initPanelSwipe('resumeSelectPanel');
    initPanelSwipe('recruitSelectPanel');
  });

  /**
   * openPanel/closePanel 함수는 main.js에 통합되어 있습니다.
   * 모든 로직이 main.js에 있어 유지보수가 용이합니다.
   *
   * 배경 클릭 시 패널 닫기 로직도 main.js의 setTogglePanel() 내부에 이미 구현되어 있습니다.
   */

  /**
   * 이력서 등록 말풍선이 가리킬 이력서 ID (MEM) - 없으면 0
   * - 가입 때 저장한 ID(localStorage)가 서버가 내려준 본인 노출 이력서 목록(NOWJOB_MY_RESUME_IDS)에 있을 때만 유효
   * - 삭제·비공개·다른 회원 로그인이면 목록에 없으므로 무효 → 저장값도 함께 지운다
   */
  function getResumeBubbleTargetId() {
    try {
      var flag = localStorage.getItem('nowjob_resume_registered_bubble');
      var storedId = parseInt(localStorage.getItem('nowjob_resume_registered_id') || '', 10);
      var ids = window.NOWJOB_MY_RESUME_IDS || [];
      if (flag === '1' && storedId && ids.indexOf(storedId) !== -1) {
        return storedId;
      }
      localStorage.removeItem('nowjob_resume_registered_bubble');
      localStorage.removeItem('nowjob_resume_registered_id');
    } catch (e) {}
    return 0;
  }

  // 이력서 등록 안내 말풍선 (MEM) 클릭: 해당 이력서 상세로 이동 후 말풍선 상태 정리
  $(document).on('click', '#resumeRegisteredBubble', function() {
    var targetId = getResumeBubbleTargetId();
    $('#resumeRegisteredBubble').attr('data-visible', 'false');
    if (!targetId) return;
    try {
      localStorage.removeItem('nowjob_resume_registered_bubble');
      localStorage.removeItem('nowjob_resume_registered_id');
    } catch (e) {}
    location.href = '/mypage/resume_view/' + targetId;
  });

  // 채용공고 등록 안내 말풍선 (COMP) - 미인증이면 인증 저장 후 바로 등록 페이지 이동
  $(document).on('click', '#recruitBubble', function() {
    var goWrite = function() {
      location.href = '/compage/recruit_write1_1';
    };
    // 미인증이면 사업자정보 인증 바텀시트가 열리고 인증 완료 시 goWrite 실행
    if (typeof requireCompCertWithGuide === 'function' && !requireCompCertWithGuide(goWrite)) {
      return;
    }
    goWrite();
  });

  // DOMContentLoaded: MEM 사용자의 이력서 등록 말풍선은 서버 목록에 가리킬 이력서가 있을 때만 표시
  window.addEventListener('DOMContentLoaded', function() {
    var resumeBubble = document.getElementById('resumeRegisteredBubble');
    if (resumeBubble && getResumeBubbleTargetId()) {
      resumeBubble.setAttribute('data-visible', 'true');
    }
  });
</script>

<script>
  /**
   * 기업정보 입력 팝업 호출 함수 (모바일용) - 전역 함수
   * 바텀시트 형태로 변경됨
   */
  // onDone: 사업자 인증 저장 성공 후 실행할 콜백 (없으면 페이지 새로고침)
  window.openCompInfoPopup = function(onDone) {
    var $panel = document.getElementById('compInfoPanel');
    window.__compCertDone = typeof onDone === 'function' ? onDone : null;

    if (!$panel) {
      commonAlert(t("기업정보 입력 팝업을 불러올 수 없습니다.<br>페이지를 새로고침 후 다시 시도해주세요."), function() {});
      return;
    }

    // fMemUpdateType 함수가 존재하면 호출 (바텀시트 열기 포함)
    if (typeof fMemUpdateType === 'function') {
      fMemUpdateType('all');
    } else if (typeof openCompInfoPanel === 'function') {
      // fMemUpdateType이 없으면 직접 바텀시트 열기
      openCompInfoPanel();
    }
  };

  /**
   * 기업 인증 확인 함수 (모바일용) - 전역 함수
   * 기업 미인증 시 팝업 표시 및 false 반환
   */
  // onDone: 인증 완료 후 이어서 실행할 동작 (미인증 상태에서만 사용됨)
  window.requireCompCertWithGuide = function(onDone) {
    // 로그인 여부 확인
    if (!window.NOWJOB_COMP_INFO || !NOWJOB_COMP_INFO.isLogin) {
      openPopup('alert2', {
        content: t("로그인 후 이용해주세요."),
        firstButton: t('확인'),
        removeClose: false,
        firstCallback: function() {
          location.href = '/member/login';
        }
      });
      return false;
    }

    // 기업회원 확인
    if (NOWJOB_COMP_INFO.userType !== 'COMP') {
      openPopup('alert2', {
        content: t("기업회원만 채용공고 작성이 가능합니다."),
        firstButton: t('확인'),
        removeClose: false
      });
      return false;
    }

    // 기업 인증 확인
    if (!NOWJOB_COMP_INFO.hasCompCert) {
      // 안내 팝업 없이 바로 사업자등록 인증 바텀시트 노출
      openCompInfoPopup(onDone);
      return false;
    }

    return true;
  };

  /**
   * 채용공고 페이지 이동 처리 공통 함수 (전역 함수)
   * 사업자 등록 확인 후 채용공고 목록/등록 선택 팝업 표시
   */
  window.handleRecruitPageNavigation = function() {
    // 기업 인증 확인 (미인증이면 인증 완료 후 선택 팝업 표시)
    if (!requireCompCertWithGuide(function() {
      openPanel(document.getElementById('recruitSelectPanel'));
    })) {
      return;
    }

    // 바텀 시트 형태의 채용공고 선택 팝업 표시
    openPanel(document.getElementById('recruitSelectPanel'));
  };

  /**
   * 개인 회원 이력서 이동 공통 함수 (전역 함수)
   * - 로그인 및 회원 유형을 확인 후 목록/등록 선택 팝업 출력
   */
  window.openResumeNavigationPopup = function() {
    var is_login = "<?= $this->user->isLogin() ? 'Y' : 'N'; ?>";
    if (is_login !== "Y") {
      openPopup('alert2', {
        content: t("로그인 후 이용해주세요."),
        firstButton: t('확인'),
        removeClose: false,
        firstCallback: function() {
          location.href = '/member/login';
        }
      });
      return false;
    }

    var user_type = "<?= $this->user->getUserType(); ?>";
    if (user_type !== "MEM") {
      openPopup('alert2', {
        content: t("일반회원만 이력서 작성이 가능합니다."),
        firstButton: t('확인'),
        removeClose: false
      });
      return false;
    }

    // 바텀 시트 형태의 이력서 선택 팝업 표시
    openPanel(document.getElementById('resumeSelectPanel'));
    return true;
  };

  window.addEventListener('DOMContentLoaded', function() {
    // 공고등록 버튼 클릭 이벤트 (기업회원일 경우)
    $("#btnRecruitWrite").click(function(e) {
      e.preventDefault();
      handleRecruitPageNavigation();
    });

    // 이력서등록 버튼 클릭 이벤트 (개인회원일 경우)
    $("#btnResumeWrite").click(function(e) {
      e.preventDefault();
      openResumeNavigationPopup();
    });
  });
</script>