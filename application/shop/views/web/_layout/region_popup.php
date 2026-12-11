<!-- 지역 선택 팝업 (PC): NvRegionPop.open({ title, max }) → 적용하면 window.onChangeAreaApply 로 전달 -->
<?= getCachCss(RES_PATH . "/css/nv_region_popup.css") ?>
<div id="nvRegionPop" aria-hidden="true">
    <div class="nvrp-dim"></div>
    <section class="nvrp-box" role="dialog" aria-modal="true" aria-labelledby="nvrpTitle">
        <div class="nvrp-top">
            <h3 id="nvrpTitle"><?= t('지역 선택') ?></h3>
            <button type="button" class="nvrp-x" aria-label="<?= t('닫기') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        <div class="nvrp-find">
            <input type="search" class="nvrp-q" placeholder="<?= t('지역명 검색 예) 정왕동, 남동구') ?>" autocomplete="off" aria-label="<?= t('지역명 검색') ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L20 20"/></svg>
        </div>
        <div class="nvrp-cols">
            <div class="nvrp-col nvrp-c1"><div class="nvrp-col-h"><?= t('시·도') ?></div><div class="nvrp-list" data-lang-skip></div></div>
            <div class="nvrp-col nvrp-c2"><div class="nvrp-col-h"><?= t('시·군·구') ?></div><div class="nvrp-list" data-lang-skip></div></div>
            <div class="nvrp-col nvrp-c3"><div class="nvrp-col-h"><?= t('읍·면·동') ?></div><div class="nvrp-list" data-lang-skip></div></div>
        </div>
        <div class="nvrp-res" data-lang-skip></div>
        <div class="nvrp-sel">
            <div class="nvrp-sel-h"><span><?= t('선택한 지역') ?></span><span><b class="nvrp-cnt">0</b> / <span class="nvrp-max">2</span></span></div>
            <div class="nvrp-chips" data-lang-skip></div>
        </div>
        <div class="nvrp-foot">
            <button type="button" class="nvrp-btn nvrp-reset"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.4-5.7M4 4v4.5h4.5"/></svg><?= t('초기화') ?></button>
            <button type="button" class="nvrp-btn nvrp-apply"><?= t('적용하기') ?></button>
        </div>
        <div class="nvrp-toast" role="status"></div>
    </section>
</div>
<script>
    (function() {
        var tr = function(x) { return typeof window.t === 'function' ? window.t(x) : x; };
        // 시·도 약칭 표(표시용). 시·도 목록 자체는 location_data(step 1)에서 가져온다
        var SIDO_ABBR = [['서울특별시', '서울'], ['경기도', '경기'], ['인천광역시', '인천'], ['강원특별자치도', '강원'], ['대전광역시', '대전'], ['세종특별자치시', '세종'], ['충청남도', '충남'], ['충청북도', '충북'], ['부산광역시', '부산'], ['울산광역시', '울산'], ['경상남도', '경남'], ['경상북도', '경북'], ['대구광역시', '대구'], ['광주광역시', '광주'], ['전라남도', '전남'], ['전북특별자치도', '전북'], ['제주특별자치도', '제주'], ['전남광주통합특별시', '전남광주']];
        var ICON_X = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17"/></svg>';
        var $w = $('#nvRegionPop'), $box = $w.find('.nvrp-box'), $q = $w.find('.nvrp-q'), $res = $w.find('.nvrp-res');
        var st = { max: 2, picks: [], vs: '', vg: '', seq: 0, opener: null, onApply: null };
        var cache = {}, timer = null, toastTm = null;

        function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function(c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
        function short(a) {
            a = String(a || '');
            for (var i = 0; i < SIDO_ABBR.length; i++) {
                if (a === SIDO_ABBR[i][0] || a.indexOf(SIDO_ABBR[i][0] + ' ') === 0) return tr(SIDO_ABBR[i][1]) + a.slice(SIDO_ABBR[i][0].length);
            }
            return a;
        }
        function has(addr) { return st.picks.some(function(p) { return p.addr === addr; }); }
        function loc(params, done) {
            var k = JSON.stringify(params);
            if (cache[k]) { done(cache[k]); return; }
            $.ajax({ url: params.search_keyword ? '/common_proc/get_location_search' : '/common_proc/get_location_data', type: 'post', data: params, dataType: 'json' })
                .done(function(r) { var list = (r && r.code === '00' && r.data) ? r.data : []; cache[k] = list; done(list); })
                .fail(function() { done([]); });
        }
        function row(html, cls, attrs) { return '<button type="button" class="nvrp-row ' + (cls || '') + '" ' + (attrs || '') + '>' + html + '</button>'; }
        function pickRow(label, addr, step) { return row(esc(label), has(addr) ? 'pick' : '', 'data-addr="' + esc(addr) + '" data-step="' + step + '"'); }
        function note(t) { return '<p class="nvrp-note">' + esc(t) + '</p>'; }
        function list(n, html) { $w.find('.nvrp-c' + n + ' .nvrp-list').html(html); }

        function toast(msg) {
            var $t = $w.find('.nvrp-toast').text(msg).addClass('show');
            clearTimeout(toastTm);
            toastTm = setTimeout(function() { $t.removeClass('show'); }, 1800);
        }

        // 시·도 목록을 location_data(step 1)에서 조회해 그린다. 늦게 도착한 응답은 버린다
        var sidoSeq = 0;
        function col1() {
            var my = ++sidoSeq;
            list(1, note(tr('불러오는 중...')));
            loc({ step: 1 }, function(rows) {
                if (my !== sidoSeq) return;
                rows = rows.filter(function(r) { return r.sido_name && r.sido_name.indexOf('전체') < 0; });
                if (!rows.length) { list(1, note(tr('지역 목록을 불러오지 못했어요.'))); return; }
                list(1, rows.map(function(r) { return row(esc(short(r.sido_name)), r.sido_name === st.vs ? 'on' : '', 'data-s="' + esc(r.sido_name) + '"'); }).join(''));
            });
        }
        function col2() {
            var my = ++st.seq;
            if (!st.vs) { list(2, note(tr('시·도를 고르세요'))); list(3, ''); return; }
            loc({ step: 2, sido_name: st.vs }, function(gus) {
                if (my !== st.seq) return;
                gus = gus.filter(function(r) { return r.gugun_name && r.gugun_name.indexOf('전체') < 0; });
                if (!gus.length) {
                    list(2, pickRow(short(st.vs), st.vs, 1));
                    list(3, '');
                    return;
                }
                list(2, gus.map(function(r) { return row(esc(r.gugun_name), r.gugun_name === st.vg ? 'on' : '', 'data-g="' + esc(r.gugun_name) + '"'); }).join(''));
                col3();
            });
        }
        function col3() {
            var my = ++st.seq;
            if (!st.vg) { list(3, note(tr('시·군·구를 고르세요'))); return; }
            loc({ step: 3, sido_name: st.vs, gugun_name: st.vg }, function(dongs) {
                if (my !== st.seq) return;
                dongs = dongs.filter(function(r) { return r.b_dong_name && r.b_dong_name.indexOf('전체') < 0; });
                list(3, dongs.length ? dongs.map(function(r) { return pickRow(r.b_dong_name, st.vs + ' ' + st.vg + ' ' + r.b_dong_name, 3); }).join('') : pickRow(st.vg, st.vs + ' ' + st.vg, 2));
            });
        }
        function search(w) {
            var my = ++st.seq;
            loc({ search_keyword: w }, function(rows) {
                if (my !== st.seq) return;
                rows = rows.filter(function(r) { return +r.step === 3 && r.search_b_dong && r.search_b_dong.indexOf('전체') < 0; });
                var mark = function(s) { return esc(s).split(esc(w)).join('<b>' + esc(w) + '</b>'); };
                $res.html('<div class="nvrp-col-h">' + esc(tr('검색 결과')) + ' ' + rows.length + '</div>' +
                    (rows.length ? rows.slice(0, 100).map(function(r) {
                        var a = r.search_b_dong;
                        return row('<span>' + mark(short(a)) + '</span>', has(a) ? 'pick' : '', 'data-addr="' + esc(a) + '" data-step="3"');
                    }).join('') : note(tr('찾는 지역이 없어요. 동 이름이나 시·군·구로 찾아 보세요.'))));
            });
        }

        function chips() {
            var $c = $w.find('.nvrp-chips').empty();
            if (!st.picks.length) $c.append($('<span class="nvrp-empty"></span>').text(tr('아직 고른 지역이 없어요.')));
            st.picks.forEach(function(p) {
                $('<button type="button" class="nvrp-chip"></button>').attr('data-addr', p.addr).attr('aria-label', short(p.addr) + ' ' + tr('빼기')).text(short(p.addr)).append(ICON_X).appendTo($c);
            });
            $w.find('.nvrp-cnt').text(st.picks.length);
            $w.find('.nvrp-row[data-addr]').each(function() { $(this).toggleClass('pick', has($(this).attr('data-addr'))); });
        }
        function toggle(addr, step) {
            if (has(addr)) {
                st.picks = st.picks.filter(function(p) { return p.addr !== addr; });
            } else if (st.picks.length >= st.max) {
                toast(tr('최대') + ' ' + st.max + tr('곳까지 고를 수 있어요.'));
                return;
            } else {
                st.picks.push({ addr: addr, step: +step });
            }
            chips();
        }

        function close() {
            if (!$w.hasClass('is-open')) return;
            $w.removeClass('is-open').attr('aria-hidden', 'true');
            document.body.style.overflow = '';
            if (st.opener && st.opener.focus) st.opener.focus();
        }
        function open(opt) {
            opt = opt || {};
            st.max = Math.max(1, +opt.max || 2);
            st.picks = [];
            st.onApply = typeof opt.onApply === 'function' ? opt.onApply : null;
            st.opener = document.activeElement;
            $w.find('#nvrpTitle').text(opt.title || tr('지역 선택'));
            $w.find('.nvrp-max').text(st.max);
            $q.val('');
            $box.removeClass('searching');
            col1(); col2(); chips();
            $w.addClass('is-open').attr('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            setTimeout(function() { $q.trigger('focus'); }, 60);
        }
        function apply() {
            var searchArea = st.picks.map(function(p) { return { addr: p.addr, step: p.step }; });
            var addrNames = st.picks.map(function(p) { return short(p.addr); });
            var data = { addrNames: addrNames, addrNameText: addrNames.join(', '), searchArea: searchArea, searchAreaStr: JSON.stringify(searchArea) };
            close();
            if (st.onApply) st.onApply(data);
            else if (typeof window.onChangeAreaApply === 'function') window.onChangeAreaApply(data);
        }

        $w.on('click', '.nvrp-row[data-s]', function() { st.vs = $(this).attr('data-s'); st.vg = ''; col1(); col2(); });
        $w.on('click', '.nvrp-row[data-g]', function() {
            st.vg = $(this).attr('data-g');
            $w.find('.nvrp-c2 .nvrp-row[data-g]').removeClass('on');
            $(this).addClass('on');
            col3();
        });
        $w.on('click', '.nvrp-row[data-addr]', function() { toggle($(this).attr('data-addr'), $(this).attr('data-step')); });
        $w.on('click', '.nvrp-chip', function() { var a = $(this).attr('data-addr'); toggle(a, 0); });
        $w.on('click', '.nvrp-x, .nvrp-dim', close);
        $w.on('click', '.nvrp-reset', function() { st.picks = []; $q.val(''); $box.removeClass('searching'); chips(); });
        $w.on('click', '.nvrp-apply', apply);
        $q.on('input', function() {
            clearTimeout(timer);
            var w = $.trim($q.val());
            timer = setTimeout(function() {
                if (w.length >= 2) { $box.addClass('searching'); search(w); }
                else if ($box.hasClass('searching')) { $box.removeClass('searching'); col2(); }
            }, 300);
        });
        $(document).on('keydown', function(e) { if (e.key === 'Escape' && $w.hasClass('is-open')) close(); });

        window.NvRegionPop = { open: open, close: close };
    })();
</script>
