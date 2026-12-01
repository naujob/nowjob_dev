<?= getCachCss(RES_PATH . "/css/nv_cs.css") ?>
<?php $cs_login = isset($is_login) ? (bool)$is_login : (bool)$this->user->isLogin(); ?>
<div class="page page-settings nv-cs">
    <div class="top-bar">
        <a href="#" class="btn-back"><span class="sr-text">이전으로</span></a>
        <h1 class="title">고객센터</h1>
    </div><!-- //top-bar -->

    <!-- 고객센터 탭 -->
    <nav class="cs-tabs<?= $cs_login ? "" : " two" ?>">
        <a href="/setting/notice">공지사항</a>
        <a href="/setting/faq">자주 묻는 질문</a>
        <?php if ($cs_login) : ?><a href="/setting/report" class="on">1:1 문의</a><?php endif; ?>
    </nav>

    <div class="page-content">
        <div class="cs-hd">
            <p class="cs-cnt">내 문의 <b id="listCnt"></b>건</p>
            <a href="/setting/report_write" class="cs-b fill sm">문의하기</a>
        </div>
        <ul class="q-list" id="ajaxList" data-page="1">

        </ul>
        <!-- 빈목록 -->
        <div id="ajaxEmpty" class="cs-empty" style="display:none;">
            <p>남긴 문의가 없어요.</p>
        </div>
        <ul class="cs-help">
            <li>답변이 달리면 알림으로 알려 드려요.</li>
            <li>답변이 달린 문의는 고치거나 지울 수 없어요.</li>
        </ul>
    </div><!-- //page-content -->
</div>

<!-- 리스트 템플릿 -->
<template id="tpl_list">
	<li>
        <a href="#" class="angle-link">
            <span class="q-top"><em class="cat"></em><em class="st status">답변 대기</em></span>
            <span class="q-t title"></span>
            <span class="nt-m date"></span>
        </a>
    </li>
</template>

<script>
	var list_tb_id = 'report';
	var list_id = "#ajaxList";
    var list_empty_id = "#ajaxEmpty";
	var list_page = 1;
	var list_loading = false;
	var list_login = <?= $cs_login ? "true" : "false" ?>;

	$(document).ready(function(){
		if(!list_login) return;
		//데이터 캐싱처리
		var params = {
			cashing_id: "qna_cashing",	//캐싱키값
			list_id: list_id,
			total_cnt_id: "#listCnt",
			scroll_obj : $(".page-settings"),
			fn_cashing: initCashingData,
			fn_load: initLoadData,
		};
		$.CashingAjax(params);
	});


	//캐싱처리 추가 작업
	function initCashingData() {
		list_page = $(list_id).attr("data-page");
		showEmpty();
		//loadData(false);
	}

	//데이터 호출 처리
	function initLoadData() {
		getBoardList(list_tb_id);
	}



	function getBoardList(tb_id){
		if(!list_login) return;
		var params = {};
		params["tb_id"] = tb_id;
		params["mm_id_yn"] = "Y";
		params["page"] = list_page;
		comAjax("/setting_proc/board_list",params,function(ret){
			if(ret.code=="00"){
				list_page++;
				$(list_id).attr("data-page",list_page);
				$("#listCnt").text(Number(ret.data.result_count || 0).toLocaleString());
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
    		$content.find(".cat").text(row.bd_cate || "");
    		$content.find(".title").html(row.bd_subject);
    		$content.find(".date").html(row.reg_dt.substring(0,10).replace(/-/g,"."));
    		$content.find(".status").html(row.bd_aws_yn=="Y" ? "답변 완료":"답변 대기");
    		if(row.bd_aws_yn=="Y"){
    			$content.find(".status").addClass("ok");
    		}
    		$content.find(".angle-link").attr("href","/setting/report_view/" + row.bd_idx);

    		//복사한 내용 다시 넣기
    		$clone.html($content.prop('outerHTML'));

    		$(list_id).append($clone.html());
		});

        showEmpty();
	}

	function showEmpty(){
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
