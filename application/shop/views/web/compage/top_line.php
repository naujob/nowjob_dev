<?php
$mem_info = $this->member_model->getMemberInfo($this->mm_idx) ?: ((isset($mem_info) && is_array($mem_info)) ? $mem_info : []);
$tab_on = $tab_on ?? '';
$tab_on2 = $tab_on2 ?? '';
$mb_kind = 'c';
include(get_base_url() . '/application/shop/views/web/_partial/mypage_band.php');
?>

<?php if (!isset($hide_tabs) || !$hide_tabs) : ?>
    <div class="tabs-wrap" style="overflow:visible;">
        <ul class="tabs has-sub is-focusing" style="overflow:visible;">
            <!-- 활성화 항목 : on 클래스 추가 -->
            <li class="<?= $tab_on == "tab1" ? "on" : "" ?>">
                <a href="/compage/point_charge_step1" class="tab js-toggle"><span><?= t('포인트 충전 · 광고 구매 / 관리') ?></span></a>
                <?php if ($tab_on == "tab1") { ?>
                    <!-- 서브메뉴 -->
                    <ul class="tabs is-sub">
                        <li class="<?= $tab_on2 == "menu1" ? "on" : "" ?>">
                            <a href="/compage/point_charge_step1" class="tab"><?= t('포인트충전') ?></a>
                        </li>
                        <li class="<?= $tab_on2 == "menu4" ? "on" : "" ?>">
                            <a href="/compage/point_promotion_buy" class="tab"><?= t('광고구매') ?></a>
                        </li>
                        <li class="<?= $tab_on2 == "menu2" ? "on" : "" ?>">
                            <a href="/compage/point_charge_list" class="tab"><?= t('충전내역') ?></a>
                        </li>
                        <li class="<?= $tab_on2 == "menu3" ? "on" : "" ?>">
                            <a href="/compage/point_use_list" class="tab"><?= t('사용내역') ?></a>
                        </li>
                        <li class="<?= $tab_on2 == "menu5" ? "on" : "" ?>">
                            <a href="/compage/point_promotion_list" class="tab"><?= t('광고관리') ?></a>
                        </li>
                    </ul>
                <?php } ?>
            </li>
            <li class="<?= $tab_on == "tab2" ? "on" : "" ?>">
                <a href="/compage/recruit_list" class="tab js-toggle"><span><?= t('채용공고 등록 및 관리') ?></span></a>
                <?php if ($tab_on == "tab2") { ?>
                    <!-- 서브메뉴 -->
                    <ul class="tabs is-sub">
                        <li class="<?= $tab_on2 == "menu2" ? "on" : "" ?>">
                            <a href="javascript:void(0);" id="btnWrite" class="tab"><?= t('채용공고 등록') ?></a>
                        </li>
                        <li class="<?= $tab_on2 == "menu1" ? "on" : "" ?>">
                            <a href="/compage/recruit_list" class="tab"><?= t('채용공고 관리') ?></a>
                        </li>
                        <!-- <li class="<?= $tab_on2 == "menu1" ? "on" : "" ?>">
                        <a href="/compage/applicant_list" class="tab">지원자 관리</a>
                    </li> -->
                    </ul>
                <?php } ?>
            </li>
            <li class="<?= $tab_on == "tab3" ? "on" : "" ?>">
                <a href="/compage/bookmark_person1" class="tab js-toggle"><span><?= t('관심인재 관리') ?></span></a>
                <?php if ($tab_on == "tab3") { ?>
                    <!-- 서브메뉴 -->
                    <ul class="tabs is-sub">
                        <li class="<?= $tab_on2 == "menu1" ? "on" : "" ?>">
                            <a href="/compage/bookmark_person1" class="tab"><?= t('즐겨찾기한 인재') ?></a>
                        </li>
                        <li class="<?= $tab_on2 == "menu2" ? "on" : "" ?>">
                            <a href="/compage/bookmark_person2" class="tab"><?= t('지원받은 인재') ?></a>
                        </li>
                        <li class="<?= $tab_on2 == "menu3" ? "on" : "" ?>">
                            <a href="/compage/bookmark_person3" class="tab"><?= t('제안보낸 인재') ?></a>
                        </li>
                    </ul>
                <?php } ?>
            </li>
            <!-- <li class="<?= $tab_on == "tab4" ? "on" : "" ?>">
            <a href="/compage/bookmark_list" class="tab"><span>즐겨찾기 관리</span></a>
        </li> -->
            <li class="<?= $tab_on == "tab6" ? "on" : "" ?>">
                <a href="/compage/coupon_list" class="tab"><span><?= t('쿠폰관리') ?></span></a>
            </li>
            <!-- li class="<?= $tab_on == "tab5" ? "on" : "" ?>">
            <?php // 중고거래 관리 탭은 기능 제거(2026-11-23)로 삭제 ?>
        </li -->

            <!-- <li class="<?= $tab_on == "tab7" ? "on" : "" ?>">
                <a href="/compage/interv_list" class="tab"><span>아웃소싱 관리</span></a>
                서브메뉴
                <ul class="tabs is-sub">
                <li>
                    <a href="/compage/interv_list" class="tab">전체</a>
                </li>
                <li>
                    <a href="/compage/interv_list?status=" class="tab">미채용</a>
                </li>
                <li>
                    <a href="/compage/interv_list?status=" class="tab">면접불참</a>
                </li>
                <li>
                    <a href="/compage/interv_list?status=" class="tab">무단결근</a>
                </li>
                <li>
                    <a href="/compage/interv_list?status=" class="tab">퇴사</a>
                </li>
                <li>
                    <a href="/compage/interv_list?status=" class="tab">성실근무</a>
                </li>
            </ul>
            </li> -->
            <?php if (($mem_info["mm_comp_type"] ?? "") == "OUT" && ($mem_info["mm_comp_out_yn"] ?? "") == "Y") : ?>
                <li class="<?= $tab_on == "tab8" ? "on" : "" ?>">
                    <a href="/compage/out_member" class="tab"><span><?= t('아웃소싱관리') ?></span></a>
                    <?php if ($tab_on == "tab8") { ?>
                        <!-- 서브메뉴 -->
                        <ul class="tabs is-sub">
                            <li class="<?= $tab_on2 == "menu1" ? "on" : "" ?>">
                                <a href="/compage/out_member" class="tab"><?= t('멤버관리') ?></a>
                            </li>
                            <li class="<?= $tab_on2 == "menu2" ? "on" : "" ?>">
                                <a href="/compage/out_promotion" class="tab"><?= t('공고 관리') ?></a>
                            </li>
                        </ul>
                    <?php } ?>
                </li>
            <?php endif; ?>
            <li class="<?= $tab_on == "tab9" ? "on" : "" ?>">
                <a href="/compage/qna_list" class="tab js-toggle"><span><?= t('고객센터') ?></span></a>
                <?php if ($tab_on == "tab9") { ?>
                    <!-- 서브메뉴 -->
                    <ul class="tabs is-sub" style="left:-62px;">
                        <li class="<?= $tab_on2 == "menu1" ? "on" : "" ?>">
                            <a href="/community/notice_list" class="tab"><?= t('공지사항') ?></a>
                        </li>
                        <li class="<?= $tab_on2 == "menu2" ? "on" : "" ?>">
                            <a href="/community/faq_list" class="tab">FAQ</a>
                        </li>
                        <li class="<?= $tab_on2 == "menu3" ? "on" : "" ?>">
                            <a href="/compage/qna_list" class="tab"><?= t('문의하기') ?></a>
                        </li>
                        <li class="<?= $tab_on2 == "menu" ? "on" : "" ?>">
                            <a href="/compage/my_report_list" class="tab"><?= t('나의 신고내역') ?></a>
                        </li>
                    </ul>
                <?php } ?>
            </li>
        </ul>
    </div>
<?php endif; ?>
<script>
    $(".has-sub").find(".js-toggle").hover(function() {
        //$(this).closest("li").find(".is-sub").css("visibility","visibility");
        //$(this).closest("li").find(".is-sub").css("overflow","auto");
    });

    //처리
    function fRecruitWriteStart() {
        // 사업자 인증 여부 확인
        <?php
        $is_comp_authenticated = ($mem_info != null && !empty($mem_info["mm_comp_num"]));
        ?>
        var isCompAuthenticated = <?= $is_comp_authenticated ? 'true' : 'false' ?>;
        
        // 사업자 인증이 안 된 경우 팝업 표시
        if (!isCompAuthenticated) {
            // 채용공고 등록 버튼을 통해 열렸음을 표시하는 플래그 설정
            $('#dimcont').data('from-recruit-write', true);
            $('#dimwrap, #dimcont').show();
            return;
        }
        
        // 사업자 인증이 완료된 경우에만 공고 등록 진행
        comAjax("/compage_proc/recruit_start", {}, function(ret) {
            if (ret.code == "00") {
                location.href = "/compage/recruit_write";
            } else if (ret.code == "01") {
                openPopup('confirm', {
                    //20220929 수정
                    content: '<p>' + t('채용공고등록은') + ' <em>' + t('1일 5건 무료') + '</em>' + t('입니다') + '<br> ' + t('추가로 공고를 등록하시려면') + '<br> ' + t('포인트에서 차감됩니다.') + '</p><p class="required-point">' + t('채용공고등록') + ': <span>' + ret.data.use_point + 'P</span>' + t('차감') + '</p>',
                    secondButton: t('유료등록'),
                    secondCallback: function() {
                        comAjax("/compage_proc/recruit_start_point", {}, function(ret2) {
                            if (ret2.code == "00") {
                                location.href = "/compage/recruit_write";
                            } else if (ret2.code == "01") {
                                commonAlert(t("보유하신 포인트가 부족합니다.(보유포인트 : ") + ret2.data.mm_point.format() + t("P)<br/>포인트 구매후 등록부탁드립니다."), function() {});
                            } else {
                                commonAlert(ret2.msg, function() {});
                                return;
                            }
                        });
                    }
                });
            } else {
                commonAlert(ret.msg, function() {});
                return;
            }
        });
    }
    $("#btnWrite").click(fRecruitWriteStart);
</script>