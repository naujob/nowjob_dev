<?php if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

# 리소스 경로 가져오기
function get_res($path = ""){
	echo ASSETS_PATH . $path;
}

# 앱 OS 판별 공통 함수: 'android' | 'ios' | '' (앱이 아니거나 알 수 없음)
# 1순위 os_type 헤더 → 2순위 os-type 헤더($_SERVER['HTTP_OS_TYPE']) → 3순위 user-agent 이름표(NowJobApp_Android / NowJobApp_iOS)
# 새 서버(php-fpm)에서는 밑줄(_) 헤더가 사라져서 user-agent 확인을 추가함
if (!function_exists('get_app_os_type')) {
function get_app_os_type(){
    $os = '';
    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (isset($headers["os_type"])) {
            $os = strtolower(trim($headers["os_type"]));
        }
    }
    if ($os === '' && isset($_SERVER['HTTP_OS_TYPE'])) {
        $os = strtolower(trim($_SERVER['HTTP_OS_TYPE']));
    }
    if ($os !== 'android' && $os !== 'ios') {
        $os = '';
    }
    // 헤더로 못 찾았으면 user-agent 이름표로 판별 (일반 모바일 브라우저의 Android 문자열과 구분하려고 앱 전용 이름만 본다)
    if ($os === '') {
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
        if (preg_match('/NowJobApp_Android/i', $user_agent)) {
            $os = 'android';
        } else if (preg_match('/NowJobApp_iOS/i', $user_agent)) {
            $os = 'ios';
        }
    }
    return $os;
}
}

# 앱 WebView 광고 허용 여부: 운영 도메인에서 열린 앱(안드로이드·iOS)일 때만 true
function is_app_ad_enabled(){
    // 임시 스위치: false면 앱 광고(목록 광고 칸, 모바일 AdSense 로더)를 모두 끈다. 다시 켜려면 true로 바꾼다
    $app_ad_switch = true;
    if (!$app_ad_switch) {
        return false;
    }
    if (get_app_os_type() === '') {
        return false;
    }
    // 운영 도메인에서만 (layout/basic.php 의 $is_nowjob_domain 과 같은 기준)
    $app_base_url = rtrim(get_instance()->config->item('app_base_url') ?: base_url(), '/');
    return parse_url($app_base_url, PHP_URL_HOST) === 'nowjob.co.kr';
}

function getDeviceType(){
    // 화면 파일이 한쪽 기기용만 있어 레이아웃이 기기를 바꿔 그린 경우(Layout::resolveViewDevice), 이후 판별도 그 기기로 맞춘다
    if (isset($GLOBALS['nowjob_device_override']) && $GLOBALS['nowjob_device_override'] !== '') {
        return $GLOBALS['nowjob_device_override'];
    }
    // 앱이면 모바일로 판단 (헤더 또는 user-agent 이름표 기준)
    if(get_app_os_type() !== ''){
        return "mobile";
    }
	$useragent=$_SERVER['HTTP_USER_AGENT'];
	if(preg_match('/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino/i',$useragent)||preg_match('/1207|6310|6590|3gso|4thp|50[1-6]i|770s|802s|a wa|abac|ac(er|oo|s\-)|ai(ko|rn)|al(av|ca|co)|amoi|an(ex|ny|yw)|aptu|ar(ch|go)|as(te|us)|attw|au(di|\-m|r |s )|avan|be(ck|ll|nq)|bi(lb|rd)|bl(ac|az)|br(e|v)w|bumb|bw\-(n|u)|c55\/|capi|ccwa|cdm\-|cell|chtm|cldc|cmd\-|co(mp|nd)|craw|da(it|ll|ng)|dbte|dc\-s|devi|dica|dmob|do(c|p)o|ds(12|\-d)|el(49|ai)|em(l2|ul)|er(ic|k0)|esl8|ez([4-7]0|os|wa|ze)|fetc|fly(\-|_)|g1 u|g560|gene|gf\-5|g\-mo|go(\.w|od)|gr(ad|un)|haie|hcit|hd\-(m|p|t)|hei\-|hi(pt|ta)|hp( i|ip)|hs\-c|ht(c(\-| |_|a|g|p|s|t)|tp)|hu(aw|tc)|i\-(20|go|ma)|i230|iac( |\-|\/)|ibro|idea|ig01|ikom|im1k|inno|ipaq|iris|ja(t|v)a|jbro|jemu|jigs|kddi|keji|kgt( |\/)|klon|kpt |kwc\-|kyo(c|k)|le(no|xi)|lg( g|\/(k|l|u)|50|54|\-[a-w])|libw|lynx|m1\-w|m3ga|m50\/|ma(te|ui|xo)|mc(01|21|ca)|m\-cr|me(rc|ri)|mi(o8|oa|ts)|mmef|mo(01|02|bi|de|do|t(\-| |o|v)|zz)|mt(50|p1|v )|mwbp|mywa|n10[0-2]|n20[2-3]|n30(0|2)|n50(0|2|5)|n7(0(0|1)|10)|ne((c|m)\-|on|tf|wf|wg|wt)|nok(6|i)|nzph|o2im|op(ti|wv)|oran|owg1|p800|pan(a|d|t)|pdxg|pg(13|\-([1-8]|c))|phil|pire|pl(ay|uc)|pn\-2|po(ck|rt|se)|prox|psio|pt\-g|qa\-a|qc(07|12|21|32|60|\-[2-7]|i\-)|qtek|r380|r600|raks|rim9|ro(ve|zo)|s55\/|sa(ge|ma|mm|ms|ny|va)|sc(01|h\-|oo|p\-)|sdk\/|se(c(\-|0|1)|47|mc|nd|ri)|sgh\-|shar|sie(\-|m)|sk\-0|sl(45|id)|sm(al|ar|b3|it|t5)|so(ft|ny)|sp(01|h\-|v\-|v )|sy(01|mb)|t2(18|50)|t6(00|10|18)|ta(gt|lk)|tcl\-|tdg\-|tel(i|m)|tim\-|t\-mo|to(pl|sh)|ts(70|m\-|m3|m5)|tx\-9|up(\.b|g1|si)|utst|v400|v750|veri|vi(rg|te)|vk(40|5[0-3]|\-v)|vm40|voda|vulc|vx(52|53|60|61|70|80|81|83|85|98)|w3c(\-| )|webc|whit|wi(g |nc|nw)|wmlb|wonu|x700|yas\-|your|zeto|zte\-/i',substr($useragent,0,4))){
		return "mobile";
	}else{
		return "web";
	}
}

function loadViewPage($page,$data){
	$setting = getSettingInfo();
	$device_type = getDeviceType();

	//패스 처리
	$site_path = "";

	if($device_type=="web"){
		$site_path = $setting["st_design_web"] . "/" . "web";
	}else{
		$site_path = $setting["st_design_web"] . "/" . "mobile";
	}

	$CI =& get_instance();
	$CI->load->view($site_path . $page,$data);
}
