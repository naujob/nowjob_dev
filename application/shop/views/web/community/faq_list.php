<?= getCachCss(RES_PATH . "/css/nv_cs.css") ?>
<?php
$category_list = is_array($category_list ?? null) ? $category_list : [];
$bd_cate = $bd_cate ?? "";
$cs_tab = "faq";
// $faq_all 이 오면 전체를 받아 화면에서 분류·검색으로 거름, 없으면 분류별 페이지
$faq_mode_all = is_array($faq_all ?? null);
$faq_rows = $faq_mode_all ? $faq_all : (is_array($result_list ?? null) ? $result_list : []);
$cate_label = [];
foreach ($category_list as $cate) {
    $cate_label[$cate["cate"]] = $cate["label"];
}
?>
<div id="content" class="page page-faq">
    <main class="page-content">
        <div class="nv-cs">
            <?php include(get_base_url() . '/application/shop/views/web/_partial/cs_head.php'); ?>

            <label class="fq-s">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                <input type="text" id="fqQ" placeholder="<?= t('궁금한 내용을 검색해 보세요 (예: 비밀번호, 환불)') ?>" autocomplete="off">
            </label>

            <div class="fq-c">
                <?php if ($faq_mode_all) : ?>
                <button type="button" data-c="" class="on"><?= t('전체') ?></button>
                <?php foreach ($category_list as $cate) : ?>
                <button type="button" data-c="<?= htmlspecialchars($cate["cate"]) ?>"><?= $cate["label"] ?></button>
                <?php endforeach; ?>
                <?php else : ?>
                <?php foreach ($category_list as $cate) : ?>
                <a href="/community/faq_list?bd_cate=<?= urlencode($cate["cate"]) ?>" class="<?= str_replace("/", "", $bd_cate) == str_replace("/", "", $cate["cate"]) ? "on" : "" ?>"><?= $cate["label"] ?></a>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <ul class="fq-l">
                <?php foreach ($faq_rows as $i => $row) :
                    $row_cate = $row["bd_cate"] ?? "";
                ?>
                <li data-c="<?= htmlspecialchars($row_cate) ?>" class="<?= $i == 0 ? "op" : "" ?>">
                    <button type="button" class="fq-q">
                        <b>Q</b>
                        <span><?php if ($row_cate != "") : ?><em><?= $cate_label[$row_cate] ?? $row_cate ?></em><?php endif; ?><?= $row["bd_subject"] ?? "" ?></span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
                    </button>
                    <div class="fq-a"><?= str_replace("\n", "<br/>", $row["bd_content"] ?? "") ?></div>
                </li>
                <?php endforeach; ?>
            </ul>
            <p class="fq-none<?= count($faq_rows) > 0 ? "" : " is-empty" ?>"><?= count($faq_rows) > 0 ? t('검색 결과가 없어요.') : t('등록된 질문이 없어요.') ?></p>

            <?php if (!$faq_mode_all) : ?><?= $pagging ?? "" ?><?php endif; ?>

            <?php if ($cs_qna != "") : ?>
            <div class="fq-more">
                <p><b><?= t('찾는 답이 없나요?') ?></b><?= t('1:1 문의를 남기면 답변해 드려요.') ?></p>
                <a href="<?= $cs_qna ?>/qna_write" class="cs-b fill sm"><?= t('1:1 문의하기') ?></a>
            </div>
            <?php endif; ?>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->

<script>
    // 자주 묻는 질문: 펼치기·분류·검색
    (function() {
        var root = document.querySelector('.nv-cs'), cat = '', items = root.querySelectorAll('.fq-l li'), none = root.querySelector('.fq-none'), q = document.getElementById('fqQ');
        if (!items.length) return;
        function filt() {
            var k = q.value.trim().toLowerCase(), n = 0;
            [].forEach.call(items, function(li) {
                var v = (cat === '' || li.getAttribute('data-c') === cat) && (!k || li.textContent.toLowerCase().indexOf(k) > -1);
                li.style.display = v ? '' : 'none';
                if (v) n++;
            });
            none.style.display = n ? 'none' : 'block';
        }
        [].forEach.call(items, function(li) {
            li.querySelector('.fq-q').addEventListener('click', function() { li.classList.toggle('op'); });
        });
        [].forEach.call(root.querySelectorAll('.fq-c button'), function(b) {
            b.addEventListener('click', function() {
                cat = b.getAttribute('data-c');
                [].forEach.call(root.querySelectorAll('.fq-c button'), function(x) { x.classList.toggle('on', x === b); });
                filt();
            });
        });
        q.addEventListener('input', filt);
    }());
</script>
