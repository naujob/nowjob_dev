<?php
function timeElapsedString($datetime, $full = false) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => t('년'),
        'm' => t('개월'),
        'w' => t('주'),
        'd' => t('일'),
        'h' => t('시간'),
        'i' => t('분'),
        's' => t('초'),
    );
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . $v;
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ' . t('전') : t('방금 전');
}

function fWorkImg($str){

  $workList = array_unique(explode(',', $str));

  // 각 단어를 이미지 태그로 변환
  $result = array_map(function($work) {
      switch ($work) {
          case '/resource/uploads/admin/96a9e5ff8f7b6e0db82dc62743893bbd.png':  return '<img src="/resource/uploads/admin/96a9e5ff8f7b6e0db82dc62743893bbd.png" class="category-label" style="height: 22px;">';
          case '/resource/uploads/admin/0d548978150efc63e46df52aa80385f4.png':  return '<img src="/resource/uploads/admin/0d548978150efc63e46df52aa80385f4.png" class="category-label" style="height: 22px;">';
          case '/resource/uploads/admin/0a74dd279aa909668a2ec4720b2fd3ec.png':  return '<img src="/resource/uploads/admin/0a74dd279aa909668a2ec4720b2fd3ec.png" class="category-label" style="height: 22px;">';
          case '/resource/uploads/admin/e74fa3c1fe93835d3c6f7ad4ecaacd77.png':  return '<img src="/resource/uploads/admin/e74fa3c1fe93835d3c6f7ad4ecaacd77.png" class="category-label" style="height: 22px;">';
          case '/resource/uploads/admin/2d83db66386a8e1ad404f2fd48e3f79c.png':  return '<img src="/resource/uploads/admin/2d83db66386a8e1ad404f2fd48e3f79c.png" class="category-label" style="height: 22px;">';
          case '/resource/uploads/admin/7a710e0f902f2c03e5b358fa9c52ce42.png':  return '<img src="/resource/uploads/admin/7a710e0f902f2c03e5b358fa9c52ce42.png" class="category-label" style="height: 22px;">';
          case '/resource/uploads/admin/5bbf09fb49560ef98d69320b5427bbc4.png':  return '<img src="/resource/uploads/admin/5bbf09fb49560ef98d69320b5427bbc4.png" class="category-label" style="height: 22px;">';
          case '/resource/uploads/admin/68cbb430bc2e25903d6b14c03c73de31.png':  return '<img src="/resource/uploads/admin/68cbb430bc2e25903d6b14c03c73de31.png" class="category-label" style="height: 22px;">';
          case '/resource/uploads/admin/f275ec8d6882e94b9549fd1e868f3745.png':  return '<img src="/resource/uploads/admin/f275ec8d6882e94b9549fd1e868f3745.png" class="category-label" style="height: 22px;">';
          case '/resource/uploads/admin/ba1480a5bdcb90a13e5fa456ead881b3.png':  return '<img src="/resource/uploads/admin/ba1480a5bdcb90a13e5fa456ead881b3.png" class="category-label" style="height: 22px;">';
          case '/resource/uploads/admin/864e7c47fa39284c66de727a3e6e7b93.png':  return '<img src="/resource/uploads/admin/864e7c47fa39284c66de727a3e6e7b93.png" class="category-label" style="height: 22px;">';
          case '/resource/uploads/admin/533534388eb9372c4e61021a648d7abf.png':  return '<img src="/resource/uploads/admin/533534388eb9372c4e61021a648d7abf.png" class="category-label" style="height: 22px;">';
          // 필요한 경우, 다른 작업 카테고리에 대한 추가 이미지 태그를 추가합니다.
          default:
              return $work; // 기본적으로 원래 텍스트를 반환합니다.
      }
  }, $workList);

  // 결과 배열을 문자열로 결합하여 반환
  return implode(' ', $result);

}

?>
<div id="content" class="page page-mypage">
    <main class="page-content">
        <div class="container">
        	<?php $tab_on = "tab2";?>
            <?php $tab_on2 = "menu1";?>
            <?php include_once (get_base_url() . '/application/shop/views/web/compage/top_line.php'); ?>
            <div class="tab-panel on">
                <style>
                  .tabbox{}
                  .tabbox ul {}
                  .tabbox ul li { list-style: none; font-size: 1.0em; border-radius: 5px 5px 0 0; width: fit-content; padding: 15px 35px; background-color: transparent; float: left; border-bottom: 0; cursor:pointer; color:#ccc; }
                  .tabbox ul li .tabtitle{}
                  .tabbox ul li .tabcnt{ margin-left: 15px; }
                  .tabbox ul li.tabon{ background-color: #fff; font-weight: 600; color: #000; border-bottom: 3px solid #57CCAF; }
                </style>
                <div class="tabbox">
                  <ul>
                      <li onclick="location.href='/compage/applicant_list?gbn=all';"        <?php if($_GET['gbn']!='yet' && $_GET['mq_status']!='pass' && $_GET['mq_status']!='fail'){ echo "class=\"tabon\""; }?> ><span class="tabtitle"><?=t('전체지원자')?></span><span class="tabcnt"><?=$applicant_allcnt?></span></li>
                      <li onclick="location.href='/compage/applicant_list?gbn=yet';"        <?php if($_GET['gbn']=='yet'){ echo "class=\"tabon\""; }?> ><span class="tabtitle"><?=t('미열람')?></span><span class="tabcnt"><?=$applicant_yetcnt?></span></li>
                      <li onclick="location.href='/compage/applicant_list?mq_status=pass';" <?php if($_GET['mq_status']=='pass'){ echo "class=\"tabon\""; }?> ><span class="tabtitle"><?=t('합격')?></span><span class="tabcnt"><?=$applicant_passcnt?></span></li>
                      <li onclick="location.href='/compage/applicant_list?mq_status=fail';" <?php if($_GET['mq_status']=='fail'){ echo "class=\"tabon\""; }?> ><span class="tabtitle"><?=t('불합격')?></span><span class="tabcnt"><?=$applicant_failcnt?></span></li>
                  </ul>
                </div>
                <div class="manage-my-content">
                    <form action="/">
                        <h3 class="sr-text"><?=t('지원자 관리')?></h3>
                        <div class="board-wrap">
                            <table class="board-list" style="border-top: 2px solid #ededed;">
                                <colgroup><col><col style="width:17%"><col><col><col><col></colgroup>
                                <tbody>
                                    <tr>
                                      <td style="font-weight: 600; background-color: #ededed;"><?=t('이름/연령')?></td>
                                      <td style="font-weight: 600; background-color: #ededed;"><?=t('연락처')?></td>
                                      <td style="font-weight: 600; background-color: #ededed;"><?=t('학력 | 경력')?></td>
                                      <td style="font-weight: 600; background-color: #ededed;"><?=t('지원일 | 열람일')?></td>
                                      <td style="font-weight: 600; background-color: #ededed;"><?=t('지원한 공고')?></td>
                                      <td style="font-weight: 600; background-color: #ededed;"><?=t('관리')?></td>
                                    </tr>
                                    <?php $lines = 0; ?>
                                    <?php foreach($applicant_list as $row) : ?>
                                    <?php   $lines++; //print_r($row); ?>
                                    <tr>
                                        <td class="selectable-item" style="">
                                          <li class="list-item item-hover" style="list-style:none; font-size: 16px; ">
                                        		<div class="item-info colgroup">
                                        			<div class="thumb-wrap" style="width: 100px; height: 104px;">
                                        				<button type="button" data-bk_type="RESUME" data-bk_key="<?=$row['ru_idx']?>" data-user_id="<?=$row['mm_id']?>" class="btnBookMark btn-bookmark js-toggle-bookmark <?=$row['book_yn']?>"><span class="sr-text"><?=t('즐겨찾기 추가')?></span></button>
                                                <!-- 썸네일 -->
                                                <div class="thumb big click-item-new" data-link="/resume/resume_detail/<?=$row['ru_idx']?>" style="width: 100%;">
                                                    <a href="/resume/resume_detail/<?=$row['ru_idx']?>" target="_blank"><img src="<?=getResumeImg($row)?>" onError="this.src='/resource/shop/mobile/img/common/noimage3.png'" alt=""></a>
                                                </div>
                                                <!-- 평점 -->
                                                <p class="star-rating">
                                                    <span class="star" style="width:100%; height:16px;"></span>
                                                    <span class="sr-text"><?=t('평점')?></span>
                                                    <span class="sr-text">3</span>
                                                </p>
                                        			</div>
                                        			<div class="content-wrap click-item-new" style="height: fit-content; padding-top: 0px;" data-link="/resume/resume_detail/<?=$row['ru_idx']?>">
                                        				<div class="timestamp"><?=t('등록일 :')?> <?=timeElapsedString($row['reg_dt'])?></div>
                                        				<div class="title-wrap" style="display: block; width: auto;">
                                        					<!-- 제목 -->
                                                  <div class="inline-group">
                                          					<!-- 직종라벨 -->
                                          					<p class="category"><?=fWorkImg($row['ru_work_img'])?></p>
                                          				</div>
                                        					<p class="title" style=" width: 100%; max-width:100%; padding: 4px 0; font-size: 18px;"><strong><a href="/resume/resume_detail/<?=$row['ru_idx']?>" target="_blank"><?=$row['ru_name']?></a></strong></p>
                                        					<!-- 추가사항 -->
                                        					<div class="meta" style="margin-left:0;width: auto;">
                                        						<div style="width: 100%; text-align: left; display: contents;">
                                        							<p class="national"><?=$row['mm_nation']?></p>
                                        							<span>&nbsp; | &nbsp;</span>
                                        							<p class="age"><?=$row['ma_age']?><?=t('세')?></p>
                                        						</div>
                                        						<div style="width: 100%; text-align: left; display: block;">
                                        							<span><?=$row['ru_work_type']?></span> |
                                        							<em><?=$row['ru_price_type']?></em>
                                        						</div>
                                        					</div>

                                        				</div>

                                        			</div>
                                        			<!-- 태그 -->
                                        		</div>
                                        	</li>
                                        </td>
                                        <td style="">
                                          <p class="area" style="display: block; width: auto; overflow: initial;"><?=$row['mm_phone']?></p>
                                          <p class="area" style="display: block; width: auto; overflow: initial;"><?=$row['ru_addr']?></p>
                                        </td>
                                        <td>
                                          <p class="area" style="display: block; width: auto; overflow: initial;"><?=$row['ru_edu']?></p>
                                          <p class="area" style="display: block; width: auto; overflow: initial;"><?=$row['ru_career']?></p>
                                        </td>
                                        <td style="line-height: 26px; text-align: left;">
                                          <p class="area" style="display: block; width: auto; overflow: initial;"><?=t('지원 :')?> <?=substr($row['mq_reg_dt'],0,10)?></p>
                                          <p class="area" style="display: block; width: auto; overflow: initial;"><?=t('열람 :')?> <?=substr($row['view_dt'],0,10)?></p>
                                        </td>
                                        <td style="line-height: 26px;">
                                          <p class="area" style="display: block; width: auto; overflow: initial;"><a href="/recruit/recruit_detail/<?=$row['rc_idx']?>"><?=$row['rc_name']?></a></p>
                                        </td>
                                        <td class="action" style="line-height: 50px;position:relative;">
                                          <select id="mqidx<?=$row['mq_idx']?>" data-mq-idx="<?=$row['mq_idx']?>" onchange="fPassFail(this);" style="padding: 7px 10px; border: 1px solid #ccc; border-radius: 5px; width: 100px;">
                                            <option value=""><?=t('접수')?></option>
                                            <option value="underrev" <?=($row['mq_status_val']=='underrev'?"selected":"")?> ><?=t('심사중')?></option>
                                            <option value="reserved" <?=($row['mq_status_val']=='reserved'?"selected":"")?> ><?=t('예비합격')?></option>
                                            <option value="pass"     <?=($row['mq_status_val']=='pass'    ?"selected":"")?> ><?=t('합격')?></option>
                                            <option value="fail"     <?=($row['mq_status_val']=='fail'    ?"selected":"")?> ><?=t('불합격')?></option>
                                          </select>
                                          <textarea style=" width: 100px; height: 100px; overflow: auto; border: 1px solid #ccc; border-radius: 5px; padding: 10px; resize: none; <?=($row['mq_status_val']=='underrev' || $row['mq_status_val']=='pass' || $row['mq_status_val']=='fail'?($row['mq_memo']==''?'':'background-color:#ccc;'):'')?>" placeholder="<?=t('메모를 입력해주세요.')?>"><?=$row['mq_memo']?></textarea>
                                          <a href="javascript:fPassFail($('#mqidx<?=$row['mq_idx']?>'));" style="position: absolute; right: 15px; top: 140px; font-size: 12px; background-color: #57CCAF; width: 30px; height: 22px; padding: 0; line-height: 22px; color: #fff; border-radius: 5px;"><?=t('저장')?></a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if($lines == 0){ ?>
                                    <tr>
                                      <td colspan="6" style="padding: 50px;"><?=t('지원자 없음')?></td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>

                    </form>
                </div>

            </div>

        </div>

    </main><!-- //page-content -->
</div><!-- //page -->


<script>
	$(document).ready(function(){
		//디폴트 설정
		$("#btnDefault").click(function(){
			var rc_idx_list = "";
			if($("[name='rc_show_yn[]']:checked").length ==0){
				commonAlert(t("공개 채용공고로 설정하실 공고를 선택해주세요."),function(){});
				return;
			}

			for(var icnt=0;icnt < $("[name='rc_show_yn[]']:checked").length;icnt++){
				if(rc_idx_list==""){
					rc_idx_list = $("[name='rc_show_yn[]']:checked").eq(icnt).val();
				}else{
					rc_idx_list += "," + $("[name='rc_show_yn[]']:checked").eq(icnt).val();
				}
			}

			openPopup('confirm', {
                content:'<p>'+t('공개 채용공고로 설정 하시겠습니까?')+'</p>',
                firstButton: t('취소'),
                secondButton: t('설정'),
                secondCallback: function () {
                    var params = {};
					params["rc_idx_list"] = rc_idx_list;
					comAjax("/compage_proc/applicant_default",params,function(ret){
		                if(ret.code=="00"){
		                    location.reload();
		                }else{
		                    commonAlert(ret.msg,function(){});
		                    return;
		                }
		            });
                }
            });
		});


    $("#btnWriteList").click(function(){
      comAjax("/compage_proc/applicant_start",{},function(ret){
          if(ret.code=="00"){
              location.href="/compage/applicant_write";
          }else if(ret.code=="01"){
            openPopup('confirm', {
                  //20220929 수정
                  content:'<p>'+t('채용공고등록은')+' <em>'+t('1일 5건 무료')+'</em>'+t('입니다')+'<br> '+t('추가로 공고를 등록하시려면')+'<br> '+t('포인트에서 차감됩니다.')+'</p><p class="required-point">'+t('채용공고등록:')+' <span>'+ret.data.use_point+'P</span>'+t('차감')+'</p>',
                  secondButton:t('유료등록'),
                  secondCallback: function () {
                      comAjax("/compage_proc/applicant_start_point",{},function(ret2){
                    if(ret2.code=="00"){
                        location.href="/compage/applicant_write";
                    }else if(ret2.code=="01"){
                      commonAlert(t("보유하신 포인트가 부족합니다.(보유포인트 :")+" "+ret2.data.mm_point.format()+"P)<br/>"+t("포인트 구매후 등록부탁드립니다."),function(){});
                    }else{
                        commonAlert(ret2.msg,function(){});
                        return;
                    }
                });
                  }
              });
          }else{
              commonAlert(ret.msg,function(){});
              return;
          }
      });
    });


	});//ready

  function fSetOpen(rc_idx){
    openPopup('confirm', {
          content:'<p>'+t('공개 채용공고로 설정 하시겠습니까?')+'</p>',
          firstButton: t('취소'),
          secondButton: t('설정'),
          secondCallback: function () {
              var params = {};
              params["rc_idx_list"] = rc_idx;
              comAjax("/compage_proc/applicant_open",params,function(ret){
              if(ret.code=="00"){
                  location.reload();
              }else{
                  commonAlert(ret.msg,function(){});
                  return;
              }
          });
          }
      });

  }

  function fSetClose(rc_idx){
    openPopup('confirm', {
          content:'<p>'+t('비공개 채용공고로 설정 하시겠습니까?')+'</p>',
          firstButton: t('취소'),
          secondButton: t('설정'),
          secondCallback: function () {
              var params = {};
              params["rc_idx_list"] = rc_idx;
              comAjax("/compage_proc/applicant_close",params,function(ret){
              if(ret.code=="00"){
                  location.reload();
              }else{
                  commonAlert(ret.msg,function(){});
                  return;
              }
          });
          }
      });

  }


  function fSetapplicantClose(rc_idx){
    openPopup('confirm', {
          content:'<p>'+t('마감 처리 하시겠습니까?')+'</p>',
          firstButton: t('취소'),
          secondButton: t('마감'),
          secondCallback: function () {
              var params = {};
              params["rc_idx_list"] = rc_idx;
              comAjax("/compage_proc/applicant_end",params,function(ret){
              if(ret.code=="00"){
                  location.reload();
              }else{
                  commonAlert(ret.msg,function(){});
                  return;
              }
          });
          }
      });

  }

  function fPassFail(obj){
    openPopup('confirm', {
          content:'<p>'+t('저장 하시겠습니까?')+'</p>',
          firstButton: t('취소'),
          secondButton: t('변경'),
          secondCallback: function () {
              var params = {};
              params["mq_idx"] = $(obj).data('mq-idx');
              params["mq_status"] = $(obj).val();
              params["mq_memo"] = $(obj).parent().find('textarea').val();
              comAjax("/compage_proc/resume_pass_fail",params,function(ret){
                //console.log(ret);
                if(ret.code=="00"){
                    commonAlert(t("변경되었습니다."),function(){ location.reload(); });
                }else{
                    commonAlert(ret.msg,function(){});
                    return;
                }
          });
          }
      });

  }

</script>
