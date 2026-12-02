 <script>
     // 기업회원 가입 완료 시 완료 페이지에 머물지 않고 바로 메인으로 이동한다 (replace: 뒤로가기로 이 페이지가 남지 않게)
     location.replace("/recruit/job_list");
 </script>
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
         <a href="/compage/recruit_write1_1" class="jn-go on"><?= t('채용공고 등록하기') ?></a>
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

     if (getCookie("non_mem_last_resume") != '') {
         var msg = '';
         // msg = '<a href="'+getCookie("non_mem_last_resume")+'" class="btn-round btn-tertiary" style="margin-bottom: 20px; padding: 0.625rem 1.525rem;">인재정보 계속보기</a><br />';
         $('#non_mem_last_cont').prepend(msg);
         $('#non_mem_last_cont').show();
         setCookie('non_mem_last_resume', '', 1);
     }
 </script>