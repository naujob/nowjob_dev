<?php
// 인재 상세 바텀시트 묶음. 두 곳이 같이 쓴다:
//   1) resume/hr_post.php 화면 (그 자리에 그대로 출력)
//   2) resume.php 의 format=data 응답 (ob_start 로 문자열로 받아 sheets_html 에 담는다 → 팝업 언어 전환 때 글자만 옮김)
// 쓰는 변수: $hr_sheet_part, $info, $mem_info, $kakao_key, $recruit_list (두 곳 모두 준비되어 있어야 한다)
//   owner  : 개인회원 본인 이력서 삭제 시트 (보일지 여부는 화면 쪽이 정한다)
//   share  : 공유하기 패널 (카카오·다른 앱 공유 스크립트 포함)
//   select : 제안 리스트 패널 (채용공고 선택). 목록 행은 DB 값이라 언어 옮기기에서 뺀다 (data-lang-skip)
//   login  : 비회원 로그인 안내 패널
// 구조(요소 순서·종류)를 바꾸면 글자 옮기기(m_lang_text.js :: syncTextOnly)가 실패하므로 주의한다

// 화면과 응답 모두 os_type 을 따로 주지 않으므로 빈 값으로 둔다 (정의되지 않은 변수 경고 방지)
$os_type = isset($os_type) ? $os_type : '';

if ($hr_sheet_part === 'owner') :
    renderSelectBottomSheet(
        'deleteResumeSheet',
        t('이력서 삭제'),
        '<p>' . t('삭제된 이력서는 복구할 수 없습니다.') . '<br>' . t('완전 삭제하시겠습니까?') . '</p>',
        t('취소'), 'btnDeleteCancel', "closePanel(document.getElementById('deleteResumeSheet'));",
        t('삭제'), 'btnDeleteConfirm', 'confirmDeleteResume();'
    );
endif;

if ($hr_sheet_part === 'share') : ?>
<div id="sharePanel" class="layer-panel card-type" tabindex="-1">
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
                        var descParts = <?= json_encode(array_values(array_filter(array(trim($mem_info["mm_nation"]), getKoreanAge($mem_info["mm_birth"]) == "0" ? "" : getKoreanAge($mem_info["mm_birth"]) . "대"))), JSON_UNESCAPED_UNICODE) ?>,
                            firstAddr = $.trim($('#addr-display .addr-item').first().text());
                        if (firstAddr) descParts.push(firstAddr);

                        return {
                            title: <?= json_encode(trim($info["ru_name"]) != "" ? trim($info["ru_name"]) : getAstrik($mem_info["mm_name"]), JSON_UNESCAPED_UNICODE) ?>,
                            description: descParts.join(' | '),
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
<?php endif;

if ($hr_sheet_part === 'select') : ?>
<div id="selectPanel_hrPost" class="layer-panel card-type" tabindex="-1" data-disable-form-reset="true">
    <div class="panel-container">
        <div class="panel-header" style="background: #57CCAF; color: #fff; padding-top: 1.25rem; margin-bottom: 20px;">
            <!-- 약관제목 -->
            <h2 class="panel-title" style="color:#fff;"><?= t('진행중인 채용공고') ?></h2>
            <button type="button" aria-controls="selectPanel_hrPost" class="btn-close-panel js-toggle-panel"><span class="sr-text"><?= t('닫기') ?></span></button>
        </div>
        <div class="panel-body" style="padding: 2rem 1.375rem 1.5rem;">
            <div class="panel-content">
                <div class="terms-wrap">

                    <div class="post-list">
                        <?php
                        // 변수가 존재하고 배열인지 확인
                        $hasRecruits = isset($recruit_list) && is_array($recruit_list) && count($recruit_list) > 0;
                        $validRecruitCount = 0; // 실제로 출력된 유효한 채용공고 개수

                        if ($hasRecruits) {
                            // 유효한 채용공고 개수 먼저 계산
                            foreach ($recruit_list as $row) {
                                if (!empty($row["rc_idx"]) && $row["rc_idx"] != "0" && $row["rc_idx"] != 0) {
                                    $validRecruitCount++;
                                }
                            }
                        }
                        ?>
                        <ul class="list" data-lang-skip>
                            <?php if ($hasRecruits && $validRecruitCount > 0) : ?>
                                <?php foreach ($recruit_list as $row) : ?>
                                    <?php
                                    // rc_idx가 유효한지 확인 (null, 빈 값, 0 체크)
                                    if (empty($row["rc_idx"]) || $row["rc_idx"] == "0" || $row["rc_idx"] == 0) {
                                        continue; // 유효하지 않은 항목은 건너뛰기
                                    }
                                    ?>
                                    <li style="border: 1px solid #ccc; border-radius: 10px; margin-bottom: 10px;">
                                        <div class="selectable-item">
                                            <label class="form-checkbox">
                                                <input type="radio" name="chk_request[]" value="<?= htmlspecialchars($row["rc_idx"], ENT_QUOTES, 'UTF-8') ?>" data-rc_name="<?= htmlspecialchars(isset($row["rc_name"]) ? $row["rc_name"] : '', ENT_QUOTES, 'UTF-8') ?>">
                                                <span class="label"></span>
                                                <span class="sr-text"><?= t('선택') ?></span>
                                            </label>
                                            <a href="javascript:void(0);" class="angle-link" style="background:none;">
                                                <strong><?= $row["rc_name"] ?></strong>
                                                <span class="date"><?= get_yyyymmdd($row["rc_sdate"]) ?> ~ <?= get_yyyymmdd($row["rc_edate"]) ?></span>
                                            </a>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                        <?php // 빈 목록 문구는 항상 그려 두고 목록이 있을 때만 숨긴다 (글자 옮기기에서 화면·응답 구조가 같도록) ?>
                        <div class="is-empty_v2"<?= ($hasRecruits && $validRecruitCount > 0) ? ' style="display:none;"' : '' ?>>
                            <p><?= t('등록된 채용공고가 없습니다.') ?></p>
                        </div>
                    </div>

                    <!-- //목록 -->
                </div>
            </div>
            <div class="panel-footer" style="position: relative; margin-top: 60px; ">
                <div class="sticky-bottom" style="width:100%;">
                    <button type="button" style="width:100%;" aria-controls="selectPanel_hrPost" class="btnProcess btn btn-primary js-toggle-panel bottom-sheet-action"><?= t('보내기') ?></button>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif;

if ($hr_sheet_part === 'login') :
    renderBottomSheet(
        'loginGuidePanelHrPost',
        '로그인 안내',
        '<p>' . t('로그인이 필요한 서비스입니다.') . '</p><p>' . t('로그인 하시겠습니까?') . '</p>',
        '로그인 및 회원가입',
        'btnLoginGuideHrPost',
        'location.href = "/member/login";',
        'bottom-sheet-content-container',
        'bottom-sheet-content-body'
    );
endif;
