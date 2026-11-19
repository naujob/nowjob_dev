<style>
  /* 메인 비주얼 헤더 스타일 */
  .main-visual-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 1.25rem;
    background-color: #fff;
    /* 스크롤해도 화면 위에 고정 (sticky는 .page-recruit 의 overflow 때문에 붙지 않아 fixed 사용) */
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 10;
  }

  /* fixed 헤더가 빠진 자리를 메워 아래 내용이 헤더 뒤로 가려지지 않게 한다 (헤더 높이: 패딩 1rem*2 + 로고 2rem) */
  .main-visual-header-spacer {
    height: 4rem;
  }

  .main-visual-header .logo {
    width: auto;
    height: 2rem;
  }

  .main-visual-header .logo img {
    height: 100%;
    width: auto;
  }

  .main-visual-header .profile-icon {
    width: 2rem;
    height: 2rem;
    border-radius: 50%;
    background-color: #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
  }

  .main-visual-header .profile-icon i {
    font-size: 1.125rem;
    color: #666;
  }

  /* 오른쪽 묶음: 언어 스위치 + 프로필 (로고는 왼쪽에 그대로) */
  .main-visual-header .mvh-right {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  /* main_visual.php 용 여백(95px)은 이 헤더에서는 필요 없으므로 0으로 */
  .main-visual-header .mvh-right .lang-switch,
  .main-visual-header .mvh-right .lang-dropdown {
    margin-right: 0;
  }
</style>

<!-- 메인 비주얼 헤더 (fixed라서 자리만 차지하는 빈 칸을 앞에 둔다) -->
<div class="main-visual-header-spacer" aria-hidden="true"></div>
<div class="main-visual-header">
  <div class="logo">
    <img src="/resource/shop/mobile/img/banner/banner_nowjob_logo.svg" alt="NOW JOB">
  </div>

  <div class="mvh-right">
  <?php // 언어 전환 스위치 (헤더 모드: 사용 가능한 언어 버튼 전부, 마크업: _partial/lang_switch.php, 동작: js/m_lang_switch.js)
  $lang_switch_variant = 'header';
  include(APPPATH . 'views/mobile/_partial/lang_switch.php'); ?>
  <?php if ($this->user->getUserType() == "COMP") { ?>
    <!-- 기업 로그인 상태 -->
    <a href="/compage/index" class="profile-icon" aria-label="프로필">
      <img src="/resource/shop/mobile/img/mypage_ic.png" alt="프로필">
    </a>
  <?php } else if ($this->user->getUserType() == "MEM") { ?>
    <!-- 개인 로그인 상태 -->
    <a href="/mypage/index" class="profile-icon" aria-label="프로필">
      <img src="/resource/shop/mobile/img/mypage_ic.png" alt="프로필">
    </a>
  <?php } else { ?>
    <!-- 비로그인 상태 -->
    <a href="/member/login" class="profile-icon" aria-label="프로필">
      <img src="/resource/shop/mobile/img/mypage_ic.png" alt="프로필">
    </a>
  <?php } ?>
  </div>

  <!-- 알림 패널 - 주석처리됨 -->
  <!-- <a href="#alarmPanel" aria-haspopup="dialog" aria-controls="alarmPanel" class="btn-alarm js-toggle-panel">
        <span class="sr-text">미확인 알림메세지</span>
        <span class="cnt"><?= $g_alarm_cnt ?></span>
      </a> -->
</div>