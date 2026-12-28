<?php
// 제안할 공고 고르기 패널 (인재 상세의 "제안하기"). PC·모바일이 이 파일 하나를 같이 쓴다
//   PC     : web/resume/hr_post.php                ($pp_id = 'selectPanel')
//   모바일 : mobile/_partial/hr_post_sheets.php    ($pp_id = 'selectPanel_hrPost')
// 목록은 여기서 그리지 않는다. 패널을 열 때 스크립트(resource/shop/web/js/propose_picker.js)가
// /resume_proc/propose_recruit_list 에서 20건씩 받아 .pp-list 에 채운다
// 모양은 resource/shop/web/css/nv_propose_picker.css
//
// 패널 상태 (스크립트가 바꾸고 CSS가 읽는다)
//   data-list-state : idle(아직 안 받음) / loading(받는 중) / loaded(받음) / error(실패)
//   data-empty      : none(목록 있음) / all(등록된 공고 없음) / search(검색 결과 없음)
//   data-more       : true(아래로 더 있음) / false
//
// 쓰는 변수
//   $pp_id              패널 id
//   $pp_submit_controls 보내기를 누를 때 닫을 패널 id. 모바일은 패널 id(누르면 패널이 닫힘), PC는 ''(패널을 열어 둠)
// JS로 값이 바뀌는 곳에는 data-lang-skip 을 붙인다 (모바일 언어 전환의 글자 옮기기 대상에서 뺀다)
$pp_id = isset($pp_id) ? $pp_id : 'selectPanel';
$pp_submit_controls = isset($pp_submit_controls) ? $pp_submit_controls : $pp_id;
$pp_id_attr = htmlspecialchars($pp_id, ENT_QUOTES, 'UTF-8');
// 지금 보고 있는 인재의 이력서 번호: 목록을 받을 때 함께 보내 "이미 제안" 표시를 받는다
$pp_ru_idx = isset($info["ru_idx"]) ? (int) $info["ru_idx"] : 0;
?>
<div id="<?= $pp_id_attr ?>" class="layer-panel card-type pp-panel" tabindex="-1" data-disable-form-reset="true" data-list-state="idle" data-empty="none" data-more="false" data-ru_idx="<?= $pp_ru_idx ?>">
  <div class="panel-container pp">
    <div class="pp-h">
      <h2 class="pp-title"><?= t('진행중인 채용공고') ?><b class="pp-n" data-lang-skip></b></h2>
      <button type="button" aria-controls="<?= $pp_id_attr ?>" class="btn-close-panel js-toggle-panel"><span class="sr-text"><?= t('닫기') ?></span></button>
    </div>
    <div class="pp-f">
      <label class="pp-in">
        <span class="sr-text"><?= t('공고명 검색') ?></span>
        <input type="search" class="pp-q" placeholder="<?= t('공고명 검색') ?>" autocomplete="off" maxlength="50" enterkeyhint="search">
        <?php // 검색어 지우기: 입력한 글자가 있을 때만 보인다 (CSS가 입력 칸이 비었는지 보고 숨긴다) ?>
        <button type="button" class="pp-clear"><span class="sr-text"><?= t('검색어 지우기') ?></span></button>
      </label>
    </div>
    <div class="pp-b">
      <ul class="pp-list" data-lang-skip></ul>
      <p class="pp-more" aria-hidden="true"><span class="pp-spin"></span></p>
      <p class="pp-none pp-none-all"><?= t('등록된 채용공고가 없습니다.') ?></p>
      <p class="pp-none pp-none-search"><?= t('검색 결과가 없습니다.') ?></p>
      <div class="pp-err">
        <p><?= t('공고 목록을 불러오지 못했습니다.') ?></p>
        <button type="button" class="pp-retry"><?= t('다시 시도') ?></button>
      </div>
    </div>
    <div class="pp-foot">
      <?php if ($pp_submit_controls !== '') : ?>
        <button type="button" aria-controls="<?= htmlspecialchars($pp_submit_controls, ENT_QUOTES, 'UTF-8') ?>" class="btnProcess btn btn-primary js-toggle-panel"><?= t('보내기') ?></button>
      <?php else : ?>
        <button type="button" class="btnProcess btn btn-primary"><?= t('보내기') ?></button>
      <?php endif; ?>
    </div>
  </div>
</div>
