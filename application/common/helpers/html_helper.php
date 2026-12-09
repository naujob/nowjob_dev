<?php if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

//배너 리스트
function showBannerList($bg_code,$limit = 50){
	$db = DB('default', true);
	$bg_code = inject($bg_code);
	$sql = "SELECT bn.*
		FROM st_banner_group bg
			inner join st_banner bn
		    	on bg.bg_idx = bn.bg_idx and bg.bg_type = bn.bg_type
		where bg.bg_status = 'Y'
		and bn.bn_status = 'Y'
		and bg.bg_code = '$bg_code'
		and (bn_period_type = 'A' OR ((date_format(bn_sdate,'%Y%m%d') <= date_format(now(),'%Y%m%d') and date_format(bn_edate,'%Y%m%d') >= date_format(now(),'%Y%m%d'))))
		order by bn.bn_sort asc,bn_idx desc
		limit 0,$limit
	";

	$qry = $db->query($sql);
	$list = $qry->result_array();

	$result = "";
	$device_type = device_type();
	foreach($list as $row){
		$bg_idx = $row["bg_idx"];
		$bn_name = $row["bn_name"];
		$bn_link_type = ($row["bn_link_type"]=="C" ? "_self":"_blank");
		$bn_link = $row["bn_link"];
		$bn_bg_color = $row["bn_bg_color"];
		$bg_img = $device_type=="M" ? $row["bn_m_img"]:$row["bn_pc_img"];

		if($bg_idx=="7"){
			$bn_link = "/goods/brand?chk_brand=" . $row["bn_link"];
		}

		$style = "";
		if($bn_bg_color!=""){
			$style .= "background:#$bn_bg_color;";
		}

		if($bn_link_type!="N" && $row["bn_link"]!=""){
			$html = "
				<div class='item swiper-slide' style='$style'>
					<a href='$bn_link' target='$bn_link_type'>
	                	<img src='$bg_img'  alt='$bn_name' title='$bn_name' />
	                </a>
	            </div>
			";
			$result .= $html;
		}else{
			$html = "
				<div class='item swiper-slide' style='$style'>
	                <img src='$bg_img'  alt='$bn_name' title='$bn_name' />
	            </div>
			";
			$result .= $html;
		}
	}

	return $result;
}

//배너 리스트
function showBannerListData($list,$limit = 50){
	$result = "";
	foreach($list as $row){

		$bn_name = $row["bn_name"];
		$bn_link_type = $row["bn_link_type"];
		$bn_link = $row["bn_link"];
		$bn_bg_color = $row["bn_bg_color"];
		$bg_img = $row["bg_img"];

		$style = "";
		if($bn_bg_color!=""){
			$style .= "background:#$bn_bg_color;";
		}

		if($bn_link_type!="N" && $row["bn_link"]!="javascript:void(0);" && $row["bn_link"]!="javascript:void(0);"){
			$html = "
				<div class='item swiper-slide' style='$style'>
					<a href='$bn_link' target='$bn_link_type'>
	                	<img src='$bg_img'  alt='$bn_name' title='$bn_name' />
	                </a>
	            </div>
			";
			$result .= $html;
		}else{
			$html = "
				<div class='item swiper-slide' style='$style'>
	                <img src='$bg_img'  alt='$bn_name' title='$bn_name' />
	            </div>
			";
			$result .= $html;
		}
	}

	return $result;
}

//배너한게 HTML 생성
function showOneBanner($bg_img,$bn_name,$bn_link_type,$bn_link){
	$result = "";
	if($bn_link_type=="N" || $bn_link==""){
		$html = "
			<div class='item' style=''>
                <img src='$bg_img'  alt='$bn_name' title='$bn_name' />
            </div>
		";
		$result .= $html;
	}else{
		$html = "
			<div class='item' style=''>
				<a href='$bn_link' target='$bn_link_type'>
                	<img src='$bg_img'  alt='$bn_name' title='$bn_name' />
                </a>
            </div>
		";
		$result .= $html;
	}
	return $result;
}

//팝업 HTML 생성
function showPopup(){
	$db = DB('default', true);
	$sql = "SELECT pp.*
		FROM st_popup pp

		where pp.pp_status = 'Y'
		and (((date_format(pp_sdate,'%Y%m%d') <= date_format(now(),'%Y%m%d') and date_format(pp_edate,'%Y%m%d') >= date_format(now(),'%Y%m%d'))))
		order by pp.pp_idx desc
		limit 0,5
	";

	$qry = $db->query($sql);
	$list = $qry->result_array();

	$result = "";
	$device_type = device_type();
	foreach($list as $row){
		$pp_img = $device_type=="M" ? $row["pp_m_img"]:$row["pp_pc_img"];
		$pp_idx = $row["pp_idx"];
		$pp_link_type = $row["pp_link_type"];
		$pp_link = $row["pp_link"];
		$pp_top = $row["pp_top"];
		$pp_left = $row["pp_left"];

		$pp_img = $device_type=="M" ? $row["pp_m_img"]:$row["pp_pc_img"];

		$html = "
			<div class='popup-container'>
				<div class='popup-layer' id='popup-layer-$pp_idx'>
					<div class='popup-layer-content' id='popupLik-$pp_idx'>
						<img src='$pp_img' style='' />
					</div>
					<div class='popup-foot'>
						<input type='checkbox' id='closeTime-$pp_idx' value='0' /> <label for='closeTime-$pp_idx'>오늘 하루 보지 않기</label>
						<a href='javascript:void(0);' class='button' onclick='$(\"#popup-layer-$pp_idx\").parent().remove();'  >닫기</a>
					</div>
				</div>
			</div>
			<script type='text/javascript'>
			$(function(){
				if(getCookie('it_ck_pop_$pp_idx')=='done'){
					$('#popup-layer-$pp_idx').hide();
					$('#popup-layer-$pp_idx').parent().hide();
				}else{
					$('#popup-layer-$pp_idx').show();
					$('#popup-layer-$pp_idx').parent().show();
				}

				$('#popup-layer-$pp_idx').css({left:'$pp_left',top:'$pp_top'});
				$('#popup-layer-$pp_idx input.button').click(function(){
					$('#popup-layer-$pp_idx').parent().remove();
					return false;
				});
				// 팝업 쿠키
				$('#closeTime-$pp_idx').bind('click', function() {
					if (this.checked) {
						setCookie('it_ck_pop_$pp_idx', 'done',1);
						$('#popup-layer-$pp_idx').parent().remove();
					}
		        });

		        $('#popupLik-$pp_idx').bind('click', function() {
		            var link_type = '$pp_link_type';
		            var link_url = '$pp_link';

		            if (link_url == 'N') {
		                return;
		            }

		            if (link_type == 'B') {
		                window.open(link_url);
		            } else if (link_type == 'C') {
		                location.href = link_url;
		            }
		        });
			});
			</script>
		";
		$result .= $html;
	}
	return $result;
}


//팝업 HTML 생성
function showPopupMobile(){
	$db = DB('default', true);
	$sql = "SELECT pp.*
		FROM st_popup pp

		where pp.pp_status = 'Y'
		and (((date_format(pp_sdate,'%Y%m%d') <= date_format(now(),'%Y%m%d') and date_format(pp_edate,'%Y%m%d') >= date_format(now(),'%Y%m%d'))))
		order by pp.pp_idx desc
	";

	$qry = $db->query($sql);
	$row = $qry->row_array();

	$result = "";
	$pp_img = $row["pp_m_img"];
	$pp_idx = $row["pp_idx"];
	$pp_link_type = $row["pp_link_type"];
	$pp_link = $row["pp_link"];
	$pp_top = $row["pp_top"];
	$pp_left = $row["pp_left"];

	$pp_img = $device_type=="M" ? $row["pp_m_img"]:$row["pp_pc_img"];

	$html = "
        <div id='notice1Panel' class='layer-panel card-type notify' tabindex='-1'>
            <div class='panel-container'>
                <div class='panel-header'>
                    <h2 class='sr-text'>이벤트 알림</h2>
                </div>
                <div class='panel-body'>
                    <div class='panel-content'>

                        <div class='event-banner'>
                            <img src='$pp_img' width='828' height='861' alt='나우잡 앱출시, 기념이벤트'>
                        </div>

                    </div>
                </div>
                <div class='panel-footer'>
                    <div class='sticky-bottom'>
                        <!-- 쿠키 추가 버튼 -->
                        <!-- 20221122 수정 -->
                        <button type='button' aria-controls='notice1Panel' onclick='setCookie('notice1Panel', 'hide', 365);return false;' class='btn btn-secondary js-toggle-panel'>다시 보지 않기</button>
                        <button type='button' aria-controls='notice1Panel' class='btn btn-primary js-toggle-panel'>확인</button>
                    </div>
                </div>
            </div>
        </div>
        <script>showNotice('#notice1Panel', 'notice1Panel');</script>
	";
	$result .= $html;
	return $result;
}

// 추천 뱃지 HTML 생성 (프로모션 활성 여부로 판단)
function getRecomBadgeHtml($pmIdx = null) {
	if (!empty($pmIdx)) {
		return '<img src="/resource/shop/mobile/img/recom_badge.png" alt="추천" class="item-recom-badge">';
	}
	return '';
}
