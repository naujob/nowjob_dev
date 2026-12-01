<div class="page page-mypage-view">
  <div class="top-bar">
    <a href="#" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
    <h1 class="title"><?= t('지원공고 관리') ?></h1>
  </div><!-- //top-bar -->

  <div class="page-content">
    <div class="tab-panel">
      <div class="section recruit-bookmark my-bookmark">
        <div class="container">
          <h2 class="sr-text"><?= t('지원한 공고') ?></h3>
            <div class="result-wrap">
              <!-- 목록 -->
              <ol class="result-list result-list-card">
                <?php
                $card_options = ['use_mq_idx' => true, 'use_js_addr' => true];
                foreach ($list as $row):
                  include(APPPATH . 'views/mobile/_partial/recruit_card_row.php');
                endforeach;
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

  // 주소 처리: fRemoveBigAdrJS 함수 사용
  $(document).ready(function() {
    $('.area-addr[data-addr]').each(function() {
      var originalAddr = $(this).data('addr');
      if (originalAddr && typeof fRemoveBigAdrJS === 'function') {
        var processedAddr = fRemoveBigAdrJS(originalAddr);
        $(this).text(processedAddr);
      }
    });
  });
</script>