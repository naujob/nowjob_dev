<?= getCachCss(RES_PATH . "/css/nv_cs.css") ?>
<?php
$info = is_array($info ?? null) ? $info : [];
$qw_cate = getData($info, "bd_cate");
$qw_cates = ["계정", "시스템", "이력서", "입사지원", "채용정보", "서비스", "이벤트", "세금계산서발행"];
// 세금계산서 입력칸 (컨트롤러가 $tax_info 로 기업정보를 넘기면 미리 채움)
$tax_info = is_array($tax_info ?? null) ? $tax_info : [];
$qw_tax = [
    "bizTitle" => ["상호명", "상호명을 적어 주세요"],
    "bizCode" => ["사업자등록번호", "숫자만 적어 주세요"],
    "bizName" => ["대표자 이름", "대표자 이름을 적어 주세요"],
    "bizPhone" => ["전화번호", "숫자만 적어 주세요"],
    "bizType" => ["업태", "예: 서비스"],
    "bizSubject" => ["종목", "예: 인력공급"],
    "bizEmail" => ["이메일", "계산서 받을 이메일"],
    "bizAddr" => ["주소", "사업장 주소"],
];
$qw_prefilled = count(array_filter($tax_info, function ($v) { return (string)$v != ""; })) > 0;
$qw_cam = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>';
?>
<div class="page page-write nv-cs cs-sub">
    <div class="top-bar">
        <a href="#" class="btn-back"><span class="sr-text">이전으로</span></a>
        <h1 class="title">1:1 문의하기</h1>
    </div><!-- //top-bar -->

    <div class="page-content">
        <form id="frm" onsubmit="return false">
			<input type="hidden" name="proc_mode" value="<?=getProcMode($info)?>" />
			<input type="hidden" name="bd_idx" value="<?=getData($info,"bd_idx")?>" />
            <div class="qf<?= $qw_cate == "세금계산서발행" ? " tax" : "" ?>">
                <div class="qf-r">
                    <p class="qf-l">문의 종류</p>
                    <div class="qf-chips">
                        <?php foreach ($qw_cates as $c) : ?>
                        <label><input type="radio" name="bd_cate" value="<?= $c ?>" <?= $qw_cate == $c ? "checked" : "" ?>><span><?= $c ?></span></label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 세금계산서 정보 -->
                <div class="qf-tax">
                    <p class="qf-l">세금계산서 정보</p>
                    <div class="qf-g">
                        <?php foreach ($qw_tax as $k => $v) : ?>
                        <label><span><?= $v[0] ?></span><input type="<?= $k == "bizEmail" ? "email" : ($k == "bizCode" || $k == "bizPhone" ? "tel" : "text") ?>" name="<?= $k ?>" value="<?= htmlspecialchars((string)($tax_info[$k] ?? "")) ?>" placeholder="<?= $v[1] ?>" autocomplete="off" data-label="<?= $v[0] ?>"></label>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($qw_prefilled) : ?><p class="qf-hint">기업정보에 있는 내용은 미리 채워 두었어요. 다르면 고쳐 주세요.</p><?php endif; ?>
                </div>

                <div class="qf-r qf-title">
                    <p class="qf-l">제목</p>
                    <input type="text" name="bd_subject" value="<?=getData($info,"bd_subject")?>" maxlength="40" placeholder="제목을 적어 주세요" autocomplete="off" class="qf-in">
                </div>

                <div class="qf-r">
                    <p class="qf-l">내용</p>
                    <div class="qf-ta">
                        <textarea name="bd_content" id="qTa" maxlength="500" placeholder="궁금한 점이나 불편한 점을 자세히 적어 주세요. (10자 이상)"><?=getData($info,"bd_content")?></textarea>
                        <span class="cnt"><b id="qCnt">0</b> / 500</span>
                    </div>
                </div>

                <div class="qf-r qf-photo">
                    <p class="qf-l">사진 <small>(선택, 2장까지)</small></p>
                    <div class="qf-ph">
                        <?php foreach (["bd_img1", "bd_img2"] as $img_k) : ?>
                        <label class="form-pic">
                            <input type="file" name="<?= $img_k ?>" accept="image/*" class="js-file-preview">
                            <?= $qw_cam ?><span>사진 추가</span>
                            <span class="preview"><?php if (getData($info, $img_k) != "") : ?><img src="<?= getData($info, $img_k) ?>" alt="" /><input type='hidden' name='<?= $img_k ?>_ori' value='<?= getData($info, $img_k) ?>' /><?php endif; ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="cs-btns">
                <button type="button" id="btnCancel" class="cs-b line">취소</button>
                <button type="button" id="btnSave" class="cs-b fill"><?= getProcMode($info) == "insert" ? "문의 남기기" : "수정하기" ?></button>
            </div>
        </form>
    </div><!-- //page-content -->
</div>


<script>
    $(document).ready(function(){
    	var TAX = "세금계산서발행";

    	// 문의 종류 고르기 (세금계산서발행이면 제목·사진 대신 세금계산서 칸)
    	$("[name=bd_cate]").change(function(){
    		$(".nv-cs .qf").toggleClass("tax", $("[name=bd_cate]:checked").val()==TAX);
    	});

    	$("#qTa").on("input", function(){
    		$("#qCnt").text($(this).val().length);
    	}).trigger("input");

    	$("#btnCancel").click(function(){
    		history.back();
    	});

    	$("#btnSave").click(function(){
    		var proc_mode = $("[name=proc_mode]").val();
    		var is_tax = $("[name=bd_cate]:checked").val()==TAX;
    		if(($("[name=bd_cate]:checked").val() || "")==""){
    			commonAlert("구분을 선택해주세요.",function(){
                    $(".nv-cs .qf-chips input").first().focus();
                });
                return;
    		}

    		// 세금계산서 정보 확인 (새로 쓸 때만)
    		var tax_txt = "";
    		if(is_tax){
    			var $empty = null;
    			$(".nv-cs .qf-g input").each(function(){
    				var v = $.trim($(this).val());
    				if(v=="" && $empty==null) $empty = $(this);
    				if(v!="") tax_txt += "\n" + $(this).data("label") + ": " + v;
    			});
    			if(proc_mode=="insert" && $empty!=null){
    				commonAlert("세금계산서 정보의 " + $empty.data("label") + " 칸을 채워 주세요.",function(){
    					$empty.focus();
    				});
    				return;
    			}
    			if($("[name=bd_subject]").val()==""){
    				$("[name=bd_subject]").val("세금계산서 발행 요청");
    			}
    		}

    		if($("[name=bd_subject]").val()==""){
    			commonAlert("제목을 입력해주세요.",function(){
                    $("[name=bd_subject]").focus();
                });
                return;
    		}

    		// 세금계산서 발행 문의는 내용 없이도 보낼 수 있음
    		if(!is_tax){
	    		if($("[name=bd_content]").val()==""){
	    			commonAlert("내용을 입력해주세요.",function(){
	                    $("[name=bd_content]").focus();
	                });
	                return;
	    		}

	    		if($("[name=bd_content]").val().length < 10){
	    			commonAlert("내용은 10자 이상 입력해주세요.",function(){
	                    $("[name=bd_content]").focus();
	                });
	                return;
	    		}
    		}

           	var form = $('#frm');
			var params = new FormData(form[0]);
			// 세금계산서 정보는 내용 뒤에 붙여서 저장
			if(proc_mode=="insert" && tax_txt!=""){
				params.set("bd_content", $("[name=bd_content]").val() + "\n\n[세금계산서 정보]" + tax_txt);
			}
            fileAjax("/setting_proc/report_write",params,function(ret){
                if(ret.code=="00"){
                    commonAlert("게시글이 "+(proc_mode=="insert" ? "작성":"수정")+"되었습니다.",function(){
                        location.replace("/setting/report");
                    });
                }else{
                	commonAlert(ret.msg,function(){});
                }
            });
    	});
    });


</script>
