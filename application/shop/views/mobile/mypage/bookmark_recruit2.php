<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?= getCachCss(RES_PATH . "/css/m_card_v2.css") ?>
<div class="page page-mypage-view nv-head nv-head-tabs">
  <div class="top-bar">
    <a href="/mypage/index" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
    <h1 class="title"><?= t('관심공고 관리') ?></h1>
  </div><!-- //top-bar -->

  <div class="page-content">
        <div class="tab-container">
            <ul class="tab-list">
                <li><a href="javascript:_replace('/mypage/bookmark_recruit1');" class="tab"><?= t('즐겨찾기한 공고') ?></a></li>
                <li class="on"><span class="tab"><?= t('제안받은 공고') ?></span></li>
            </ul>
        </div>

    <div class="tab-panel">
      <div class="section recruit-bookmark my-bookmark">
        <div class="container">
          <h2 class="sr-text"><?= t('제안받은 공고') ?></h3>
          <div class="result-wrap">
            <ol class="result-list result-list-card mlv2-rc" id="ajaxList">
              <?php
              $card_list = formatRecruitListRows($list, getTruncateLength());
              include(APPPATH . 'views/mobile/_partial/recruit_list_card.php');
              ?>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </div><!-- //page-content -->
</div>


<input type="hidden" name="resume_yn" value="<?=$resume ==null ? "N":"Y"?>" />
<script>
  // 카드를 누르면 공고 상세로 (지원은 상세의 지원하기에서)
  window.addEventListener('DOMContentLoaded', function() {
    $(document).on('click', '#ajaxList .content-li', function() {
      var rcIdx = $(this).data('rc_idx');
      if (rcIdx) location.href = '/recruit/job_post/' + rcIdx;
    });
  });
</script>
