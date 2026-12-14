<?php
// 모바일 언어 전환 스위치의 공용 함수 (lang_switch.php · lang_switch_stack.php 에서 include)
// 이 파일은 함수 정의만 한다. 화면 모양은 lang_switch.php 가, 동작은 js/m_lang_switch.js 가 맡는다.
//   - lang_switch_registry()    : 모바일 언어 목록
//   - lang_switch_codes()       : 자리(variant)마다 보일 버튼 코드 목록
//   - lang_switch_flag_svg()    : 국기 아이콘 SVG

if (!function_exists('lang_switch_registry')) {
    /**
     * 모바일 언어 목록 (새 언어는 여기 한 줄 추가; enabled=false 는 번역 준비 전이라 버튼을 숨김)
     * PC 목록(i18n_helper.php :: site_lang_registry)과 따로 둔다. PC 는 주소 접두어(/zh)와 사전 파일이 필요하고,
     * 모바일은 주소를 바꾸지 않으며 번역 전 언어(en·ru)를 미리 적어 둔다. 두 목록을 합치면 PC 쪽이 깨질 수 있다.
     * @return array 코드 => label, lang_attr, enabled, flag ('kr'|'cn'|'ru'|null)
     */
    function lang_switch_registry()
    {
        return array(
            'ko' => array('label' => 'KO', 'lang_attr' => 'ko',    'enabled' => true,  'flag' => 'kr'),
            'zh' => array('label' => '中文', 'lang_attr' => 'zh-CN', 'enabled' => true,  'flag' => 'cn'),
            'en' => array('label' => 'EN', 'lang_attr' => 'en',    'enabled' => false, 'flag' => null),
            'ru' => array('label' => 'RU', 'lang_attr' => 'ru',    'enabled' => false, 'flag' => 'ru'),
        );
    }
}

if (!function_exists('lang_switch_codes')) {
    /**
     * 이 자리(variant)에 보일 버튼 언어 코드 목록
     *  - header : 켜진 언어 전부
     *  - 그 밖  : 현재 언어가 ko 가 아니면 [ko] (누르면 한국어로 복귀)
     *            현재 언어가 ko 이면 마지막으로 고른 외국어(site_lang_pref 쿠키, 켜진 언어만 인정)
     *            stack 만 예외: 외국어 이력이 없으면 켜진 첫 외국어(中文)를 기본으로 보인다
     *            (상세 플로팅이 한국어 화면에서 사라지지 않도록)
     * @param string $variant 자리 이름 (header | float | top | stack)
     * @param string $now 현재 화면 언어 (site_lang())
     * @return array 비어 있으면 그리지 않는다
     */
    function lang_switch_codes($variant, $now)
    {
        $registry = lang_switch_registry();
        $codes = array();

        if ($variant === 'header') {
            foreach ($registry as $code => $info) {
                if ($info['enabled']) {
                    $codes[] = $code;
                }
            }
            return $codes;
        }

        if ($now !== 'ko') {
            return array('ko');
        }

        // 마지막으로 고른 외국어 (목록에 있고 켜진 언어만 인정)
        $pref = isset($_COOKIE['site_lang_pref']) ? $_COOKIE['site_lang_pref'] : '';
        if ($pref !== 'ko' && isset($registry[$pref]) && $registry[$pref]['enabled']) {
            $codes[] = $pref;
        }
        if (empty($codes) && $variant === 'stack') {
            foreach ($registry as $code => $info) {
                if ($code !== 'ko' && $info['enabled']) {
                    $codes[] = $code;
                    break;
                }
            }
        }
        return $codes;
    }
}

if (!function_exists('lang_switch_flag_svg')) {
    /**
     * 국기 아이콘 SVG
     * @param string|null $flag 'kr' | 'cn' | 'ru' (null 이면 빈 문자열)
     * @param string $star_id 중국 국기 별의 id. 같은 화면에 스위치가 여러 개여도 겹치지 않도록 자리마다 다르게 준다
     * @return string SVG 마크업
     */
    function lang_switch_flag_svg($flag, $star_id = 'm-flag-cn-star')
    {
        if ($flag === 'kr') {
            return '<svg class="lang-flag" viewBox="0 0 30 20" aria-hidden="true" focusable="false">
      <rect width="30" height="20" fill="#FFFFFF"/>
      <path d="M10.5,10 A4.5,4.5 0 0 1 19.5,10 Z" fill="#CD2E3A"/>
      <path d="M10.5,10 A4.5,4.5 0 0 0 19.5,10 Z" fill="#0047A0"/>
      <circle cx="15" cy="7.75" r="2.25" fill="#0047A0"/>
      <circle cx="15" cy="12.25" r="2.25" fill="#CD2E3A"/>
      <g fill="#000000">
        <rect x="3" y="2.5" width="5" height="0.8"/>
        <rect x="3" y="3.7" width="5" height="0.8"/>
        <rect x="3" y="4.9" width="5" height="0.8"/>
        <rect x="22" y="2.5" width="1.8" height="0.8"/>
        <rect x="25.2" y="2.5" width="1.8" height="0.8"/>
        <rect x="22" y="3.7" width="5" height="0.8"/>
        <rect x="22" y="4.9" width="1.8" height="0.8"/>
        <rect x="25.2" y="4.9" width="1.8" height="0.8"/>
        <rect x="3" y="13.5" width="1.8" height="0.8"/>
        <rect x="6.2" y="13.5" width="1.8" height="0.8"/>
        <rect x="3" y="14.7" width="5" height="0.8"/>
        <rect x="3" y="15.9" width="1.8" height="0.8"/>
        <rect x="6.2" y="15.9" width="1.8" height="0.8"/>
        <rect x="22" y="13.5" width="1.8" height="0.8"/>
        <rect x="25.2" y="13.5" width="1.8" height="0.8"/>
        <rect x="22" y="14.7" width="1.8" height="0.8"/>
        <rect x="25.2" y="14.7" width="1.8" height="0.8"/>
        <rect x="22" y="15.9" width="1.8" height="0.8"/>
        <rect x="25.2" y="15.9" width="1.8" height="0.8"/>
      </g>
    </svg>';
        }
        if ($flag === 'cn') {
            return '<svg class="lang-flag" viewBox="0 0 30 20" aria-hidden="true" focusable="false">
      <rect width="30" height="20" fill="#DE2910"/>
      <defs>
        <polygon id="' . $star_id . '" points="0,-1 0.235,-0.324 0.951,-0.309 0.38,0.124 0.588,0.809 0,0.4 -0.588,0.809 -0.38,0.124 -0.951,-0.309 -0.235,-0.324"/>
      </defs>
      <use href="#' . $star_id . '" transform="translate(5 5) scale(2.4)" fill="#FFDE00"/>
      <use href="#' . $star_id . '" transform="translate(10 2) scale(0.8)" fill="#FFDE00"/>
      <use href="#' . $star_id . '" transform="translate(11.5 4) scale(0.8)" fill="#FFDE00"/>
      <use href="#' . $star_id . '" transform="translate(11.5 6.5) scale(0.8)" fill="#FFDE00"/>
      <use href="#' . $star_id . '" transform="translate(10 8.5) scale(0.8)" fill="#FFDE00"/>
    </svg>';
        }
        if ($flag === 'ru') {
            return '<svg class="lang-flag" viewBox="0 0 30 20" aria-hidden="true" focusable="false">
      <rect width="30" height="6.67" fill="#FFFFFF"/>
      <rect y="6.67" width="30" height="6.67" fill="#0039A6"/>
      <rect y="13.33" width="30" height="6.67" fill="#D52B1E"/>
    </svg>';
        }
        return '';
    }
}
