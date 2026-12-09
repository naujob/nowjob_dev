<?php
class goodsModel extends MY_Model {
   	function __construct() {
    	parent::__construct();
	}

	///////////////////////////////////////////////////////////////////////////
	// 상품 처리
	///////////////////////////////////////////////////////////////////////////

	//상품 테이블 리스트
	function getGoodsList($params)
	{
		//컬럼
		$cols = [
			"aa.gd_idx",
			"aa.show_yn",
			"aa.gd_code",
			"aa.gd_adm_code",
			"aa.gd_erp_code",
			"aa.gd_name",
			"aa.gd_list_name",
			"aa.gd_sub_name",
			"aa.gd_status",
			"aa.gd_s_price",
			"aa.gd_p_price",
			"aa.gd_i_price",
			"aa.bd_idx",
			"aa.gd_img_type",
			"aa.gd_img_main",
			"aa.gd_img_list",
			"aa.gd_img_main_url",
			"aa.gd_img_list_url",
			"aa.gd_stock",
			"aa.gd_sort",
			"aa.gd_keyword",
			"aa.gd_cm3",
			"aa.gd_make",
			"aa.gd_origin",
			"aa.gd_stock_yn",
			"aa.gd_option_yn",
			"aa.gd_option_add_type",
			"aa.gd_certi_file",
			"aa.gd_pc_desc",
			"aa.gd_m_desc",
			"aa.gd_detail_pay",
			"aa.gd_detail_delivery",
			"aa.gd_detail_claim",
			"aa.gd_detail_claim_deny",
			"aa.gd_detail_service",
			"aa.gd_detail_pay",
			"aa.gd_adddlv_type",
			"aa.st_admin_type",
			"(case when aa.gd_adddlv_type='today' then '당일배송' when aa.gd_adddlv_type = 'etc' then '기타' else '' end) as gd_adddlv_type_nm ",
			"aa.gd_adddlv_txt",
			"aa.reg_id",
			"aa.up_id",
			"aa.reg_dt",
			"aa.up_dt",
			"cp.gc_name",
			"cp.gc_won",
			"cp.gc_won_type",
			"
			(case when gc_won_type = 'WON' then '원'
				when gc_won_type = 'PER' then '%'
				else '' end) as gc_won_type_nm
			",
			"
			(case when gd_status = 'Y' then '노출'
				when gd_status = 'S' then '품절'
				when gd_status = 'N' then '비노출'
				else '' end) as gd_status_nm
			",
			"
			(case when gd_img_type = 'img' then '이미지'
				when gd_img_type = 'url' then 'URL'
				else '' end) as gd_img_type_nm
			",
			"
			(case when gd_stock_yn = 'Y' then '사용'
				when gd_stock_yn = 'N' then '미사용'
				else '' end) as gd_stock_yn_nm
			",
			"bb.bd_name",
			"ct.all_cate_name",
			"dv.dv_name",

		];

		//카테고리 처리
		$add_where = "";
		if($params["gd_cate3"]!=""){
			$add_where .= " and ct_depth3_idx = '".$this->inject($params["gd_cate3"])."' ";
		}else if($params["gd_cate2"]!=""){
			$add_where .= " and ct_depth2_idx = '".$this->inject($params["gd_cate2"])."' ";
		}else if($params["gd_cate1"]!=""){
			$add_where .= " and ct_depth1_idx = '".$this->inject($params["gd_cate1"])."' ";
		}

		//바디
		$body = "
			vw_goods aa
				left join st_brand bb
					on aa.bd_idx = bb.bd_idx
				left join (
					select
					     aa.gc_name
					    ,aa.gc_won
					    ,aa.gc_won_type
					    ,bb.gd_idx
					FROM st_goods_coupon aa
					    inner join st_goods_coupon_list bb
					        on aa.gc_idx = bb.gc_idx
					    inner join (
					        SELECT gd_idx,max(aa.gc_idx) as gc_idx
					        FROM st_goods_coupon aa
					            inner join st_goods_coupon_list bb
					                on aa.gc_idx = bb.gc_idx
					        where aa.gc_sdate <=now() and gc_edate >= now()
					        group by gd_idx
					    ) cc
					        on bb.gc_idx = bb.gc_idx and bb.gd_idx = cc.gd_idx and aa.gc_idx = cc.gc_idx
				) cp on aa.gd_idx = cp.gd_idx
				left join (
					SELECT bb.gd_idx
						,GROUP_CONCAT(CONCAT(ct_depth1_name
					              ,(case when ct_depth2_name ='' then '' else CONCAT('>',ct_depth2_name)  end)
					              ,(case when ct_depth3_name ='' then '' else CONCAT('>',ct_depth3_name)  end)
					             ) separator ';') as all_cate_name
					             ,bb.ct_idx
					FROM `st_category` aa
						inner join st_goods_category bb
					    	on aa.ct_idx = bb.ct_idx
					where 1=1  $add_where
					group by bb.gd_idx
				) ct on aa.gd_idx = ct.gd_idx
				left join st_delivery dv
					on aa.dv_idx = dv.dv_idx

		";

		//조건
		$where = [];
		if($params["search_value"]!=""){
			$keyword = str_replace(" ","",str_replace("-","",strtolower($params["search_value"])));
			if($params["search_type"]==""){
				$where[] = 	" and (REPLACE(REPLACE(LOWER(gd_name),'-',''),' ','') like '%".$this->inject($keyword)."%' or REPLACE(REPLACE(LOWER(gd_code),'-',''),' ','') like '%".$this->inject($keyword)."%'  or REPLACE(REPLACE(LOWER(gd_sub_name),'-',''),' ','') like '%" .$this->inject($keyword)."%')  ";
			}else if($params["search_type"]=="goods_code"){
				$where[] = 	" and (REPLACE(REPLACE(LOWER(gd_code),'-',''),' ','') like '%".$this->inject($keyword)."%')  ";
			}else if($params["search_type"]=="goods_name"){
				$where[] = 	" and (REPLACE(REPLACE(LOWER(gd_name),'-',''),' ','') like '%".$this->inject($keyword)."%')  ";
			}else if($params["search_type"]=="goods_sub_name"){
				$where[] = 	" and (REPLACE(REPLACE(LOWER(gd_sub_name),'-',''),' ','') like '%".$this->inject($keyword)."%')  ";
			}
		}

		if($params["bd_idx"]!=""){
			$where[] = 	" and (aa.bd_idx = '".$this->inject($params["bd_idx"])."')  ";
		}

		if($params["gd_status"]!="R"){
			$where[] = 	" and (gd_status!='R')  ";
		}

		if($params["gd_status"]!=""){
			$where[] = 	" and (gd_status = '".$this->inject($params["gd_status"])."')  ";
		}

		if(isset($params["ignore_idx"]) && $params["ignore_idx"]!=""){
			$where[] = 	" and aa.gd_idx !='".$this->inject($params["ignore_idx"])."'  ";
		}

		if($params["gd_cate1"]!="" || $params["gd_cate2"]!="" || $params["gd_cate3"]!=""){
			$where[] = 	" and ct.ct_idx !=''  ";
		}

		if(isset($params["st_admin_type"]) && ($params["st_admin_type"]=="store")){
			$where[] = " and aa.st_admin_type = 'store' ";
		}

		$where[] = " and aa.gd_type = '' ";

        $groupby = " group by aa.gd_idx ";

		//정렬
		$order_by = "aa.gd_idx desc";

   		return $this->db_paging_list($cols,$body,$where,$order_by,$params["page"],$params["pagesize"],$groupby,false);
   	}


	//등록데이터 가져오기
	function getRegistRelGoodsList($gd_idx,$type="",$sub_type = ""){
		$mm_idx = $this->user->getUserIdx();
		$join_data = "";
		$add_column = "";
		if($type=="rel_goods"){
			$add_column = "
				,cp.gc_name
				,cp.gc_won
				,cp.gc_won_type
				,(case when gd_stock_yn='Y' and ((gd_stock = 0 and gd_option_yn = 'N') or (gd_option_yn = 'Y' and gg_stock = 0)) then 'Y' else 'N' end) as sold_out
			";
			$join_data = "
				inner join st_goods_rel_goods bb
					on aa.gd_idx = bb.rel_gd_idx
				left join st_goods_wish gw
        			on aa.gd_idx = gw.gd_idx and gw.mm_idx = '$mm_idx'
        		left join (
					select
					     aa.gc_name
					    ,aa.gc_won
					    ,aa.gc_won_type
					    ,bb.gd_idx
					FROM st_goods_coupon aa
					    inner join st_goods_coupon_list bb
					        on aa.gc_idx = bb.gc_idx
					    inner join (
					        SELECT gd_idx,max(aa.gc_idx) as gc_idx
					        FROM st_goods_coupon aa
					            inner join st_goods_coupon_list bb
					                on aa.gc_idx = bb.gc_idx
					        where aa.gc_sdate <=now() and gc_edate >= now()
					        group by gd_idx
					    ) cc
				     on bb.gc_idx = bb.gc_idx and bb.gd_idx = cc.gd_idx and aa.gc_idx = cc.gc_idx
				) cp on aa.gd_idx = cp.gd_idx
				left join (
				    SELECT gd_idx,sum(gg_stock) as gg_stock
				    FROM `st_goods_option_list`
				    group by gd_idx
				) dd on aa.gd_idx = dd.gd_idx
				where bb.gd_idx = '$gd_idx'
				group by aa.gd_idx
				order by bb.rg_sort asc,bb.rg_idx desc
			";
		}else if($type=="display"){
			$join_data = "
				inner join st_display_goods bb
					on aa.gd_idx = bb.gd_idx
				left join st_goods_wish gw
        			on aa.gd_idx = gw.gd_idx and gw.mm_idx = '$mm_idx'
				where bb.ds_idx = '$gd_idx'
				and bb.ds_type = '$sub_type'
				group by aa.gd_idx
				order by bb.pg_sort asc,bb.pg_idx desc
			";
		}else if($type=="plan"){
			$join_data = "
				inner join st_plan_goods bb
					on aa.gd_idx = bb.gd_idx
				left join st_goods_wish gw
        			on aa.gd_idx = gw.gd_idx and gw.mm_idx = '$mm_idx'
				where bb.pl_idx = '$gd_idx'
				group by aa.gd_idx
				order by bb.pg_sort asc,bb.pg_idx desc
			";
		}else if($type=="plan_category"){
			$join_data = "
				inner join st_plan_goods bb
					on aa.gd_idx = bb.gd_idx
				left join st_goods_wish gw
        			on aa.gd_idx = gw.gd_idx and gw.mm_idx = '$mm_idx'
				where bb.pc_idx = '$gd_idx'
				and bb.pc_idx <> 0
				group by aa.gd_idx
				order by bb.pg_sort asc,bb.pg_idx desc
			";
		}else if($type=="estimate"){
			$join_data = "
				inner join st_estimate_goods bb
					on aa.gd_idx = bb.gd_idx
				left join st_goods_wish gw
        			on aa.gd_idx = gw.gd_idx and gw.mm_idx = '$mm_idx'
				where bb.em_idx = '$gd_idx'
				and bb.em_idx <> 0
				order by bb.eg_idx asc
			";
		}else if($type=="coupon"){
			$join_data = "
				inner join st_goods_coupon_list bb
					on aa.gd_idx = bb.gd_idx
				left join st_goods_wish gw
        			on aa.gd_idx = gw.gd_idx and gw.mm_idx = '$mm_idx'
				where bb.gc_idx = '$gd_idx'
				group by aa.gd_idx
				order by bb.cl_idx asc
			";
		}else if($type=="banner"){
			$join_data = "
				inner join st_banner_goods bb
					on aa.gd_idx = bb.gd_idx
				left join st_goods_wish gw
        			on aa.gd_idx = gw.gd_idx and gw.mm_idx = '$mm_idx'
				where bb.bn_idx = '$gd_idx'
				group by aa.gd_idx
				order by bb.bg_idx asc
			";
		}

		$sql = "
			SELECT aa.gd_idx
				,aa.show_yn
				,aa.gd_name
				,aa.gd_list_name
				,aa.gd_sub_name
				,aa.gd_code
				,aa.gd_name
				,aa.gd_s_price
				,aa.gd_p_price
				,aa.gd_i_price
				,aa.gd_img_type
				,aa.gd_img_main
				,aa.gd_img_list
				,aa.gd_img_main_url
				,aa.gd_img_list_url
				,(case when gw.gd_idx is null then 'N' else 'Y' end) as wish_yn
				$add_column
			FROM vw_goods aa
			$join_data
		";

		$result = $this->db->query($sql);
		return $result->result_array();
	}

	///////////////////////////////////////////////////////////////////////////
	// 브랜드 처리
	///////////////////////////////////////////////////////////////////////////

	//브랜드 리스트
	function getBrandList($params,$orderby = "aa.bd_idx desc")
	{
		//컬럼
		$cols = [
			"aa.*",
		];

		//바디
		$body = "
			st_brand aa
		";

		//조건
		$where = [];
		if($params["search_value"]!=""){
			if($params["search_type"]==""){
				$where[] = 	" and (bd_name like '%".$this->inject($params["search_value"])."%' )  ";
			}else if($params["search_type"]=="title"){
				$where[] = 	" and (bd_name like '%".$this->inject($params["search_value"])."%')  ";
			}
		}

		//정렬
		$order_by = $orderby;

   		return $this->db_paging_list($cols,$body,$where,$order_by,$params["page"],$params["pagesize"]);
   	}
}
