-- 관리자 사이드바에 '검색어 설정' 메뉴 추가
-- 사이드바는 st_admin_menu 테이블에서 만들어진다 (Admin.php getAdminMenuList).
-- 컬럼: am_type, am_idx, am_parent, am_name, am_url, am_depth, am_status, am_sort, am_child_list, am_hidden, reg_id, up_id, reg_dt, up_dt
-- 기준 행: '운영자 계정관리'(/admin/setting/manage/user, am_idx 490, am_parent 52, am_depth 3)
--   → 새 메뉴는 같은 상위 메뉴(am_parent)·같은 깊이(am_depth)·같은 am_type·같은 reg_id로 넣는다.
-- 실행 전 확인: 아래 1번 SELECT에서 기준 행이 1행 나와야 한다.
-- 실행: 개발 DB와 운영 DB 각각에 실행. 운영 DB는 실행 전에 사용자 확인 필요 (DB 변경)
-- 같은 SQL을 두 번 실행해도 중복으로 들어가지 않는다 (NOT EXISTS 조건).

-- 1) 사전 확인 (읽기 전용)
SELECT am_type, am_idx, am_parent, am_depth, am_sort, am_name, am_url, am_status, am_hidden, reg_id
FROM st_admin_menu
WHERE am_url IN ('/admin/setting/manage/user', '/admin/setting/popular_keyword');

-- 2) 메뉴 추가
INSERT INTO st_admin_menu (am_type, am_parent, am_name, am_url, am_depth, am_sort, am_status, am_child_list, am_hidden, reg_id, up_id, reg_dt)
SELECT src.am_type,
       src.am_parent,
       '검색어 설정',
       '/admin/setting/popular_keyword',
       src.am_depth,
       (SELECT IFNULL(MAX(m.am_sort), 0) + 1 FROM st_admin_menu m WHERE m.am_parent = src.am_parent),
       'Y',
       '',
       'N',
       src.reg_id,
       src.reg_id,
       CURRENT_TIMESTAMP
FROM (
    SELECT am_type, am_parent, am_depth, reg_id
    FROM st_admin_menu
    WHERE am_url = '/admin/setting/manage/user'
    LIMIT 1
) src
WHERE NOT EXISTS (
    SELECT 1 FROM st_admin_menu WHERE am_url = '/admin/setting/popular_keyword'
);

-- 3) 결과 확인: 새 행의 am_type, am_parent(52), am_depth(3)가 기준 행과 같아야 한다
SELECT am_type, am_idx, am_parent, am_depth, am_sort, am_name, am_url, am_status, am_hidden, reg_id, reg_dt
FROM st_admin_menu
WHERE am_url IN ('/admin/setting/manage/user', '/admin/setting/popular_keyword');
