<?php
// 모바일 기업정보 입력 팝업
// 기업회원일 때만 표시되는 기업정보 입력 팝업

// 공통 바텀시트 템플릿 로드
require_once __DIR__ . '/bottom_sheet_template.php';
?>
<style>
  /* 사업자정보 인증 시트 */
  #compInfoPanel .bottom-sheet-container{font-family:Pretendard,'Noto Sans KR',sans-serif;letter-spacing:-.2px;color:#222}
  #compInfoPanel .bottom-sheet-handlebar{margin-top:0;padding:14px 0 10px}
  #compInfoPanel .cip-head{padding:4px 20px 0;text-align:left}
  #compInfoPanel .cip-title{margin:0;font-size:21px;font-weight:700;line-height:1.4;letter-spacing:-.4px;color:#222}
  #compInfoPanel .cip-lead{margin:6px 0 0;font-size:15px;line-height:1.6;color:#6B7773}
  #compInfoPanel .bottom-sheet-body{padding:0 20px}
  #compInfoPanel .cip-fields{display:grid;gap:16px;margin-top:22px}
  #compInfoPanel .cip-f label{display:block;margin-bottom:8px;font-size:15px;font-weight:700;color:#444}
  #compInfoPanel .cip-in{display:flex;align-items:center;height:56px;padding:0 16px;border:1px solid #D3DCD8;border-radius:12px;background:#fff;transition:border-color .12s,box-shadow .12s}
  #compInfoPanel .cip-in:focus-within{border-color:#1B9D7D;box-shadow:0 0 0 3px rgba(27,157,125,.15)}
  #compInfoPanel .cip-in input{flex:1;min-width:0;height:100%;margin:0;padding:0;border:0;background:none;font:inherit;font-size:17px;color:#222;text-align:left;outline:0;-webkit-appearance:none;appearance:none}
  #compInfoPanel .cip-in input::placeholder{font-size:17px;font-weight:400;color:#A3ADA9;text-align:left;text-indent:0}
  #compInfoPanel .cip-in input:disabled{color:#8A9591;-webkit-text-fill-color:#8A9591;opacity:1}
  #compInfoPanel .cip-in .ok{display:none;flex:none;width:22px;height:22px;color:#1B9D7D}
  #compInfoPanel .cip-f.is-ok .ok{display:block}
  #compInfoPanel .cip-msg{display:none;align-items:center;gap:6px;margin:8px 0 0;font-size:15px;line-height:1.4;color:#D2483B}
  #compInfoPanel .cip-msg svg{flex:none;width:18px;height:18px}
  #compInfoPanel .cip-f.is-err .cip-in{border-color:#D2483B;box-shadow:0 0 0 3px rgba(210,72,59,.12)}
  #compInfoPanel .cip-f.is-err .cip-msg{display:flex}
  #compInfoPanel .bottom-sheet-footer{padding:24px 20px max(24px,env(safe-area-inset-bottom))}
  #compInfoPanel .cip-btns{display:flex;gap:10px}
  #compInfoPanel .cip-btns button{display:flex;align-items:center;justify-content:center;gap:8px;height:56px;margin:0;border-radius:12px;font:inherit;font-size:17px;font-weight:700;cursor:pointer;-webkit-tap-highlight-color:transparent}
  #compInfoPanel .cip-cancel{flex:1;border:1px solid #D3DCD8;background:#fff;color:#444}
  #compInfoPanel .cip-cancel:active{background:#F2F5F4}
  #compInfoPanel .cip-btns .cip-go{flex:2;border:0;background:#1B9D7D;color:#fff}
  #compInfoPanel .cip-btns .cip-go:active{background:#158a6f}
  #compInfoPanel .cip-btns .cip-go:disabled{background:#C5CFCB;cursor:default}
  #compInfoPanel.is-load .cip-btns .cip-go:disabled{background:#1B9D7D;opacity:.85}
  #compInfoPanel .cip-sp{display:none;width:20px;height:20px;border:2.5px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:cipSpin .8s linear infinite}
  #compInfoPanel.is-load .cip-sp{display:block}
  @keyframes cipSpin{to{transform:rotate(360deg)}}
  @media (prefers-reduced-motion:reduce){#compInfoPanel .cip-sp{animation:none}}
</style>

<!-- 기업정보 입력 바텀시트 -->
<div id="compInfoPanel" class="layer-panel card-type" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="cipTitle">
  <div class="bottom-sheet-container">
    <!-- 드래그 핸들바 -->
    <div class="bottom-sheet-handlebar"></div>

    <!-- 헤더 -->
    <div class="cip-head">
      <h2 class="cip-title" id="cipTitle" data-i18n="사업자정보 인증"><?= t('사업자정보 인증') ?></h2>
      <p class="cip-lead" data-i18n="채용공고를 올리려면 사업자 인증이 필요해요."><?= t('채용공고를 올리려면 사업자 인증이 필요해요.') ?></p>
    </div>

    <!-- 본문 -->
    <div class="bottom-sheet-body" onclick="event.stopPropagation();">
      <div class="bottom-sheet-content">
        <form id="frm1" name="frm1" onsubmit="return false" onclick="event.stopPropagation();">
          <input type="hidden" id="compUpdateType" name="compUpdateType">

          <div class="cip-fields">
            <!-- 사업자 등록번호: 보이는 칸은 하이픈, 보내는 값(#bizno)은 숫자만 -->
            <div class="biznobox cip-f" id="cipNo">
              <label for="biznoView" data-i18n="사업자 등록번호"><?= t('사업자 등록번호') ?></label>
              <div class="cip-in">
                <input type="text" id="biznoView" inputmode="numeric" maxlength="12" placeholder="000-00-00000" autocomplete="off">
                <svg class="ok" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
              </div>
              <p class="cip-msg" role="alert"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5v.01"/></svg><span></span></p>
              <input type="hidden" name="comp_num" id="bizno">
              <input type="hidden" id="biznoauth">
              <input type="hidden" name="comp_type" id="comp_type" value="COMP">
            </div>

            <!-- 사업자명 -->
            <div class="compnamebox cip-f" id="cipNm">
              <label for="comp_name" data-i18n="상호(사업자명)"><?= t('상호(사업자명)') ?></label>
              <div class="cip-in">
                <input type="text" name="comp_name" id="comp_name" data-i18n-ph="사업자등록증에 적힌 상호" placeholder="<?= t('사업자등록증에 적힌 상호') ?>" autocomplete="organization">
              </div>
              <p class="cip-msg" role="alert"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5v.01"/></svg><span></span></p>
              <input type="hidden" name="mm_comp_type">
            </div>
          </div>

          <?php /* 주석처리 - 사업자 등록번호와 사업장명만 사용
          <!-- 이메일주소 (XX 타입) -->
          <div class="emailboxXX" style="display:none; margin-top: 30px;">
            <div style="font-size: 1rem; margin-bottom: 15px;">
              <span style="color:red;">*</span>이메일주소
            </div>
            <input type="text" name="emailid" placeholder="" style="width: 100%; height: 32px; border: none; border-bottom: 1px solid #ccc; font-size: 16px; padding: 5px 0;">
            <input type="hidden" name="mm_comp_type">
          </div>

          <!-- 이메일주소 (일반 타입) -->
          <div class="emailbox" style="display:none; margin-top: 30px;">
            <div style="font-size: 1rem; margin-bottom: 15px;">
              <span style="color:red;">*</span>이메일주소
            </div>
            <div style="display: flex; align-items: center; gap: 5px; flex-wrap: wrap;">
              <input type="text" name="mm_email_id" id="mm_email_id" placeholder="이메일 입력" style="flex: 1; min-width: 100px; height: 32px; border: none; border-bottom: 1px solid #ccc; font-size: 16px; padding: 5px 0;">
              <span style="font-size: 16px;">@</span>
              <input type="text" name="mm_email_domain" id="mm_email_domain" placeholder="" style="flex: 1; min-width: 100px; height: 32px; border: none; border-bottom: 1px solid #ccc; font-size: 16px; padding: 5px 0;">
              <select id="mm_email_domain_sel" style="flex: 1; min-width: 120px; padding: 8px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; color: #666;" onchange="$('#mm_email_domain').val($(this).val());">
                <option value="">직접입력</option>
                <option value="naver.com">naver.com</option>
                <option value="hanmail.net">hanmail.net</option>
                <option value="daum.net">daum.net</option>
                <option value="nate.com">nate.com</option>
                <option value="gmail.com">gmail.com</option>
                <option value="hotmail.com">hotmail.com</option>
                <option value="lycos.com.kr">lycos.com.kr</option>
                <option value="empal.com">empal.com</option>
                <option value="cyworld.com">cyworld.com</option>
                <option value="yahoo.com">yahoo.com</option>
                <option value="paran.com">paran.com</option>
                <option value="dreamwiz.com">dreamwiz.com</option>
              </select>
            </div>
            <input type="hidden" name="mm_email" id="mm_email">
          </div>

          <!-- 아웃소싱 안내 -->
          <div class="outguide" style="display:none; margin-top: 30px; padding: 15px; background-color: #f5f5f5; border-radius: 8px;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
              <span style="font-size: 1rem; flex: 1;">아웃소싱업체일 경우 확인을 클릭해 주세요.</span>
              <button type="button" onclick="$('.outguide').hide();$('.bizimgbox').show(); $('#comp_type').val('OUT');" style="padding: 8px 16px; font-size: 16px; color: #fff; background-color: #57CCAF; border: none; border-radius: 4px; white-space: nowrap;">확인</button>
            </div>
          </div>

          <!-- 사업자 등록증 업로드 -->
          <div class="bizimgbox" style="display:none; margin-top: 30px;">
            <div style="font-size: 1rem; margin-bottom: 15px;">사업자 등록증 업로드</div>
            <div style="display: flex; align-items: center; gap: 10px;">
              <span id="file-name" style="flex: 1; font-size: 15px; color: #aaa; font-weight: 100; border-bottom: 1px solid #ccc; padding: 8px 0; min-height: 32px; line-height: 16px;">&nbsp;</span>
              <label for="file-upload" style="font-size: 16px; padding: 8px 16px; background-color: #57CCAF; color: #fff; border: none; border-radius: 4px; cursor: pointer; white-space: nowrap;">첨부</label>
              <input type="file" name="mm_comp_auth" id="file-upload" style="display: none;" onchange="updateFileName(this)">
            </div>
          </div>

          <!-- 아웃소싱 도움말 -->
          <div class="sousinghelp" style="display:none; font-size: 1rem; margin-top: 15px; padding: 15px; background-color: #e8f5f0; border-radius: 8px; color: #57CCAF; line-height: 1.6;">
            아웃소싱 업체는 하나의 사업자등록번호로 여러명이 가입이 가능합니다.<br>
            나우잡 관리자가 승인한 뒤에 아웃소싱 업체로 사용 가능합니다.
          </div>
          */ ?>

          <?php /* 주석처리 - 사용하지 않음
          <div class="addrbox" style="display:none; margin-top: 30px;">
            <div style="font-size: 1rem; margin-bottom: 15px;">사업장주소</div>
            <input type="text" id="mm_addr" name="mm_addr" placeholder="사업장 주소를 입력해 주세요" style="width: 100%; height: 32px; border: none; border-bottom: 1px solid #ccc; font-size: 16px; padding: 5px 0;" onclick="$('#changeArea').addClass('on');">
            <input type="hidden" id="mm_zipcode" name="mm_zipcode">
            <input type="hidden" id="mm_doro" name="mm_doro">
            <input type="hidden" id="mm_jibun" name="mm_jibun">
          </div>
          */ ?>
        </form>
      </div>
    </div>

    <!-- 푸터 -->
    <div class="bottom-sheet-footer">
      <div class="bottom-sheet-sticky-bottom">
        <div class="cip-btns">
          <button type="button" class="cip-cancel" data-i18n="취소" onclick="closeCompInfoPanel();"><?= t('취소') ?></button>
          <button type="button" id="btnBizAuth" onclick="fBizAuth();" class="cip-go" disabled><span class="cip-sp" aria-hidden="true"></span><span class="cip-go-t"><?= t('인증하기') ?></span></button>
        </div>
        <?php /* 주석처리 - 완료 버튼
        <button id="btnSave" class="btn-bottom-sheet-primary" style="width: 100%; height: 50px; font-size: 16px; border-radius: 8px;">완료</button>
        */ ?>
      </div>
    </div>
  </div>
</div>


<script>
  // 파일명 업데이트 함수
  function updateFileName(input) {
    if (!input.files || !input.files[0]) return;
    var fileName = input.files[0].name;
    document.getElementById('file-name').innerText = fileName;
  }

  // 바텀시트 스와이프 기능 초기화
  if (typeof initPanelSwipe === 'function') {
    initPanelSwipe('compInfoPanel');
  }
</script>

<script>
  // 사업자정보 인증 시트: 번호 하이픈 표시, 칸 아래 오류, 확인 중 표시
  function cipShown(sel) {
    return $(sel).css('display') !== 'none';
  }

  function cipDigits() {
    return ($('#biznoView').val() || '').replace(/[^0-9]/g, '').slice(0, 10);
  }

  function cipCheck() {
    var d = cipDigits();
    var needNo = cipShown('#cipNo'), needNm = cipShown('#cipNm');
    $('#bizno').val(d);
    $('#cipNo').toggleClass('is-ok', d.length === 10 && !$('#cipNo').hasClass('is-err'));
    $('#btnBizAuth').prop('disabled', (needNo && d.length !== 10) || (needNm && $.trim($('#comp_name').val()) === ''));
  }

  function cipErr(which, msg) {
    var $f = $(which === 'name' ? '#cipNm' : '#cipNo');
    $f.addClass('is-err').removeClass('is-ok').find('.cip-msg span').text(msg);
    $f.find('.cip-in input').focus();
  }

  function cipLoad(on) {
    $('#compInfoPanel').toggleClass('is-load', on);
    $('#compInfoPanel .cip-go-t').text(on ? t('확인하고 있어요') : t('인증하기'));
    $('#biznoView, #comp_name').prop('disabled', on);
    if (on) $('#btnBizAuth').prop('disabled', true);
    else cipCheck();
  }

  $(document).on('input', '#biznoView', function() {
    var d = cipDigits();
    this.value = d.length > 5 ? d.slice(0, 3) + '-' + d.slice(3, 5) + '-' + d.slice(5) : (d.length > 3 ? d.slice(0, 3) + '-' + d.slice(3) : d);
    $('#cipNo').removeClass('is-err');
    cipCheck();
  });
  $(document).on('input', '#comp_name', function() {
    $('#cipNm').removeClass('is-err');
    cipCheck();
  });

  // 사업자번호 인증 함수
  function fBizAuth() {
    cipCheck();
    if (cipShown('#cipNo') && $('#bizno').val().length !== 10) {
      cipErr('no', t('사업자 등록번호 10자리를 입력해 주세요.'));
      return;
    }
    if (cipShown('#cipNm') && $.trim($('#comp_name').val()) === '') {
      cipErr('name', t('상호를 입력해 주세요.'));
      return;
    }
    if (!cipShown('#cipNo')) {
      fBizSave();
      return;
    }

    var data = {
      "b_no": [$("#bizno").val()]
    };
    cipLoad(true);
    $.ajax({
      url: "/common_proc/nts_biz_status",
      type: "POST",
      data: JSON.stringify(data),
      dataType: "JSON",
      contentType: "application/json",
      accept: "application/json",
      success: function(result) {
        if (result.status_code == "OK") {
          if (result.data[0].b_stt_cd == "01") {
            // 정상적인 사업자 번호: 바로 저장
            $("#biznoauth").val($("#bizno").val());
            fBizSave();
            return;
          }
          cipLoad(false);
          if (result.data[0].b_stt_cd == "03") {
            cipErr('no', t('폐업한 사업자 번호예요. 번호를 다시 확인해 주세요.'));
          } else {
            cipErr('no', t('등록되지 않은 사업자 번호예요. 번호를 다시 확인해 주세요.'));
          }
        } else {
          cipLoad(false);
          cipErr('no', t('사업자 번호를 확인할 수 없어요. 번호를 다시 확인해 주세요.'));
        }
      },
      error: function() {
        cipLoad(false);
        cipErr('no', t('확인 중 문제가 생겼어요. 잠시 후 다시 해 주세요.'));
      }
    });
  }

  // 시트의 고정 글자를 현재 화면 언어로 다시 쓴다 (서버가 처음 그린 한국어는 언어를 바꿔도 그대로 남기 때문)
  // data-i18n: 글자, data-i18n-ph: 입력칸 안내 문구. t()는 현재 화면 언어를 따른다
  window.cipApplyI18n = function () {
    $('#compInfoPanel [data-i18n]').each(function () {
      this.textContent = t(this.getAttribute('data-i18n'));
    });
    $('#compInfoPanel [data-i18n-ph]').each(function () {
      this.setAttribute('placeholder', t(this.getAttribute('data-i18n-ph')));
    });
  };

  // 기업정보 수정 타입 설정 함수
  function fMemUpdateType(type) {
    var $panel = document.getElementById('compInfoPanel');
    if (window.cipApplyI18n) window.cipApplyI18n();

    if (type == 'compname') {
      $('.compnamebox').show();
      $('.biznobox').hide();
      // 주석처리된 필드 숨기기
      // $('.bizimgbox').hide();
      // $('.sousinghelp').hide();
      // $('.addrbox').hide();
    } else if (type == 'bizno') {
      $('.compnamebox').hide();
      $('.biznobox').show();
      // 주석처리된 필드 숨기기
      // $('.bizimgbox').hide();
      // $('.sousinghelp').hide();
      // $('.addrbox').hide();
    } else if (type == 'address') {
      // 주석처리 - 주소 입력 기능 제거
      // $('.compnamebox').hide();
      // $('.biznobox').hide();
      // $('.bizimgbox').hide();
      // $('.sousinghelp').hide();
      // $('.addrbox').show();
      return; // 주소 입력 기능 미사용
    } else {
      // all 타입: 사업자 등록번호와 사업장명 모두 표시
      $('.compnamebox').show();
      $('.biznobox').show();
      // 주석처리된 필드 숨기기
      // $('.addrbox').show();
      $('input[name="comp_type"]').val('COMP');
    }
    $('#compUpdateType').val(type);
    $('#cipNo, #cipNm').removeClass('is-err');
    cipCheck();

    // 바텀시트 열기
    if ($panel && typeof openPanel === 'function') {
      openPanel($panel);
    }
  }

  // 바텀시트 열기 함수 (외부에서 호출 가능)
  function openCompInfoPanel() {
    var $panel = document.getElementById('compInfoPanel');
    if ($panel && typeof openPanel === 'function') {
      openPanel($panel);
    }
  }

  // 바텀시트 닫기 함수 (외부에서 호출 가능)
  function closeCompInfoPanel() {
    var $panel = document.getElementById('compInfoPanel');
    if ($panel && typeof closePanel === 'function') {
      closePanel($panel);
    }
  }

  // 사업자번호 조회 성공 후 호출: 사업자정보를 저장하고 인증 완료 처리
  // 완료 콜백(window.__compCertDone)이 있으면 실행, 없으면 페이지 새로고침
  function fBizSave() {
    // compUpdateType이 설정되지 않은 경우 기본값 설정
    if ($('#compUpdateType').val() == '') {
      $('#compUpdateType').val('bizno');
    }

    // 기본값 설정
    $('input[name="comp_type"]').val('COMP');

    // 폼 데이터 전송 (확인 중 잠근 칸은 값이 빠지므로 풀고 담음)
    $('#biznoView, #comp_name').prop('disabled', false);
    var form = $('#frm1');
    var params = new FormData(form[0]);

    cipLoad(true);
    fileAjax("/compage_proc/com_biz_update", params, function(ret) {
      cipLoad(false);
      if (ret.code == "00") {
        // 기업정보 입력 바텀시트 닫기
        closeCompInfoPanel();
        // 기업 인증 정보 갱신
        if (window.NOWJOB_COMP_INFO) {
          window.NOWJOB_COMP_INFO.hasCompCert = true;
        }
        // 인증 후 이어갈 동작이 있으면 실행, 없으면 페이지 갱신
        var done = window.__compCertDone;
        window.__compCertDone = null;
        if (typeof done === 'function') {
          done();
        } else {
          location.reload();
        }
      } else {
        cipErr('no', ret.msg || t('인증 처리 중 오류가 발생했습니다.'));
      }
    });
  }

  $(document).ready(function() {

    // 기업정보 저장 버튼 클릭 이벤트 (주석처리됨 - 완료 버튼이 주석처리되어 있음)
    /*
    $(document).on('click', '#btnSave', function() {
      if (($("[name=compUpdateType]").val() == "bizno" || $("[name=compUpdateType]").val() == "all") && $("[name=comp_num]").val() == "") {
        commonAlert("사업자등록번호를 입력해주세요.", function() {
          $("[name=comp_num]").focus();
        });
        return;
      }
      if (($("[name=compUpdateType]").val() == "bizno" || $("[name=compUpdateType]").val() == "all") && $("[name=comp_num]").val() !== $("#biznoauth").val()) {
        commonAlert("사업자등록번호를 인증해주세요.", function() {
          $("[name=comp_num]").focus();
        });
        return;
      }

      if (($("[name=compUpdateType]").val() == "compname" || $("[name=compUpdateType]").val() == "all") && $("[name=comp_name]").val() == "") {
        commonAlert("사업장명을 선택해주세요.", function() {
          $("[name=comp_name]").focus();
        });
        return;
      }

      // 주석처리 - 이메일 관련 검증 제거
      // $("[name=mm_email]").val($("[name=mm_email_id]").val() + '@' + $("[name=mm_email_domain]").val());

      // 주석처리 - 주소 관련 검증 제거
      // if ($('.addrbox').is(':visible') && $("[name=mm_addr]").val() == "") {
      //   commonAlert("사업장 주소를 입력해주세요.", function() {
      //     $("[name=mm_addr]").focus();
      //   });
      //   return;
      // }

      // 주석처리 - 아웃소싱 관련 검증 제거
      // if ($('input[name="comp_type"]').val() == 'OUT') {
      //   if ($("#file-name").html() == "&nbsp;") {
      //     commonAlert("사업자 등록증을 첨부해주세요.", function() {
      //       $("[name=mm_comp_auth]").focus();
      //     });
      //     return;
      //   }
      // }

      // 주석처리 - 주소 관련 처리 제거
      // if ($('.addrbox').is(':visible') && $("[name=compUpdateType]").val() != "all") {
      //   $("[name=compUpdateType]").val('addr');
      // }

      // 주석처리 - 아웃소싱 관련 처리 제거
      // if ($('.bizimgbox').is(':visible')) {
      //   $('input[name="comp_type"]').val('OUT');
      // } else {
      //   $('input[name="comp_type"]').val('COMP');
      // }

      // 기본값 설정
      $('input[name="comp_type"]').val('COMP');

      var form = $('#frm1');
      var params = new FormData(form[0]);
      fileAjax("/compage_proc/com_biz_update", params, function(ret) {
        if (ret.code == "00") {
          commonAlert("수정 되었습니다.", function() {
            // 바텀시트 닫기
            closeCompInfoPanel();
            // 기업 인증 정보 갱신
            if (window.NOWJOB_COMP_INFO) {
              window.NOWJOB_COMP_INFO.hasCompCert = true;
            }
            location.reload();
          });
        } else {
          commonAlert(ret.msg, function() {});
        }
      });
    });
    */
  });
</script>
