<?php
// 언어 전환 스위치 공통 마크업
// $lang_switch_variant 값으로 놓이는 자리를 고른다 (모양은 css/m_lang_switch.css, 동작은 js/m_lang_switch.js)
//   'header' : 채용목록·인재목록 상단 헤더 (main_visual_header.php, main_visual_top_bar.php) — 사용 가능한 언어 버튼을 전부 보여준다
//   'float'  : 그 밖의 모든 화면 오른쪽 아래 플로팅 (_layout/basic.php) — 토글 버튼 1개만 보여준다
//   'top'    : 상단 바 (compage/recruit_write1_1.php) — 토글 버튼 1개만 보여준다 (mypage/resume_write1.php 는 스위치를 뺐다)
//   'stack'  : 상세 화면 플로팅 액션 그룹(#floating-actions) 맨 위 (job_post.php, hr_post.php) — 토글 버튼 1개만 보여준다
// 보일 버튼 규칙과 언어 목록, 국기 그림은 _partial/lang_switch_lib.php 에 있다 (lang_switch_codes · lang_switch_registry · lang_switch_flag_svg)
// 토글 규칙(header 제외)은 lang_switch_codes() 주석을 본다.
include_once(APPPATH . 'views/mobile/_partial/lang_switch_lib.php');

$lang_switch_variant = isset($lang_switch_variant) ? $lang_switch_variant : 'header';
// float 자리에서만 쓰는 값: 하단 메뉴가 있는 화면이면 true (basic.php 가 설정)
$lang_switch_nav = isset($lang_switch_nav) ? $lang_switch_nav : false;
// 현재 언어 (모바일은 site_lang 쿠키 기준 — i18n_helper::site_lang())
$lang_switch_now = site_lang();
$lang_switch_registry = lang_switch_registry();

// 이 자리에 보일 버튼 언어 코드 목록
$lang_switch_codes = lang_switch_codes($lang_switch_variant, $lang_switch_now);

// 호출하는 화면이 $lang_switch_hide_when_ko = true 로 켜면, 현재 언어가 ko일 때 스위치를 숨긴다
// (job_post·hr_post·job_map·hr_map). 숨긴 자리도 "자리가 있었다"로 표시해야 basic.php 의 플로팅이 중복으로 뜨지 않는다
$lang_switch_hidden = !empty($lang_switch_hide_when_ko) && $lang_switch_now === 'ko';
if ($lang_switch_hidden) {
  $lang_switch_codes = array();
}
// 자리 표시: 버튼을 그렸거나 ko에서 숨겼다면 basic.php 가 플로팅을 그리지 않도록 $GLOBALS 에 남긴다
// (이 한 줄이 유일한 설정 지점이다. basic.php 는 본문 partial 이 끝난 뒤의 이 값을 본다)
if (!empty($lang_switch_codes) || $lang_switch_hidden) {
  $GLOBALS['lang_switch_drawn'] = true;
}

// 보일 버튼이 없으면 아무것도 그리지 않는다 (플로팅 wrapper 포함)
if (!empty($lang_switch_codes)) :
  // 같은 화면에 스위치가 여러 개 있어도 별 모양 id가 겹치지 않도록 자리마다 다른 id를 쓴다
  $lang_switch_star_id = 'm-flag-cn-star-' . $lang_switch_variant;
  $lang_switch_count = count($lang_switch_codes);
  ?>
  <?php if ($lang_switch_variant === 'stack') : include(APPPATH . 'views/mobile/_partial/lang_switch_stack.php'); else : ?>
  <?php if ($lang_switch_variant === 'float') : ?>
  <div id="langSwitchFloat" class="lang-float" data-nav="<?= $lang_switch_nav ? 'true' : 'false' ?>" data-hidden="false" data-compact="false">
  <?php endif; ?>
  <?php if ($lang_switch_variant === 'header' && $lang_switch_count >= 3) :
    // 언어가 3개 이상이면 현재 언어 하나만 보이고, 누르면 목록이 펼쳐진다 (2개 이하는 아래 토글 그대로)
    $lang_switch_item_html = array();
    foreach ($lang_switch_codes as $lang_switch_code) {
      $lang_switch_info = $lang_switch_registry[$lang_switch_code];
      $lang_switch_flag_html = lang_switch_flag_svg($lang_switch_info['flag'], $lang_switch_star_id);
      $lang_switch_item_html[$lang_switch_code] = $lang_switch_flag_html . '<span>' . $lang_switch_info['label'] . '</span>';
    }
    // 처음 보이는 글자: 현재 언어 (목록에 없으면 첫 번째 언어)
    $lang_switch_current_code = isset($lang_switch_item_html[$lang_switch_now]) ? $lang_switch_now : $lang_switch_codes[0];
  ?>
  <div class="lang-dropdown" data-lang="<?= $lang_switch_now ?>" data-open="false">
    <button type="button" class="lang-dd-btn" aria-haspopup="listbox" aria-expanded="false" aria-label="<?= t('언어 선택') ?>">
      <span class="lang-dd-current"><?= $lang_switch_item_html[$lang_switch_current_code] ?></span>
      <i class="lang-dd-caret" aria-hidden="true"></i>
    </button>
    <div class="lang-dd-list" role="listbox">
      <?php foreach ($lang_switch_codes as $lang_switch_code) : ?>
      <button type="button" class="lang-dd-item" role="option" data-lang-value="<?= $lang_switch_code ?>" lang="<?= $lang_switch_registry[$lang_switch_code]['lang_attr'] ?>" aria-pressed="<?= $lang_switch_now === $lang_switch_code ? 'true' : 'false' ?>"><?= $lang_switch_item_html[$lang_switch_code] ?></button>
      <?php endforeach; ?>
    </div>
  </div>
  <?php else : ?>
  <div class="lang-switch"<?= !empty($lang_switch_hide_when_ko) ? ' data-hide-when-ko="true"' : '' ?> data-lang="<?= $lang_switch_now ?>" data-count="<?= $lang_switch_count ?>" role="group" aria-label="<?= t('언어 선택') ?>">
    <?php foreach ($lang_switch_codes as $lang_switch_code) :
      $lang_switch_info = $lang_switch_registry[$lang_switch_code];
      $lang_switch_flag_html = lang_switch_flag_svg($lang_switch_info['flag'], $lang_switch_star_id);
    ?>
    <button type="button" class="lang-switch-btn" data-lang-value="<?= $lang_switch_code ?>" lang="<?= $lang_switch_info['lang_attr'] ?>" aria-pressed="<?= $lang_switch_now === $lang_switch_code ? 'true' : 'false' ?>"<?php if ($lang_switch_count === 1) : ?> data-alt-value="<?= $lang_switch_now ?>" data-alt-lang="<?= $lang_switch_registry[$lang_switch_now]['lang_attr'] ?>"<?php endif; ?>>
      <?= $lang_switch_flag_html ?>
      <span<?= $lang_switch_variant === 'stack' ? ' class="action-label"' : '' ?>><?= $lang_switch_info['label'] ?></span>
    </button>
    <?php endforeach; ?>
    <?php if ($lang_switch_count === 1) :
      // 버튼 하나짜리 토글: AJAX 전환 후 버튼을 반대 언어 모양으로 바꿀 때 쓸 내용 (m_lang_switch.js 가 교체)
      $lang_switch_alt_info = $lang_switch_registry[$lang_switch_now];
      $lang_switch_alt_flag = lang_switch_flag_svg($lang_switch_alt_info['flag'], $lang_switch_star_id);
    ?>
    <template class="lang-switch-alt"><?= $lang_switch_alt_flag ?><span<?= $lang_switch_variant === 'stack' ? ' class="action-label"' : '' ?>><?= $lang_switch_alt_info['label'] ?></span></template>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <?php if ($lang_switch_variant === 'float') : ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>
<?php endif; ?>
