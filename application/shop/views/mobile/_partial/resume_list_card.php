<?php
/**
 * 인재목록(hr_list) 인재 카드 목록 — 서버 렌더링 전용 파셜
 * hr_list.php 첫 화면과 resume_proc::search_list2025(render=html) AJAX 응답이 이 파일 하나로 같은 카드를 그린다
 *
 * 사용 전 설정 변수:
 *   $card_list - formatResumeListRows() + member_model->addResumeChatBadgeInfo()를 거친 인재 목록
 *
 * 인재·회원이 입력한 값(이름/국적/주소/채팅 속성)은 이스케이프하고,
 * ru_work_img / ru_week / ru_work_type / ru_price_type / ru_recom_badge 는 서버 헬퍼가 만든 HTML이라 그대로 출력한다
 */
$card_list = (isset($card_list) && is_array($card_list)) ? $card_list : array();
// 광고 칸 간격: 목록 화면(hr_list)에서만 10 이상 값을 넘긴다. 0(기본)이면 광고 없이 카드만 그린다 (지도·북마크·매칭 등 다른 화면 보호)
$card_ad_every = isset($card_ad_every) ? (int) $card_ad_every : 0;
$card_index = 0;
foreach ($card_list as $row) :
  $card_index++;
  $card_is_recomm = !empty($row['pm_idx']);
  $card_chat_rm_idx = isset($row['chat_rm_idx']) ? $row['chat_rm_idx'] : '';
  $card_chat_type = isset($row['chat_type']) ? $row['chat_type'] : '';
  $card_badge = isset($row['ru_work_badge']) ? $row['ru_work_badge'] : $row['ru_work_img'];
  $card_info = array();
  if ($row['mm_nation'] !== '' && $row['mm_nation'] !== null) $card_info[] = t_list($row['mm_nation']); // 국적 표시는 항목별로 번역 (사전에 없으면 원문 그대로)
  if ($row['mm_age'] > 0) $card_info[] = $row['mm_age'] . t('대');
  // 내가 제안·통화한 기록: 있으면 카드 왼쪽 위 모서리에 딱지를 붙인다 (PC와 같은 조각, data-act 로 위 여백을 만든다)
  $act_badges = (isset($row['act_badges']) && is_array($row['act_badges'])) ? $row['act_badges'] : array();
?>
<li class="list-item">
  <div class="content-li<?= $card_is_recomm ? ' recomm' : '' ?>"
       data-act="<?= !empty($act_badges) ? 'true' : 'false' ?>"
       data-ru_idx="<?= htmlspecialchars($row['ru_idx'], ENT_QUOTES, 'UTF-8') ?>"
       data-mm_idx="<?= htmlspecialchars($row['mm_idx'], ENT_QUOTES, 'UTF-8') ?>">
    <?php include APPPATH . 'views/web/_partial/activity_badges.php'; ?>
    <div class="content-info">
      <div class="content-body">
        <div class="desc">
          <div class="wicon"><?= $card_badge ?></div>
          <div class="title ellipsis"><?= htmlspecialchars($row['ru_name'], ENT_QUOTES, 'UTF-8') ?></div>
          <div class="summary days"><ul class="working-day"><?= $row['ru_week'] ?></ul></div>
          <div class="summary info-line"><?php foreach ($card_info as $info) : ?><p><?= htmlspecialchars($info, ENT_QUOTES, 'UTF-8') ?></p><?php endforeach; ?><p class="addr"><?= htmlspecialchars($row['ad_addr'], ENT_QUOTES, 'UTF-8') ?></p></div>
        </div>
        <div class="summary-container">
          <div class="summary3"><?= $row['ru_work_type'] ?></div>
          <?php if (!empty($card_show_job_link) && !empty($row['rc_idx'])) : ?><a href="/recruit/job_post/<?= (int) $row['rc_idx'] ?>" class="job-link"><?= t('지원한 공고') ?></a><?php endif; ?>
          <div class="summary2"><p class="period pricetype"><?= $row['ru_price_type'] ?></p></div>
        </div>
      </div>
    </div>
  </div>
</li>
<?php if ($card_ad_every > 0 && $card_index % $card_ad_every === 0) : ?>
<?php $m_ad_banner = mobileAdBannerHtml(); ?>
<li class="list-item ad-item-adsense">
  <div class="adsense-wrapper">
    <?php if ($m_ad_banner !== '') : ?><?= $m_ad_banner ?><?php else : ?>
    <ins class="adsbygoogle" style="display:block" data-ad-format="fluid" data-ad-layout-key="-hd+j-2v-68+mb" data-ad-client="ca-pub-7573726661605583" data-ad-slot="9872127954"></ins>
    <?php endif; ?>
  </div>
</li>
<?php endif; ?>
<?php endforeach; ?>
