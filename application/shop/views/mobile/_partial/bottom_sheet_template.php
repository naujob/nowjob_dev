<?php

/**
 * 공통 바텀시트 템플릿 함수
 * 
 * @param string $id - 바텀시트 ID
 * @param string $title - 바텀시트 제목
 * @param string $content - 본문 내용 (HTML)
 * @param string $buttonText - 버튼 텍스트
 * @param string $buttonId - 버튼 ID
 * @param string $buttonOnclick - 버튼 onclick 이벤트
 * @param string $containerClass - 컨테이너 추가 클래스 (선택)
 * @param string $contentClass - 본문 콘텐츠 클래스 (기본: bottom-sheet-text-content)
 */
/**
 * 바텀시트 본문(HTML)의 글자를 현재 언어로 번역한다 (중국어 페이지에서만 동작)
 * 호출하는 쪽이 t()로 감싸지 않은 한국어 문장도 번역되도록, 태그 사이의 글자를 줄 단위로 t()에 넘긴다.
 * 사전에 없는 문장은 그대로 남는다. 한국어 페이지에서는 원문을 그대로 돌려준다.
 *
 * @param string $html 본문 HTML
 * @return string 번역된 본문 HTML
 */
function bottomSheetTranslateContent($html)
{
    if (!is_string($html) || $html === '' || site_lang() !== 'zh') {
        return $html;
    }
    // 앞뒤에 꺾쇠를 붙여 맨 앞·맨 뒤 글자도 "태그 사이 글자"로 잡히게 한다
    $wrapped = preg_replace_callback('/>([^<]+)</u', function ($m) {
        // 줄바꿈은 그대로 두고, 줄마다 앞뒤 공백을 뺀 글자만 번역한다
        $parts = preg_split('/(\R)/u', $m[1], -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($parts as $i => $part) {
            if ($part === '' || preg_match('/^\R$/u', $part)) {
                continue;
            }
            if (preg_match('/^(\s*)(.*?)(\s*)$/us', $part, $p) && $p[2] !== '') {
                $parts[$i] = $p[1] . t($p[2]) . $p[3];
            }
        }
        return '>' . implode('', $parts) . '<';
    }, '>' . $html . '<');
    return substr($wrapped, 1, -1);
}

function renderBottomSheetBase($id, $title, $content, $buttons, $containerClass = '', $contentClass = 'bottom-sheet-text-content', $footerWrap = true)
{
    $buttons = is_array($buttons) ? array_values($buttons) : [];
    $buttonCount = count($buttons);
    $actionsClass = 'bottom-sheet-actions' . ($buttonCount > 1 ? ' bottom-sheet-actions--split' : '');
?>
    <div id="<?php echo $id; ?>" class="layer-panel card-type" tabindex="-1" data-disable-bg-close="true">
        <div class="bottom-sheet-container <?php echo $containerClass; ?>">
            <!-- Handlebar (드래그용 가로선) -->
            <div class="bottom-sheet-handlebar"></div>

            <?php // 우측 상단 X 버튼: 배경 클릭이 막힌 시트도 닫을 수 있도록 공통 제공 ?>
            <button type="button" class="bottom-sheet-close-btn" aria-label="<?php echo t('닫기'); ?>" onclick="event.stopPropagation(); closePanel(this.closest('.layer-panel'));"></button>

            <div class="bottom-sheet-header">
                <?php // 제목·버튼 글자는 여기서 한 번 더 t()로 번역한다. 호출하는 쪽이 한국어 그대로 넘겨도 번역되고,
                      // 이미 번역해서 넘긴 글자는 사전에 없으므로 그대로 나온다 (본문 $content 는 HTML 이라 호출하는 쪽에서 번역) ?>
                <h2 class="bottom-sheet-title"><?php echo htmlspecialchars(t($title)); ?></h2>
            </div>

            <div class="bottom-sheet-body">
                <div class="bottom-sheet-content">
                    <div class="<?php echo $contentClass; ?>">
                        <?php echo bottomSheetTranslateContent($content); ?>
                    </div>
                </div>
            </div>

            <?php // $footerWrap=false면 bottom-sheet-footer 부모 태그 없이 버튼 영역만 출력 ?>
            <?php if ($footerWrap): ?>
            <div class="bottom-sheet-footer">
            <?php endif; ?>
                <div class="bottom-sheet-sticky-bottom <?php echo $actionsClass; ?>">
                    <?php foreach ($buttons as $button): ?>
                        <?php
                            $btnText = isset($button['text']) ? $button['text'] : '';
                            $btnId = isset($button['id']) ? $button['id'] : '';
                            $btnOnclick = isset($button['onclick']) ? $button['onclick'] : '';
                            $btnVariant = isset($button['variant']) ? $button['variant'] : 'primary';
                        ?>
                        <button type="button" id="<?php echo htmlspecialchars($btnId); ?>" <?php echo $btnOnclick ? 'onclick="' . htmlspecialchars($btnOnclick) . '"' : ''; ?> class="btn-bottom-sheet btn-bottom-sheet-<?php echo htmlspecialchars($btnVariant); ?> bottom-sheet-action"><?php echo htmlspecialchars(t($btnText)); ?></button>
                    <?php endforeach; ?>
                </div>
            <?php if ($footerWrap): ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
<?php
}

function renderBottomSheet($id, $title, $content, $buttonText, $buttonId, $buttonOnclick = '', $containerClass = '', $contentClass = 'bottom-sheet-text-content')
{
    $buttons = [
        [
            'text' => $buttonText,
            'id' => $buttonId,
            'onclick' => $buttonOnclick,
            'variant' => 'primary'
        ]
    ];
    renderBottomSheetBase($id, $title, $content, $buttons, $containerClass, $contentClass);
}

/**
 * 선택형 바텀시트 템플릿 함수 (버튼 2개)
 * 
 * @param string $id - 바텀시트 ID
 * @param string $title - 바텀시트 제목
 * @param string $content - 본문 내용 (HTML)
 * @param string $button1Text - 첫 번째 버튼 텍스트
 * @param string $button1Id - 첫 번째 버튼 ID
 * @param string $button1Onclick - 첫 번째 버튼 onclick 이벤트
 * @param string $button2Text - 두 번째 버튼 텍스트
 * @param string $button2Id - 두 번째 버튼 ID
 * @param string $button2Onclick - 두 번째 버튼 onclick 이벤트
 * @param string $containerClass - 컨테이너 추가 클래스 (선택)
 * @param string $contentClass - 본문 콘텐츠 클래스 (기본: bottom-sheet-content-body)
 * @param bool $footerWrap - bottom-sheet-footer 부모 태그 출력 여부 (기본: true)
 */
function renderSelectBottomSheet($id, $title, $content, $button1Text, $button1Id, $button1Onclick, $button2Text, $button2Id, $button2Onclick = '', $containerClass = '', $contentClass = 'bottom-sheet-content-body', $footerWrap = true)
{
    $buttons = [
        [
            'text' => $button1Text,
            'id' => $button1Id,
            'onclick' => $button1Onclick,
            'variant' => 'secondary'
        ],
        [
            'text' => $button2Text,
            'id' => $button2Id,
            'onclick' => $button2Onclick,
            'variant' => 'primary'
        ]
    ];
    renderBottomSheetBase($id, $title, $content, $buttons, $containerClass, $contentClass, $footerWrap);
}
?>
