<?php
// 고객센터 머리 + 탭 (1:1 문의는 로그인했을 때만)
$cs_tab = $cs_tab ?? "notice";
$cs_login = $cs_login ?? (is_object($this->user ?? null) && $this->user->isLogin() == true);
$cs_type = $cs_type ?? ($cs_login ? $this->user->getUserType() : "");
$cs_qna = $cs_login ? ($cs_type == "COMP" ? "/compage" : "/mypage") : "";
?>
<h2 class="cs-h"><?= t('고객센터') ?></h2>
<nav class="cs-tabs">
    <a href="/community/notice_list" class="<?= $cs_tab == "notice" ? "on" : "" ?>"><?= t('공지사항') ?></a>
    <a href="/community/faq_list" class="<?= $cs_tab == "faq" ? "on" : "" ?>"><?= t('자주 묻는 질문') ?></a>
    <?php if ($cs_qna != "") : ?>
    <a href="<?= $cs_qna ?>/qna_list" class="<?= $cs_tab == "qna" ? "on" : "" ?>"><?= t('1:1 문의') ?></a>
    <?php endif; ?>
</nav>
