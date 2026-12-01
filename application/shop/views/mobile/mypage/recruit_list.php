<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?= getCachCss(RES_PATH . "/css/m_card_v2.css") ?>
<div class="page page-mypage-view nv-head">
  <div class="top-bar">
    <a href="#" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
    <h1 class="title"><?= t('지원공고 관리') ?></h1>
  </div><!-- //top-bar -->

  <div class="page-content">
    <div class="tab-panel">
      <div class="section recruit-bookmark my-bookmark">
        <div class="container">
          <h2 class="sr-text"><?= t('지원한 공고') ?></h2>
            <div class="result-wrap">
              <!-- 목록 -->
              <ol class="result-list result-list-card mlv2-rc" id="ajaxList">
                <?php
                $card_list = formatRecruitListRows($list, getTruncateLength());
                include(APPPATH . 'views/mobile/_partial/recruit_list_card.php');
                ?>
              </ol>
              <!-- //목록 -->
            </div>
        </div>
      </div>
    </div>
  </div><!-- //page-content -->
</div>


<input type="hidden" name="resume_yn" value="<?= $resume == null ? "N" : "Y" ?>" />
<script>
  // 카드를 누르면 공고 상세로 (지원 취소는 상세에서 할 예정)
  $(document).on('click', '.content-li', function() {
    var rcIdx = $(this).data('rc_idx');
    if (rcIdx) location.href = '/recruit/job_post/' + rcIdx;
  });
</script>