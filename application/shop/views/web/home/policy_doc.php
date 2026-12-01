<?php
// 약관 공통 화면 (문서 탭 + 제목·시행일 + 조항 탭 + 본문)
$po_cur = $po_cur ?? 'privacy';
$po_html = $po_html ?? '';
$po_docs = [
    'person'   => ['n' => t('개인회원 이용약관'), 'u' => '/home/site_policy', 'i' => t('나우잡 서비스를 이용하는 개인회원과 회사 사이의 권리, 의무 및 책임 사항을 안내합니다.')],
    'company'  => ['n' => t('기업회원 이용약관'), 'u' => '/home/site_policy2', 'i' => t('나우잡 서비스를 이용하는 기업회원과 회사 사이의 권리, 의무 및 책임 사항을 안내합니다.')],
    'location' => ['n' => t('위치기반서비스 이용약관'), 'u' => '/home/site_terms3', 'i' => t('나우잡의 위치기반서비스를 이용할 때 회원과 회사 사이의 권리, 의무 및 책임 사항을 안내합니다.')],
    'privacy'  => ['n' => t('개인정보처리방침'), 'u' => '/home/site_privacy', 'i' => t('회사가 어떤 개인정보를 어떤 목적으로 수집·이용하는지, 그리고 이용자의 권리를 안내합니다.')],
    'collect'  => ['n' => t('개인정보 수집 및 이용 동의'), 'u' => '/home/site_terms2', 'i' => t('회원가입과 서비스 이용을 위해 수집하는 개인정보 항목과 이용 목적, 보유 기간을 안내합니다.')],
];
$po_doc = $po_docs[$po_cur] ?? $po_docs['privacy'];
?>
<?= getCachCss(RES_PATH . "/css/nv_policy.css") ?>
<div id="content" class="page nv-policy">
    <div class="po-wrap">
        <nav class="po-docs">
            <?php foreach ($po_docs as $po_id => $po_d) : ?>
                <a href="<?= $po_d['u'] ?>"<?= $po_id === $po_cur ? ' class="on"' : '' ?>><?= $po_d['n'] ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="po-top">
            <h2><?= $po_doc['n'] ?></h2>
            <div class="po-ver" id="poVer" hidden><span id="poVerTx"></span></div>
        </div>
        <p class="po-intro"><?= $po_doc['i'] ?></p>

        <div class="po-tabs" id="poTabsWrap" hidden>
            <div class="po-tabs-in" id="poTabs"></div>
            <div class="po-arr">
                <button type="button" id="poPrev" aria-label="<?= t('이전') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6 6 6"/></svg></button>
                <button type="button" id="poNext" aria-label="<?= t('다음') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></button>
            </div>
        </div>

        <div class="po-body" id="poBody">
            <?= $po_html ?>
        </div>
    </div>
    <button type="button" class="po-top-btn" id="poTop" aria-label="<?= t('맨 위로') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 14l6-6 6 6"/></svg>TOP</button>
</div>
<script>
(function(){
    var body = document.getElementById('poBody'), tabs = document.getElementById('poTabs');
    if (!body) return;
    function txt(el){ return (el.textContent || '').replace(/\s+/g, ' ').trim(); }
    function boldTxt(el){ var s = ''; [].forEach.call(el.querySelectorAll('b,strong'), function(b){ if (!b.parentNode.closest('b,strong')) s += b.textContent; }); return s.replace(/\s+/g, ' ').trim(); }
    var leaves = [].filter.call(body.querySelectorAll('p,div,li,h1,h2,h3,h4,h5,h6'), function(el){ return !el.querySelector('p,div,li,table,ul,ol,h1,h2,h3,h4,h5,h6'); });
    var heads = [], article = [];
    leaves.forEach(function(el){
        var s = txt(el);
        if (!s || s.length > 50) return;
        var bold = /^H\d$/.test(el.tagName) || boldTxt(el) === s;
        if (!bold || /^([가-하]\.|\d+\)|\d+\.\d|[<＜〈(])/.test(s)) return;
        heads.push(el);
        if (/^제\s*\d+\s*조/.test(s) || s === '부칙') article.push(el);
    });
    if (article.length >= 2) heads = article;
    // 빈 줄 정리 (제목 앞뒤 빈 줄 숨김, 연속 빈 줄은 하나만)
    var run = [], afterHead = true;
    leaves.forEach(function(el){
        if (!txt(el) && !el.querySelector('img,iframe,table')) { run.push(el); return; }
        var isHead = heads.indexOf(el) > -1;
        run.forEach(function(x, k){ if (afterHead || isHead || k > 0) x.classList.add('po-e'); });
        run = []; afterHead = isHead;
    });
    run.forEach(function(x){ x.classList.add('po-e'); });
    [].forEach.call(body.querySelectorAll('table'), function(tb){ var w = document.createElement('div'); w.className = 'po-tw'; tb.parentNode.insertBefore(w, tb); w.appendChild(tb); });
    var all = txt(body), m, ver = null, re = /(\d{4})\s*년\s*(\d{1,2})\s*월\s*(\d{1,2})\s*일[^.]{0,12}(시행|적용)|(시행|적용)[^.]{0,12}?(\d{4})\s*년\s*(\d{1,2})\s*월\s*(\d{1,2})\s*일/g;
    while ((m = re.exec(all))) ver = m[1] ? [m[1], m[2], m[3]] : [m[6], m[7], m[8]];
    if (ver) {
        document.getElementById('poVerTx').textContent = ver[0] + '.' + ('0' + ver[1]).slice(-2) + '.' + ('0' + ver[2]).slice(-2) + ' <?= t('시행') ?> (<?= t('현재') ?>)';
        document.getElementById('poVer').hidden = false;
    }
    if (heads.length < 2) return;
    var h = '';
    heads.forEach(function(el, i){
        var t0 = txt(el), no = '', lb = t0, mm = t0.match(/^(제\s*\d+\s*조)\s*\((.*)\)$/) || t0.match(/^(제\s*\d+\s*조|\d+\.)\s*(.+)$/);
        if (mm) { no = mm[1].replace(/\s+/g, ''); lb = mm[2]; }
        el.id = 'poS' + i;
        el.classList.add('po-h');
        h += '<a href="#poS' + i + '"' + (i === 0 ? ' class="on"' : '') + '>' + (no ? '<b>' + no + '</b>' : '') + lb.replace(/</g, '&lt;') + '</a>';
    });
    tabs.innerHTML = h;
    document.getElementById('poTabsWrap').hidden = false;
    if (tabs.scrollWidth <= tabs.clientWidth) document.querySelector('.nv-policy .po-arr').hidden = true;
    tabs.onclick = function(e){
        var a = e.target.closest('a'); if (!a) return; e.preventDefault();
        [].forEach.call(tabs.children, function(x){ x.classList.toggle('on', x === a); });
        document.getElementById(a.getAttribute('href').slice(1)).scrollIntoView({ behavior: 'smooth' });
    };
    document.getElementById('poPrev').onclick = function(){ tabs.scrollLeft -= 400; };
    document.getElementById('poNext').onclick = function(){ tabs.scrollLeft += 400; };
})();
(function(){
    var b = document.getElementById('poTop');
    b.onclick = function(){ window.scrollTo({ top: 0, behavior: 'smooth' }); };
    window.addEventListener('scroll', function(){ b.classList.toggle('on', window.scrollY > 600); });
})();
</script>
