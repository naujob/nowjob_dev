<?= getCachCss(RES_PATH . "/css/nv_cs.css") ?>
<?php
$cs_login = isset($is_login) ? (bool)$is_login : (bool)$this->user->isLogin();
$category_list = is_array($category_list ?? null) ? $category_list : [];
$result_list = is_array($result_list ?? null) ? $result_list : [];
$bd_cate = (string)($bd_cate ?? "");
//포인트 카테고리 숨김
if (!empty($g_ios_publish)) {
    unset($category_list[3]);

    foreach ($result_list as $key => $dd) {
        if (($dd["bd_idx"] ?? "") == 8422 || ($dd["bd_idx"] ?? "") == 8427) {
            unset($result_list[$key]);
        }
    }
}
// 전체 FAQ를 한 번에 받았으면 화면 안에서 분류 거르기
$fq_all = $bd_cate == "전체";
$fq_key = function ($s) { return str_replace("/", "", (string)$s); };
$fq_down = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>';
?>
<div class="page page-settings nv-cs">
    <div class="top-bar">
        <a href="#" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
        <h1 class="title"><?= t('고객센터') ?></h1>
    </div><!-- //top-bar -->

    <!-- 고객센터 탭 -->
    <nav class="cs-tabs<?= $cs_login ? "" : " two" ?>">
        <a href="/setting/notice"><?= t('공지사항') ?></a>
        <a href="/setting/faq" class="on"><?= t('자주 묻는 질문') ?></a>
        <?php if ($cs_login) : ?><a href="/setting/report"><?= t('1:1 문의') ?></a><?php endif; ?>
    </nav>

    <div class="page-content">
        <label class="fq-s">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
            <span class="sr-text"><?= t('검색') ?></span>
            <input type="search" id="fqQ" placeholder="<?= htmlspecialchars(t('궁금한 내용을 검색해 보세요 (예: 비밀번호, 환불)'), ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
        </label>

        <!-- 분류 -->
        <div class="fq-c">
            <?php if (!empty($faq_all)) : ?>
                <a href="/setting/faq?bd_cate=<?= urlencode("전체") ?>" data-c="전체" class="<?= $fq_all ? "on" : "" ?>"><?= t('전체') ?></a>
            <?php endif; ?>
            <?php foreach ($category_list as $cate) : ?>
                <a href="/setting/faq?bd_cate=<?= urlencode($cate) ?>" data-c="<?= htmlspecialchars($fq_key($cate)) ?>" class="<?= !$fq_all && $fq_key($bd_cate) == $fq_key($cate) ? "on" : "" ?>"><?= t($cate) ?></a>
            <?php endforeach; ?>
        </div>

        <!-- 목록 -->
        <ul class="fq-l">
            <?php foreach ($result_list as $row) : ?>
            <li data-c="<?= htmlspecialchars($fq_key($row["bd_cate"] ?? "")) ?>">
                <button type="button" class="fq-q" aria-expanded="false"><b>Q</b><span><?php if (($row["bd_cate"] ?? "") != "") : ?><em><?= t($row["bd_cate"]) ?></em><?php endif; ?><?= $row["bd_subject"] ?? "" ?></span><?= $fq_down ?></button>
                <div class="fq-a">
                    <?= str_replace("\n", "<br/>", (string)($row["bd_content"] ?? "")) ?>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <p class="fq-none"<?= count($result_list) ? "" : ' style="display:block;"' ?>><?= count($result_list) ? t("검색 결과가 없어요.") : t("등록된 질문이 없어요.") ?></p>

        <?php if ($cs_login) : ?>
        <div class="fq-more">
            <p><b><?= t('찾는 답이 없나요?') ?></b><?= t('1:1 문의를 남기면 답변해 드려요.') ?></p>
            <a href="/setting/report_write" class="cs-b fill sm"><?= t('1:1 문의하기') ?></a>
        </div>
        <?php endif; ?>
    </div><!-- //page-content -->
</div>

<script>
	$(function(){
		var fq_all = <?= $fq_all ? "true" : "false" ?>;
		var fq_cate = "전체";
		var $items = $(".nv-cs .fq-l li");

		// 펼치기
		$items.find(".fq-q").click(function(){
			var $li = $(this).closest("li").toggleClass("op");
			$(this).attr("aria-expanded", $li.hasClass("op") ? "true" : "false");
		});

		// 분류·검색 거르기
		function fqFilter(){
			if($items.length == 0) return;
			var k = $.trim($("#fqQ").val()), n = 0;
			$items.each(function(){
				var ok = (!fq_all || fq_cate == "전체" || $(this).attr("data-c") == fq_cate) && (k == "" || $(this).text().indexOf(k) > -1);
				$(this).toggle(ok);
				if(ok) n++;
			});
			$(".nv-cs .fq-none").toggle(n == 0);
		}
		$("#fqQ").on("input", fqFilter);

		// 전체를 받았으면 다시 불러오지 않고 화면에서 바꾸기
		if(fq_all){
			$(".nv-cs .fq-c a").click(function(){
				fq_cate = $(this).attr("data-c");
				$(".nv-cs .fq-c a").removeClass("on");
				$(this).addClass("on");
				fqFilter();
				return false;
			});
		}

		$items.first().find(".fq-q").click();
		var $on = $(".nv-cs .fq-c a.on");
		if($on.length){
			$(".nv-cs .fq-c").scrollLeft($on.position().left - 20);
		}
	});
</script>
