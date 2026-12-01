<?php
// 약관 공통 화면 (문서 탭 + 제목·시행일 + 조항 탭 + 본문)
$po_cur = $po_cur ?? 'privacy';
$po_html = $po_html ?? '';
$po_docs = [
    'person'   => ['n' => '개인회원 이용약관', 'u' => '/setting/site_policy', 'i' => '나우잡 서비스를 이용하는 개인회원과 회사 사이의 권리, 의무 및 책임 사항을 안내합니다.'],
    'company'  => ['n' => '기업회원 이용약관', 'u' => '/setting/site_policy2', 'i' => '나우잡 서비스를 이용하는 기업회원과 회사 사이의 권리, 의무 및 책임 사항을 안내합니다.'],
    'location' => ['n' => '위치기반서비스 이용약관', 'u' => '/setting/site_terms3', 'i' => '나우잡의 위치기반서비스를 이용할 때 회원과 회사 사이의 권리, 의무 및 책임 사항을 안내합니다.'],
    'privacy'  => ['n' => '개인정보처리방침', 'u' => '/setting/site_privacy', 'i' => '회사가 어떤 개인정보를 어떤 목적으로 수집·이용하는지, 그리고 이용자의 권리를 안내합니다.'],
    'collect'  => ['n' => '개인정보 수집 및 이용 동의', 'u' => '/setting/site_terms2', 'i' => '회원가입과 서비스 이용을 위해 수집하는 개인정보 항목과 이용 목적, 보유 기간을 안내합니다.'],
];
$po_doc = $po_docs[$po_cur] ?? $po_docs['privacy'];
?>
<?= getCachCss(RES_PATH . "/css/nv_policy.css") ?>
<div class="page page-view nv-policy" id="poPage">
    <div class="top-bar">
        <a href="#" class="btn-back"><span class="sr-text">이전으로</span></a>
        <h1 class="title">약관 및 정책</h1>
    </div><!-- //top-bar -->
    <nav class="po-docs" id="poDocs">
        <?php foreach ($po_docs as $po_id => $po_d) : ?>
            <a href="<?= $po_d['u'] ?>"<?= $po_id === $po_cur ? ' class="on"' : '' ?>><?= $po_d['n'] ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="page-content">
        <div class="po-wrap">
            <h2 class="po-title"><?= $po_doc['n'] ?></h2>
            <div class="po-ver" id="poVer" hidden><span id="poVerTx"></span></div>
            <p class="po-intro"><?= $po_doc['i'] ?></p>
            <nav class="po-tabs" id="poTabs" hidden></nav>
            <div class="po-body" id="poBody">
                <?= $po_html ?>
            </div>
        </div>
    </div><!-- //page-content -->

    <button type="button" class="po-top-btn" id="poTop" aria-label="맨 위로"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 14l6-6 6 6"/></svg></button>
</div>
<script>
(function(){
    var body = document.getElementById('poBody'), tabs = document.getElementById('poTabs'), docs = document.getElementById('poDocs');
    if (!body) return;
    var on = docs.querySelector('.on'); if (on) docs.scrollLeft = on.offsetLeft - 20;
    docs.onclick = function(e){ var a = e.target.closest('a'); if (!a) return; e.preventDefault(); location.replace(a.getAttribute('href')); };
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
        document.getElementById('poVerTx').textContent = ver[0] + '.' + ('0' + ver[1]).slice(-2) + '.' + ('0' + ver[2]).slice(-2) + ' 시행 (현재)';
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
    tabs.hidden = false;
    tabs.onclick = function(e){
        var a = e.target.closest('a'); if (!a) return; e.preventDefault();
        [].forEach.call(tabs.children, function(x){ x.classList.toggle('on', x === a); });
        tabs.scrollLeft = a.offsetLeft - 20;
        document.getElementById(a.getAttribute('href').slice(1)).scrollIntoView({ behavior: 'smooth' });
    };
})();
(function(){
    var b = document.getElementById('poTop'), pg = document.getElementById('poPage');
    function y(){ return Math.max(pg.scrollTop, window.scrollY || 0); }
    b.onclick = function(){ pg.scrollTo({ top: 0, behavior: 'smooth' }); window.scrollTo({ top: 0, behavior: 'smooth' }); };
    function chk(){ b.classList.toggle('on', y() > 500); }
    pg.addEventListener('scroll', chk);
    window.addEventListener('scroll', chk);
})();
</script>
