<?php
// PC 언어 전환 스위치 공통 마크업 (_layout/basic.php 헤더에서 include)
// 버튼 목록은 i18n_helper.php :: site_lang_registry() 에서 만든다 → 언어를 추가할 때 이 파일을 고치지 않는다
//   - 새 언어 추가: site_lang_registry() 에 한 줄 + 아래 $lang_switch_names 에 이름 하나
//   - 동작(주소·사전·문구 전환)은 _layout/basic.php 의 스크립트가 버튼의 data-* 값을 읽어 처리한다
$lang_switch_now = site_lang();
$lang_switch_registry = site_lang_registry();

// 주소 접두어 목록 (예: /zh) — 전환 시 현재 주소에서 접두어를 떼기 위해 쓴다
$lang_switch_prefixes = array();
foreach ($lang_switch_registry as $lang_switch_info) {
  if ($lang_switch_info['prefix'] !== '') {
    $lang_switch_prefixes[] = $lang_switch_info['prefix'];
  }
}

// 목록에 보일 언어 이름 (그 나라 말로)
$lang_switch_names = array('ko' => '한국어', 'zh' => '中文', 'en' => 'English', 'ru' => 'Русский');
?>
<div class="lang-switch ls-wrap" data-lang="<?= $lang_switch_now ?>" data-prefixes="<?= htmlspecialchars(implode(',', $lang_switch_prefixes), ENT_QUOTES, 'UTF-8') ?>">
  <button type="button" class="ls-btn" aria-haspopup="true" aria-expanded="false" aria-label="<?= t('언어 선택') ?>">
<?php foreach ($lang_switch_registry as $lang_switch_code => $lang_switch_info) : ?>
    <span class="ls-cur" data-v="<?= $lang_switch_code ?>"><?= isset($lang_switch_names[$lang_switch_code]) ? $lang_switch_names[$lang_switch_code] : $lang_switch_info['label'] ?></span>
<?php endforeach; ?>
    <svg class="ls-caret" viewBox="0 0 10 10" aria-hidden="true" focusable="false"><path d="M2 3.5l3 3 3-3" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
  </button>
  <div class="ls-menu" role="group" aria-label="<?= t('언어 선택') ?>" hidden>
<?php foreach ($lang_switch_registry as $lang_switch_code => $lang_switch_info) :
  // 사전 파일은 캐시 무효화용 버전을 붙여 넘긴다 (사전이 없는 언어는 빈 값)
  $lang_switch_dict_url = ($lang_switch_info['dict'] !== '') ? $lang_switch_info['dict'] . '?v=' . getFileVersion($lang_switch_info['dict']) : '';
?>
    <button type="button" class="lang-switch-btn ls-opt" data-lang-value="<?= $lang_switch_code ?>" data-lang-prefix="<?= $lang_switch_info['prefix'] ?>" data-lang-html="<?= $lang_switch_info['html_lang'] ?>" data-lang-dict="<?= $lang_switch_dict_url ?>" lang="<?= $lang_switch_info['lang_attr'] ?>" aria-pressed="<?= $lang_switch_now === $lang_switch_code ? 'true' : 'false' ?>">
      <b class="ls-code"><?= strtoupper($lang_switch_code) ?></b>
      <span class="ls-name"><?= isset($lang_switch_names[$lang_switch_code]) ? $lang_switch_names[$lang_switch_code] : $lang_switch_info['label'] ?></span>
      <svg class="ls-check" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>
<?php endforeach; ?>
  </div>
</div>
<script>
// 언어 버튼: 누르면 아래로 목록 열고 닫기 (바깥 누르기·Esc·언어 고르면 닫힘)
(function () {
  var wrap = document.currentScript.previousElementSibling, btn = wrap.querySelector('.ls-btn'), menu = wrap.querySelector('.ls-menu');
  function set(open) { menu.hidden = !open; btn.setAttribute('aria-expanded', open ? 'true' : 'false'); }
  btn.addEventListener('click', function (e) { e.stopPropagation(); set(menu.hidden); });
  menu.addEventListener('click', function (e) { if (e.target.closest('.ls-opt')) { setTimeout(function () { set(false); }, 120); } });
  document.addEventListener('click', function (e) { if (!wrap.contains(e.target)) { set(false); } });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !menu.hidden) { set(false); btn.focus(); } });
})();
</script>
