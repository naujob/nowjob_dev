<?= getCachCss(RES_PATH . "/css/nv_cs.css") ?>
<?php
$info = is_array($info ?? null) ? $info : [];
$cs_tab = "qna";
$cs_login = true;
$cs_type = "COMP";
$is_insert = getProcMode($info) == "insert";
$cur_cate = getData($info, "bd_cate");
$qna_cates = ["계정", "시스템", "이력서", "입사지원", "채용정보", "서비스", "이벤트", "세금계산서발행"];
// 세금계산서 정보: 새로 쓸 때 기업정보로 미리 채움
$mem_info = is_array($mem_info ?? null) ? $mem_info : [];
$tax_pre = [
    "bizTitle" => $mem_info["mm_comp_name"] ?? "",
    "bizCode" => $mem_info["mm_comp_num"] ?? "",
    "bizName" => "",
    "bizPhone" => $mem_info["mm_phone"] ?? "",
    "bizType" => "",
    "bizSubject" => "",
    "bizEmail" => $mem_info["mm_email"] ?? "",
    "bizAddr" => $mem_info["mm_addr"] ?? "",
];
if (!$is_insert) {
    $tax_pre = array_fill_keys(array_keys($tax_pre), "");
}
$tax_fields = [
    ["bizTitle", "상호명", "상호명을 입력해 주세요", "text"],
    ["bizCode", "사업자등록번호", "숫자만 입력", "text"],
    ["bizName", "대표자 이름", "대표자 이름을 입력해 주세요", "text"],
    ["bizPhone", "전화번호", "숫자만 입력", "text"],
    ["bizType", "업태", "예: 서비스", "text"],
    ["bizSubject", "종목", "예: 인력공급", "text"],
    ["bizEmail", "이메일", "계산서 받을 이메일", "email"],
    ["bizAddr", "주소", "사업장 주소", "text"],
];
$tax_has_pre = count(array_filter($tax_pre)) > 0;
$img1 = getData($info, "bd_img1");
$img2 = getData($info, "bd_img2");
?>
<div id="content" class="page page-mypage">
    <main class="page-content">
        <div class="nv-cs">
            <?php include(get_base_url() . '/application/shop/views/web/_partial/cs_head.php'); ?>

            <form id="frm" onsubmit="return false">
                <input type="hidden" name="proc_mode" value="<?= getProcMode($info) ?>" />
                <input type="hidden" name="bd_idx" value="<?= getData($info, "bd_idx") ?>" />
                <input type="hidden" name="bd_cate" value="<?= htmlspecialchars($cur_cate) ?>" />
                <div class="qf<?= $cur_cate == "세금계산서발행" ? " tax" : "" ?>">
                    <div class="qf-r">
                        <p class="qf-l"><?= t('문의 종류') ?></p>
                        <div class="qf-chips">
                            <?php foreach ($qna_cates as $c) : ?>
                            <button type="button" data-q="<?= $c ?>" class="<?= $cur_cate == $c ? "on" : "" ?>"><?= t($c) ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- 세금계산서 정보 -->
                    <div class="qf-tax">
                        <p class="qf-l"><?= t('세금계산서 정보') ?></p>
                        <div class="qf-g">
                            <?php foreach ($tax_fields as $f) : ?>
                            <label><span><?= t($f[1]) ?></span><input type="<?= $f[3] ?>" name="<?= $f[0] ?>" value="<?= htmlspecialchars($tax_pre[$f[0]]) ?>" placeholder="<?= t($f[2]) ?>" autocomplete="off"></label>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($tax_has_pre) : ?>
                        <p class="qf-hint"><?= t('기업정보에 있는 내용은 미리 채워 두었어요. 다르면 고쳐 주세요.') ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="qf-r qf-title">
                        <p class="qf-l"><?= t('제목') ?></p>
                        <input type="text" name="bd_subject" value="<?= getData($info, "bd_subject") ?>" class="qf-in" placeholder="<?= t('제목을 적어 주세요') ?>" autocomplete="off">
                    </div>

                    <div class="qf-r">
                        <p class="qf-l"><?= t('내용') ?></p>
                        <div class="qf-ta">
                            <textarea name="bd_content" maxlength="500" placeholder="<?= t('궁금한 점이나 불편한 점을 자세히 적어 주세요. (10자 이상)') ?>"><?= getData($info, "bd_content") ?></textarea>
                            <span class="cnt"><b id="qCnt">0</b> / 500</span>
                        </div>
                    </div>

                    <div class="qf-r qf-photo">
                        <p class="qf-l"><?= t('사진') ?> <small>(<?= t('선택, 2장까지') ?>)</small></p>
                        <div class="qf-ph">
                            <?php foreach ([1 => $img1, 2 => $img2] as $n => $img) : ?>
                            <div class="qf-th" data-n="<?= $n ?>"<?= $img != "" ? "" : " hidden" ?>>
                                <img src="<?= $img ?>" alt="">
                                <button type="button" class="qf-rm" aria-label="<?= t('사진 빼기') ?>">&times;</button>
                            </div>
                            <?php endforeach; ?>
                            <label class="qf-add" for="bd_img1">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
                                <span><b id="qPhCnt">0</b>/2</span>
                            </label>
                            <input type="file" name="bd_img1" id="bd_img1" accept="image/*" class="qf-file">
                            <input type="file" name="bd_img2" id="bd_img2" accept="image/*" class="qf-file">
                            <?php if ($img1 != "") : ?><input type="hidden" name="bd_img1_ori" value="<?= $img1 ?>" /><?php endif; ?>
                            <?php if ($img2 != "") : ?><input type="hidden" name="bd_img2_ori" value="<?= $img2 ?>" /><?php endif; ?>
                            <input type="hidden" name="bd_img1_del" value="N" />
                            <input type="hidden" name="bd_img2_del" value="N" />
                        </div>
                    </div>
                </div>

                <div class="cs-btns">
                    <button type="button" id="btnCancel" class="cs-b line"><?= t('취소') ?></button>
                    <button type="button" id="btnSave" class="cs-b fill" disabled><?= $is_insert ? t('문의 남기기') : t('수정 완료') ?></button>
                </div>
            </form>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->

<script>
    $(document).ready(function() {
        var TAX = "세금계산서발행", $qf = $(".nv-cs .qf"), $ta = $("[name=bd_content]");

        // 문의 종류·글자 수·버튼 활성
        function isTax() { return $("[name=bd_cate]").val() == TAX; }
        function chk() {
            var cate = $("[name=bd_cate]").val();
            $("#qCnt").text($ta.val().length);
            $("#btnSave").prop("disabled", !(cate != "" && (isTax() || $ta.val().length >= 10) && (isTax() || $.trim($("[name=bd_subject]").val()) != "")));
        }
        $(".qf-chips button").click(function() {
            $("[name=bd_cate]").val($(this).data("q"));
            $(".qf-chips button").removeClass("on");
            $(this).addClass("on");
            $qf.toggleClass("tax", isTax());
            chk();
        });
        $ta.on("input", chk);
        $("[name=bd_subject]").on("input", chk);
        chk();

        // 사진 2장 (bd_img1·bd_img2)
        function slotHas(n) { return !$(".qf-th[data-n=" + n + "]").prop("hidden"); }
        function phRefresh() {
            var cnt = (slotHas(1) ? 1 : 0) + (slotHas(2) ? 1 : 0);
            $("#qPhCnt").text(cnt);
            $(".qf-add").toggleClass("full", cnt >= 2).attr("for", slotHas(1) ? "bd_img2" : "bd_img1");
        }
        $(".qf-file").change(function() {
            var n = this.id == "bd_img1" ? 1 : 2, file = this.files && this.files[0], $th = $(".qf-th[data-n=" + n + "]");
            if (!file) return;
            var rd = new FileReader();
            rd.onload = function(e) { $th.find("img").attr("src", e.target.result); $th.prop("hidden", false); phRefresh(); };
            rd.readAsDataURL(file);
            $("[name=bd_img" + n + "_del]").val("N");
        });
        $(".qf-rm").click(function() {
            var n = $(this).closest(".qf-th").data("n");
            $("#bd_img" + n).val("");
            $("[name=bd_img" + n + "_del]").val("Y");
            $(this).closest(".qf-th").prop("hidden", true).find("img").attr("src", "");
            phRefresh();
        });
        phRefresh();

        $("#btnCancel").click(function() {
            history.back();
        });

        $("#btnSave").click(function() {
            var proc_mode = $("[name=proc_mode]").val();
            if ($("[name=bd_cate]").val() == "") {
                commonAlert(t("구분을 선택해주세요."), function() {});
                return;
            }

            // 세금계산서발행은 제목칸이 숨겨지므로 분류 이름을 제목으로
            if (isTax() && $.trim($("[name=bd_subject]").val()) == "") {
                $("[name=bd_subject]").val(TAX);
            }

            if ($("[name=bd_subject]").val() == "") {
                commonAlert(t("제목을 입력해주세요."), function() {
                    $("[name=bd_subject]").focus();
                });
                return;
            }

            // 세금계산서 발행 문의는 내용 없이도 보낼 수 있음
            if (!isTax()) {
                if ($("[name=bd_content]").val() == "") {
                    commonAlert(t("내용을 입력해주세요."), function() {
                        $("[name=bd_content]").focus();
                    });
                    return;
                }

                if ($("[name=bd_content]").val().length < 10) {
                    commonAlert(t("내용은 10자 이상 입력해주세요."), function() {
                        $("[name=bd_content]").focus();
                    });
                    return;
                }
            }

            var form = $('#frm');
            var params = new FormData(form[0]);
            fileAjax("/setting_proc/report_write", params, function(ret) {
                if (ret.code == "00") {
                    commonAlert(t("게시글이") + " " + (proc_mode == "insert" ? t("작성") : t("수정")) + t("되었습니다."), function() {
                        location.replace("/compage/qna_list");
                    });
                } else {
                    commonAlert(ret.msg, function() {});
                }
            });
        });
    });
</script>
