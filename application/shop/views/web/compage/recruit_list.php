<div id="content" class="page page-mypage">
    <main class="page-content">
        <div class="container">
            <?php $tab_on = "tab2"; ?>
            <?php $tab_on2 = "menu1"; ?>
            <?php include_once(get_base_url() . '/application/shop/views/web/compage/top_line.php'); ?>
            <div class="tab-panel on">
                <?= getCachCss(RES_PATH . "/css/nv_recruit_list.css") ?>
                <?php
                $list_gbn = isset($_GET['gbn']) ? $_GET['gbn'] : '';
                if (!in_array($list_gbn, array('ing', 'wait', 'close'), true)) {
                    $list_gbn = 'all';
                }
                $rl_tabs = array(
                    array('all', t('전체'), $recruit_count[0]['allcnt']),
                    array('ing', t('게재중'), $recruit_count[0]['ingcnt']),
                    array('wait', t('대기중'), $recruit_count[0]['waitcnt']),
                    array('close', t('마감'), $recruit_count[0]['closecnt']),
                );
                ?>
                <!-- 채용공고 관리 목록 -->
                <div class="nv-rl">
                    <div class="nv-rl-h">
                        <h3><?= t('채용공고 관리') ?></h3>
                        <button type="button" class="nv-rl-add" id="btnWriteList"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><?= t('채용공고 등록') ?></button>
                    </div>
                    <div class="nv-rl-tabs">
                        <?php foreach ($rl_tabs as $tb) : ?>
                            <a href="/compage/recruit_list?gbn=<?= $tb[0] ?>" class="nv-rl-tab<?= $list_gbn == $tb[0] ? ' on' : '' ?>"><?= $tb[1] ?> <b><?= (int) $tb[2] ?></b></a>
                        <?php endforeach; ?>
                    </div>

                    <?php if (empty($recruit_list)) : ?>
                        <div class="nv-rl-emp">
                            <b><?= $list_gbn == 'all' ? t('아직 등록한 채용공고가 없어요') : t('해당하는 채용공고가 없어요') ?></b>
                            <p><?= t('공고를 올리면 근처 구직자에게 바로 보여요.') ?></p>
                            <button type="button" class="nv-rl-add" onclick="$('#btnWrite').trigger('click');"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><?= t('채용공고 등록') ?></button>
                        </div>
                    <?php else : ?>
                        <div class="nv-rl-th"><span><?= t('공고') ?></span><span><?= t('공고 기간') ?></span><span><?= t('지원자') ?></span><span><?= t('유료 광고') ?></span><span><?= t('공개') ?></span><span></span></div>
                        <?php foreach ($recruit_list as $row) : ?>
                            <?php
                            $rc_idx = (int) $row["rc_idx"];
                            $now = time();
                            $st = strtotime($row["rc_edate"]) < $now ? 'close' : (strtotime($row["rc_sdate"]) > $now ? 'wait' : 'ing');
                            $nation = ($row["rc_nation"] == "무관" || $row["rc_nation"] == "내국인,외국인" || $row["rc_nation"] == "") ? t("국적무관") : t_list($row["rc_nation"]);
                            $reqcnt = (int) $row["reqcnt"];
                            $viewcnt = (int) $row["viewcnt"];
                            $row_promos = isset($promo_map[$rc_idx]) ? $promo_map[$rc_idx] : array();
                            ?>
                            <div class="nv-rl-row <?= $st ?>">
                                <a class="nv-rl-post" href="/recruit/job_post/<?= $rc_idx ?>">
                                    <span class="ph"><img src="<?= getRecruitImg($row) ?>" alt=""></span>
                                    <span class="tx">
                                        <span class="bd"><?= getWorkingBadge($row["rc_work"], 2) ?></span>
                                        <span class="tt" title="<?= htmlspecialchars(strip_tags((string) $row["rc_name"]), ENT_QUOTES) ?>"><?= $row["rc_name"] ?></span>
                                        <span class="mt"><span><?= $nation ?></span><span><?= formatAgeRange($row["rc_sage"], $row["rc_eage"]) ?></span></span>
                                    </span>
                                </a>
                                <div class="nv-rl-pd">
                                    <ol>
                                        <li><b><?= date('y.m.d', strtotime($row["rc_sdate"])) ?></b><?= t('시작') ?></li>
                                        <li><b><?= date('y.m.d', strtotime($row["rc_edate"])) ?></b><?= t('종료') ?></li>
                                    </ol>
                                </div>
                                <div class="nv-rl-ap">
                                    <?php if ($reqcnt > 0) : ?>
                                        <a href="/compage/bookmark_person2"><span class="n"><em><?= $reqcnt ?></em><?= t('명') ?></span><span class="s"><?= t('미열람') ?> <?= $reqcnt - $viewcnt ?> · <?= t('열람') ?> <?= $viewcnt ?></span></a>
                                    <?php else : ?>
                                        <span class="n zero"><em>0</em><?= t('명') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="nv-rl-ad">
                                    <?php foreach ($row_promos as $rp) : ?>
                                        <?php
                                        $rp_days = preg_match('/\((\d+)일\)/', $rp["pm_name"], $rp_m) ? $rp_m[1] : '';
                                        $rp_service = trim(preg_replace('/\(\d+일\)/', '', $rp["pm_name"]));
                                        ?>
                                        <span class="a1"><b><?= t($rp_service) ?></b><?= date('m.d', strtotime($rp["pm_sdate"])) ?> ~ <?= date('m.d', strtotime($rp["pm_edate"])) ?><?php $rp_day = t('기간(일)'); ?><?= $rp_days !== '' ? ' (' . $rp_days . ($rp_day === '기간(일)' ? '일' : $rp_day) . ')' : '' ?></span>
                                    <?php endforeach; ?>
                                    <?php if ($st == 'close') : ?>
                                        <?php if (empty($row_promos)) : ?><span class="x">-</span><?php endif; ?>
                                    <?php elseif (count($row_promos) < 2) : ?>
                                        <a href="/compage/point_promotion_buy" class="nv-rl-buy"><?= t('광고신청') ?></a>
                                    <?php endif; ?>
                                </div>
                                <div class="nv-rl-sw">
                                    <?php if ($st == 'ing') : ?>
                                        <button type="button" class="sw<?= $row["rc_show_yn"] == "Y" ? ' on' : '' ?>" data-idx="<?= $rc_idx ?>" aria-label="<?= t('공개') ?>"></button>
                                        <span class="sw-l"><?= $row["rc_show_yn"] == "Y" ? t('공개') : t('비공개') ?></span>
                                    <?php else : ?>
                                        <span class="pl <?= $st ?>"><?= $st == 'wait' ? t('대기중') : t('마감') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="nv-rl-more">
                                    <button type="button" class="mo" aria-label="<?= t('더보기') ?>"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg></button>
                                    <div class="mn">
                                        <a href="/compage/recruit_write/<?= $rc_idx ?>"><?= t('수정') ?></a>
                                        <?php if ($st != 'close') : ?><button type="button" onclick="fSetRecruitClose(<?= $rc_idx ?>);"><?= t('마감') ?></button><?php endif; ?>
                                        <button type="button" onclick="fSetRecruitReregister(<?= $rc_idx ?>);"><?= t('재등록') ?></button>
                                        <button type="button" class="red" onclick="fSetRecruitDel(<?= $rc_idx ?>);"><?= t('삭제') ?></button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php
                    // 페이지: 현재 페이지 앞뒤로 최대 10쪽
                    $pg_cur = (int) $paging['page'];
                    $pg_last = (int) $paging['total_page'];
                    $pg_end = min($pg_last, max(1, $pg_cur - 4) + 9);
                    $pg_start = max(1, $pg_end - 9);
                    $pg_base = '/compage/recruit_list?gbn=' . urlencode((string) $list_gbn) . '&page=';
                    ?>
                    <?php if ($pg_last > 1) : ?>
                        <nav class="nv-rl-pg" aria-label="<?= t('페이지') ?>">
                            <?php if ($pg_cur > 1) : ?><a href="<?= $pg_base . ($pg_cur - 1) ?>"><?= t('이전') ?></a><?php else : ?><span class="off"><?= t('이전') ?></span><?php endif; ?>
                            <?php for ($pg_i = $pg_start; $pg_i <= $pg_end; $pg_i++) : ?>
                                <a href="<?= $pg_base . $pg_i ?>"<?= $pg_i == $pg_cur ? ' class="on" aria-current="page"' : '' ?>><?= $pg_i ?></a>
                            <?php endfor; ?>
                            <?php if ($pg_cur < $pg_last) : ?><a href="<?= $pg_base . ($pg_cur + 1) ?>"><?= t('다음') ?></a><?php else : ?><span class="off"><?= t('다음') ?></span><?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>

        </div>

    </main><!-- //page-content -->
</div><!-- //page -->


<script>
    $(document).ready(function() {
        $("#btnWriteList").click(function() {
            $("#btnWrite").trigger('click');
        });

        // 더보기 메뉴
        $(document).on("click", ".nv-rl-more .mo", function(e) {
            e.stopPropagation();
            var box = $(this).closest(".nv-rl-more");
            var open = box.hasClass("on");
            $(".nv-rl-more.on").removeClass("on");
            box.toggleClass("on", !open);
        });
        $(document).on("click", function(e) {
            if (!$(e.target).closest(".nv-rl-more").length) {
                $(".nv-rl-more.on").removeClass("on");
            }
        });
        $(document).on("click", ".nv-rl-more .mn button", function() {
            $(this).closest(".nv-rl-more").removeClass("on");
        });

        // 공개 스위치
        $(document).on("click", ".nv-rl-sw .sw", function() {
            var sw = $(this);
            if (sw.hasClass("busy")) return;
            var on = !sw.hasClass("on");
            sw.addClass("busy");
            comAjax(on ? "/compage_proc/recruit_open" : "/compage_proc/recruit_close", { rc_idx_list: sw.data("idx") }, function(ret) {
                sw.removeClass("busy");
                if (ret.code == "00") {
                    sw.toggleClass("on", on);
                    sw.next(".sw-l").text(on ? t("공개") : t("비공개"));
                } else {
                    commonAlert(ret.msg, function() {});
                }
            });
        });
    }); //ready

    function fSetRecruitClose(rc_idx) {
        openPopup('confirm', {
            content: '<p>' + t('마감 처리 하시겠습니까?') + '</p>',
            firstButton: t('취소'),
            secondButton: t('마감'),
            secondCallback: function() {
                comAjax("/compage_proc/recruit_end", { rc_idx_list: rc_idx }, function(ret) {
                    if (ret.code == "00") {
                        location.reload();
                    } else {
                        commonAlert(ret.msg, function() {});
                    }
                });
            }
        });
    }

    function fSetRecruitReregister(rc_idx) {
        openPopup('confirm', {
            content: '<p>' + t('모집기간이 오늘부터 60일간으로 재설정되어 공고가 다시 등록됩니다.') + '<br>' + t('재등록하시겠습니까?') + '</p>',
            firstButton: t('취소'),
            secondButton: t('재등록'),
            secondCallback: function() {
                comAjax("/compage_proc/recruit_reregister", { rc_idx: rc_idx }, function(ret) {
                    if (ret.code == "00") {
                        location.reload();
                    } else {
                        commonAlert(ret.msg, function() {});
                    }
                });
            }
        });
    }

    function fSetRecruitDel(rc_idx) {
        openPopup('confirm', {
            content: '<p>' + t('삭제 처리 하시겠습니까?') + '</p>',
            danger: true,
            firstButton: t('취소'),
            secondButton: t('삭제'),
            secondCallback: function() {
                comAjax("/compage_proc/recruit_del", { rc_idx_list: rc_idx }, function(ret) {
                    if (ret.code == "00") {
                        location.reload();
                    } else {
                        commonAlert(ret.msg, function() {});
                    }
                });
            }
        });
    }
</script>
