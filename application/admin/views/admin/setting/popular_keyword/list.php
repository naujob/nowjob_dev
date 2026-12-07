<?php
// 목록 행마다 쓰는 값은 미리 정리한다 (화면 출력은 htmlspecialchars로 이스케이프)
$rows = isset($result_list) ? $result_list : [];
$total_cnt = count($rows);
?>
<div class="contents-search">
    <h3 class="sub-title mb-10">검색어 설정</h3>
    <p class="mb-10">모바일 검색창을 열었을 때 '인기 검색어'에 보일 검색어를 관리합니다.<br>
        노출 = 예인 검색어만, 아래 순서대로 보입니다. 최근 7일 검색이 많은 검색어는 자동으로 함께 보입니다.</p>

    <div class="search-box">
        <table>
            <colgroup>
                <col width="150px"/>
                <col width="1350px"/>
            </colgroup>
            <tbody>
            <tr>
                <th scope="row">새 검색어</th>
                <td class="inline-wrap">
                    <input type="text" id="kwNewKeyword" maxlength="50" placeholder="검색어를 입력해주세요." style="width:300px;">
                    <select id="kwNewUse">
                        <option value="Y">노출</option>
                        <option value="N">숨김</option>
                    </select>
                    <button type="button" class="btn-m btn-type6 w100 btnAdd" style="width:auto;">추가</button>
                </td>
            </tr>
            </tbody>
        </table>
    </div>

    <div class="search-result">
        <table class="table-type2">
            <colgroup>
                <col width="80" />
                <col width="260" />
                <col width="120" />
                <col width="120" />
                <col width="200" />
            </colgroup>
            <thead>
            <tr>
                <th scope="col">순서</th>
                <th scope="col">검색어</th>
                <th scope="col">노출</th>
                <th scope="col">순서 변경</th>
                <th scope="col">관리</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($total_cnt == 0) : ?>
                <tr>
                    <td colspan="5" class="tc pb-20 pt-20">등록된 검색어가 없습니다.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($rows as $key => $row) : ?>
                <?php
                $up_idx = ($key == 0) ? "" : $rows[$key - 1]["pk_idx"];
                $down_idx = ($key == $total_cnt - 1) ? "" : $rows[$key + 1]["pk_idx"];
                ?>
                <tr data-pk_idx="<?= (int) $row["pk_idx"] ?>" data-up_idx="<?= $up_idx ?>" data-down_idx="<?= $down_idx ?>">
                    <td><?= $key + 1 ?></td>
                    <td>
                        <input type="text" class="inpKeyword" maxlength="50" value="<?= htmlspecialchars($row["pk_keyword"], ENT_QUOTES, 'UTF-8') ?>" style="width:220px;">
                    </td>
                    <td>
                        <select class="selUse">
                            <option value="Y" <?= $row["pk_use_yn"] == "Y" ? "selected" : "" ?>>노출</option>
                            <option value="N" <?= $row["pk_use_yn"] == "N" ? "selected" : "" ?>>숨김</option>
                        </select>
                    </td>
                    <td>
                        <?php /* 화살표는 관리자 공통 CSS(hook.css)의 .btnUp / .btnDown 이미지로 그린다. 글자(▲▼)를 같이 넣으면 화살표가 두 개 보이므로 넣지 않는다 */ ?>
                        <?php if ($up_idx !== "") : ?>
                            <a href="javascript:void(0);" class="btnUp"></a>
                        <?php endif; ?>
                        <?php if ($down_idx !== "") : ?>
                            <a href="javascript:void(0);" class="btnDown"></a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="javascript:void(0);" class="btn-xs btn-type3 btnSave" style="width:auto;">저장</a>
                        <a href="javascript:void(0);" class="btn-xs btn-type4 btnDelete" style="width:auto;">삭제</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
	// 검색어 등록
	$(".btnAdd").click(function(){
		var keyword = $.trim($("#kwNewKeyword").val());
		var params = {};
		params["proc_mode"] = "insert";
		params["keyword"] = keyword;
		params["use_yn"] = $("#kwNewUse").val();
		comAjax("/admin/setting/popular_keyword/proc",params,function(result){
			if(result.code == "00"){
				COMMON.alert(result.msg,function(){
					location.reload();
				});
			}else{
				COMMON.alert(result.msg);
			}
		});
	});

	// 검색어 수정 (검색어 문구, 노출 여부)
	$(".btnSave").click(function(){
		var $tr = $(this).closest("tr");
		var params = {};
		params["proc_mode"] = "update";
		params["pk_idx"] = $tr.attr("data-pk_idx");
		params["keyword"] = $.trim($tr.find(".inpKeyword").val());
		params["use_yn"] = $tr.find(".selUse").val();
		comAjax("/admin/setting/popular_keyword/proc",params,function(result){
			if(result.code == "00"){
				COMMON.alert(result.msg,function(){
					location.reload();
				});
			}else{
				COMMON.alert(result.msg);
			}
		});
	});

	// 검색어 삭제
	$(".btnDelete").click(function(){
		var pk_idx = $(this).closest("tr").attr("data-pk_idx");
		COMMON.confirm("삭제 하시겠습니까?",function(){
			var params = {};
			params["proc_mode"] = "delete";
			params["pk_idx"] = pk_idx;
			comAjax("/admin/setting/popular_keyword/proc",params,function(result){
				if(result.code == "00"){
					COMMON.alert(result.msg,function(){
						location.reload();
					});
				}else{
					COMMON.alert(result.msg);
				}
			});
		},function(){
		});
	});

	// 순서 변경 (▲: 위 항목과 맞바꿈, ▼: 아래 항목과 맞바꿈)
	function sortChange($tr, target_idx){
		var params = {};
		params["proc_mode"] = "sort_change";
		params["pk_idx"] = $tr.attr("data-pk_idx");
		params["target_idx"] = target_idx;
		comAjax("/admin/setting/popular_keyword/proc",params,function(result){
			if(result.code == "00"){
				location.reload();
			}else{
				COMMON.alert(result.msg);
			}
		});
	}
	$(".btnUp").click(function(){
		var $tr = $(this).closest("tr");
		sortChange($tr, $tr.attr("data-up_idx"));
	});
	$(".btnDown").click(function(){
		var $tr = $(this).closest("tr");
		sortChange($tr, $tr.attr("data-down_idx"));
	});
</script>
