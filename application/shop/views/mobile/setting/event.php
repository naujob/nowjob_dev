<?= getCachCss(RES_PATH . "/css/nv_event.css") ?>
<?php
$date_status = ($date_status ?? "ing") == "end" ? "end" : "ing";
$cnt_ing = $ing_count ?? "";
$cnt_end = $end_count ?? "";
?>
<div class="page page-settings nv-event">
    <div class="top-bar">
        <a href="#" class="btn-back"><span class="sr-text">이전으로</span></a>
        <h1 class="title">이벤트</h1>
    </div><!-- //top-bar -->

    <!-- 진행중·종료 탭 -->
    <div class="nv-ev-tabwrap">
        <div class="nv-ev-tabs<?= $date_status == "end" ? " is-end" : "" ?>">
            <a href="/setting/event?date_status=ing" class="<?= $date_status == "ing" ? "on" : "" ?>">진행중<em id="cntIng"><?= $cnt_ing ?></em></a>
            <a href="/setting/event?date_status=end" class="<?= $date_status == "end" ? "on" : "" ?>">종료<em id="cntEnd"><?= $cnt_end ?></em></a>
        </div>
    </div>

    <div class="page-content">
        <ol class="nv-ev-list" id="ajaxList"></ol>
        <!-- 빈목록 -->
        <div id="ajaxEmpty" class="nv-ev-empty" style="display:none;">
            <p>해당하는 이벤트가 없습니다.</p>
        </div>
    </div><!-- //page-content -->
</div>

<input type="hidden" name="date_status" value="<?=$date_status?>" />

<!-- 리스트 템플릿 -->
<template id="tpl_list">
	<li class="nv-ev-card">
        <a class="link" href="#">
            <div class="nv-ev-img"><img class="bd_list_img1" src="" alt=""><span class="nv-ev-dday" style="display:none;"></span></div>
            <p class="nv-ev-title bd_subject"></p>
            <p class="nv-ev-date"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><span class="date"></span></p>
        </a>
    </li>
</template>

<script>
    var is_ios_pub = "<?=(($g_ios_publish ?? false)==true ? "Y":"N")?>";
	var list_tb_id = 'event';
	var list_id = "#ajaxList";
    var list_empty_id = "#ajaxEmpty";
	var list_page = 1;
	var list_loading = false;

	$(document).ready(function(){
		//데이터 캐싱처리
		var params = {
			cashing_id: "event_cashing",	//캐싱키값
			list_id: list_id,
			scroll_obj : $(".page-settings"),
			fn_cashing: initCashingData,
			fn_load: initLoadData,
		};
		$.CashingAjax(params);
	});


	//캐싱처리 추가 작업
	function initCashingData() {
		list_page = $(list_id).attr("data-page");
		//loadData(false);
	}

	//데이터 호출 처리
	function initLoadData() {
		getBoardList(list_tb_id);
	}



	function getBoardList(tb_id){
		var params = {};
		params["tb_id"] = tb_id;
		params["page"] = list_page;
		params["date_status"] = $("[name=date_status]").val();
		comAjax("/setting_proc/board_list",params,function(ret){
			if(ret.code=="00"){
				list_page++;
				$(list_id).attr("data-page",list_page);
				$($("[name=date_status]").val()=="end" ? "#cntEnd" : "#cntIng").text(ret.data.result_count);
				showBoardList(ret.data.result_list);
			}else{

			}
		});
	}

	//데이터 보여주기
	function showBoardList(list){
		list.forEach(function(row){
            var $clone  = $("#tpl_list").clone();
    		var $content = $($clone.html());

    		var sdate = (row.bd_sdate || "").substring(0,10);
    		var edate = (row.bd_edate || "").substring(0,10);
    		$content.find(".bd_subject").html(row.bd_subject);
    		$content.find(".bd_list_img1").attr("src",row.bd_list_img2);
    		$content.find(".date").html(sdate.replace(/-/g,".") + " ~ " + edate.replace(/-/g,"."));
    		$content.find(".link").attr("href","/setting/event_view/" + row.bd_idx + "?date_status=" + $("[name=date_status]").val());

    		// 종료 표시·D-day
    		if($("[name=date_status]").val()=="end"){
    			$content.addClass("is-end");
    		}else if(edate!=""){
    			var p = edate.split("-");
    			var today = new Date(); today.setHours(0,0,0,0);
    			var n = Math.round((new Date(+p[0], p[1]-1, +p[2]) - today) / 864e5);
    			if(n >= 0){
    				$content.find(".nv-ev-dday").text(n==0 ? "오늘 마감" : "D-" + n).toggleClass("is-soon", n <= 7).show();
    			}
    		}

    		//복사한 내용 다시 넣기
    		$clone.html($content.prop('outerHTML'));

            if((row.bd_idx=="8399" || row.bd_idx=="8405" || row.bd_idx=="8403" || row.bd_idx=="8402" || row.bd_idx=="8401" || row.bd_idx=="8399") && is_ios_pub=="Y"){
                $clone.html("");
            }

    		$(list_id).append($clone.html());

		});

        //리스트 없으면 숨김처리
        if($(list_id).find("li").length == 0){
            $(list_empty_id).show();
            $(list_id).hide();
        }else{
            $(list_id).show();
            $(list_empty_id).hide();
        }
	}

	// 페이지로딩
	//$(".page-settings").scroll(function(){
	$(window).scroll(function(){
		var $window = $(this);
		var scrollTop = $window.scrollTop() + $window.height();
		var windowHeight = $window.height();
		var documentHeight = $(list_id).height();

		if(list_loading==false){
			if(scrollTop+400>=documentHeight)
		    {
		    	list_loading = true;

		        //0.3초 후부터 재로딩 가능함.
		        setTimeout(function(){
		        	list_loading = false;
		        },150);

		        //리스트 로드
		        getBoardList(list_tb_id);
		    }
		}
	});
</script>
