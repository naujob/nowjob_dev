 <?= getCachCss(RES_PATH . "/css/nv_join.css") ?>
 <?php $jn_chk = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>'; ?>
 <div class="page nv-jn">
     <div class="jn-tb">
         <h1><?= t('기업 회원가입') ?></h1>
     </div>

     <ol class="jn-stp" style="--p:1" aria-label="<?= t('가입 단계') ?>">
         <li class="fin"><span class="dot"><?= $jn_chk ?></span><span class="nm"><?= t('본인인증') ?></span></li>
         <li class="fin"><span class="dot"><?= $jn_chk ?></span><span class="nm"><?= t('약관 동의') ?></span></li>
         <li class="now" aria-current="step"><span class="dot">3</span><span class="nm"><?= t('가입 완료') ?></span></li>
     </ol>

     <div class="jn-done">
         <span class="jn-big"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
         <h2><?= t('가입을 축하드려요!') ?></h2>
         <p><?= t('나우잡의 채용정보와 다양한 혜택을') ?><br><?= t('지금 바로 이용할 수 있어요.') ?></p>
         <div class="jn-next">
             <b><?= t('이제 이렇게 시작해 보세요') ?></b>
             <ul>
                 <li><i>1</i><?= t('사업자 인증하기') ?></li>
                 <li><i>2</i><?= t('채용공고 등록하기') ?></li>
                 <li><i>3</i><?= t('나에게 맞는 인재에게 제안 보내기') ?></li>
             </ul>
         </div>
     </div>
     <div class="form-action-wrap" id="non_mem_last_cont"></div>

     <div class="jn-foot">
         <a href="/compage/recruit_write1_1" class="jn-go on" onclick="return fGoRecruitWrite1_1(this.href);"><?= t('채용공고 등록하기') ?></a>
         <a href="/recruit/job_list" class="jn-go jn-sub"><?= t('메인으로 바로가기') ?></a>
     </div>
 </div>
 <script>
     // 가입 완료 페이지 진입 시 SNS 임시 키 정리 (iOS WebView 안정화)
     try {
         localStorage.removeItem("join_sns_type");
         localStorage.removeItem("join_sns_key");
         sessionStorage.removeItem("join_sns_type");
         sessionStorage.removeItem("join_sns_key");
         document.cookie = "join_sns_type=; path=/; max-age=0";
         document.cookie = "join_sns_key=; path=/; max-age=0";
     } catch (e) {}

     /**
      * 채용공고 등록하기 버튼 처리
      * 사업자등록번호(hasCompCert)가 없으면 사업자정보 인증 바텀시트를 먼저 띄우고,
      * 인증이 끝나면(comp_info_popup.php의 fBizSave → __compCertDone) 채용공고 작성 페이지(url)로 이동한다.
      * 이 페이지는 main_menu.php를 include하지 않으므로 requireCompCertWithGuide를 쓰지 않고 직접 처리한다.
      * true를 반환하면 링크가 그대로 이동하고, false면 이동을 막는다.
      */
     function fGoRecruitWrite1_1(url) {
         // 기업회원이 아니거나 로그인 정보가 없으면 기존 링크 동작 유지 (작성 페이지에서 안내)
         if (!window.NOWJOB_COMP_INFO || !NOWJOB_COMP_INFO.isLogin || NOWJOB_COMP_INFO.userType !== 'COMP') return true;
         if (NOWJOB_COMP_INFO.hasCompCert) return true;

         // 인증 완료 후 이동할 동작 등록
         window.__compCertDone = function() {
             location.href = url;
         };
         if (typeof fMemUpdateType === 'function') {
             fMemUpdateType('all');
         } else if (typeof openCompInfoPanel === 'function') {
             openCompInfoPanel();
         } else {
             commonAlert(t("기업정보 입력 팝업을 불러올 수 없습니다.<br>페이지를 새로고침 후 다시 시도해주세요."), function() {});
         }
         return false;
     }

     if (getCookie("non_mem_last_resume") != '') {
         var msg = '';
         // msg = '<a href="'+getCookie("non_mem_last_resume")+'" class="btn-round btn-tertiary" style="margin-bottom: 20px; padding: 0.625rem 1.525rem;">인재정보 계속보기</a><br />';
         $('#non_mem_last_cont').prepend(msg);
         $('#non_mem_last_cont').show();
         setCookie('non_mem_last_resume', '', 1);
     }
 </script>