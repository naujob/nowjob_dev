<?= getCachCss(RES_PATH . "/css/nv_cs.css") ?>
<?php
$info = is_array($info ?? null) ? $info : [];
$qv_dt = function ($d) { return str_replace("-", ".", substr((string)$d, 0, 16)); };
$qv_ok = ($info["bd_aws_yn"] ?? "") == "Y";
$qv_mine = ($info["mm_id"] ?? "") != "" && $this->user->getUserId() == ($info["mm_id"] ?? "");
?>
<div class="page page-write nv-cs cs-sub">
    <div class="top-bar">
        <a href="#" class="btn-back"><span class="sr-text">이전으로</span></a>
        <h1 class="title">1:1 문의</h1>
    </div><!-- //top-bar -->

    <div class="page-content">
        <article class="nv">
            <div class="nv-h">
                <span class="q-top"><em class="cat"><?= $info["bd_cate"] ?? "" ?></em><em class="st<?= $qv_ok ? " ok" : "" ?>"><?= $qv_ok ? "답변 완료" : "답변 대기" ?></em></span>
                <h3><?= $info["bd_subject"] ?? "" ?></h3>
                <p class="nt-m"><?= $qv_dt($info["reg_dt"] ?? "") ?></p>
                <?php if ($qv_mine && !$qv_ok) : ?>
                <div class="nv-edit">
                    <button type="button" id="btnEdit">수정</button>
                    <button type="button" id="btnDelete" class="js-remove btnDelete">삭제</button>
                </div>
                <?php endif; ?>
            </div>
            <div class="nv-b">
                <?= str_replace("\n", "<br/>", (string)($info["bd_content"] ?? "")) ?>
                <?php if (($info["bd_img1"] ?? "") != "") : ?>
                	<img src="<?= $info["bd_img1"] ?>" alt="" />
                <?php endif; ?>
                <?php if (($info["bd_img2"] ?? "") != "") : ?>
                	<img src="<?= $info["bd_img2"] ?>" alt="" />
                <?php endif; ?>
            </div>
            <?php if ($qv_ok) : ?>
            <!-- 답변 -->
            <div class="q-ans">
                <div class="q-ans-h"><b>나우잡 답변</b><span><?= $qv_dt($info["bd_aws_dt"] ?? "") ?></span></div>
                <p><?= str_replace("\n", "<br/>", (string)($info["bd_aws"] ?? "")) ?></p>
            </div>
            <?php else : ?>
            <p class="q-wait">답변을 준비하고 있어요.</p>
            <?php endif; ?>
        </article>
        <div class="cs-btns">
            <a href="/setting/report" class="cs-b line">목록으로</a>
        </div>
    </div><!-- //page-content -->
</div>
<input type="hidden" id="bd_aws_yn" name="bd_aws_yn" value="<?= $info["bd_aws_yn"] ?? "" ?>" />
<input type="hidden" id="bd_idx" name="bd_idx" value="<?= $info["bd_idx"] ?? "" ?>" />

<script>
	var parent_idx = 0;
	$(document).ready(function(){
		$("#btnDelete").click(function(){
			if($("[name=bd_aws_yn]").val()=="Y"){
				commonAlert("답변완료된 문의 정보는 삭제 하실수 없습니다.",function(){});
				return;
			}
			openPopup('confirm', {
                content:'문의하신 내용을<br> 삭제하시겠습니까?',
                secondCallback: function () {
                    var params = {};
    				params["bd_idx"] = $("[name=bd_idx]").val();
        			comAjax("/setting_proc/board_delete",params,function(ret){
        				if(ret.code=="00"){
        					commonAlert("삭제 처리 되었습니다.",function(){
        						location.replace("/setting/report");
                            });
        				}else{
                            commonAlert("삭제처리시 오류가 발생하였습니다.",function(){});
        				}
        			});
                }
            });
		});

		$("#btnEdit").click(function(){
			if($("[name=bd_aws_yn]").val()=="Y"){
				commonAlert("답변완료된 문의 정보는 수정 하실수 없습니다.",function(){});
				return;
			}
			location.href="/setting/report_write/" + $("#bd_idx").val();
		});

		// 목록에서 왔으면 뒤로 가기로 (보던 목록 유지)
		$(".cs-btns .cs-b.line").click(function(){
			if(/\/setting\/report(\?|$)/.test(document.referrer)){
				history.back();
				return false;
			}
		});
	});
</script>
