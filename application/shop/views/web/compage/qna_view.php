<?= getCachCss(RES_PATH . "/css/nv_cs.css") ?>
<?php
$info = is_array($info ?? null) ? $info : [];
$is_done = ($info["bd_aws_yn"] ?? "N") == "Y";
$cs_tab = "qna";
$cs_login = true;
$cs_type = "COMP";
?>
<div id="content" class="page page-mypage">
    <main class="page-content">
        <div class="nv-cs">
            <?php include(get_base_url() . '/application/shop/views/web/_partial/cs_head.php'); ?>

            <article class="nv">
                <div class="nv-h">
                    <span class="q-top"><em class="cat"><?= t($info["bd_cate"] ?? "") ?></em><em class="st<?= $is_done ? " ok" : "" ?>"><?= $is_done ? t('답변 완료') : t('답변 대기') ?></em></span>
                    <h3><?= $info["bd_subject"] ?? "" ?></h3>
                    <p class="nt-m"><?= get_yyyymmdd($info["reg_dt"] ?? "") ?> <?= substr($info["reg_dt"] ?? "", 11, 5) ?></p>
                </div>
                <div class="nv-b">
                    <?= str_replace("\n", "<br/>", $info["bd_content"] ?? "") ?>
                    <?php if (($info["bd_img1"] ?? "") != "") : ?><img src="<?= $info["bd_img1"] ?>" alt=""><?php endif; ?>
                    <?php if (($info["bd_img2"] ?? "") != "") : ?><img src="<?= $info["bd_img2"] ?>" alt=""><?php endif; ?>
                </div>
                <?php if ($is_done) : ?>
                <div class="q-ans">
                    <div class="q-ans-h"><b><?= t('나우잡 답변') ?></b><span><?= get_yyyymmdd($info["bd_aws_dt"] ?? "") ?> <?= substr($info["bd_aws_dt"] ?? "", 11, 5) ?></span></div>
                    <div class="q-ans-b"><?= str_replace("\n", "<br/>", $info["bd_aws"] ?? "") ?></div>
                </div>
                <?php endif; ?>
            </article>

            <div class="cs-btns">
                <a href="/compage/qna_list" class="cs-b line"><?= t('목록으로') ?></a>
                <?php if (!$is_done) : ?>
                <button id="btnDelete" type="button" class="cs-b line"><?= t('삭제') ?></button>
                <button id="btnEdit" type="button" class="cs-b fill"><?= t('수정') ?></button>
                <?php endif; ?>
            </div>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->

<input type="hidden" id="bd_aws_yn" name="bd_aws_yn" value="<?= $info["bd_aws_yn"] ?? "" ?>" />
<input type="hidden" id="bd_idx" name="bd_idx" value="<?= $info["bd_idx"] ?? "" ?>" />
<script>
	var parent_idx = 0;
	$(document).ready(function(){
		$("#btnDelete").click(function(){
			if($("[name=bd_aws_yn]").val()=="Y"){
				commonAlert(t("답변완료된 문의 정보는 삭제 하실수 없습니다."),function(){});
				return;
			}
			openPopup('confirm', {
                content:t('문의하신 내용을<br> 삭제하시겠습니까?'),
                danger: true,
                secondButton: t('삭제'),
                secondCallback: function () {
                    var params = {};
    				params["bd_idx"] = $("[name=bd_idx]").val();
        			comAjax("/setting_proc/board_delete",params,function(ret){
        				if(ret.code=="00"){
        					commonAlert(t("삭제 처리 되었습니다."),function(){
        						location.replace("/compage/qna_list");
                            });
        				}else{
                            commonAlert(t("삭제처리시 오류가 발생하였습니다."),function(){});
        				}
        			});
                }
            });
		});

		$("#btnEdit").click(function(){
			if($("[name=bd_aws_yn]").val()=="Y"){
				commonAlert(t("답변완료된 문의 정보는 수정 하실수 없습니다."),function(){});
				return;
			}
			location.href="/compage/qna_write/" + $("#bd_idx").val();
		});
	});
</script>
