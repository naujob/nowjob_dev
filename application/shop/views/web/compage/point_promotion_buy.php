<?php
/*
 * ===== 광고구매 화면 번호 대응표 (주석, 동작 없음) =====
 * 상품 카드 순서와 아래쪽 입력 영역 번호가 서로 다르므로 아래 표를 기준으로 본다.
 *
 * | 카드 | 상품(코드)              | 아래 영역   | 구매 팝업(id)  | 입력칸 번호 (날짜·기간·지역·포인트) | 공고선택 select     |
 * |------|-------------------------|-------------|----------------|--------------------------------------|---------------------|
 * | 1번  | 추천공고등록 (C001)     | adinfo1     | promo1Temp     | 4 (ad_startdate4, ad_duration4)       | ad_resume4          |
 * | 2번  | 점프업 4시간 (C002)     | adinfo2     | promo2Temp     | 3 (ad_startdate3, ad_duration3)       | ad_resume2          |
 * | 3번  | 점프업 8시간 (C003)     | adinfo3     | promo3Temp     | 2 (ad_startdate2, ad_duration2)       | ad_resume3          |
 * | 4번  | 지금뜨는 업체 (C004)    | adinfo4     | promo4Temp     | 1 (ad_startdate1, ad_duration1)       | 없음                |
 *
 * - 카드 클릭 시 보이는 영역은 카드의 data-info 로 정한다.
 * - 구매 전송 값은 btnBuy 핸들러에서 상품 코드(C001~C004)별로 입력칸 번호를 골라 읽는다 (sdate1~4, ad_duration1~4).
 */
?>
<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<!-- Swiper CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.css" />

<div id="content" class="page page-mypage">
  <main class="page-content">
    <div class="container">
      <?php $tab_on = "tab1"; ?>
      <?php $tab_on2 = "menu4"; ?>
      <?php $pt_mem = is_array($mem_info ?? null) ? $mem_info : []; ?>
      <?php include_once('top_line.php'); ?>
      <?php
      // 상품별 입력칸 번호·문구 (번호 대응표 참고)
      if (is_array($mem_info ?? null) && $mem_info) $pt_mem = $mem_info;
      $ab_my = (int)($pt_mem["mm_point"] ?? 0);
      $ab_plan = getPromotionPlanTable();
      $ab_recruits = is_array($recruit_list ?? null) ? $recruit_list : [];
      $ab_items = [
        ["code" => "C001", "info" => "adinfo1", "pop" => "1", "no" => "4", "rc" => "ad_resume4", "addr" => "ad_addr4", "fn" => "fMakeDuration4", "use" => "usepoint4", "name" => t('추천공고등록'), "desc" => t('채용정보 상단 추천공고란에 노출돼요.'), "badge" => "BEST", "badge_cls" => ""],
        ["code" => "C002", "info" => "adinfo2", "pop" => "2", "no" => "3", "rc" => "ad_resume2", "addr" => "ad_addr3", "fn" => "fMakeDuration3", "use" => "usepoint2", "name" => t('점프업(4시간)'), "desc" => t('4시간마다 채용정보 목록 위로 올려줘요.'), "badge" => t('추천'), "badge_cls" => "is-tag"],
        ["code" => "C003", "info" => "adinfo3", "pop" => "3", "no" => "2", "rc" => "ad_resume3", "addr" => "ad_addr2", "fn" => "fMakeDuration2", "use" => "usepoint3", "name" => t('점프업(8시간)'), "desc" => t('8시간마다 채용정보 목록 위로 올려줘요.'), "badge" => "", "badge_cls" => ""],
        ["code" => "C004", "info" => "adinfo4", "pop" => "4", "no" => "1", "rc" => "", "addr" => "", "fn" => "fMakeDuration", "use" => "usepoint1", "name" => t('지금뜨는 업체'), "desc" => t('홈 화면 지금뜨는 업체란에 노출돼요.'), "badge" => "SALE", "badge_cls" => "is-sale"],
      ];
      ?>
      <div class="tab-panel on">
        <div class="nv-point">
          <div class="pa-h"><h3><?= t('광고구매') ?></h3></div>
          <ul class="promo-list ad-prod">
            <?php foreach ($ab_items as $ab_i => $it) : ?>
              <?php $ab_rows = $ab_plan[$it["code"]] ?? []; $ab_first = reset($ab_rows); ?>
              <li>
                <div class="promo-card ad-card<?= $ab_i == 0 ? " active" : "" ?>" data-info=".<?= $it["info"] ?>">
                  <span class="top"><?php if ($it["badge"] != "") : ?><span class="ad-best <?= $it["badge_cls"] ?>"><?= $it["badge"] ?></span><?php else : ?><span></span><?php endif; ?><span class="chk"></span></span>
                  <p class="nm"><?= $it["name"] ?></p>
                  <p class="ds"><?= $it["desc"] ?></p>
                  <p class="fr"><span><?= str_replace("{N}", (string)key($ab_rows), t('{N}일부터')) ?></span><b><?= number_format((int)($ab_first["point"] ?? 0)) ?>P</b></p>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>

          <!-- 구매팝업템플릿 -->
          <div hidden>
                  <template id="promo1Temp">
                    <div class="promo-view" style="width: 380px;">
                      <div class="promo-content">
                        <h3 class="secondary-title" style="text-align: center; line-height: 32px;">
                          <font style="color:#1B9D7D;"><?= t('추천공고등록') ?></font><br><?= t('구매하시겠습니까?') ?>
                        </h3>

                        <p class="required-point" style="display:none;"><?= t('차감포인트 :') ?> <em><?= $point1["cd_val3"] ?></em>P</p>

                        <p class="desc" style="display:none;"><?= t('포인트는 500P가 차감되며,') ?><br> <?= t('지정한 등록지역, 공고, 등록시작에 7일간 추천인재로 표시됩니다.') ?></p>

                        <div class="form-wrap">
                          <form action="/">
                            <div class="form-row" style="display:none;">
                              <p class="form-label"><?= t('등록지역') ?></p>
                              <label>
                                <span class="sr-text"><?= t('등록지역 선택') ?></span>
                                <select name="pm_addr" class="form-text js-find-loc" style="text-align:right;">
                                  <option value=""><?= t('지역선택') ?></option>
                                  <?php foreach ($addr_list as $addr) : ?>
                                    <option value="<?= $addr ?>"><?= $addr ?></option>
                                  <?php endforeach; ?>
                                </select>
                              </label>
                            </div>
                            <div class="form-row" style="display:none;">
                              <p class="form-label"><?= t('등록시작일') ?></p>
                              <label>
                                <span class="sr-text"><?= t('등록시작일 선택') ?></span>
                                <input type="text" name="pm_sdate" value="" aria-required="true" required readonly class="form-text js-datepicker">
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label"><?= t('*광고지역:') ?><span id="ad_area_pop1"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label"><?= t('*광고기간:') ?><span id="ad_duration_pop1"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label"><?= t('*차감포인트:') ?><span id="ad_point_pop1"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                          </form>
                        </div>
                      </div>

                      <div class="promo-footer">
                        <button type="button" class="btn btn-secondary" style="width:50%; float:left;" onclick="var currentPopup = document.querySelector('.layer-popup.in'); if(currentPopup && typeof closePopup === 'function') { closePopup(currentPopup); }"><?= t('취소') ?></button>
                        <button type="button" data-code="C001" data-point="<?= $point1["cd_val3"] ?>" class="btnBuy btn btn-primary" style="width:50%;"><?= t('확인') ?></button>
                      </div>
                    </div>
                  </template>
                  <template id="promo2Temp">
                    <div class="promo-view" style="width: 380px;">
                      <div class="promo-content">
                        <h3 class="secondary-title" style="text-align: center; line-height: 32px;">
                          <font style="color:#1B9D7D;"><?= t('점프업(4시간)') ?></font><br><?= t('구매하시겠습니까?') ?>
                        </h3>

                        <p class="required-point" style="display:none;"><?= t('차감포인트 :') ?> <em><?= $point2["cd_val3"] ?></em>P</p>


                        <div class="form-wrap">
                          <form action="/">
                            <div class="form-row" style="display:none;">
                              <p class="form-label"><?= t('등록지역') ?></p>
                              <label>
                                <span class="sr-text"><?= t('등록지역 선택') ?></span>
                                <select name="pm_addr2" class="form-text js-find-loc" style="text-align:right;">
                                  <option value=""><?= t('지역선택') ?></option>
                                  <?php foreach ($addr_list as $addr) : ?>
                                    <option value="<?= $addr ?>"><?= $addr ?></option>
                                  <?php endforeach; ?>
                                </select>
                              </label>
                            </div>
                            <div class="form-row" style="display:none;">
                              <p class="form-label"><?= t('등록시작일') ?></p>
                              <label>
                                <span class="sr-text"><?= t('등록시작일 선택') ?></span>
                                <input type="text" name="pm_sdate" value="" aria-required="true" required readonly class="form-text js-datepicker">
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label"><?= t('*광고지역:') ?><span id="ad_area_pop2"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label"><?= t('*광고기간:') ?><span id="ad_duration_pop2"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label"><?= t('*차감포인트:') ?><span id="ad_point_pop2"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                          </form>
                        </div>
                      </div>

                      <div class="promo-footer">
                        <button type="button" class="btn btn-secondary" style="width:50%; float:left;" onclick="var currentPopup = document.querySelector('.layer-popup.in'); if(currentPopup && typeof closePopup === 'function') { closePopup(currentPopup); }"><?= t('취소') ?></button>
                        <button type="button" data-code="C002" data-point="<?= $point2["cd_val3"] ?>" class="btnBuy btn btn-primary" style="width:50%;"><?= t('확인') ?></button>
                      </div>
                    </div>
                  </template>
                  <template id="promo3Temp">
                    <div class="promo-view" style="width: 380px;">
                      <div class="promo-content">
                        <h3 class="secondary-title" style="text-align: center; line-height: 32px;">
                          <font style="color:#1B9D7D;"><?= t('점프업(8시간)') ?></font><br><?= t('구매하시겠습니까?') ?>
                        </h3>

                        <p class="required-point" style="display:none;"><?= t('차감포인트 :') ?> <em><?= $point3["cd_val3"] ?></em>P</p>


                        <div class="form-wrap">
                          <form action="/">
                            <div class="form-row" style="display:none;">
                              <p class="form-label"><?= t('등록지역') ?></p>
                              <label>
                                <span class="sr-text"><?= t('등록지역 선택') ?></span>
                                <select name="pm_addr2" class="form-text js-find-loc" style="text-align:right;">
                                  <option value=""><?= t('지역선택') ?></option>
                                  <?php foreach ($addr_list as $addr) : ?>
                                    <option value="<?= $addr ?>"><?= $addr ?></option>
                                  <?php endforeach; ?>
                                </select>
                              </label>
                            </div>
                            <div class="form-row" style="display:none;">
                              <p class="form-label"><?= t('등록시작일') ?></p>
                              <label>
                                <span class="sr-text"><?= t('등록시작일 선택') ?></span>
                                <input type="text" name="pm_sdate" value="" aria-required="true" required readonly class="form-text js-datepicker">
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label"><?= t('*광고지역:') ?><span id="ad_area_pop3"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label"><?= t('*광고기간:') ?><span id="ad_duration_pop3"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label"><?= t('*차감포인트:') ?><span id="ad_point_pop3"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                          </form>
                        </div>
                      </div>

                      <div class="promo-footer">
                        <button type="button" class="btn btn-secondary" style="width:50%; float:left;" onclick="var currentPopup = document.querySelector('.layer-popup.in'); if(currentPopup && typeof closePopup === 'function') { closePopup(currentPopup); }"><?= t('취소') ?></button>
                        <button type="button" data-code="C003" data-point="<?= $point3["cd_val3"] ?>" class="btnBuy btn btn-primary" style="width:50%;"><?= t('확인') ?></button>
                      </div>
                    </div>
                  </template>
                  <template id="promo4Temp">
                    <div class="promo-view" style="width: 380px;">
                      <div class="promo-content">
                        <h3 class="secondary-title" style="text-align: center; line-height: 32px;">
                          <font style="color:#1B9D7D;"><?= t('지금뜨는 업체') ?></font><br><?= t('구매하시겠습니까?') ?>
                        </h3>

                        <p class="required-point" style="display:none;"><?= t('차감포인트 :') ?> <em><?= $point3["cd_val3"] ?></em>P</p>


                        <div class="form-wrap">
                          <form action="/">
                            <div class="form-row" style="display:none;">
                              <p class="form-label"><?= t('등록지역') ?></p>
                              <label>
                                <span class="sr-text"><?= t('등록지역 선택') ?></span>
                                <select name="pm_addr4" class="form-text js-find-loc" style="text-align:right;">
                                  <option value=""><?= t('지역선택') ?></option>
                                  <?php foreach ($addr_list as $addr) : ?>
                                    <option value="<?= $addr ?>"><?= $addr ?></option>
                                  <?php endforeach; ?>
                                </select>
                              </label>
                            </div>
                            <div class="form-row" style="display:none;">
                              <p class="form-label"><?= t('등록시작일') ?></p>
                              <label>
                                <span class="sr-text"><?= t('등록시작일 선택') ?></span>
                                <input type="text" name="pm_sdate" value="" aria-required="true" required readonly class="form-text js-datepicker">
                              </label>

                            </div>
                            <div class="form-row" style="display:none;">
                              <p class="form-label"><?= t('*광고지역:') ?><span id="ad_area_pop4"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label"><?= t('*광고기간:') ?><span id="ad_duration_pop4"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label"><?= t('*차감포인트:') ?><span id="ad_point_pop4"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                          </form>
                        </div>
                      </div>

                      <div class="promo-footer">
                        <button type="button" class="btn btn-secondary" style="width:50%; float:left;" onclick="var currentPopup = document.querySelector('.layer-popup.in'); if(currentPopup && typeof closePopup === 'function') { closePopup(currentPopup); }"><?= t('취소') ?></button>
                        <button type="button" data-code="C004" data-point="<?= $point4["cd_val3"] ?>" class="btnBuy btn btn-primary" style="width:50%;"><?= t('확인') ?></button>
                      </div>
                    </div>
                  </template>
          </div>

            <script>
              /**
               const promotionBuyArray = [ 
                  { idx: 101 }, 
                  { idx: 102 }, 
                  { idx: 103 }, 
                  ];
               */
              
              <?php
              echo "const promotionBuyArray = [ ";
              foreach ($promotion_buy_list as $promotion_buy) {
                echo "{ idx: " . $promotion_buy['rc_idx'] . " }, ";
              }
              echo "];";
              ?>
            </script>

          <?php foreach ($ab_items as $it) : ?>
            <?php $ab_rows = $ab_plan[$it["code"]] ?? []; ?>
            <div class="<?= $it["info"] ?>" data-code="<?= $it["code"] ?>">
              <div class="ad-grid">
                <div class="ad-form">
                  <?php if ($it["rc"] != "") : ?>
                    <div class="ad-row">
                      <span><?= t('공고선택') ?></span>
                      <select id="<?= $it["rc"] ?>" onchange="fAddrSet(this.value,'<?= $it["addr"] ?>');">
                        <option value=""><?= t('공고를 선택하세요') ?></option>
                        <?php foreach ($ab_recruits as $resume) : ?>
                          <option value="<?= $resume['rc_idx'] ?>"><?= $resume['rc_name'] ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  <?php endif; ?>
                  <?php if ($it["addr"] != "") : ?>
                    <div class="ad-row">
                      <span><?= t('광고지역') ?></span>
                      <div class="ad-area">
                        <input id="<?= $it["addr"] ?>" name="<?= $it["addr"] ?>" class="ad-in" placeholder="<?= t('공고를 고르거나 지역을 검색하세요') ?>" onclick="window.openPanel(document.getElementById('changeArea'));">
                        <button type="button" id="btnTopSearch<?= $it["no"] ?>" class="btn-search" onclick="window.openPanel(document.getElementById('changeArea'));">
                          <span class="sr-text"><?= t('검색') ?></span>
                        </button>
                      </div>
                    </div>
                  <?php endif; ?>
                  <div class="ad-row">
                    <span><?= t('광고시작') ?></span>
                    <div class="ad-dt">
                      <input id="ad_startdate<?= $it["no"] ?>" name="ad_startdate<?= $it["no"] ?>" class="form-text ad-in" value="<?= date('Y-m-d') ?>" onchange="<?= $it["fn"] ?>();">
                      <select id="ad_starthour<?= $it["no"] ?>" name="ad_starthour<?= $it["no"] ?>">
                        <?php for ($h = 0; $h <= 23; $h++) : ?>
                          <option value="<?= $h ?>"><?= $h ?><?= t('시') ?></option>
                        <?php endfor; ?>
                      </select>
                      <span class="ad-min"><input id="ad_startmin<?= $it["no"] ?>" name="ad_startmin<?= $it["no"] ?>" class="ad-in" value="0"><em><?= t('분') ?></em></span>
                    </div>
                  </div>
                  <div class="ad-row is-top">
                    <span><?= t('광고기간') ?></span>
                    <div class="ad-days">
                      <span id="ad_duration_txt<?= $it["no"] ?>" hidden></span><select id="ad_duration<?= $it["no"] ?>" name="ad_duration<?= $it["no"] ?>" onchange="<?= $it["fn"] ?>();">
                        <?php foreach ($ab_rows as $ab_d => $ab_r) : ?>
                          <option value="<?= $ab_d ?>"><?= $ab_d ?><?= t('일') ?></option>
                        <?php endforeach; ?>
                      </select>
                      <?php $ab_k = 0; foreach ($ab_rows as $ab_d => $ab_r) : ?>
                        <label class="ad-card">
                          <input type="radio" name="ad_day<?= $it["no"] ?>" value="<?= $ab_d ?>" data-sel="#ad_duration<?= $it["no"] ?>"<?= $ab_k++ == 0 ? " checked" : "" ?>>
                          <span class="top"><b><?= $ab_d ?><?= t('일') ?></b><span class="chk"></span></span>
                          <em>+<?= (int)$ab_r["bonus"] ?><?= t('일') ?></em>
                          <i><?= number_format((int)$ab_r["point"]) ?>P</i>
                        </label>
                      <?php endforeach; ?>
                    </div>
                  </div>
                  <div class="ad-row is-top">
                    <span><?= t('노출위치') ?></span>
                    <div class="ad-prev">
                      <?php if ($it["code"] == "C001") : ?>
                        <div class="swiper-container">
                          <div class="swiper-wrapper">
                            <div class="swiper-slide"><img src="/resource/shop/web/img/ad_reco2.png" alt="<?= t('추천공고등록') ?>"></div>
                            <div class="swiper-slide"><img src="/resource/shop/web/img/ad_reco1.png" alt="<?= t('추천공고등록 이미지 2') ?>"></div>
                          </div>
                          <div class="swiper-pagination"></div>
                        </div>
                      <?php elseif ($it["code"] == "C004") : ?>
                        <img src="/resource/shop/web/img/ad_img_comp1.png" alt="<?= t('지금뜨는 업체') ?>">
                      <?php else : ?>
                        <img src="/resource/shop/web/img/ad_reco1_re.png" alt="<?= $it["name"] ?>">
                      <?php endif; ?>
                    </div>
                  </div>
                </div>

                <aside class="ad-sum">
                  <h4><?= t('결제 정보') ?></h4>
                  <div class="as-ad">
                    <p class="as-nm"><?= $it["name"] ?></p>
                    <p class="as-rc" data-sum="rc"><?= $it["rc"] != "" ? t('공고를 선택하세요') : t('업체 전체 노출') ?></p>
                  </div>
                  <div class="as-term">
                    <div class="as-tl">
                      <div><span><?= t('시작') ?></span><b data-sum="s">-</b><small data-sum="sh"></small></div>
                      <i></i>
                      <div class="r"><span><?= t('종료') ?></span><b data-sum="e">-</b><small data-sum="eh"></small></div>
                    </div>
                    <p class="as-days" data-sum="days"></p>
                  </div>
                  <dl>
                    <?php if ($it["addr"] != "") : ?>
                      <div><dt><?= t('광고지역') ?></dt><dd data-sum="area">-</dd></div>
                    <?php endif; ?>
                    <div><dt><?= t('보유 포인트') ?></dt><dd><?= number_format($ab_my) ?>P</dd></div>
                    <div><dt><?= t('구매 후 포인트') ?></dt><dd data-sum="after">-</dd></div>
                    <div class="tot"><dt><?= t('결제 포인트') ?></dt><dd id="<?= $it["use"] ?>">0</dd></div>
                  </dl>
                  <p class="lack"><?= t('포인트가 부족해요. 충전 후 구매할 수 있어요.') ?></p>
                  <a href="#promo<?= $it["pop"] ?>" aria-haspopup="dialog" class="ad-go js-view-promo"><?= t('구매하기') ?></a>
                  <a href="/compage/point_charge_step1" class="ad-charge"><?= t('충전하기') ?></a>
                  <p class="as-note"><?= t('광고가 시작되면 환불·취소할 수 없어요.') ?></p>
                </aside>
              </div>
            </div>
          <?php endforeach; ?>
          <p class="pa-help"><?= t('메인배너 광고건은 나우잡 고객센터 032-833-0018에 문의바랍니다.') ?></p>
        </div>
      </div>
    </div>
  </main><!-- //page-content -->
</div><!-- //page -->


<input type="hidden" name="mm_point" value="<?= $ab_my ?>" />

<script>
  $(document).ready(function() {
    // adinfo1 Swiper 초기화 - 자동넘김 활성화
    var swiper1 = new Swiper('.adinfo1 .swiper-container', {
      loop: true,
      speed: 500,
      autoplay: {
        delay: 3000, // 3초마다 자동 슬라이드
        disableOnInteraction: false, // 사용자 상호작용 후에도 자동재생 유지
        pauseOnMouseEnter: true, // 마우스 호버 시 일시정지
      },
      // 네비게이션 버튼 비활성화
      // navigation: {
      //   nextEl: '.adinfo1 .swiper-button-next',
      //   prevEl: '.adinfo1 .swiper-button-prev',
      // },
      pagination: {
        el: '.adinfo1 .swiper-pagination',
        clickable: true,
        dynamicBullets: true,
      },
      // 자동재생이 제대로 시작되도록 보장
      on: {
        init: function() {
          this.autoplay.start();
        }
      }
    });

    // 슬라이드 클릭 시 해당 슬라이드로 이동하는 기능
    $('.adinfo1 .swiper-slide').on('click', function() {
      var slideIndex = $(this).index();
      swiper1.slideTo(slideIndex);
    });

    // 상품 카드를 누르면 그 상품 입력 영역만 보이기
    $('.promo-card').on('click', function() {
      $('.promo-card').removeClass('active');
      $(this).addClass('active');
      $('.adinfo1, .adinfo2, .adinfo3, .adinfo4').hide().removeClass('show');
      $($(this).attr('data-info')).show();
    });
    $('.adinfo1').show();

    $(document).on("click", ".btnBuy", function() {
      var code = $(this).attr("data-code");
      var point = $(this).attr("data-point");
      var mm_point = $("[name=mm_point]").val();
      var sdate = "";
      var edate = "";
      var addr = $("[name=ad_addr1]").val();
      var addr2 = $("[name=ad_addr2]").val();
      var addr3 = $("[name=ad_addr3]").val();
      var addr4 = $("[name=ad_addr4]").val();

      var sdate = $("[name=ad_startdate1]").val();
      var sdate2 = $("[name=ad_startdate2]").val();
      var sdate3 = $("[name=ad_startdate3]").val();
      var sdate4 = $("[name=ad_startdate4]").val();

      var hour = document.getElementById('ad_starthour1').value;
      var minute = document.getElementById('ad_startmin1').value;
      var hour2 = document.getElementById('ad_starthour2').value;
      var minute2 = document.getElementById('ad_startmin2').value;
      var hour3 = document.getElementById('ad_starthour3').value;
      var minute3 = document.getElementById('ad_startmin3').value;
      var hour4 = document.getElementById('ad_starthour4').value;
      var minute4 = document.getElementById('ad_startmin4').value;

      // 두 자리 숫자 형식으로 변환
      var formattedHour = padNumber(hour);
      var formattedMinute = padNumber(minute);
      var formattedHour2 = padNumber(hour2);
      var formattedMinute2 = padNumber(minute2);
      var formattedHour3 = padNumber(hour3);
      var formattedMinute3 = padNumber(minute3);
      var formattedHour4 = padNumber(hour4);
      var formattedMinute4 = padNumber(minute4);

      var params = {};
      params["pm_code"] = code;
      if (code == "C001") {
        params["pm_sdate"] = sdate4 + ' ' + formattedHour4 + ':' + formattedMinute4;
        params["rc_idx"] = $('#ad_resume4').val();
        params["pm_duration"] = $('#ad_duration4 option:selected').val();
        params["pm_addr"] = addr4;
      }
      if (code == "C002") {
        params["pm_sdate"] = sdate3 + ' ' + formattedHour3 + ':' + formattedMinute3;
        params["rc_idx"] = $('#ad_resume2').val(); // 점프업(4시간)도 선택한 공고에 광고를 연결한다
        params["pm_duration"] = $('#ad_duration3 option:selected').val();
        params["pm_addr"] = addr3;
      }
      if (code == "C003") {
        params["pm_sdate"] = sdate2 + ' ' + formattedHour2 + ':' + formattedMinute2;
        params["rc_idx"] = $('#ad_resume3').val();
        params["pm_duration"] = $('#ad_duration2 option:selected').val();
        params["pm_addr"] = addr2;
      }
      if (code == "C004") {
        params["pm_sdate"] = sdate + ' ' + formattedHour + ':' + formattedMinute;
        params["rc_idx"] = "";
        params["pm_duration"] = $('#ad_duration1 option:selected').val();
        params["pm_addr"] = addr;
      }

      comAjax("/compage_proc/point_promotion", params, function(ret) {
        if (ret.code == "00") {
          location.href = "/compage/point_promotion_list"
        } else {
          commonAlert(ret.msg, function() {});
        }
      });

      return;
    });

    // 0~59분만 입력되도록
    $('[name^="ad_startmin1"], [name^="ad_startmin2"], [name^="ad_startmin3"], [name^="ad_startmin4"]').on('input', function() {
      // 숫자만 입력되도록 처리
      $(this).val($(this).val().replace(/[^0-9]/g, ''));

      // 입력된 값이 0에서 59 범위를 벗어난 경우 조정
      let value = parseInt($(this).val(), 10);
      if (!isNaN(value)) {
        if (value < 0) {
          $(this).val(0);
        } else if (value > 59) {
          $(this).val(59);
        }
      }
    });


    //위치 찾는 팝업에서 광고구매 이면, 현재위치 버튼 숨기기
    $('#btnGps').hide();
    $('#changeArea .result-wrap').css('margin-top', '30px');

  }); //ready

  // 검색 완료 선택 처리
  function selectAddrInfo(zipcode, doro, jibun, addr, x, y) {
    var params = {};
    params["ad_zipcode"] = zipcode;
    params["ad_jibun"] = jibun;
    params["ad_doro"] = doro;
    params["ad_addr"] = addr;
    params["ad_gps_x"] = x;
    params["ad_gps_y"] = y;
    console.log(addr);
    $('#ad_addr1').val(addr);
    $('#ad_addr2').val(addr);
    $('#ad_addr3').val(addr);
    $('#ad_addr4').val(addr);
    // closePanel이 body 스크롤 잠금(overflow, panel-open)까지 함께 해제함
    window.closePanel(document.getElementById('changeArea'));
  }
</script>
<?php include_once(get_base_url() . '/application/shop/views/web/_layout/addr_popup.php'); ?>

<script>
  //구매 내용 팝업
  (function() {

    //달력 제어
    function chgMonth(instance) {
      var $con = instance.calendarContainer.querySelector('.flatpickr-month'),
        month = Number(instance.currentMonth) + 1,
        year = instance.currentYear;
      $con.innerHTML = '<span class="month">' + month + '<small><?= t('월') ?></small></span><span class="year">' + year + '</span>';
    }

    // 날짜 선택용 js-datepicker 클래스 인풋에 flatpickr 달력 위젯을 초기화하고,
    // 달력 스타일 및 옵션(한국어, 포맷, 오늘 이후만 선택 등)을 세팅한 뒤,
    // 달력이 준비될 때 광고기간 계산 함수(fMakeDuration 등)를 호출해 해당 인풋과 연동되는 광고기간 등의 값을 자동 갱신해줍니다.
    function initDatepicker() {
      if (typeof flatpickr == 'undefined') return false;

      // 이미 달력이 붙은 칸(flatpickr-input)은 건너뛴다. 팝업을 열 때마다 다시 초기화하면
      // defaultDate(오늘)로 선택값이 덮여 광고시작일이 오늘로 전송되는 문제가 생긴다.
      flatpickr('.js-datepicker:not(.flatpickr-input)', {
        locale: 'ko',
        dateFormat: 'Y-m-d',
        ariaDateFormat: 'Y-m-d',
        altFormat: 'Y.m.d',
        altInput: true,
        position: 'auto right',
        nextArrow: '<span class="sr-text"><?= t('다음') ?></span>',
        prevArrow: '<span class="sr-text"><?= t('이전') ?></span>',
        disableMobile: true,
        position: 'above center',
        defaultDate: new Date(),
        minDate: 'today', // 오늘 날짜 이전은 선택할 수 없도록 설정
        onMonthChange: function(selectedDates, dateStr, instance) {
          chgMonth(instance);
        },
        onDayCreate: function(dObj, dStr, fp, dayElem) {
          var day = new Date(dayElem.getAttribute('aria-label')).getDay();
          if (day == 0) {
            dayElem.classList.add('sun');
          } else if (day == 6) {
            dayElem.classList.add('sat');
          }
        },
        onReady: function() {
          chgMonth(this);
          fMakeDuration();
          fMakeDuration2();
          fMakeDuration3();
          fMakeDuration4();
        }
      });
    }

    //프로모 구매 안내 팝업
    window.addEventListener('DOMContentLoaded', function(e) {
      var viewBtns = document.querySelectorAll('.js-view-promo');

      if (!viewBtns) return;

      initDatepicker();

      viewBtns.forEach(function(btn) {

        btn.addEventListener('click', function(e) {
          e.preventDefault();

          var id = e.target.getAttribute('href');
          var content = document.querySelector(id + 'Temp') ? document.querySelector(id + 'Temp').innerHTML : '';
          console.log(content);

          var adNo = id.replace('#promo', '');
          // adNo에 따라 실제 사용하는 요소 번호 결정 (adbox3 교체로 인한 매핑)
          var actualNo = adNo;
          var actualAddrNo = adNo; // 광고지역용 요소 번호
          var actualDateTimeNo = adNo; // 시간/분/기간용 요소 번호
          if (adNo == '1') {
            actualNo = '4'; // 추천공고등록은 4번 요소 사용
            actualAddrNo = '4';
            actualDateTimeNo = '4';
          } else if (adNo == '2') {
            actualNo = '3'; // 점프업(4시간)은 3번 요소 사용
            actualAddrNo = '3';
            actualDateTimeNo = '3';
          } else if (adNo == '3') {
            actualNo = '3'; // 점프업(8시간)은 공고선택만 3번 요소 사용
            actualAddrNo = '2'; // 점프업(8시간)은 광고지역은 2번 요소 사용
            actualDateTimeNo = '2'; // 점프업(8시간)은 시간/분/기간은 2번 요소 사용
          } else if (adNo == '4') {
            actualNo = '1'; // 지금뜨는 업체는 1번 요소 사용
            actualAddrNo = '1';
            actualDateTimeNo = '1';
          }
          content = content.replace('<span id="ad_area_pop' + adNo + '"></span>', ' <span id="ad_area_pop' + adNo + '">' + $('#ad_addr' + actualAddrNo).val() + '</span>');

          // 결제 기간·포인트는 가격표(PROMO_PLAN)에서 읽는다 (adNo 1~4 = C001~C004, 기간 선택 요소는 actualDateTimeNo)
          var durationVal = $('#ad_duration' + actualDateTimeNo + ' option:selected').val();
          var plan = PROMO_PLAN['C00' + adNo] ? PROMO_PLAN['C00' + adNo][durationVal] : null;
          var point = plan ? plan.point : 0;
          var pointTxt = fPointText(point);
          if (plan) {
            content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + actualDateTimeNo).html() + '<br><span style="margin-left:73px;">' + durationVal + window.t('기간(일)') + ' ' + window.t('결제') + '(+' + plan.bonus + window.t('기간(일)') + ')</span>' + '</span>');
          }
          content = content.replace('<span id="ad_point_pop' + adNo + '"></span>', ' <span id="ad_point_pop' + adNo + '">' + pointTxt + 'P</span>');

          // adNo가 '2'인 경우(점프업 4시간)는 공고 선택 기능을 사용하지 않으므로 체크 건너뛰기
          // adNo가 '4'인 경우(지금뜨는 업체)도 공고 선택 기능이 주석처리되어 있으므로 체크 건너뛰기
          if (adNo !== '4') {
            // adNo가 '2'(점프업 4시간)는 ad_resume2, '3'(점프업 8시간)은 adinfo3 내부의 ad_resume3를 사용
            var resumeSelector = adNo == '2' ? '#ad_resume2' : (adNo == '3' ? '.adinfo3 #ad_resume3' : '#ad_resume' + actualNo);
            if ($(resumeSelector).val() == '' || $(resumeSelector).val() == null) {
              commonAlert("광고하실 채용공고를 선택하세요", function() {});
              return;
            }

            var addrIdx = $(resumeSelector).val();
            const matchingPromotionBuyItem = promotionBuyArray.find(item => item.idx === parseInt(addrIdx));
            var rtnPromotionBuyItem = matchingPromotionBuyItem ? true : false;
            if (rtnPromotionBuyItem) {
              commonAlert("해당공고는 이미 유료광고를 구매한 상태입니다", function() {});
              return false;
            }
          }

          // 지금뜨는 업체(adNo=4)만 광고지역 입력이 없음
          // 점프업(4시간, adNo=2)과 점프업(8시간, adNo=3)은 광고지역 선택이 필요함
          if (adNo !== '4') {
            if ($('#ad_addr' + actualAddrNo + '').val() == '') {
              commonAlert("광고하실 지역을 선택하세요", function() {});
              return;
            }
          }

          var hour = document.getElementById('ad_starthour' + actualDateTimeNo + '').value;
          var minute = document.getElementById('ad_startmin' + actualDateTimeNo + '').value;

          // 두 자리 숫자 형식으로 변환
          var formattedHour = padNumber(hour);
          var formattedMinute = padNumber(minute);
          if (formattedHour < 0 || formattedHour > 23) {
            commonAlert("광고시작 시간을 0~23시로 선택해주세요", function() {});
            return;
          }
          if (formattedMinute < 0 || formattedMinute > 59) {
            commonAlert("광고시작 시간을 0~59분으로 입력해주세요", function() {});
            return;
          }

          var mm_point = $("[name=mm_point]").val();
          if (parseInt(point) > parseInt(mm_point)) {
            commonAlert("보유하신 포인트가 부족합니다. 보유포인트 : " + mm_point.format(), function() {});
            return;
          }


          if (!id) return;

          openPopup('modal', {
            id: id + 'Dialog',
            title: '광고구매',
            content: content,
          });

          //달력 생성
          if (content.indexOf('js-datepicker') > -1) {
            initDatepicker();
          }

          //커스텀 목록 박스 생성
          if (content.indexOf('form-selectbox') > -1) {
            initSelectbox(document.querySelector('.layer-popup.in .form-selectbox'));
          }

          //팝업내 추가 스크립트 생성
          if (content.indexOf('script') > -1) {
            var currentEl = document.querySelector('.layer-popup.in script');
            var newEl = document.createElement('SCRIPT');

            newEl.innerHTML = currentEl.innerHTML;
            currentEl.remove();
            document.querySelector('.layer-popup.in').appendChild(newEl);
          }
        });
      });
    });

  }());

  // 업체 광고 가격표 (서버 data_helper::getPromotionPlanTable과 같은 값 — 화면에 숫자를 따로 적지 않는다)
  var PROMO_PLAN = <?= json_encode(getPromotionPlanTable()) ?>;

  // 포인트 천 단위 콤마
  function fPointText(point) {
    return String(point).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }

  // 광고기간 표시 + 결제포인트 갱신
  // no: 화면 요소 번호(ad_startdate{no}, ad_duration{no}), code: 상품코드, pointId: 결제포인트 요소 id
  function fMakeDurationBy(no, code, pointId) {
    var startDate = document.getElementById('ad_startdate' + no).value;
    var plan = PROMO_PLAN[code][document.getElementById('ad_duration' + no).value];
    if (!plan) {
      return;
    }
    $('#' + pointId).html('-' + fPointText(plan.point) + 'p');

    // 실제 노출일(보너스 포함)만큼 더한 종료일
    var date = new Date(startDate);
    date.setDate(date.getDate() + (plan.days - 1));
    var endDate = date.toISOString().split('T')[0];

    document.getElementById('ad_duration_txt' + no).innerHTML = startDate + " " + window.t(" 부터 ").trim() + " " + endDate + " " + window.t(" 까지 ").trim();
  }

  // 지금뜨는 업체: 1번 요소
  function fMakeDuration() {
    fMakeDurationBy('1', 'C004', 'usepoint1');
  }

  // 점프업(8시간): 2번 요소, 결제포인트는 usepoint3
  function fMakeDuration2() {
    fMakeDurationBy('2', 'C003', 'usepoint3');
  }

  // 점프업(4시간): 3번 요소, 결제포인트는 usepoint2
  function fMakeDuration3() {
    fMakeDurationBy('3', 'C002', 'usepoint2');
  }

  // 추천공고등록: 4번 요소
  function fMakeDuration4() {
    fMakeDurationBy('4', 'C001', 'usepoint4');
  }

  function padNumber(num) {
    return num.toString().padStart(2, '0');
  }
</script>
<script>
  <?php
  echo "const recruitAddrArray = [ ";
  foreach ($recruit_list as $resume) {
    echo "{ idx: " . $resume['rc_idx'] . ", ad_addr: \"" . $resume['ad_addr'] . "\" }, ";
  }
  echo "];";
  ?>

  function fAddrSet(addrIdx, gbn) {

    const matchingPromotionBuyItem = promotionBuyArray.find(item => item.idx === parseInt(addrIdx));
    var rtnPromotionBuyItem = matchingPromotionBuyItem ? true : false;
    if (rtnPromotionBuyItem) {
      commonAlert("해당공고는 이미 유료광고를 구매한 상태입니다", function() {});
      return false;
    }

    const matchingItem = recruitAddrArray.find(item => item.idx === parseInt(addrIdx));
    const rawAddr = matchingItem && matchingItem.ad_addr ? matchingItem.ad_addr : "";

    // 주소를 fRemoveBigAdrJS로 축약한 뒤 입력 (add.js 로직 재사용)
    let formattedAddr = rawAddr;
    if (typeof fRemoveBigAdrJS === "function") {
      formattedAddr = fRemoveBigAdrJS(rawAddr);
    }

    $('#' + gbn).val(formattedAddr);
  }

  function fPromoteBuyAlready(gbn) {

    var addrIdx = $('#ad_resume' + gbn).val();
    const matchingPromotionBuyItem = promotionBuyArray.find(item => item.idx === parseInt(addrIdx));
    var rtnPromotionBuyItem = matchingPromotionBuyItem ? true : false;
    if (rtnPromotionBuyItem) {
      alert('해당공고는 이미 유료광고를 구매한 상태입니다');
      return false;
    }
    return true;

  }
</script>

<!-- Swiper JS -->
<script src="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.js"></script>

<script>
  // 결제 정보 상자·기간 카드를 기존 입력칸 값과 맞추기
  (function() {
    var AB_MY = <?= (int)$ab_my ?>;
    var AB_PLAN = <?= json_encode($ab_plan) ?>;
    var AB_ITEMS = <?= json_encode(array_map(function ($it) { return ["code" => $it["code"], "info" => $it["info"], "no" => $it["no"], "rc" => $it["rc"], "addr" => $it["addr"], "fn" => $it["fn"], "use" => $it["use"]]; }, $ab_items)) ?>;
    var AB_WEEK = [t('일요일'), t('월요일'), t('화요일'), t('수요일'), t('목요일'), t('금요일'), t('토요일')];

    function abNum(n) { return Number(n || 0).toLocaleString('ko-KR'); }
    function abPad(n) { return ('0' + n).slice(-2); }
    function abYmd(d) { return String(d.getFullYear()).slice(2) + '.' + abPad(d.getMonth() + 1) + '.' + abPad(d.getDate()); }
    function abHm(d) { return AB_WEEK[d.getDay()] + ' ' + d.getHours() + ':' + abPad(d.getMinutes()); }

    function abPaint(c) {
      var $b = $('.' + c.info), dur = $('#ad_duration' + c.no).val();
      var plan = (AB_PLAN[c.code] || {})[dur];
      if (!plan) return;
      $b.find('.ad-days input[value="' + dur + '"]').prop('checked', true);
      $('#' + c.use).text(abNum(plan.point) + 'P');
      if (c.rc) $b.find('[data-sum=rc]').text($('#' + c.rc).val() ? $('#' + c.rc + ' option:selected').text() : t('공고를 선택하세요'));
      if (c.addr) $b.find('[data-sum=area]').text($('#' + c.addr).val() || '-');
      var p = String($('#ad_startdate' + c.no).val() || '').split('-');
      var s = new Date(+p[0], (+p[1] || 1) - 1, +p[2] || 1, parseInt($('#ad_starthour' + c.no).val(), 10) || 0, parseInt($('#ad_startmin' + c.no).val(), 10) || 0);
      if (p.length == 3 && !isNaN(s.getTime())) {
        var e = new Date(s.getTime() + plan.days * 864e5 - 1000);
        $b.find('[data-sum=s]').text(abYmd(s));
        $b.find('[data-sum=sh]').text(abHm(s));
        $b.find('[data-sum=e]').text(abYmd(e));
        $b.find('[data-sum=eh]').text(abHm(e));
      }
      $b.find('[data-sum=days]').html(t('기본') + ' ' + dur + t('일') + ' <em>+ ' + plan.bonus + t('일 더') + '</em> = ' + t('총') + ' <b>' + plan.days + t('일') + '</b> ' + t('노출'));
      var left = AB_MY - plan.point;
      $b.find('[data-sum=after]').text(left < 0 ? '-' : abNum(left) + 'P');
      $b.find('.ad-sum').toggleClass('is-lack', left < 0);
    }
    function abPaintAll() { AB_ITEMS.forEach(abPaint); }

    // 기간 계산 함수가 돌 때마다 결제 정보도 다시 그림
    AB_ITEMS.forEach(function(c) {
      var orig = window[c.fn];
      if (typeof orig !== 'function') return;
      window[c.fn] = function() {
        var r = orig.apply(this, arguments);
        abPaint(c);
        return r;
      };
    });
    ['selectAddrInfo', 'fAddrSet'].forEach(function(name) {
      var orig = window[name];
      if (typeof orig !== 'function') return;
      window[name] = function() {
        var r = orig.apply(this, arguments);
        abPaintAll();
        return r;
      };
    });

    $(function() {
      $('.nv-point .ad-days input[type=radio]').on('change', function() {
        $($(this).attr('data-sel')).val(this.value).trigger('change');
      });
      $('.nv-point .ad-form select, .nv-point .ad-form input:not([type=radio])').on('change input', abPaintAll);
      abPaintAll();
    });
  })();
</script>
<?= getCashJs(RES_PATH . "/js/nv_adpick.js") ?>
<script>
  // 광고구매 입력 부품 연결: 달력·시간표·공고 목록·지역 3단 (점프업 지역은 공고 지역으로 잠금)
  $(function() {
    var ITEMS = <?= json_encode(array_map(function ($it) { return ["code" => $it["code"], "no" => $it["no"], "rc" => $it["rc"], "addr" => $it["addr"]]; }, $ab_items)) ?>;
    var RC_ADDR = {};
    (typeof recruitAddrArray !== 'undefined' ? recruitAddrArray : []).forEach(function(r) {
      RC_ADDR[r.idx] = typeof fRemoveBigAdrJS === 'function' ? fRemoveBigAdrJS(r.ad_addr) : r.ad_addr;
    });
    ITEMS.forEach(function(it) {
      var dt = document.getElementById('ad_startdate' + it.no), hr = document.getElementById('ad_starthour' + it.no);
      if (dt) NvAdPick.date(dt);
      if (hr) NvAdPick.hour(hr);
      var sel = it.rc ? document.getElementById(it.rc) : null;
      if (sel) NvAdPick.select(sel, {
        head: function(n) { return t('내 채용공고') + ' ' + n + t('개'); },
        sub: function(v) { return RC_ADDR[v] || ''; },
        empty: t('등록한 채용공고가 없어요.')
      });
      var inp = it.addr ? document.getElementById(it.addr) : null;
      if (!inp) { $(dt).trigger('change'); return; }
      var reco = it.code === 'C001', pick = NvAdPick.area(inp);
      var note = document.createElement('p');
      note.className = 'ad-note';
      inp.closest('.nv-dd').after(note);
      function paintNote() {
        var def = inp.getAttribute('data-def') || '';
        if (!reco) note.innerHTML = def ? t('점프업은 올린 공고 그대로 올라가서 공고 지역으로 정해져요.') : t('공고를 고르면 공고 지역으로 정해져요.');
        else if (!inp.value || inp.value === def) note.innerHTML = t('추천공고 지역을 선택할 수 있어요.');
        else note.innerHTML = '<b>' + $('<i>').text(inp.value).html() + '</b> ' + t('채용정보 상단 추천공고에 보여요.');
      }
      pick.lock(!reco);
      if (sel) sel.addEventListener('change', function() {
        pick.setDefault(RC_ADDR[sel.value] || '');
        if (!reco || !inp.value) inp.value = RC_ADDR[sel.value] || '';
        $(inp).trigger('change');
      });
      inp.addEventListener('change', paintNote);
      paintNote();
      $(dt).trigger('change');
    });
  });
</script>
