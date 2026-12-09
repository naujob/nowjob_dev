/* st_goods 뷰 */
CREATE OR REPLACE VIEW vw_goods as 
SELECT aa.*
	,ct.ct_idx
	,ct.ct_depth1_idx
	,ct.ct_depth2_idx
	,ct.ct_depth3_idx
	,(case when (cc.bd_idx is null or (cc.bd_idx is not null and cc.show_yn = 'Y')) then 'Y' else 'N' end) as show_yn
FROM st_goods aa 
    left join st_goods_category bb on aa.gd_idx = bb.gd_idx 
    left join st_category ct on bb.ct_idx = ct.ct_idx
    left join st_goods_display cc 
        on aa.bd_idx = cc.bd_idx and ct.ct_depth1_idx = cc.ct1_idx and ct.ct_depth2_idx = cc.ct2_idx and ct.ct_depth3_idx = cc.ct3_idx
    inner join st_setting dd on dd.st_type = 'shopping'
where (
	(dd.st_store_code = 'admin' or dd.st_store_code = 'STORE-0181-065F-35D5' or dd.st_store_code = 'STORE-30A5-7127-5459' or dd.st_store_code = 'STORE-6179-C62F-B6B9')
	 or (dd.st_store_code != 'admin' and dd.st_store_type !='STORE-0181-065F-35D5' and dd.st_store_type !='STORE-30A5-7127-5459'  and dd.st_store_type !='STORE-6179-C62F-B6B9'  and (cc.ds_idx is null or cc.show_yn = 'Y'))
)
