<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?= getCachCss(RES_PATH . "/css/nv_alarm.css") ?>
<div class="page page-settings-view nv-head nv-al">
    <div class="top-bar">
        <?php // 화면 문구는 t()로 번역. 체크박스 value(서버로 보내는 값)는 한국어 그대로 둔다 ?>
        <a href="#" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
        <h1 class="title"><?= t('알림 설정') ?></h1>
    </div><!-- //top-bar -->
    <div class="page-content">
        <form id="frm" onsubmit="return false">
            <div class="al">

                <div class="al-card">
                    <div class="al-row">
                        <div class="al-tx"><b><?= t('푸시 알림') ?></b><small><?= t('나우잡 앱 알림을 받아요') ?></small></div>
                        <label class="al-sw"><input type="checkbox" name="alarm_all" value="1" data-controls="pushOpt" class="js-toggle-list" <?=$alarm_all_checked?>><i></i></label>
                    </div>
                    <input type="checkbox" name="alarm_chat" value="Y" hidden <?=$mem_info["alarm_chat"]=="Y" ? "checked":""?>>
                    <div id="pushOpt" <?=$alarm_all_checked=="checked" ? "":"hidden"?>>
                        <?php if($mem_info["mm_type"] == "COMP") : ?>
                        <div class="al-row al-sub">
                            <div class="al-tx"><b><?= t('지원 알림') ?></b><small><?= t('개인회원이 내 공고에 지원하면 알려 드려요') ?></small></div>
                            <label class="al-sw"><input type="checkbox" name="alarm_apply" value="Y" <?=$mem_info["alarm_apply"]=="Y" ? "checked":""?>><i></i></label>
                        </div>
                        <div class="al-row al-sub">
                            <div class="al-tx"><b><?= t('추천 인재 알림') ?></b><small><?= t('내 공고에 맞는 인재를 추천해 드려요') ?></small></div>
                            <label class="al-sw"><input type="checkbox" name="alarm_adv" value="Y" <?=$mem_info["alarm_adv"]=="Y" ? "checked":""?>><i></i></label>
                        </div>
                        <?php else : ?>
                        <div class="al-row al-sub">
                            <div class="al-tx"><b><?= t('제안 알림') ?></b><small><?= t('기업이 나에게 일자리를 제안하면 알려 드려요') ?></small></div>
                            <label class="al-sw"><input type="checkbox" name="alarm_apply" value="Y" <?=$mem_info["alarm_apply"]=="Y" ? "checked":""?>><i></i></label>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="al-card">
                    <div class="al-row">
                        <div class="al-tx"><b><?= t('A.I 매칭 알림') ?></b><small><?= $mem_info["mm_type"] == "COMP" ? t('나와 잘 맞는 인재를 찾으면 알려 드려요') : t('나와 잘 맞는 공고를 찾으면 알려 드려요') ?></small></div>
                        <label class="al-sw"><input type="checkbox" name="alarm_resume" value="Y" <?=$mem_info["alarm_resume"]=="Y" ? "checked":""?>><i></i></label>
                    </div>
                </div>

                <div class="al-card">
                    <div class="al-row">
                        <div class="al-tx"><b><?= t('방해 금지 시간') ?></b><small><?= t('정한 요일·시간에는 알림이 오지 않아요') ?></small></div>
                        <label class="al-sw"><input type="checkbox" name="alarm_deny_yn" value="Y" data-controls="dndModeOpt" class="js-toggle-list" <?=$mem_info["alarm_deny_yn"]=="Y" ? "checked":""?>><i></i></label>
                    </div>
                    <div id="dndModeOpt" class="al-dnd" <?=$mem_info["alarm_deny_yn"]=="Y" ? "":"hidden"?>>
                        <p class="al-lb"><?= t('요일') ?></p>
                        <div class="al-days">
                            <?php foreach($alarm_yoil_list as $yoil) : ?>
                            <label class="<?= $yoil == '일' ? 'sun' : ($yoil == '토' ? 'sat' : '') ?>">
                                <input type="checkbox" name="alarm_deny_yoil[]" value="<?=$yoil?>" <?=in_array_return($yoil,$alarm_deny_yoil_array,"check")?>>
                                <span><?= t($yoil) ?></span>
                            </label>
                            <?php endforeach;?>
                        </div>
                        <p class="al-lb"><?= t('시간') ?></p>
                        <div class="al-time">
                            <label><small><?= t('시작') ?></small><input type="text" name="alarm_deny_stime" id="alarm_deny_stime" value="<?=$mem_info["alarm_deny_stime"]?>" placeholder="00:00" readonly maxlength="5" required></label>
                            <i>~</i>
                            <label><small><?= t('종료') ?></small><input type="text" name="alarm_deny_etime" id="alarm_deny_etime" value="<?=$mem_info["alarm_deny_etime"]?>" placeholder="00:00" readonly required></label>
                        </div>
                        <script>
                            /* 시간설정 팝업표시 */
                            window.addEventListener('DOMContentLoaded', function () {
                                if (typeof Rolldate == 'undefined') return;
                                new Rolldate({
                                    el: '#alarm_deny_stime',
                                    format: 'hh:mm',
                                    hour12: true,
                                    lang: { title: t('시작시간'), description: t('시작시간을 설정해주세요'), cancel: t('취소'), confirm: t('확인'), hour: '', min: '', sec: '', am: t('오전'), pm: t('오후'), }
                                });
                                new Rolldate({
                                    el: '#alarm_deny_etime',
                                    format: 'hh:mm',
                                    hour12: true,
                                    lang: { title: t('종료시간'), description: t('종료시간을 설정해주세요'), cancel: t('취소'), confirm: t('확인'), hour: '', min: '', sec: '', am: t('오전'), pm: t('오후'), }
                                });
                            });
                        </script>
                    </div>
                </div>

                <p class="al-note"><?= t('광고성 정보 수신 동의는 회원정보 관리에서 바꿀 수 있어요.') ?></p>
            </div>
            <div class="al-foot">
                <button type="button" id="btnSave"><?= t('저장하기') ?></button>
            </div>
        </form>
    </div><!-- //page-content -->
</div>

<script>
    /* 하위 체크박스 표시, 숨김 */
    (function () {
        function showList (el) {
            var target = document.getElementById(el.getAttribute('data-controls'));
            if (!target) return;
            if(el.checked) {
                target.hidden = false;
            } else {
                target.hidden = true;
            }
        }
        document.querySelectorAll('.js-toggle-list').forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                showList(this);
            });
            showList(checkbox);
        });
    }());

    $(document).ready(function(){
    	$("[name=alarm_all]").click(function(){
    		var check = $(this).is(":checked");
    		$("[name=alarm_chat]").prop("checked",check);
    		// AI 매칭은 독립적으로 제어되므로 제외
    		// $("[name=alarm_fav]").prop("checked",check);  // 관심등록 알림 - 사용 안함 (주석처리)
    		$("[name=alarm_apply]").prop("checked",check);
    		$("[name=alarm_adv]").prop("checked",check);
    	})
    	
    	$("#btnSave").click(function(){
            var alarm_deny_yoil = "";

            if($("[name=alarm_deny_yn]").is(":checked")==true){
                for(var icnt =0;icnt < $("[name='alarm_deny_yoil[]']:checked").length;icnt++){
                    if(alarm_deny_yoil==""){
                        alarm_deny_yoil = $("[name='alarm_deny_yoil[]']:checked").eq(icnt).val();
                    }else{
                        alarm_deny_yoil = alarm_deny_yoil + "," + $("[name='alarm_deny_yoil[]']:checked").eq(icnt).val();
                    }
                }

                if(alarm_deny_yoil==""){
                    commonAlert(t("방해금지 요일을 선택해주세요."),function(){

                    });
                    return;
                }

                if($("[name=alarm_deny_stime]").val()==""){
                    commonAlert(t("방해금지 시작시간을 선택해주세요."),function(){
                        $("[name=alarm_deny_stime]").focus();
                    });
                    return;
                }

                if($("[name=alarm_deny_etime]").val()==""){
                    commonAlert(t("방해금지 종료시간을 선택해주세요."),function(){
                        $("#change_pwd_c").focus();
                    });
                    return;
                }

                if($("[name=alarm_deny_stime]").val() >= $("[name=alarm_deny_etime]").val()){
                    commonAlert(t("시작시간을 종료시간 이전 시간으로 선택해주세요."),function(){
                        $("#change_pwd_c").focus();
                    });
                    return;
                }
            }

    		var params = {};
            params["alarm_chat"] = $("[name=alarm_chat]").is(":checked") ? "Y":"N";
            params["alarm_resume"] = $("[name=alarm_resume]").is(":checked") ? "Y":"N";
            // params["alarm_fav"] = $("[name=alarm_fav]").is(":checked") ? "Y":"N";  // 관심등록 알림 - 사용 안함 (주석처리)
            params["alarm_apply"] = $("[name=alarm_apply]").is(":checked") ? "Y":"N";
            params["alarm_adv"] = $("[name=alarm_adv]").is(":checked") ? "Y":"N";
            params["alarm_deny_yn"] = $("[name=alarm_deny_yn]").is(":checked") ? "Y":"N";
            params["alarm_deny_yoil"] = alarm_deny_yoil;
            params["alarm_deny_stime"] = $("[name=alarm_deny_stime]").val();
            params["alarm_deny_etime"] = $("[name=alarm_deny_etime]").val();
            comAjax("/setting_proc/alarm",params,function(ret){
                if(ret.code=="00"){
                    commonAlert(t("알람 설정이 적용되었습니다."),function(){
                        location.reload();
                    });
                }else{
                	commonAlert(ret.msg,function(){});
                }
            });
    	});
    });


</script>
