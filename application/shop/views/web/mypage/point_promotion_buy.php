<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<div id="content" class="page page-mypage">
  <main class="page-content">
    <div class="container">
      <?php $tab_on = "tab1"; ?>
      <?php $tab_on2 = "menu4"; ?>
      <?php $pt_mem = is_array($mem_info ?? null) ? $mem_info : []; ?>
      <?php include_once(get_base_url() . '/application/shop/views/web/mypage/top_line.php'); ?>
      <?php
      // 상품별 입력칸 번호·문구와 기간별 포인트 (아래 fMakeDuration 계열과 같은 값)
      if (is_array($mem_info ?? null) && $mem_info) $pt_mem = $mem_info;
      $ab_my = (int)($pt_mem["mm_point"] ?? 0);
      $ab_days = [2 => 1, 5 => 2, 10 => 5, 20 => 10, 30 => 15];
      $ab_points = [
        "M001" => [2 => 2000, 5 => 5000, 10 => 10000, 20 => 20000, 30 => 30000],
        "M002" => [2 => 1000, 5 => 2500, 10 => 5000, 20 => 10000, 30 => 15000],
        "M003" => [2 => 800, 5 => 2000, 10 => 4000, 20 => 8000, 30 => 12000],
      ];
      $ab_plan = [];
      foreach ($ab_points as $ab_code => $ab_list) {
        foreach ($ab_list as $ab_d => $ab_pt) {
          $ab_plan[$ab_code][$ab_d] = ["days" => $ab_d + $ab_days[$ab_d], "point" => $ab_pt, "bonus" => $ab_days[$ab_d]];
        }
      }
      $ab_resumes = is_array($resume_list ?? null) ? $resume_list : [];
      $ab_items = [
        ["code" => "M001", "badge" => "BEST", "badge_cls" => "", "info" => "adinfo1", "no" => "1", "rc" => "ad_resume1", "addr" => "", "fn" => "fMakeDuration", "use" => "usepoint1", "name" => t('추천인재등록'), "desc" => t('인재정보 상단 추천인재란에 노출돼요.'), "img" => "ad_img1.png"],
        ["code" => "M002", "badge" => t('추천'), "badge_cls" => "is-tag", "info" => "adinfo2", "no" => "2", "rc" => "ad_resume2", "addr" => "", "fn" => "fMakeDuration2", "use" => "usepoint2", "name" => t('점프업(4시간)'), "desc" => t('4시간마다 인재정보 목록 위로 올려줘요.'), "img" => "ad_img2.png"],
        ["code" => "M003", "badge" => "", "badge_cls" => "", "info" => "adinfo3", "no" => "3", "rc" => "ad_resume3", "addr" => "", "fn" => "fMakeDuration3", "use" => "usepoint3", "name" => t('점프업(8시간)'), "desc" => t('8시간마다 인재정보 목록 위로 올려줘요.'), "img" => "ad_img2.png"],
      ];
      ?>
      <div class="tab-panel on">
        <div class="nv-point">
          <div class="pa-h"><h3><?= t('광고구매') ?></h3></div>
          <ul class="promo-list ad-prod is-3">
            <?php foreach ($ab_items as $ab_i => $it) : ?>
              <?php $ab_rows = $ab_plan[$it["code"]]; $ab_first = reset($ab_rows); ?>
              <li>
                <div class="promo-card ad-card<?= $ab_i == 0 ? " active" : "" ?>" data-info=".<?= $it["info"] ?>">
                  <span class="top"><?php if ($it["badge"] != "") : ?><span class="ad-best <?= $it["badge_cls"] ?>"><?= $it["badge"] ?></span><?php else : ?><span></span><?php endif; ?><span class="chk"></span></span>
                  <p class="nm"><?= $it["name"] ?></p>
                  <p class="ds"><?= $it["desc"] ?></p>
                  <p class="fr"><span><?= str_replace("{N}", (string)key($ab_rows), t('{N}일부터')) ?></span><b><?= number_format((int)$ab_first["point"]) ?>P</b></p>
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
                          <font style="color:#1B9D7D;"><?= t('추천인재등록') ?></font>을 <br><?= t('구매하시겠습니까?') ?>
                        </h3>

                        <p class="required-point" style="display:none;"><?= t('차감포인트') ?> : <em><?= $point1["cd_val3"] ?></em>P</p>

                        <p class="desc" style="display:none;"><?= t('포인트는 500P가 차감되며,') ?><br><?= t(' 지정한 등록지역, 공고, 등록시작에 7일간 추천인재로 표시됩니다.') ?></p>

                        <div class="form-wrap">
                          <form action="/">
                            <div class="form-row" style="display:none;">
                              <p class="form-label"><?= t('등록지역') ?></p>
                              <label>
                                <span class="sr-text"><?= t('등록지역 선택') ?></span>
                                <select name="pm_addr" class="form-text js-find-loc" style="text-align:right;">
                                  <option value="">지역선택</option>
                                  <?php foreach ($addr_list as $addr) : ?>
                                    <option value="<?= $addr["ad_addr"] ?>"><?= $addr["ad_addr"] ?></option>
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
                              <p class="form-label">*<?= t('광고지역') ?>:<span id="ad_area_pop"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label">*<?= t('광고기간') ?>:<span id="ad_duration_pop1"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label">*<?= t('차감포인트') ?>:<span id="ad_point_pop1"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                          </form>
                        </div>
                      </div>

                      <div class="promo-footer">
                        <button type="button" class="btn btn-secondary" style="width:50%; float:left;" onclick="$('.btn-close-popup').click();"><?= t('취소') ?></button>
                        <button type="button" data-code="M001" data-point="<?= $point1["cd_val3"] ?>" class="btnBuy btn btn-primary" style="width:50%;"><?= t('확인') ?></button>
                      </div>
                    </div>
                  </template>
                  <template id="promo2Temp">
                    <div class="promo-view" style="width: 380px;">
                      <div class="promo-content">
                        <h3 class="secondary-title" style="text-align: center; line-height: 32px;">
                          <font style="color:#1B9D7D;"><?= t('점프업(4시간)') ?></font>을 <br><?= t('구매하시겠습니까?') ?>
                        </h3>

                        <p class="required-point" style="display:none;"><?= t('차감포인트') ?> : <em><?= $point2["cd_val3"] ?></em>P</p>


                        <div class="form-wrap">
                          <form action="/">
                            <div class="form-row" style="display:none;">
                              <p class="form-label"><?= t('등록지역') ?></p>
                              <label>
                                <span class="sr-text"><?= t('등록지역 선택') ?></span>
                                <select name="pm_addr2" class="form-text js-find-loc" style="text-align:right;">
                                  <option value="">지역선택</option>
                                  <?php foreach ($addr_list as $addr) : ?>
                                    <option value="<?= $addr["ad_addr"] ?>"><?= $addr["ad_addr"] ?></option>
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
                              <p class="form-label">*<?= t('광고지역') ?>:<span id="ad_area_pop2"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label">*<?= t('광고기간') ?>:<span id="ad_duration_pop2"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label">*<?= t('차감포인트') ?>:<span id="ad_point_pop2"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                          </form>
                        </div>
                      </div>

                      <div class="promo-footer">
                        <button type="button" class="btn btn-secondary" style="width:50%; float:left;" onclick="$('.btn-close-popup').click();"><?= t('취소') ?></button>
                        <button type="button" data-code="M002" data-point="<?= $point2["cd_val3"] ?>" class="btnBuy btn btn-primary" style="width:50%;"><?= t('확인') ?></button>
                      </div>
                    </div>
                  </template>
                  <template id="promo3Temp">
                    <div class="promo-view" style="width: 380px;">
                      <div class="promo-content">
                        <h3 class="secondary-title" style="text-align: center; line-height: 32px;">
                          <font style="color:#1B9D7D;"><?= t('점프업(8시간)') ?></font>을 <br><?= t('구매하시겠습니까?') ?>
                        </h3>

                        <p class="required-point" style="display:none;"><?= t('차감포인트') ?> : <em><?= $point3["cd_val3"] ?></em>P</p>


                        <div class="form-wrap">
                          <form action="/">
                            <div class="form-row" style="display:none;">
                              <p class="form-label"><?= t('등록지역') ?></p>
                              <label>
                                <span class="sr-text"><?= t('등록지역 선택') ?></span>
                                <select name="pm_addr2" class="form-text js-find-loc" style="text-align:right;">
                                  <option value="">지역선택</option>
                                  <?php foreach ($addr_list as $addr) : ?>
                                    <option value="<?= $addr["ad_addr"] ?>"><?= $addr["ad_addr"] ?></option>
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
                              <p class="form-label">*<?= t('광고지역') ?>:<span id="ad_area_pop3"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label">*<?= t('광고기간') ?>:<span id="ad_duration_pop3"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                            <div class="form-row">
                              <p class="form-label">*<?= t('차감포인트') ?>:<span id="ad_point_pop3"></span></p>
                              <label>
                                <span class="sr-text"></span>
                              </label>

                            </div>
                          </form>
                        </div>
                      </div>

                      <div class="promo-footer">
                        <button type="button" class="btn btn-secondary" style="width:50%; float:left;" onclick="$('.btn-close-popup').click();"><?= t('취소') ?></button>
                        <button type="button" data-code="M003" data-point="<?= $point3["cd_val3"] ?>" class="btnBuy btn btn-primary" style="width:50%;"><?= t('확인') ?></button>
                      </div>
                    </div>
                  </template>
          </div>

          <?php foreach ($ab_items as $it) : ?>
            <?php $ab_rows = $ab_plan[$it["code"]]; ?>
            <div class="<?= $it["info"] ?>" data-code="<?= $it["code"] ?>">
              <div class="ad-grid">
                <div class="ad-form">
                  <div class="ad-row">
                    <span><?= t('이력서 선택') ?></span>
                    <select id="<?= $it["rc"] ?>">
                      <?php foreach ($ab_resumes as $resume) : ?>
                        <option value="<?= $resume['ru_idx'] ?>"><?= $resume['ru_name'] ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="ad-row is-hide">
                    <span><?= t('광고지역') ?></span>
                    <div class="ad-area">
                      <input id="ad_addr<?= $it["no"] ?>" name="ad_addr<?= $it["no"] ?>" class="ad-in" onclick="$('#changeArea').addClass('on');">
                      <button type="button" id="btnTopSearch<?= $it["no"] ?>" class="btn-search" onclick="$('#changeArea').addClass('on');"></button>
                    </div>
                  </div>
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
                    <div class="ad-days is-5">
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
                    <div class="ad-prev" data-code="<?= $it["code"] ?>"></div>
                  </div>
                </div>

                <aside class="ad-sum">
                  <h4><?= t('결제 정보') ?></h4>
                  <div class="as-ad">
                    <p class="as-nm"><?= $it["name"] ?></p>
                    <p class="as-rc" data-sum="rc"><?= t('이력서를 선택하세요') ?></p>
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
                    <div><dt><?= t('보유 포인트') ?></dt><dd><?= number_format($ab_my) ?>P</dd></div>
                    <div><dt><?= t('구매 후 포인트') ?></dt><dd data-sum="after">-</dd></div>
                    <div class="tot"><dt><?= t('결제 포인트') ?></dt><dd id="<?= $it["use"] ?>">0</dd></div>
                  </dl>
                  <p class="lack"><?= t('포인트가 부족해요. 충전 후 구매할 수 있어요.') ?></p>
                  <a href="#promo<?= $it["no"] ?>" aria-haspopup="dialog" class="ad-go js-view-promo"><?= t('구매하기') ?></a>
                  <a href="/mypage/point_charge_step1" class="ad-charge"><?= t('충전하기') ?></a>
                  <p class="as-note"><?= t('광고가 시작되면 환불·취소할 수 없어요.') ?></p>
                </aside>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </main><!-- //page-content -->
</div><!-- //page -->


<input type="hidden" name="mm_point" value="<?= $ab_my ?>" />

<script>
  $(document).ready(function() {
    $(document).on("click", ".btnBuy", function() {
      var code = $(this).attr("data-code");
      var point = $(this).attr("data-point");
      var mm_point = $("[name=mm_point]").val();
      var sdate = "";
      var edate = "";
      var addr = $("[name=ad_addr1]").val();
      var addr2 = $("[name=ad_addr2]").val();
      var addr3 = $("[name=ad_addr3]").val();

      var sdate = $("[name=ad_startdate1]").val();
      var sdate2 = $("[name=ad_startdate2]").val();
      var sdate3 = $("[name=ad_startdate3]").val();

      var hour = document.getElementById('ad_starthour1').value;
      var minute = document.getElementById('ad_startmin1').value;
      var hour2 = document.getElementById('ad_starthour2').value;
      var minute2 = document.getElementById('ad_startmin2').value;
      var hour3 = document.getElementById('ad_starthour3').value;
      var minute3 = document.getElementById('ad_startmin3').value;

      // 두 자리 숫자 형식으로 변환
      var formattedHour = padNumber(hour);
      var formattedMinute = padNumber(minute);
      var formattedHour2 = padNumber(hour2);
      var formattedMinute2 = padNumber(minute2);
      var formattedHour3 = padNumber(hour3);
      var formattedMinute3 = padNumber(minute3);

      var params = {};
      params["pm_code"] = code;
      if (code == "M001") {
        params["pm_sdate"] = sdate + ' ' + formattedHour + ':' + formattedMinute;
        params["pm_resume"] = $('#ad_resume1').val();
        params["pm_duration"] = $('#ad_duration1 option:selected').val();
        params["pm_addr"] = addr;
      }
      if (code == "M002") {
        params["pm_sdate"] = sdate2 + ' ' + formattedHour2 + ':' + formattedMinute2;
        params["pm_resume"] = $('#ad_resume2').val();
        params["pm_duration"] = $('#ad_duration2 option:selected').val();
        params["pm_addr"] = addr2;
      }
      if (code == "M003") {
        params["pm_sdate"] = sdate3 + ' ' + formattedHour3 + ':' + formattedMinute3;
        params["pm_resume"] = $('#ad_resume3').val();
        params["pm_duration"] = $('#ad_duration3 option:selected').val();
        params["pm_addr"] = addr3;
      }

      comAjax("/mypage_proc/point_promotion", params, function(ret) {
        if (ret.code == "00") {
          location.href = "/mypage/point_promotion_list"
        } else {
          commonAlert(ret.msg, function() {});
        }
      });

      return;
      /*
		if(parseInt(point) > parseInt(mm_point)){
			commonAlert("보유하신 포인트가 부족합니다. 보유포인트 : " + mm_point.format(),function(){});
			return;
		}

    if(code=="M001"){
        	sdate = $("[name=pm_sdate]").val();
    			edate = getDateAdd(sdate,6,'d');

        	if($("[name=pm_addr]").val()==""){
        		commonAlert("등록지역을 선택해주세요.",function(){
        			$("[name=pm_addr]").focus();
        		});
        		return;
        	}

        	if($("[name=pm_sdate]").val()==""){
        		commonAlert("등록 시작일을 선택해주세요.",function(){
        			$("[name=pm_sdate]").focus();
        		});
        		return;
        	}

        	confirm_txt = '<p><span>“'+addr+'”</span> <em>추천인재</em>로<br> 등록하시겠습니까?</p>'+
            '<ul class="dot-list">'+
            '<li>등록기간 : <span>'+sdate+' ~ '+edate+'(7일간)</span></li>'+
            '<li>차감포인트 : <span>'+point.format()+'P</span></li>'+
            '<li>등록지역 : <span>'+addr+'</span></li>'+
            '</ul>';
    	}else if(code=="M002"){
    		sdate = getToday("y-m-d");
			edate = getDateAdd(sdate,1,'d');
    		confirm_txt = '<p><span>점프업</span><br> 등록하시겠습니까?</p>'+
            '<ul class="dot-list">'+
            '<li>등록기간 : <span>'+sdate+' ~ '+edate+'(1일간)</span></li>'+
            '<li>차감포인트 : <span>'+point.format()+'P</span></li>'+
            '</ul>';
    	}

        openPopup('confirm', {
            content: confirm_txt,
            secondCallback: function () {
                var params = {};
		        params["pm_code"] = code;
		        params["pm_sdate"] = sdate;
		        params["pm_addr"] = addr;

		        comAjax("/mypage_proc/point_promotion",params,function(ret){
		            if(ret.code=="00"){
		                location.href="/mypage/point_promotion_list"
		            }else{
		            	commonAlert(ret.msg,function(){});
		            }
		        });
            }
        });
    */
    });

    // 이력서를 선택하면 해당 이력서의 주소(st_address)를 광고지역(ad_addrN)에 자동으로 채움
    function fSetResumeAddr(adNo) {
      var ru_idx = $('#ad_resume' + adNo).val();
      if (!ru_idx) return;

      comAjax("/mypage_proc/get_resume_addr", {
        ru_idx: ru_idx
      }, function(ret) {
        $('#ad_addr' + adNo).val(ret.code == "00" ? ret.data.addr : '');
      });
    }

    [1, 2, 3].forEach(function(n) {
      $('#ad_resume' + n).on('change', function() {
        fSetResumeAddr(n);
      });
      // 페이지 로드 시 기본 선택된 이력서의 주소도 채움
      fSetResumeAddr(n);
    });

    // 0~59분만 입력되도록
    $('[name^="ad_startmin1"], [name^="ad_startmin2"], [name^="ad_startmin3"]').on('input', function() {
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
    $('#changeArea').removeClass('on');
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
      $con.innerHTML = '<span class="month">' + month + '<small>' + t('월') + '</small></span><span class="year">' + year + '</span>';
    }

    function initDatepicker() {
      if (typeof flatpickr == 'undefined') return false;

      flatpickr('.js-datepicker', {
        locale: 'ko',
        dateFormat: 'Y-m-d',
        ariaDateFormat: 'Y-m-d',
        altFormat: 'Y.m.d',
        altInput: true,
        position: 'auto right',
        nextArrow: '<span class="sr-text">' + t('다음') + '</span>',
        prevArrow: '<span class="sr-text">' + t('이전') + '</span>',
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
          content = content.replace('<span id="ad_area_pop' + adNo + '"></span>', ' <span id="ad_area_pop' + adNo + '">' + $('#ad_addr' + adNo).val() + '</span>');

          var point = 0;
          var pointTxt = 0;
          if (adNo == '1') {
            if ($('#ad_duration1 option:selected').val() == '2') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('2일 결제(+1일)') + '</span>' + '</span>');
              point = 2000;
              pointTxt = '2,000';
            } else if ($('#ad_duration1 option:selected').val() == '5') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('5일 결제(+2일)') + '</span>' + '</span>');
              point = 5000;
              pointTxt = '5,000';
            } else if ($('#ad_duration1 option:selected').val() == '10') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('10일 결제(+5일)') + '</span>' + '</span>');
              point = 10000;
              pointTxt = '10,000';
            } else if ($('#ad_duration1 option:selected').val() == '20') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('20일 결제(+10일)') + '</span>' + '</span>');
              point = 20000;
              pointTxt = '20,000';
            } else if ($('#ad_duration1 option:selected').val() == '30') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('30일 결제(+15일)') + '</span>' + '</span>');
              point = 30000;
              pointTxt = '30,000';
            }
          } else if (adNo == '2') {
            if ($('#ad_duration2 option:selected').val() == '2') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('2일 결제(+1일)') + '</span>' + '</span>');
              point = 1000;
              pointTxt = '1,000';
            } else if ($('#ad_duration2 option:selected').val() == '5') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('5일 결제(+2일)') + '</span>' + '</span>');
              point = 2500;
              pointTxt = '2,500';
            } else if ($('#ad_duration2 option:selected').val() == '10') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('10일 결제(+5일)') + '</span>' + '</span>');
              point = 5000;
              pointTxt = '5,000';
            } else if ($('#ad_duration2 option:selected').val() == '20') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('20일 결제(+10일)') + '</span>' + '</span>');
              point = 10000;
              pointTxt = '10,000';
            } else if ($('#ad_duration2 option:selected').val() == '30') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('30일 결제(+15일)') + '</span>' + '</span>');
              point = 15000;
              pointTxt = '15,000';
            }
          } else if (adNo == '3') {
            if ($('#ad_duration3 option:selected').val() == '2') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('2일 결제(+1일)') + '</span>' + '</span>');
              point = 800;
              pointTxt = '800';
            } else if ($('#ad_duration3 option:selected').val() == '5') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('5일 결제(+2일)') + '</span>' + '</span>');
              point = 2000;
              pointTxt = '2,000';
            } else if ($('#ad_duration3 option:selected').val() == '10') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('10일 결제(+5일)') + '</span>' + '</span>');
              point = 4000;
              pointTxt = '4,000';
            } else if ($('#ad_duration3 option:selected').val() == '20') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('20일 결제(+10일)') + '</span>' + '</span>');
              point = 8000;
              pointTxt = '8,000';
            } else if ($('#ad_duration3 option:selected').val() == '30') {
              content = content.replace('<span id="ad_duration_pop' + adNo + '"></span>', ' <span id="ad_duration_pop' + adNo + '">' + $('#ad_duration_txt' + adNo).html() + '<br><span style="margin-left:73px;">' + t('30일 결제(+15일)') + '</span>' + '</span>');
              point = 12000;
              pointTxt = '12,000';
            }
          }
          content = content.replace('<span id="ad_point_pop' + adNo + '"></span>', ' <span id="ad_point_pop' + adNo + '">' + pointTxt + 'P</span>');

          if ($('#ad_resume' + adNo + '').val() == '') {
            commonAlert(t("광고하실 이력서를 선택하세요"), function() {});
            return;
          }

          if ($('#ad_addr' + adNo + '').val() == '') {
            //commonAlert("광고하실 지역을 선택하세요",function(){});
            //return;
          }

          var hour = document.getElementById('ad_starthour' + adNo + '').value;
          var minute = document.getElementById('ad_startmin' + adNo + '').value;

          // 두 자리 숫자 형식으로 변환
          var formattedHour = padNumber(hour);
          var formattedMinute = padNumber(minute);
          if (formattedHour < 00 || formattedHour > 23) {
            commonAlert(t("광고시작 시간을 0~23시로 선택해주세요"), function() {});
            return;
          }
          if (formattedMinute < 00 || formattedMinute > 59) {
            commonAlert(t("광고시작 시간을 0~59분으로 입력해주세요"), function() {});
            return;
          }

          var mm_point = $("[name=mm_point]").val();
          if (parseInt(point) > parseInt(mm_point)) {
            commonAlert(t("보유하신 포인트가 부족합니다. 보유포인트 : ") + mm_point.format(), function() {});
            return;
          }

          if (!id) return;

          openPopup('modal', {
            id: id + 'Dialog',
            title: t('광고구매'),
            content: content,
          });

          /*
          $('#ad_area_pop').html($('#ad_addr').val());
          if($('#ad_duration option:selected').val()=='2'){
            $('#ad_duration_pop').html($('#ad_duration_txt').html()+'<br><span style="margin-left:69px;">2일 결제(+1일)</span>');
            $('#ad_point_pop').html('2,000P');
          }else if($('#ad_duration option:selected').val()=='5'){
            $('#ad_duration_pop').html($('#ad_duration_txt').html()+'<br><span style="margin-left:69px;">5일 결제(+2일)</span>');
            $('#ad_point_pop').html('5,000P');
          }else if($('#ad_duration option:selected').val()=='10'){
            $('#ad_duration_pop').html($('#ad_duration_txt').html()+'<br><span style="margin-left:69px;">10일 결제(+5일)</span>');
            $('#ad_point_pop').html('10,000P');
          }else if($('#ad_duration option:selected').val()=='20'){
            $('#ad_duration_pop').html($('#ad_duration_txt').html()+'<br><span style="margin-left:69px;">20일 결제(+10일)</span>');
            $('#ad_point_pop').html('20,000P');
          }else if($('#ad_duration option:selected').val()=='30'){
            $('#ad_duration_pop').html($('#ad_duration_txt').html()+'<br><span style="margin-left:69px;">30일 결제(+15일)</span>');
            $('#ad_point_pop').html('30,000P');
          }
          */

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

  function fMakeDuration() {
    // 시작 날짜 가져오기
    var startDate = document.getElementById('ad_startdate1').value;
    // 기간(일 수) 가져오기
    var duration = parseInt(document.getElementById('ad_duration1').value);

    if (duration == 2) {
      duration += 1;
      $('#usepoint1').html('-2,000');
    } else if (duration == 5) {
      duration += 2;
      $('#usepoint1').html('-5,000');
    } else if (duration == 10) {
      duration += 5;
      $('#usepoint1').html('-10,000');
    } else if (duration == 20) {
      duration += 10;
      $('#usepoint1').html('-20,000');
    } else if (duration == 30) {
      duration += 15;
      $('#usepoint1').html('-30,000');
    }

    // 날짜 형식으로 변환
    var date = new Date(startDate);
    // 선택된 일 수 만큼 날짜에 추가
    date.setDate(date.getDate() + (duration - 1));

    // 결과 날짜를 YYYY-MM-DD 형식으로 변환
    var endDate = date.toISOString().split('T')[0];

    // 결과 문자열 만들기
    var result = startDate + " " + t("부터") + " " + endDate + " " + t("까지");

    // 결과를 ad_duration_txt 요소에 설정
    document.getElementById('ad_duration_txt1').innerHTML = result;
  }

  function fMakeDuration2() {
    // 시작 날짜 가져오기
    var startDate = document.getElementById('ad_startdate2').value;
    // 기간(일 수) 가져오기
    var duration = parseInt(document.getElementById('ad_duration2').value);

    if (duration == 2) {
      duration += 1;
      $('#usepoint2').html('-1,000');
    } else if (duration == 5) {
      duration += 2;
      $('#usepoint2').html('-2,500');
    } else if (duration == 10) {
      duration += 5;
      $('#usepoint2').html('-5,000');
    } else if (duration == 20) {
      duration += 10;
      $('#usepoint2').html('-10,000');
    } else if (duration == 30) {
      duration += 15;
      $('#usepoint2').html('-15,000');
    }

    // 날짜 형식으로 변환
    var date = new Date(startDate);
    // 선택된 일 수 만큼 날짜에 추가
    date.setDate(date.getDate() + (duration - 1));

    // 결과 날짜를 YYYY-MM-DD 형식으로 변환
    var endDate = date.toISOString().split('T')[0];

    // 결과 문자열 만들기
    var result = startDate + " " + t("부터") + " " + endDate + " " + t("까지");

    // 결과를 ad_duration_txt 요소에 설정
    document.getElementById('ad_duration_txt2').innerHTML = result;
  }

  function fMakeDuration3() {
    // 시작 날짜 가져오기
    var startDate = document.getElementById('ad_startdate3').value;
    // 기간(일 수) 가져오기
    var duration = parseInt(document.getElementById('ad_duration3').value);

    if (duration == 2) {
      duration += 1;
      $('#usepoint3').html('-800');
    } else if (duration == 5) {
      duration += 2;
      $('#usepoint3').html('-2,000');
    } else if (duration == 10) {
      duration += 5;
      $('#usepoint3').html('-4,000');
    } else if (duration == 20) {
      duration += 10;
      $('#usepoint3').html('-8,000');
    } else if (duration == 30) {
      duration += 15;
      $('#usepoint3').html('-12,000');
    }

    // 날짜 형식으로 변환
    var date = new Date(startDate);
    // 선택된 일 수 만큼 날짜에 추가
    date.setDate(date.getDate() + (duration - 1));

    // 결과 날짜를 YYYY-MM-DD 형식으로 변환
    var endDate = date.toISOString().split('T')[0];

    // 결과 문자열 만들기
    var result = startDate + " " + t("부터") + " " + endDate + " " + t("까지");

    // 결과를 ad_duration_txt 요소에 설정
    document.getElementById('ad_duration_txt3').innerHTML = result;
  }

  function padNumber(num) {
    return num.toString().padStart(2, '0');
  }
</script>

<script>
  // 상품 카드를 누르면 그 상품 입력 영역만 보이기
  $(function() {
    $('.promo-card').on('click', function() {
      $('.promo-card').removeClass('active');
      $(this).addClass('active');
      $('.adinfo1, .adinfo2, .adinfo3').hide();
      $($(this).attr('data-info')).show();
    });
    $('.adinfo1').show();
  });
</script>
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
<?= getCashJs(RES_PATH . "/js/nv_adprev.js") ?>
<script>
  // 광고구매 입력 부품 연결: 달력·시간표·이력서 목록
  $(function() {
    var ITEMS = <?= json_encode(array_map(function ($it) { return ["code" => $it["code"], "no" => $it["no"], "rc" => $it["rc"]]; }, $ab_items)) ?>;
    ITEMS.forEach(function(it) {
      var dt = document.getElementById('ad_startdate' + it.no), hr = document.getElementById('ad_starthour' + it.no);
      if (dt) NvAdPick.date(dt);
      if (hr) NvAdPick.hour(hr);
      var sel = it.rc ? document.getElementById(it.rc) : null;
      if (sel) NvAdPick.select(sel, {
        head: function(n) { return t('내 이력서') + ' ' + n + t('개'); },
        empty: t('등록한 이력서가 없어요.')
      });
      var prev = document.querySelector('.ad-prev[data-code="' + it.code + '"]');
      function paintPrev() {
        if (prev) NvAdPrev.render(prev, { code: it.code, title: sel && sel.value ? sel.options[sel.selectedIndex].text : '' });
      }
      if (sel) sel.addEventListener('change', paintPrev);
      paintPrev();
      $(dt).trigger('change');
    });
  });
</script>
