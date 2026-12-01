<?php
require_once(get_base_url() . '/application/shop/views/mobile/_partial/bottom_sheet_template.php');
?>
<style>
    .info-table .pay {
        align-items: center;
    }

    .info-table .pay span {
        display: flex;
        gap: 5px;
        align-items: center;
    }

    .info-table .pay span em {
        position: relative;
        display: inline-block;
        font-style: normal;
        color: #777;
    }

    .info-table .pay span em:not(:last-child) {
        padding-right: 5px;
    }

    .info-table .pay span em.on {
        color: #1b9d7d;
    }

    .info-table .pay span em:not(:last-child)::after {
        content: "";
        position: absolute;
        top: 0;
        right: 0;
        bottom: 0;
        width: 1px;
        height: 0.5em;
        margin: auto;
        border-right: 1px solid #777;
    }

    /* 공유 패널: 카카오톡 / 다른 앱으로 공유를 한 줄에 나란히 배치 (job_post.php와 동일) */
    #sharePanel .vendor-links {
        flex-direction: row;
        flex-wrap: nowrap;
        justify-content: center;
    }

    #sharePanel .vendor-links a {
        float: none;
        margin: 1.0625rem 0.75rem 8px;
    }

    /* 공유 패널 항목 정렬: 두 항목의 칸 폭을 같게 고정하고 아이콘과 글자를 가운데 맞춤 */
    #sharePanel .vendor-links a {
        width: 5.5rem;
        text-align: center;
    }

    #sharePanel .vendor-links a .ico {
        margin: 0 auto 0.75rem;
    }

    #sharePanel .vendor-links .share-other span:last-child {
        display: block;
        white-space: normal;
        word-break: keep-all;
        line-height: 1.3;
    }

    #sharePanel .vendor-links .share-other .ico img {
        box-sizing: border-box;
        padding: 0;
    }

    #sharePanel .bottom-sheet-container {
        max-height: 60%;
    }

    #sharePanel .bottom-sheet-header {
        padding-top: 0.25rem;
        padding-bottom: 0.25rem;
    }

    #sharePanel .bottom-sheet-title {
        font-size: 1.125rem;
    }

    #sharePanel .panel-body {
        padding: 0.5rem 1.375rem 1.25rem;
    }

    #sharePanel .vendor-links a {
        margin: 0.5rem 0.75rem 0;
    }
</style>
<?php
// 기업회원이 자신의 채용공고를 볼 경우를 판단
$isOwnRecruit = ($this->user->getUserType() === "COMP" && isset($info["mm_idx"]) && $info["mm_idx"] == $this->user->getUserIdx());
?>
<div class="page page-view">
    <div class="top-bar">
        <a href="#" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
        <h1 class="title"><?= t('채용공고') ?></h1>
        <span class="rt-group">
            <a href="#sharePanel" aria-haspopup="dialog" aria-controls="sharePanel" class="btn-share js-toggle-panel"><span class="sr-text"><?= t('공유하기') ?></span></a>
        </span>
    </div><!-- //top-bar -->

    <div class="page-content">

        <div class="view-visual-slider">
            <div class="slider-wrap keen-slider">
                <?php if ($info["rc_img1"] != "") : ?>
                    <div class="keen-slider__slide">
                        <img data-src="<?= $info["rc_img1"] ?>" alt="" class="lozad">
                    </div>
                <?php endif; ?>
                <?php if ($info["rc_img2"] != "") : ?>
                    <div class="keen-slider__slide">
                        <img data-src="<?= $info["rc_img2"] ?>" alt="" class="lozad">
                    </div>
                <?php endif; ?>
                <?php if ($info["rc_img3"] != "") : ?>
                    <div class="keen-slider__slide">
                        <img data-src="<?= $info["rc_img3"] ?>" alt="" class="lozad">
                    </div>
                <?php endif; ?>
                <?php if ($info["rc_img4"] != "") : ?>
                    <div class="keen-slider__slide">
                        <img data-src="<?= $info["rc_img4"] ?>" alt="" class="lozad">
                    </div>
                <?php endif; ?>
                <?php if ($info["rc_img5"] != "") : ?>
                    <div class="keen-slider__slide">
                        <img data-src="<?= $info["rc_img5"] ?>" alt="" class="lozad">
                    </div>
                <?php endif; ?>
                <?php if ($info["rc_img99"] != "") : ?>
                    <div class="keen-slider__slide">
                        <img data-src="<?= $info["rc_img99"] ?>" alt="" class="lozad">
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <script>
            window.addEventListener('DOMContentLoaded', function() {
                new KeenSlider(".view-visual-slider .slider-wrap", {
                    loop: true,
                }, [
                    sliderDots,
                    addActiveClass
                ]);
            });
        </script>

        <!-- 20220929 수정 -->
        <div class="section view-header">
            <!-- 즐겨찾기 -->
            <!--button type="button" data-bk_type="RECRUIT" data-bk_key="<?= $info["rc_idx"] ?>"  class="btn-bookmark btn-view-bookmark js-toggle-bookmark">
                <span class="sr-text">즐겨찾기 추가</span>
            </button-->
            <div class="top-notice">
                <div class="container">
                    <div class="meta">
                        <!-- 작성일 -->
                        <p class="date"><?= get_yyyymmdd($info["reg_dt"]) ?></p>
                        <!-- 총 즐겨찾기수 -->
                        <p class="total-bookmark">
                            <span class="sr-text"><?= t('총 즐겨찾기수') ?></span>
                            <em><?= $info["fav_cnt"] ?></em>
                        </p>
                        <!-- 조회수 -->
                        <p class="total-view">
                            <span class="sr-text"><?= t('조회수') ?></span>
                            <em><?= $info["rc_hit"] ?></em>
                        </p>
                    </div>
                </div>
            </div>
            <div class="title-wrap">
                <div class="container">
                    <!-- 제목 -->
                    <h2 class="view-title"><?= $info["rc_name"] ?></h2>
                    <!-- 모집기간 -->
                    <p class="recruit-period">
                        <span><?= t('모집기간') ?></span>
                        <em><?= get_yyyymmdd($info["rc_sdate"]) ?> ~ <?= get_yyyymmdd($info["rc_edate"]) ?></em>
                    </p>
                </div>
            </div>
            <div class="section summary-wrapper">
                <div class="summary">
                    <div class="container">
                        <h3 class="secondary-title jobinfo-title"><?= t('구인정보') ?></h3>
                        <table class="info-table">
                        <caption><span class="sr-text"><?= t('구인정보') ?></span></caption>
                        <colgroup>
                            <col>
                            <col>
                        </colgroup>
                        <tbody>
                            <tr>
                                <td class="label"><?= t('업무구분') ?></td>
                                <td class="value">
                                    <!-- 직종라벨 -->
                                    <?= getWorkingBadge($info["rc_work"]) ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="label"><?= t('급여') ?></td>
                                <td class="value">
                                    <span class="pay">
                                        <?php if (strpos($info["rc_price_type"], "협의") !== false) { ?>
                                            <em class="amount"><?= t('급여협의') ?></em>
                                        <?php } else {
                                            // getConvertPriceType 함수를 사용하여 job_post.php와 동일한 형식으로 표시
                                            $rc_price_rep = isset($info["rc_price_rep"]) ? $info["rc_price_rep"] : "";
                                            $price_type_html = getConvertPriceType($info["rc_price_type"], $rc_price_rep);
                                        ?>
                                            <em class="amount"><?= number_format($info["rc_price_pay"]) ?> <?= t('원') ?></em>
                                            <span>(<?= $price_type_html ?>)</span>
                                        <?php } ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="label"><?= t('근무형태') ?></td>
                                <td class="value">
                                    <?php
                                      $work_items = [];
                                      if (preg_match_all('/<span>(.*?)<\/span>/', $info["rc_work_type"], $matches)) {
                                        $work_items = $matches[1];
                                      } else {
                                        $work_items = preg_split('/\s*,\s*/', $info["rc_work_type"]);
                                      }
                                      $item_set = array_unique(array_map('trim', $work_items));
                                      $is_consultation = in_array('근무협의', $item_set) ||
                                        (in_array('주간', $item_set) && in_array('야간', $item_set) && in_array('2교대', $item_set));

                                      if ($is_consultation) {
                                        echo '<span class="working-time"><em class="wtype0">' . t('근무협의') . '</em></span>';
                                      } else {
                                    ?>
                                    <div class="worktype">
                                      <?php
                                        if (strpos($info["rc_work_type"], "2교대") !== false) {
                                          if ($info["rc_am_stime"] != "" && $info["rc_am_etime"]) {
                                            echo '<div><em class="wtype1">' . t('주간') . '</em><em>(' . $info["rc_am_stime"] . '~' . $info["rc_am_etime"] . ')</em></div>';
                                          }
                                          if ($info["rc_pm_stime"] != "" && $info["rc_pm_etime"]) {
                                            echo '<div><em class="wtype2">' . t('야간') . '</em><em>(' . $info["rc_pm_stime"] . '~' . $info["rc_pm_etime"] . ')</em></div>';
                                          }
                                        } else {
                                          if (strpos($info["rc_work_type"], "주간") !== false && $info["rc_am_stime"] != "" && $info["rc_am_etime"]) {
                                            echo '<div><em class="wtype1">' . t('주간') . '</em><em>(' . $info["rc_am_stime"] . '~' . $info["rc_am_etime"] . ')</em></div>';
                                          }
                                          if (strpos($info["rc_work_type"], "야간") !== false && $info["rc_pm_stime"] != "" && $info["rc_pm_etime"]) {
                                            echo '<div><em class="wtype2">' . t('야간') . '</em><em>(' . $info["rc_pm_stime"] . '~' . $info["rc_pm_etime"] . ')</em></div>';
                                          }
                                        }
                                      ?>
                                    </div>
                                    <?php } ?>
                                </td>
                            </tr>
                            <?php /* 근무시간 표시 주석처리
                            <tr>
                                <td class="label">근무시간</td>
                                <td class="value">
                                    <?php if ($info["rc_am_stime"] == "" && $info["rc_pm_stime"] == "") : ?>
                                        -
                                    <?php else : ?>
                                        <?php if (strpos($info["rc_work_type"], "2교대") !== false) : ?>

                                            <?php if ($info["rc_am_stime"] != "" && $info["rc_am_etime"]) : ?>
                                                <span class="time"><?= $info["rc_am_stime"] ?>~<?= $info["rc_am_etime"] ?>(주간)</span>
                                            <?php else : ?>
                                                -
                                            <?php endif; ?>

                                            <?php if ($info["rc_pm_stime"] != "" && $info["rc_pm_etime"]) : ?>
                                                <span class="time"><?= $info["rc_pm_stime"] ?>~<?= $info["rc_pm_etime"] ?>(야간)</span>
                                            <?php else : ?>
                                                -
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if (strpos($info["rc_work_type"], "주간") !== false && strpos($info["rc_work_type"], "2교대") === false) :  ?>
                                            <?php if ($info["rc_am_stime"] != "" && $info["rc_am_etime"]) : ?>
                                                <span class="time"><?= $info["rc_am_stime"] ?>~<?= $info["rc_am_etime"] ?>(주간)</span>
                                            <?php else : ?>
                                                -
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if (strpos($info["rc_work_type"], "야간") !== false && strpos($info["rc_work_type"], "2교대") === false) :  ?>
                                            <?php if ($info["rc_pm_stime"] != "" && $info["rc_pm_etime"]) : ?>
                                                <span class="time"><?= $info["rc_pm_stime"] ?>~<?= $info["rc_pm_etime"] ?>(야간)</span>
                                            <?php else : ?>
                                                -
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            */ ?>
                            <tr>
                                <td class="label"><?= t('희망국적') ?></td>
                                <td class="value"><?= ($info["rc_nation"] == "내국인,외국인" || trim($info["rc_nation"]) == "" ? t("무관") : t_list($info["rc_nation"])) ?></td>
                            </tr>
                            <tr>
                                <td class="label"><?= t('희망성별') ?></td>
                                <td class="value"><?= ($info["rc_sex"] == "남자,여자" || trim($info["rc_sex"]) == "" ? t("무관") : t_list($info["rc_sex"])) ?></td>
                            </tr>
                            <tr>
                                <td class="label"><?= t('희망나이') ?></td>
                                <td class="value"><?php
                                                    // 저장된 시작/종료 연령을 "20 ~ 40대" 형식으로 표시
                                                    // DB 기본값 0 또는 빈 값이면 무관으로 표시 (두 값 모두 0/빈 값일 때만)
                                                    $_sage = trim((string) $info["rc_sage"]);
                                                    $_eage = trim((string) $info["rc_eage"]);
                                                    if ((int) $_sage === 0 && (int) $_eage === 0) {
                                                        echo t("무관");
                                                    } else {
                                                        echo $_sage . " ~ " . $_eage . t("대");
                                                    }
                                                    ?></td>
                            </tr>
                            <tr>
                                <td class="label"><?= t('근무요일') ?></td>
                                <td class="value">
                                    <?php
                                    $isWeekUnlimited = (isset($info["rc_week_yn"]) && $info["rc_week_yn"] === "Y");
                                    $hasSavedWeek = trim((string) $info["rc_week"]) !== "";
                                    $weekDisplaySource = $hasSavedWeek ? $info["rc_week"] : "월,화,수,목,금";
                                    ?>
                                    <?php if ($isWeekUnlimited) : ?>
                                        <?= t('무관') ?>
                                    <?php else : ?>
                                        <ul class="working-day">
                                            <?= getWeekYoil($weekDisplaySource) ?>
                                        </ul>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="section view-benefit">
            <div class="container">
                <h3 class="secondary-title"><?= t('복리후생') ?></h3>
                <ul class="benefit-group">
                    <?= getLifeType($info["rc_life_type"], "-v2") ?>
                </ul>
            </div>
        </div>

        <div class="section view-desc">
            <div class="container">
                <h3 class="secondary-title"><?= t('상세업무정보') ?></h3>
                <!-- 작성내용 -->
                <div class="desc">
                    <?= sanitizeEditorHtml($info["rc_desc"]) ?>
                </div>
                <div class="hashtag">
                    <?= getHashTag($info["rc_hash"]) ?>
                </div>
            </div>
        </div>

        <div class="section view-location">
            <div class="container">
                <h3 class="secondary-title"><?= t('기본정보') ?></h3>
                <!-- 상호명 및 연락처 정보 -->
                <div class="company-info">
                    <table class="info-table">
                        <caption><span class="sr-text"><?= t('상호 및 연락처') ?></span></caption>
                        <colgroup>
                            <col>
                            <col>
                        </colgroup>
                        <tbody>
                            <tr>
                                <td class="label"><?= t('상호명') ?></td>
                                <td class="value"><?= isset($mem_info["mm_comp_name"]) && $mem_info["mm_comp_name"] != "" ? $mem_info["mm_comp_name"] : "-" ?></td>
                            </tr>
                            <tr>
                                <td class="label"><?= t('연락처') ?></td>
                                <td class="value">
                                    <?php
                                    if (isset($mem_info["mm_phone"]) && $mem_info["mm_phone"] != "") {
                                        // 숫자만 추출
                                        $phone = preg_replace('/[^0-9]/', '', $mem_info["mm_phone"]);

                                        // formatPhoneNumber 함수가 있으면 사용, 없으면 직접 포맷팅
                                        if (function_exists('formatPhoneNumber')) {
                                            echo formatPhoneNumber($phone);
                                        } else {
                                            // 전화번호 길이에 따라 하이픈 추가
                                            $phoneLength = strlen($phone);
                                            if ($phoneLength == 11) {
                                                // 휴대폰 번호: 010-XXXX-XXXX
                                                echo substr($phone, 0, 3) . '-' . substr($phone, 3, 4) . '-' . substr($phone, 7);
                                            } elseif ($phoneLength == 10) {
                                                // 지역번호 2자리: 02-XXXX-XXXX 또는 지역번호 3자리: 031-XXX-XXXX
                                                if (substr($phone, 0, 2) == '02') {
                                                    // 서울: 02-XXXX-XXXX
                                                    echo substr($phone, 0, 2) . '-' . substr($phone, 2, 4) . '-' . substr($phone, 6);
                                                } else {
                                                    // 기타 지역: 031-XXX-XXXX
                                                    echo substr($phone, 0, 3) . '-' . substr($phone, 3, 3) . '-' . substr($phone, 6);
                                                }
                                            } elseif ($phoneLength == 9) {
                                                // 서울 7자리: 02-XXX-XXXX
                                                echo substr($phone, 0, 2) . '-' . substr($phone, 2, 3) . '-' . substr($phone, 5);
                                            } else {
                                                // 기타 형식은 원본 표시
                                                echo $mem_info["mm_phone"];
                                            }
                                        }
                                    } else {
                                        echo "-";
                                    }
                                    ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="location">
                    <table class="info-table">
                        <caption><span class="sr-text"><?= t('기본주소') ?></span></caption>
                        <tr>
                            <td class="label"><?= t('상세주소') ?></td>
                            <td class="value">
                                <!-- 지번 -->
                                <span style="display: inline;"><?= $addr["ad_jibun"] ?></span>
                                <!-- 나머지 주소 -->
                                <span style="display: inline;"><?= $addr["ad_detail"] ?></span>
                            </td>
                        </tr>
                    </table>
                    <!-- 길찾기 기능 주석처리
                    <a href="#findLocation" role="button" aria-haspopup="dialog" aria-controls="findLocation" class="btn-primary btn-round js-toggle-panel">길찾기</a>
                    -->
                </div>
                <div class="map">
                    <!-- 회사 지도 좌표  -->
                    <input type="hidden" id="geocoder" value="<?= $addr["ad_gps_y"] ?>,<?= $addr["ad_gps_x"] ?>">
                    <div id="jsMap" class="js-map"></div>
                </div>

                <script type="text/javascript" src="//dapi.kakao.com/v2/maps/sdk.js?appkey=<?= $kakao_key["인증키"] ?>&libraries=services"></script>
                <script>
                    window.addEventListener('load', function() {
                        var mapContainer = document.getElementById('jsMap');
                        var geocoder = document.getElementById('geocoder').value;
                        var coords, map, marker;

                        if (!geocoder) {
                            mapContainer.parentNode.setAttribute('hidden', '');
                            return;
                        }

                        geocoder = geocoder.split(',');
                        coords = new kakao.maps.LatLng(geocoder[0], geocoder[1]);

                        map = new kakao.maps.Map(mapContainer, {
                            center: coords,
                            level: 3,
                        });

                        map.setZoomable(false);

                        marker = new kakao.maps.Marker({
                            position: coords,
                            image: new kakao.maps.MarkerImage(
                                '/resource/shop/mobile/img/ic_loc_pin_on.svg',
                                new kakao.maps.Size(36, 47), {
                                    offset: new kakao.maps.Point(16, 42)
                                }
                            )
                        });

                        marker.setMap(map);
                    });
                </script>
            </div>
            <!-- 20220929 수정 -->

        </div>

        <!-- 플로팅 액션 버튼 그룹 -->
        <?php
        $userType = $this->user->getUserType();
        ?>
        <?php if ($userType !== "COMP" || $isOwnRecruit) : ?>
        <div id="floating-actions" data-state="open" <?php echo ($userType === "COMP" && $isOwnRecruit) ? 'data-own-recruit="true"' : ''; ?>>

            <?php if ($userType === "MEM") : ?>
                <!-- 개인회원: 제안하기 + 전화하기 -->
                <a href="#" class="floating-action-item btnRequest" data-action="propose" title="<?= t('제안') ?>">
                    <img src="/resource/shop/mobile/img/propose.png" alt="<?= t('지원') ?>">
                    <span class="action-label"><?= t('지원하기') ?></span>
                </a>
                <a href="tel:<?= isset($mem_info["mm_phone"]) ? htmlspecialchars($mem_info["mm_phone"], ENT_QUOTES, 'UTF-8') : '' ?>" class="floating-action-item js-call-log" data-rc_idx="<?= $info["rc_idx"] ?>" data-action="call" title="<?= t('전화') ?>">
                    <img src="/resource/shop/mobile/img/call-post.png" alt="<?= t('전화') ?>">
                    <span class="action-label"><?= t('전화하기') ?></span>
                </a>
            <?php elseif ($userType === "COMP" && $isOwnRecruit) : ?>
                <!-- 기업회원 & 내 공고: 재등록/수정/마감/삭제/광고 -->

                <a href="#" class="floating-action-item" id="btnReregisterRecruit" data-action="reregister" title="<?= t('재등록') ?>">
                    <img src="/resource/shop/mobile/img/propose.png" alt="<?= t('재등록') ?>">
                    <span class="action-label"><?= t('재등록') ?></span>
                </a>
                <a href="/compage/recruit_write1_1/<?= $info["rc_idx"] ?>" class="floating-action-item" data-action="edit" title="<?= t('수정') ?>">
                    <img src="/resource/shop/mobile/img/modify.png" alt="<?= t('수정') ?>">
                    <span class="action-label"><?= t('수정') ?></span>
                </a>
                <a href="#" class="floating-action-item" id="btnEndRecruit" data-action="end" title="<?= t('마감') ?>">
                    <img src="/resource/shop/mobile/img/due.png" alt="<?= t('마감') ?>">
                    <span class="action-label"><?= t('마감') ?></span>
                </a>
                <a href="#" class="floating-action-item" id="btnDeleteRecruit" data-action="delete" title="<?= t('삭제') ?>">
                    <img src="/resource/shop/mobile/img/del.png" alt="<?= t('삭제') ?>">
                    <span class="action-label"><?= t('삭제') ?></span>
                </a>
                <a href="/compage/point_promotion_buy/<?= $info["rc_idx"] ?>" class="floating-action-item" data-action="promote" title="<?= t('광고신청') ?>">
                    <img src="/resource/shop/mobile/img/ad-post.png" alt="<?= t('광고') ?>">
                    <span class="action-label"><?= t('광고') ?></span>
                </a>
            <?php else : ?>
                <!-- 비회원: 로그인 + 전화하기 -->
                <a href="/member/login" class="floating-action-item" data-action="login" title="<?= t('로그인') ?>">
                    <img src="/resource/shop/mobile/img/login-post.png" alt="<?= t('로그인') ?>">
                    <span class="action-label"><?= t('로그인') ?></span>
                </a>
                <a href="tel:<?= isset($mem_info["mm_phone"]) ? htmlspecialchars($mem_info["mm_phone"], ENT_QUOTES, 'UTF-8') : '' ?>" class="floating-action-item js-call-log" data-rc_idx="<?= $info["rc_idx"] ?>" data-action="call" title="<?= t('전화') ?>">
                    <img src="/resource/shop/mobile/img/call-post.png" alt="<?= t('전화') ?>">
                    <span class="action-label"><?= t('전화하기') ?></span>
                </a>
            <?php endif; ?>
        </div><!-- //#floating-actions -->
        <?php endif; ?>

        <!-- 기업회원 본인 공고 바텀시트 3개 -->
        <?php if ($userType === "COMP" && $isOwnRecruit) : ?>
            <?php renderSelectBottomSheet(
                'reregisterSheet',
                t('채용공고 재등록'),
                '<p>' . t('모집기간이 오늘부터 60일간으로 재설정되어 공고가 다시 등록됩니다.') . '<br>' . t('재등록하시겠습니까?') . '</p>',
                t('취소'), 'btnReregisterCancel', "closePanel(document.getElementById('reregisterSheet'));",
                t('재등록'), 'btnReregisterConfirm', 'confirmReregisterRecruit();'
            ); ?>
            <?php renderSelectBottomSheet(
                'endRecruitSheet',
                t('채용공고 마감'),
                '<p>' . t('해당 공고를 마감 처리하시겠습니까?') . '</p>',
                t('취소'), 'btnEndCancel', "closePanel(document.getElementById('endRecruitSheet'));",
                t('마감'), 'btnEndConfirm', 'confirmEndRecruit();'
            ); ?>
            <?php renderSelectBottomSheet(
                'deleteRecruitSheet',
                t('채용공고 삭제'),
                '<p>' . t('삭제된 공고는 복구할 수 없습니다.') . '<br>' . t('완전 삭제하시겠습니까?') . '</p>',
                t('취소'), 'btnDeleteCancel', "closePanel(document.getElementById('deleteRecruitSheet'));",
                t('삭제'), 'btnDeleteConfirm', 'confirmDeleteRecruit();'
            ); ?>
        <?php endif; ?>

    </div><!-- //page-content -->
</div>

<!-- 길찾기 팝업 주석처리
<div id="findLocation" class="layer-panel card-type" tabindex="-1">
    <div class="panel-container">
        <div class="panel-header">
            <h2 class="sr-text">길찾기 지도선택</h2>
            <button type="button" aria-controls="findLocation" class="btn-close-panel js-toggle-panel"><span class="sr-text">닫기</span></button>
        </div>
        <div class="panel-body">
            <div class="panel-content">

                <div class="vendor-links">
                    <a href="javascript:naverMap('<?= $info["rc_name"] ?>','<?= $addr["ad_gps_y"] ?>','<?= $addr["ad_gps_x"] ?>');" id="findNaverMap" class="vendor-link1">
                        <span class="ico"><img src="/resource/shop/mobile/img/map_vendor1.jpg" alt=""></span>
                        <span>네이버</span>
                    </a>
                    <a href="javascript:kakaoMap('<?= $info["rc_name"] ?>','<?= $addr["ad_gps_y"] ?>','<?= $addr["ad_gps_x"] ?>');" class="vendor-link2">
                        <span class="ico"><img src="/resource/shop/mobile/img/map_vendor2.jpg" alt=""></span>
                        <span>카카오</span>
                    </a>
                    <?php if ($g_ios_publish != true) : ?>
                        <a href="javascript:tMap('<?= $info["rc_name"] ?>','<?= $addr["ad_gps_y"] ?>','<?= $addr["ad_gps_x"] ?>');" class="vendor-link3">
                            <span class="ico"><img src="/resource/shop/mobile/img/map_vendor3.jpg" alt=""></span>
                            <span>티맵</span>
                        </a>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>
//길찾기 팝업 -->

<!-- 길찾기 스크립트 함수 주석처리
<script>
    //티맵 길안내
    function tMap(name, lat, lng) {
        window.open("https://apis.openapi.sk.com/tmap/app/routes?appKey=l7xx7179ddde21ca4bfb8e6b03c710138f41&name=" + name + "&lon=" + lng + "&lat=" + lat);
    }

    //카카오맵 길안내
    function kakaoMap(name, lat, lng) {
        window.open("https://map.kakao.com/link/to/" + name + "," + lat + "," + lng);
    }

    //네이버맵 길안내
    function naverMap(name, lat, lng) {
        window.open("http://app.map.naver.com/launchApp/?version=11&menu=navigation&elat=" + lat + "&elng=" + lng + "&etitle=" + name);
    }
</script>
-->


<input type="hidden" name="rc_idx" value="<?= $info["rc_idx"] ?>" />
<input type="hidden" name="rc_name" value="<?= $info["rc_name"] ?>" />

<!-- 공유하기 팝업 -->
<?php
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? 'https://' : 'http://';
$domain = $_SERVER['HTTP_HOST'];
$share_url = $protocol . $domain . '/recruit/job_post/' . $info["rc_idx"];
?>
<div id="sharePanel" class="layer-panel card-type" tabindex="-1" data-share-url="<?= htmlspecialchars($share_url, ENT_QUOTES, 'UTF-8') ?>">
    <div class="bottom-sheet-container">
        <!-- 핸들바 + X 버튼: 다른 바텀시트와 같은 형태 -->
        <div class="bottom-sheet-handlebar"></div>
        <button type="button" class="bottom-sheet-close-btn" aria-label="<?= t('닫기') ?>" onclick="closePanel(document.getElementById('sharePanel'));"></button>
        <div class="bottom-sheet-header">
            <h2 class="bottom-sheet-title"><?= t('공유하기') ?></h2>
        </div>
        <div class="panel-body">
            <div class="panel-content">
                <div class="vendor-links">
                    <!-- 카카오톡: 카드로 공유 (앱이면 카카오톡 공유 화면, 브라우저면 카카오 웹 공유) -->
                    <a href="javascript:void(0);" onclick="shareKakaoFromPanel();return false;" class="share-link1">
                        <span class="ico"><img src="/resource/shop/mobile/img/share_vendor1.svg" alt=""></span>
                        <span><?= t('카카오톡') ?></span>
                    </a>
                    <!-- 다른 앱: 기기 공유창(메모장, 메시지 등) -->
                    <a href="javascript:void(0);" onclick="shareOtherAppsFromPanel();return false;" class="share-link2 share-other">
                        <span class="ico"><img src="/resource/shop/mobile/img/share_copy_url.svg" alt=""></span>
                        <span><?= t('다른 앱으로 공유') ?></span>
                    </a>
                </div>

                <!-- 카카오 SDK -->
                <script defer src="https://developers.kakao.com/sdk/js/kakao.js"></script>
                <script>
                    /* 카카오톡 공유 */
                    // 카카오 공유 내용 (앱 공유에서도 사용)
                    function getShareKakaoData() {
                        return {
                            title: <?= json_encode(trim($info["rc_name"]), JSON_UNESCAPED_UNICODE) ?>,
                            description: <?= json_encode(implode(' | ', array_values(array_filter(array(
                                (trim($info["rc_nation"]) == "내국인,외국인" || trim($info["rc_nation"]) == "") ? "국적무관" : trim($info["rc_nation"]),
                                formatAgeRange($info["rc_sage"], $info["rc_eage"]),
                                removeBigAddr(!empty($addr["ad_jibun"]) ? $addr["ad_jibun"] : (isset($info["ad_jibun"]) && !empty($info["ad_jibun"]) ? $info["ad_jibun"] : ""))
                            )))), JSON_UNESCAPED_UNICODE) ?>,
                            buttonTitle: '확인하기',
                            // 카드 이미지 (앱 네이티브 SDK도 이 값을 사용하므로 payload.kakao에 반드시 포함)
                            imageUrl: location.origin + '/resource/shop/web/img/nowjob_info.png',
                            url: typeof customShareUrl !== 'undefined' && customShareUrl ? customShareUrl : location.href
                        };
                    }

                    function shareMessage() {
                        if (!Kakao.isInitialized()) {
                            Kakao.init("<?= $kakao_key["인증키"] ?>");
                        }

                        var data = getShareKakaoData();

                        setTimeout(function() {
                            Kakao.Share.sendDefault({
                                objectType: 'feed',
                                content: {
                                    title: data.title,
                                    description: data.description,
                                    imageUrl: data.imageUrl,
                                    link: {
                                        mobileWebUrl: data.url,
                                        webUrl: data.url
                                    },
                                },
                                buttons: [{
                                    title: data.buttonTitle,
                                    link: {
                                        mobileWebUrl: data.url,
                                        webUrl: data.url
                                    },
                                }],
                            });
                        }, 100);
                    }

                    // 이 페이지는 공유 방법 선택 패널을 먼저 열어야 하므로 share-panel.js의 바로 공유 기능을 끈다
                    window.SHARE_PANEL_CHOOSER = true;

                    /* 네이티브 앱 공유 요청 (withKakao가 true면 카카오 카드 포함) */
                    function sendNativeShare(withKakao) {
                        var titleElement = document.querySelector('.view-title');
                        var payload = {
                            title: titleElement ? titleElement.textContent.trim() : document.title,
                            url: customShareUrl
                        };
                        if (withKakao) {
                            payload.kakao = getShareKakaoData();
                        }

                        if (window.APP_NOWAPK && typeof window.APP_NOWAPK.share === 'function') {
                            window.APP_NOWAPK.share(JSON.stringify(payload));
                            return true;
                        }
                        if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.share) {
                            window.webkit.messageHandlers.share.postMessage(payload);
                            return true;
                        }
                        return false;
                    }

                    // 카카오톡 선택: 앱이면 카드 공유, 브라우저면 기존 카카오 웹 공유
                    function shareKakaoFromPanel() {
                        closePanel(document.getElementById('sharePanel'));
                        if (!sendNativeShare(true)) {
                            shareMessage();
                        }
                    }

                    // 다른 앱 선택: 앱이면 기기 공유창, 브라우저면 웹 공유 API 또는 URL 복사
                    function shareOtherAppsFromPanel() {
                        closePanel(document.getElementById('sharePanel'));
                        if (sendNativeShare(false)) {
                            return;
                        }
                        if (navigator.share) {
                            navigator.share({ title: document.title, url: customShareUrl }).catch(function() {});
                        } else {
                            CopyUrl();
                        }
                    }

                    // 공유 패널만 body 스크롤 잠금(no-scroll)과 window.scrollTo 없이 열고 닫는다
                    // (팝업 안의 스크롤 영역이 튀는 현상 방지). 다른 패널은 기존 openPanel/closePanel을 그대로 쓴다.
                    if (!window.__sharePanelOpenerWrapped) {
                        window.__sharePanelOpenerWrapped = true;
                        var baseOpenPanel = window.openPanel;
                        var baseClosePanel = window.closePanel;
                        window.openPanel = function ($el) {
                            if ($el && $el.id === 'sharePanel') {
                                $el.classList.add('on');
                                return;
                            }
                            baseOpenPanel($el);
                        };
                        window.closePanel = function ($el) {
                            if ($el && $el.id === 'sharePanel') {
                                $el.classList.remove('on');
                                return;
                            }
                            baseClosePanel($el);
                        };
                    }

                    var shareOsType = "<?= $os_type ?>";
                </script>
            </div>
        </div>
    </div>
</div>
<!-- //공유하기 팝업 -->

<?= getCashJs("/resource/shop/mobile/js/share-panel.js") ?>

<script>
    var customShareUrl = document.getElementById('sharePanel')?.getAttribute('data-share-url') || '';

    window.addEventListener('DOMContentLoaded', function() {
        var user_type = "<?= $this->user->getUserType(); ?>";

        // 뒤로가기 핸들러 (recruit_write 페이지에서 복귀 시에도 목록으로 가도록 고정)
        $(".btn-back").click(function(e) {
            e.preventDefault();
            e.stopPropagation();
            location.href = "/compage/recruit_list";
        });


        // 모바일 물리적 뒤로가기 (popstate) 처리
        window.addEventListener('popstate', function(e) {
            if (!e.state || e.state.page === 'recruit_view') {
                location.href = "/compage/recruit_list";
            }
        });

        // 통화 로그 기록
        $(document).on('click', '.js-call-log', function() {
            var rc_idx = $(this).data('rc_idx');
            comAjax("/recruit_proc/call_log", { rc_idx: rc_idx }, function(ret) {});
        });

        // 재등록/마감/삭제 바텀시트 트리거
        $(document).on('click', '#btnReregisterRecruit', function(e) {
            e.preventDefault();
            openPanel(document.getElementById('reregisterSheet'));
        });
        $(document).on('click', '#btnEndRecruit', function(e) {
            e.preventDefault();
            openPanel(document.getElementById('endRecruitSheet'));
        });
        $(document).on('click', '#btnDeleteRecruit', function(e) {
            e.preventDefault();
            openPanel(document.getElementById('deleteRecruitSheet'));
        });

        // 재등록 확인
        window.confirmReregisterRecruit = function() {
            var rc_idx = $("[name=rc_idx]").val();
            comAjax("/compage_proc/recruit_reregister", { rc_idx: rc_idx }, function(ret) {
                closePanel(document.getElementById('reregisterSheet'));
                if (ret.code == "00") {
                   location.reload();
                } else {
                    commonAlert(ret.msg, function() {});
                }
            });
        };

           // 마감 확인
        window.confirmEndRecruit = function() {
            var rc_idx = $("[name=rc_idx]").val();
            comAjax("/compage_proc/recruit_end", { rc_idx_list: rc_idx }, function(ret) {
                closePanel(document.getElementById('endRecruitSheet'));
                if (ret.code == "00") {
                    // 뒤로가기 히스토리 남기지 않음 (현재 페이지 대체)
                    location.replace("/compage/recruit_list");
                } else {
                    commonAlert(ret.msg, function() {});
                }
            });
        };

        // 삭제 확인
          window.confirmDeleteRecruit = function() {
            var rc_idx = $("[name=rc_idx]").val();
            commonAlert(t('삭제하시겠습니까?'), function() {
                comAjax("/compage_proc/recruit_del", { rc_idx_list: rc_idx }, function(ret) {
                    closePanel(document.getElementById('deleteRecruitSheet'));
                    if (ret.code == "00") {
                        location.replace("/compage/recruit_list");
                    } else {
                        commonAlert(ret.msg, function() {});
                    }
                });
            });
        };

        // 플로팅 액션 버튼 토글 기능
        (function() {
            const floatingActions = document.getElementById('floating-actions');
            const floatingToggle = document.getElementById('floating-toggle');

            if (!floatingToggle || !floatingActions) return;

            floatingToggle.addEventListener('click', function(e) {
                e.preventDefault();
                const currentState = floatingActions.getAttribute('data-state');
                const newState = currentState === 'closed' ? 'open' : 'closed';
                floatingActions.setAttribute('data-state', newState);
            });
        })();
    });
</script>