<?php
/**
 * 목록 카드의 "내가 한 일" 딱지 (제안·지원·통화) — PC·모바일 공용
 * 카드 왼쪽 위 모서리에 진한 색 딱지로 붙는다. 글자 + 날짜 (예: 지원 12.28)
 * 인재 목록: 기업회원이 제안·통화한 인재 / 공고 목록: 개인회원이 지원한 공고
 * 쓰는 곳 : web/_partial/resume_list_card.php, web/_partial/recruit_list_card.php,
 *           mobile/_partial/resume_list_card.php, mobile/_partial/recruit_list_card.php
 * 모양    : PC resource/shop/web/css/card_v2.css, 모바일 resource/shop/mobile/css/m_card_v2.css 의 .act-tabs
 *
 * 받는 변수:
 *   $act_badges - membermodel::addResumeActivityBadges() / addRecruitActivityBadges() 가 행에 붙인 act_badges
 *                 array(array(type: propose|apply|call, date: "12.28"), ...). 없거나 비어 있으면 아무것도 그리지 않는다
 *
 * 카드 쪽 약속: 딱지가 있는 카드는 카드 요소에 data-act="true" 를 둔다 (CSS가 딱지 높이만큼 위 여백을 만든다)
 * 딱지는 누르는 버튼이 아니라 기록이다. 종류는 data-type 으로 두고 CSS가 색을 정한다
 */
$act_badges = (isset($act_badges) && is_array($act_badges)) ? $act_badges : array();
// 종류별 글자
$act_badge_labels = array(
  'propose' => t('제안'),
  'apply'   => t('지원'),
  'call'    => t('통화'),
);
// 그릴 수 있는 것만 고른다 (모르는 종류, 날짜 없는 것은 뺀다)
$act_badge_rows = array();
foreach ($act_badges as $act_badge) {
  $act_type = isset($act_badge['type']) ? (string) $act_badge['type'] : '';
  if (isset($act_badge_labels[$act_type]) && !empty($act_badge['date'])) {
    $act_badge_rows[] = array('type' => $act_type, 'date' => (string) $act_badge['date']);
  }
}
if (!empty($act_badge_rows)) :
?><div class="act-tabs"><?php foreach ($act_badge_rows as $act_badge) : ?><span class="act-tab" data-type="<?= $act_badge['type'] ?>"><?= htmlspecialchars($act_badge_labels[$act_badge['type']], ENT_QUOTES, 'UTF-8') ?> <b data-lang-skip><?= htmlspecialchars($act_badge['date'], ENT_QUOTES, 'UTF-8') ?></b></span><?php endforeach; ?></div><?php endif; ?>
