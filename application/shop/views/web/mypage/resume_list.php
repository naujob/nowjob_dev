<?= getCachCss(RES_PATH . "/css/nv_resume_list.css") ?>
<div id="content" class="page page-mypage">
    <main class="page-content">
        <div class="container">
            <?php $tab_on = "tab2"; ?>
            <?php $tab_on2 = "menu1"; ?>
            <?php include_once(get_base_url() . '/application/shop/views/web/mypage/top_line.php'); ?>
            <div class="tab-panel on">
                <?php
                $rs_cnt = count($resume_list);
                $rs_max = 2;
                $rs_addr = isset($resume_addr) && is_array($resume_addr) ? $resume_addr : [];
                ?>
                <!-- 이력서 관리 목록 -->
                <div class="nv-rs">
                    <div class="nv-rs-h">
                        <h3><?= t('이력서 관리') ?></h3>
                        <a href="/mypage/resume_write" class="nv-rs-add<?= $rs_cnt >= $rs_max ? ' dis' : '' ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><?= t('이력서 등록') ?></a>
                    </div>
                    <?php if ($rs_cnt == 0) : ?>
                        <div class="nv-rs-emp">
                            <b><?= t('아직 등록한 이력서가 없어요') ?></b>
                            <p><?= t('이력서를 올리면 기업이 보고 먼저 연락해요.') ?></p>
                            <a href="/mypage/resume_write" class="nv-rs-add"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><?= t('이력서 등록') ?></a>
                        </div>
                    <?php else : ?>
                        <div class="nv-rs-grid">
                            <?php foreach ($resume_list as $row) : ?>
                                <?php
                                $is_main = $row["ru_show_yn"] == "Y";
                                $areas = [];
                                foreach (($rs_addr[$row["ru_idx"]] ?? []) as $ad) {
                                    if (($ad["ad_addr"] ?? "") != "") {
                                        $areas[] = htmlspecialchars(preg_replace('/^(서울|부산|대구|인천|광주|대전|울산|세종) /u', '$1시 ', fRemoveBigAdr($ad["ad_addr"])), ENT_QUOTES, 'UTF-8');
                                    }
                                }
                                $cond = getWorkType2025($row["ru_work_type"] ?? "") . getConvertResumePriceType((string) ($row["ru_price_type"] ?? ""));
                                ?>
                                <div class="nv-rs-card<?= $is_main ? ' main' : '' ?>">
                                    <div class="hd">
                                        <a href="/mypage/resume_view/<?= $row["ru_idx"] ?>" class="tt"><?= $row["ru_name"] ?></a>
                                        <?php if ($is_main) : ?>
                                            <em class="pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" aria-hidden="true"><path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"/></svg><?= t('대표 이력서') ?></em>
                                        <?php endif; ?>
                                    </div>
                                    <dl>
                                        <div><dt><?= t('희망 업종') ?></dt><dd class="bd"><?= getWorkingBadge($row["ru_work"] ?? "", 3) ?: '-' ?></dd></div>
                                        <div><dt><?= t('희망 지역') ?></dt><dd><?= $areas ? implode(' &middot; ', array_unique($areas)) : '-' ?></dd></div>
                                        <div><dt><?= t('근무 조건') ?></dt><dd class="cd"><?= $cond != '' ? $cond : '-' ?></dd></div>
                                    </dl>
                                    <div class="bt">
                                        <a href="/mypage/resume_view/<?= $row["ru_idx"] ?>"><?= t('상세보기') ?></a>
                                        <a href="/mypage/resume_write/<?= $row["ru_idx"] ?>"><?= t('수정') ?></a>
                                        <?php if (!$is_main) : ?>
                                            <button type="button" class="pr" data-idx="<?= $row["ru_idx"] ?>" data-name="<?= htmlspecialchars(strip_tags((string) $row["ru_name"]), ENT_QUOTES, 'UTF-8') ?>"><?= t('대표로 설정') ?></button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php if ($rs_cnt < $rs_max) : ?>
                                <a href="/mypage/resume_write" class="nv-rs-more"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></i><b><?= t('이력서 하나 더 만들기') ?></b><span><?= t('최대 2개까지 만들 수 있어요') ?></span></a>
                            <?php endif; ?>
                        </div>
                        <p class="nv-rs-note"><b><?= t('대표 이력서') ?></b><?= t('만 기업에 공개돼요. 대표 이력서는 한 개만 정할 수 있어요.') ?></p>
                    <?php endif; ?>
                </div>
            </div>

        </div>

    </main><!-- //page-content -->
</div><!-- //page -->


<script>
    $(document).ready(function() {
        // 최대 개수일 때 등록 막기
        $(".nv-rs-h .nv-rs-add.dis").click(function(e) {
            e.preventDefault();
            commonAlert(t("이력서 등록은 최대 2개까지만 가능합니다."), function() {});
        });

        // 대표 이력서 설정
        $(".nv-rs-card .pr").click(function() {
            var ru_idx = $(this).data("idx");
            var ru_name = $(this).data("name");
            openPopup('confirm', {
                content: '<em>“' + $('<i>').text(ru_name).html() + '”</em><br> ' + t('이력서를 공개 이력서로 설정하시겠습니까?'),
                firstButton: t('취소'),
                secondButton: t('설정'),
                secondCallback: function() {
                    comAjax("/mypage_proc/resume_default", {ru_idx: ru_idx}, function(ret) {
                        if (ret.code == "00") {
                            location.reload();
                        } else {
                            commonAlert(ret.msg, function() {});
                        }
                    });
                }
            });
        });
    });
</script>
