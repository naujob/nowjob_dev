<!-- 주소 찾기 레이어팝업 -->
<?php /* 관리자 화면(memad_list, memco_list)에서도 불러오는데 관리자 앱에는 RES_PATH가 없으므로 경로를 직접 쓴다 */ ?>
<?= getCachCss("/resource/shop/web/css/nv_addr_popup.css") ?>
<?php $addr_popup_title = $addr_popup_title ?? t('주소 찾기'); ?>
<div id="changeArea" class="layer-panel card-type" data-target="" tabindex="-1" style="position:fixed;">
    <div class="panel-container nv-ap" role="dialog" aria-modal="true" aria-labelledby="nvApTitle">
        <button type="button" aria-controls="changeArea" class="btn-close-popup btnCloseArea" aria-label="<?= t('닫기') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        <div class="nv-ap-h">
            <h2 id="nvApTitle"><?= $addr_popup_title ?></h2>
            <p><?= t('도로명이나 동 이름으로 찾아 주세요.') ?></p>
        </div>
        <form id="frm" class="nv-ap-f" onsubmit="return false" autocomplete="off">
            <label class="in">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L20 20"/></svg>
                <input type="text" id="txt_addr_popup" name="txt_addr" placeholder="<?= t('예) 공단1대로 204, 정왕동 1234') ?>" autocomplete="off" aria-required="true" required>
            </label>
            <button type="button" id="btnSearchAddr" class="go"><?= t('검색') ?></button>
        </form>
        <div class="panel-body nv-ap-b">
            <div class="result-wrap">
                <p class="nv-ap-cnt hidden"></p>
                <ol class="post-list hidden"></ol>
                <div class="nv-ap-none hidden"></div>
                <div class="post-tip tip">
                    <h3><?= t('이렇게 검색해 보세요') ?></h3>
                    <ul>
                        <li><b><?= t('도로명 + 건물번호') ?></b><span>공단1대로 204, 센텀중앙로 97</span></li>
                        <li><b><?= t('동·읍·면·리 + 번지') ?></b><span>정왕동 1234-5, 반포동 742-16</span></li>
                        <li><b><?= t('건물명·아파트명') ?></b><span>시화MTV, 센텀스카이비즈</span></li>
                    </ul>
                    <p class="note"><?= t('2014년부터 도로명주소 전면 시행으로 인해 도로명주소가 기본으로 보여집니다') ?><br><?= t('도로명 주소 확인 :') ?> <a href="https://www.juso.go.kr" target="_blank" rel="noopener">https://www.juso.go.kr</a></p>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- //주소 찾기 레이어팝업 -->
<script>
    $(document).ready(function() {
        $(".btnCloseArea").click(function(e) {
            e.preventDefault();
            e.stopPropagation();
            // main.js의 closePanel 함수 사용 (hidden 속성 및 body 스크롤 처리)
            var panel = document.getElementById("changeArea");
            if (panel && typeof window.closePanel === 'function') {
                window.closePanel(panel);
            } else {
                // fallback: 직접 처리
                $("#changeArea").removeClass("on");
                $("#changeArea")[0].hidden = true;
                document.body.style.overflow = '';
            }
        });

        $("#btnSearchAddr").click(function() {
            searchText();
        });

        $("#txt_addr_popup").keyup(function(e) {
            if (e.keyCode == 13) {
                searchText();
            }
            return;
        });

        //위치 정보 검색 - 사용 안함
        // $("#btnGps").click(function(){
        // 	getLocation();
        // });
    });

    function searchText() {
        if ($("#txt_addr_popup").val() == "") {
            commonAlert(t('검색하실 주소를 입력해주세요.'), function() {
                $("#txt_addr_popup").focus();
            });
            return;
        }
        searchApi($("#txt_addr_popup").val());
    }

    function searchApi(keyword) {
        var $pop = $("#changeArea");
        getSearchApi($("#txt_addr_popup").val(), "search", 0, 0, function(html) {
            var $list = $pop.find(".post-list");
            $list.html(html);
            var n = $list.children(".post-item").length;
            $pop.find(".nv-ap-none").addClass("hidden").html("");
            if (html == "") {
                $list.addClass("hidden");
                $pop.find(".nv-ap-cnt").addClass("hidden");
                $pop.find(".post-tip").removeClass("hidden");
            } else if (n == 0) {
                // 결과 없음 안내
                $list.addClass("hidden");
                $pop.find(".nv-ap-cnt, .post-tip").addClass("hidden");
                $pop.find(".nv-ap-none").removeClass("hidden").html(html);
            } else {
                $pop.find(".post-tip").addClass("hidden");
                $pop.find(".nv-ap-cnt").removeClass("hidden").html(t("검색 결과") + " <b>" + n + "</b>" + t("건"));
                $list.removeClass("hidden");
                $pop.find(".nv-ap-b").scrollTop(0);
            }
        })
    }

    // GPS 위치 정보 검색 함수 - 사용 안함
    // function getLocation() {
    // 	if (navigator.geolocation) {
    // 		navigator.geolocation.getCurrentPosition(function(position) {
    // 			comAjax("/common_proc/get_gps_address",{x:position.coords.longitude,y : position.coords.latitude},function(ret){
    // 				if(ret.code=="00"){

    //           var parts = ret.data.split("^");
    //           var frontPart = "";
    //           var oldAddress = "";
    //           var loadAddress = "";
    //           var zipCode = "";
    //           var xpos = "";
    //           var ypos = "";

    //           frontPart = parts[0];
    //           if (parts.length > 1) { oldAddress = parts[1]; }
    //           if (parts.length > 2) { loadAddress = parts[2]; }
    //           if (parts.length > 3) { zipCode = parts[3]; }
    //           if (parts.length > 4) { xpos = position.coords.longitude; }
    //           if (parts.length > 5) { ypos = position.coords.latitude; }
    //           if (oldAddress.startsWith("경기")) { oldAddress = "경기도" + oldAddress.slice(2); }
    //           if (oldAddress.startsWith("서울")) { oldAddress = "서울특별시" + oldAddress.slice(2); }

    //           var gpsAddress = '<li class="post-item btnItem" style="cursor:pointer;" ';
    //           gpsAddress += 'data-doro="'+loadAddress+'" ';
    //           gpsAddress += 'data-jibun="'+oldAddress+'" ';
    //           gpsAddress += 'data-zipcode="'+zipCode+'" ';
    //           gpsAddress += 'data-xpos="'+xpos+'" ';
    //           gpsAddress += 'data-ypos="'+ypos+'" ';
    //           gpsAddress += 'data-addrshort="'+oldAddress+'" ';
    //           gpsAddress += 'data-admcd="" data-rnmgtsn="" data-udrtyn="0" data-buldmnnm="" data-buldslno="">';
    //           gpsAddress += '<dl class="post-info"><dt class="sr-text">기초구역번호(새 우편번호)</dt>';
    //           if(zipCode!='') gpsAddress += '<dd class="post-code"><button type="button" class="btn">'+zipCode+'</button></dd>';
    //           gpsAddress += '<dt class="sr-text">상세주소</dt><dd><dl class="address">';
    //           if(loadAddress!='') gpsAddress += '<dt>도로명</dt><dd><button type="button" class="btn gps_search">'+loadAddress+'</button></dd>';
    //           gpsAddress += '<dt style="width: 64px; margin-right: 10px;">지번</dt><dd><button type="button" class="btn">'+oldAddress+'</button></dd></dl></dd></dl></li>';

    //           //ret.data
    // 					getSearchApi(frontPart,"gps",position.coords.longitude,position.coords.latitude,function(html){
    // 						$(".post-list").removeClass("hidden");
    // 						$(".post-list").html("");
    //             $(".post-list").append(gpsAddress);
    // 						$(".post-list").append(html);
    // 						if(html==""){
    // 							commonAlert('주소검색이 되지 않는 지역입니다.직접 검색해주세요.',function(){});
    // 						}
    // 					})
    // 				}else{
    // 					commonAlert('주소검색이 되지 않는 지역입니다.직접 검색해주세요.',function(){});
    // 				}
    // 			});
    // 		}, function(error) {
    // 		  	if(error.message=="User denied Geolocation"){
    // 				commonAlert('위치사용을 허용 또는  주소를 입력하여 조회 해주세요.',function(){});
    //       		}
    //     	}, {
    // 	      enableHighAccuracy: true,
    //     	  timeout: 10000,
    // 	      maximumAge: 0,
    // 	      timeout: Infinity});
    //   	} else {

    // 		//alert('GPS를 지원하지 않습니다');
    //         commonAlert('GPS를 지원하지 않습니다.  주소를 입력하여 조회 해주세요.',function(){});
    //   	}
    // }
</script>
<?php include_once(get_base_url() . '/application/shop/views/web/_layout/addr_search_api.php'); ?>