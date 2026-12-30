<?php
// 최근 통화 한 줄 (인재 상세의 "전화하기" 버튼 바로 아래). PC·모바일이 이 파일 하나를 같이 쓴다
//   PC     : web/resume/hr_post.php     (.btn-group 안, #btnCallResume 아래)
//   모바일 : mobile/resume/hr_post.php  (#floating-actions 안, #btnGoChat 아래. $ch_float = true)
// 로그인한 기업이 이 인재에게 안심번호로 건 가장 최근 통화 시각을 보여 주고, 누르면 통화 기록 팝업을 띄운다
// 누름·팝업·통화 뒤 갱신은 /resource/shop/web/js/resume_call_history.js, 모양은 /resource/shop/web/css/nv_propose_picker.css
//
// 상태 (스크립트가 바꾸고 CSS가 읽는다)
//   data-visible : true(통화 기록 있음) / false(없음 → 숨김. 통화 뒤 스크립트가 켠다)
//   data-loading : true(내역 받는 중) / false
//
// 쓰는 변수
//   $call_history  buildResumeCallHistory() 결과 (resume::hr_post 가 넣는다)
//   $ch_ru_idx     이력서 번호
//   $ch_float      true 면 모바일 플로팅 버튼 묶음용 알약 모양
// 날짜는 스크립트가 바꾸므로 data-lang-skip 을 붙인다 (모바일 언어 전환의 글자 옮기기에서 뺀다)
$ch_history = (isset($call_history) && is_array($call_history)) ? $call_history : array();
$ch_visible = !empty($ch_history["visible"]);
$ch_line_date = isset($ch_history["line_date"]) ? (string) $ch_history["line_date"] : "";
$ch_ru_idx = isset($ch_ru_idx) ? (int) $ch_ru_idx : 0;
$ch_float = !empty($ch_float);
?>
<button type="button" class="call-history-line js-call-history<?= $ch_float ? ' call-history-line--float' : '' ?>" data-visible="<?= $ch_visible ? 'true' : 'false' ?>" data-loading="false" data-ru_idx="<?= $ch_ru_idx ?>">
  <span><?= t('최근 통화') ?></span>
  <span class="js-call-history-date" data-lang-skip><?= htmlspecialchars($ch_line_date, ENT_QUOTES, 'UTF-8') ?></span>
  <i class="fa fa-angle-right call-history-arrow" aria-hidden="true"></i>
</button>
