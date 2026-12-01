<?= getCachCss(RES_PATH . "/css/nv_cs.css") ?>
<?php
$info = is_array($info ?? null) ? $info : [];
$nv_date = str_replace("-", ".", substr((string)($info["reg_dt"] ?? ""), 0, 10));
$nv_hit = (int)($info["bd_hit"] ?? 0);
$nv_has_nav = isset($prev) || isset($next);
$nv_prev = is_array($prev ?? null) ? $prev : null;
$nv_next = is_array($next ?? null) ? $next : null;
?>
<div class="page page-settings-view nv-cs cs-sub">
    <div class="top-bar">
        <a href="#" class="btn-back"><span class="sr-text">이전으로</span></a>
        <h1 class="title">공지사항</h1>
    </div><!-- //top-bar -->

    <div class="page-content">
        <article class="nv">
            <div class="nv-h">
                <?php if (($info["bd_notice_yn"] ?? "") == "Y") : ?><em class="pin">공지</em><?php endif; ?>
                <h3><?= $info["bd_subject"] ?? "" ?></h3>
                <p class="nt-m"><?= $nv_date ?><i></i>조회 <?= number_format($nv_hit) ?></p>
            </div>
            <div class="nv-b">
                <?= str_replace("\n", "<br/>", (string)($info["bd_content"] ?? "")) ?>
            </div>
            <?php if ($nv_has_nav) : ?>
            <!-- 이전·다음 글 -->
            <ul class="nv-nav">
                <li><span>이전 글</span><?php if ($nv_prev) : ?><a href="/setting/notice_view/<?= $nv_prev["bd_idx"] ?? "" ?>"><?= $nv_prev["bd_subject"] ?? "" ?></a><?php else : ?><a class="off">이전 글이 없어요</a><?php endif; ?></li>
                <li><span>다음 글</span><?php if ($nv_next) : ?><a href="/setting/notice_view/<?= $nv_next["bd_idx"] ?? "" ?>"><?= $nv_next["bd_subject"] ?? "" ?></a><?php else : ?><a class="off">다음 글이 없어요</a><?php endif; ?></li>
            </ul>
            <?php endif; ?>
        </article>
        <div class="cs-btns">
            <a href="/setting/notice" class="cs-b line">목록으로</a>
        </div>
    </div><!-- //page-content -->
</div>
<input type="hidden" name="bd_idx" value="<?= $info["bd_idx"] ?? "" ?>" />
<script>
	// 목록에서 왔으면 뒤로 가기로 (보던 목록 유지)
	$(".cs-btns .cs-b.line").click(function(){
		if(/\/setting\/notice(\?|$)/.test(document.referrer)){
			history.back();
			return false;
		}
	});
</script>
