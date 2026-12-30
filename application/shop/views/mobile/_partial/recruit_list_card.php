<?php
/**
 * 채용목록(job_list) 공고 카드 목록 — 서버 렌더링 전용 파셜
 * job_list.php 첫 화면과 recruit_proc::getRecruitList(render=html) AJAX 응답이 이 파일 하나로 같은 카드를 그린다
 *
 * 사용 전 설정 변수:
 *   $card_list - formatRecruitListRows() + recruitModel::addChatBadgeInfo()를 거친 공고 목록
 *
 * 기업이 입력한 값(공고명/주소 등)은 이스케이프하고, rt_* 값은 서버 헬퍼가 만든 HTML이라 그대로 출력한다
 */
$card_list = (isset($card_list) && is_array($card_list)) ? $card_list : array();
// 광고 칸 간격: 목록 화면(job_list)에서만 20 이상 값을 넘긴다. 0(기본)이면 광고 없이 카드만 그린다 (지도·북마크·매칭 등 다른 화면 보호)
$card_ad_every = isset($card_ad_every) ? (int) $card_ad_every : 0;
$card_index = 0;
foreach ($card_list as $row) :
  $card_index++;
  $card_addr = isset($row['ad_addr']) ? $row['ad_addr'] : '';
  $card_addr = (mb_strlen($card_addr) > 20) ? mb_substr($card_addr, 0, 20) . '...' : $card_addr;
  $card_chat_rm_idx = isset($row['chat_rm_idx']) ? $row['chat_rm_idx'] : '';
  $card_badge = isset($row['rt_work_badge']) ? $row['rt_work_badge'] : $row['rt_work_img'];
  $card_pay = preg_replace('/\s+(\S+)$/', '<small>$1</small>', trim($row['rt_price_pay']));
  // 내가 지원한 기록: 있으면 카드 왼쪽 위 모서리에 딱지를 붙인다 (PC와 같은 조각, data-act 로 위 여백을 만든다)
  $act_badges = (isset($row['act_badges']) && is_array($row['act_badges'])) ? $row['act_badges'] : array();
?>
<li class="list-item">
  <div class="content-li<?= !empty($row['pm_idx']) ? ' recomm' : '' ?>" data-act="<?= !empty($act_badges) ? 'true' : 'false' ?>" data-rc_idx="<?= htmlspecialchars($row['rc_idx'], ENT_QUOTES, 'UTF-8') ?>">
    <?php include APPPATH . 'views/web/_partial/activity_badges.php'; ?>
    <div class="content-info">
      <div class="content-body">
        <div class="desc">
          <div class="wicon">
            <?= $card_badge ?>
          </div>
          <div class="title ellipsis"><?= htmlspecialchars($row['rc_name'], ENT_QUOTES, 'UTF-8') ?></div>
          <div class="summary">
            <?php // 국적 표시(국적무관 / 내국인 / 외국인)는 항목별로 번역 — PC 카드(web/_partial/recruit_list_card.php)와 같은 방식 ?>
            <p><?= htmlspecialchars(t_list($row['rc_nation_nm']), ENT_QUOTES, 'UTF-8') ?></p>
            <p><?= htmlspecialchars($row['rc_age_nm'], ENT_QUOTES, 'UTF-8') ?></p>
          </div>
          <div class="summary-with-chat">
            <div class="summary area">
              <p><?= htmlspecialchars($card_addr, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
          </div>
        </div>
        <div class="summary-container">
          <div class="summary3"><?= $row['rt_work_type'] ?></div>
          <div class="summary2">
            <p class="period"><?= $row['rt_price_type'] ?></p>
            <p class="amount"><?= $card_pay ?></p>
          </div>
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
