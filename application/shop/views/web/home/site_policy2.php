<div id="content" class="page page-community">
        <main class="page-content">

            <div class="container">
                <h2 class="primary-title"><?= t('기업회원 이용약관') ?></h2>

                <div class="tabs-wrap">
                    <ul class="tabs">
                        <!-- 활성화 탭 : on 클래스 추가 -->
                        <li>
                            <a href="/home/site_policy" class="tab"><span><?= t('개인회원 이용약관') ?></a></span>
                        </li>
                        <li class="on">
                            <a href="/home/site_policy2" class="tab"><span><?= t('기업회원 이용약관') ?></a></span>
                        </li>
                        <li>
                            <a href="/home/site_privacy" class="tab"><span><?= t('개인정보처리방침') ?></span></a>
                        </li>
                        <li>
                            <a href="/home/site_terms2" class="tab"><span><?= t('개인정보 수집 및 이용동의') ?></span></a>
                        </li>
                        <li>
                            <a href="/home/site_terms3" class="tab"><span><?= t('위치기반서비스 이용약관') ?></span></a>
                        </li>
                        <li>
                            <a href="/home/site_terms5" class="tab"><span><?= t('광고성 정보 수신 동의') ?></span></a>
                        </li>
                        <li>
                            <a href="/home/site_terms4" class="tab"><span><?= t('중고거래 이용약관') ?></span></a>
                        </li>
                        <li>
                            <a href="/home/site_terms6" class="tab"><span><?= t('중고거래 운영정책') ?></span></a>
                        </li>
                    </ul>
                </div>

                <!-- 내용 -->
                <!-- 내용 -->
                <div class="tab-panel on">
                    <div class="terms-wrap">
                        <?=$info["policy2_pc"]?>
                    </div>
                </div>

            </div>

        </main><!-- //page-content -->
    </div><!-- //page -->
