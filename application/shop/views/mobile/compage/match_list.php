<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?php
// 기업회원만 접근 가능 (개인회원 접근 제한)
$show_corp_only_alert = isset($user_type) && $user_type !== "COMP";
?>
<?= getCachCss(RES_PATH . "/css/m_card_v2.css") ?>
<div class="page page-mypage-view nv-head">
  <div class="top-bar">
    <a href="#" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
    <h1 class="title"><?= t('A.I 매칭 리스트') ?></h1>
  </div><!-- //top-bar -->
  <div class="page-content">
    <div class="section my-bookmark">
      <div class="container">
        <?php if (!empty($groups)) : ?>
          <div id="ajaxList" class="mlv2-ru">
          <?php
          $week_kr = [t('일'), t('월'), t('화'), t('수'), t('목'), t('금'), t('토')];
          foreach ($groups as $group) :
            if (empty($group['list'])) continue;
            $ts = strtotime($group['sent_date']);
            $date_label = date('Y.n.j', $ts) . '(' . $week_kr[date('w', $ts)] . t('요일') . ')';
          ?>
            <h2 class="match-date-header"><span><?= $date_label ?></span></h2>
            <div class="result-wrap">
              <ol class="result-list result-list-card">
                <?php
                $card_list = formatResumeListRows($group['list'], getTruncateLength());
                include(APPPATH . 'views/mobile/_partial/resume_list_card.php');
                ?>
              </ol>
            </div>
          <?php endforeach; ?>
          </div>

          <!-- 페이징 -->
          <?php if ($total_pages > 1) : ?>
            <div class="pagination-wrapper visible" style="display:flex;justify-content:center;align-items:center;gap:5px;margin:20px 0;padding:10px 0;">
              <?php if ($page > 1) : ?>
                <a href="?page=<?= $page - 1 ?><?= (isset($_GET['from']) && $_GET['from'] === 'match') ? '&amp;from=match' : '' ?>" class="btn-round btn-secondary" style="padding:8px 12px;border:1px solid #ddd;background:#fff;color:#333;border-radius:4px;text-decoration:none;">◀ <?= t('이전') ?></a>
              <?php endif; ?>
              <span style="align-self:center;font-size:14px;"><?= $page ?> / <?= $total_pages ?></span>
              <?php if ($page < $total_pages) : ?>
                <a href="?page=<?= $page + 1 ?><?= (isset($_GET['from']) && $_GET['from'] === 'match') ? '&amp;from=match' : '' ?>" class="btn-round btn-secondary" style="padding:8px 12px;border:1px solid #ddd;background:#fff;color:#333;border-radius:4px;text-decoration:none;"><?= t('다음') ?> ▶</a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        <?php else : ?>
          <div class="is-empty_v2" style="background:#F4F4F4;padding:40px 20px;text-align:center;">
            <p><?= t('매칭된 인재가 없습니다.') ?></p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div><!-- //page-content -->
</div>

<script>
  var showCorpOnlyAlert = <?= json_encode($show_corp_only_alert) ?>;

  window.addEventListener('DOMContentLoaded', function() {
    // 개인회원 접근 제한
    if (showCorpOnlyAlert) {
      commonAlert(t("기업회원 전용 서비스입니다."), function() {
        location.href = '/recruit/job_list';
      });
      return;
    }

    // content-li 영역 클릭 시 인재 상세정보로 이동
    $(document).on('click', '.content-li', function(e) {
      // 즐겨찾기 버튼 클릭은 제외
      if ($(e.target).closest('.btnBookMark').length > 0) {
        return;
      }

      var ruIdx = $(this).data('ru_idx');
      if (ruIdx) {
        // from=match: 상세 화면 뒤로가기가 매칭 리스트로 돌아오도록 표시
        var url = '/resume/hr_post/' + ruIdx + '?from=match';
        location.href = url;
      }
    });

    // 주소 정리 함수 적용 (add.js의 fRemoveBigAdrJS 사용)
    $(document).ready(function() {
      $('.area-addr[data-addr]').each(function() {
        var $this = $(this);
        var originalAddr = $this.data('addr');
        if (originalAddr && typeof fRemoveBigAdrJS === 'function') {
          var formattedAddr = fRemoveBigAdrJS(originalAddr);
          $this.text(formattedAddr);
        }
      });
    });
  });
</script>
