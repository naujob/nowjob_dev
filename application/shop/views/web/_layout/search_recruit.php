<style>
  :root {

    /* page-recruit 폰트 크기 변수 (기본 15px 기준) */
    --page-recruit-font-size: 15px;
    --page-recruit-font-size-xs: 9px;      /* 9px */

    --page-recruit-font-size-10: 10px;     /* 10px */
    --page-recruit-font-size-sm: 12px;      /* 12px */
    --page-recruit-font-size-13: 13px;     /* 13px */
    --page-recruit-font-size-md: 14px;     /* 14px */
    --page-recruit-font-size-base: 15px;      /* 15px */
    --page-recruit-font-size-lg: 16px;     /* 16px */
    --page-recruit-font-size-18: 18px;      /* 18px */
    --page-recruit-font-size-xl: 21px;     /* 21px */
    --page-recruit-font-size-2xl: 27px;     /* 27px */
}

  dl,
  dt,
  dd,
  ul,
  ol,
  menu,
  li {
    list-style: none;
  }

  .search-option1 {
    width: 100%;
    height: 450px;
    margin-top: 15px;
    display: flex;
    flex-direction: column;
    font-family: sans-serif;
  }

  .search-cont {
    padding: 20px;
    background: #ffffff;
    display: flex;
    border: 1px solid #E8E8E8;
    border-radius: 5px 5px 0 0;
  }

  .search-input {
    display: flex;
    align-items: center;
    height: 100%;
    width: 50%;
  }

  .search-cnt {
    display: flex;
    align-items: center;
    height: 100%;
    width: 50%;
    font-size: 1rem;
    justify-content: flex-end;
  }

  .search-cnt .addr_sel_cnt {
    color: #57CCAF;
    font-weight: 600;
    margin: 0 5px;
  }

  .search-input input {
    flex: 1;
    height: 45px;
    padding: 5px 10px;
    font-size: var( --page-recruit-font-size-lg);
    background-color: #fff;
    border: 1px solid #E8E8E8;
    border-radius: 3px;
  }

  .search-input .icon {
    margin-left: 5px;
  }

  .addr_list {
    flex: 1 1 auto;
    display: flex;
    flex-direction: row;
    min-height: 100px;
  }

  .search_addr,
  .addr_dept,
  .addr_dept1,
  .addr_dept2,
  .addr_dept3 {
    display: flex;
    flex-direction: column;
    height: 100%;
  }

  .search_addr {
    width: 100%;
    border: 1px solid #E8E8E8;
    border-bottom: 0px;
  }

  .addr_dept {
    width: 100%;
    display: flex;
    flex-direction: row;
    border: 1px solid #E8E8E8;
    border-bottom: 0px;
  }

  .addr_dept1 {
    width: 25%;
    border-right: 1px solid #E8E8E8;
  }

  .addr_dept2 {
    width: 25%;
    border-right: 1px solid #E8E8E8;
  }

  .addr_dept3 {
    width: 50%;
  }

  .addr_title {
    padding: 5px 8px;
    background: #f9f9f9;
    font-weight: bold;
    flex: 0 0 auto;
    border-bottom: 1px solid #E8E8E8;
    text-align: center;
  }

  .search_addr ul,
  .addr_dept1 ul,
  .addr_dept2 ul,
  .addr_dept3 ul {
    flex: 1 1 auto;
    margin: 0;
    padding: 0;
    list-style: none;
    overflow-y: auto;
  }

  .addr_dept1 ul li.selectable:hover,
  .addr_dept2 ul li.selectable:hover,
  .addr_dept1 ul li.selectable.addr_on,
  .addr_dept2 ul li.selectable.addr_on {
    background-color: #31A182;
    color: #fff;
  }

  .search_addr ul li {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0;
    position: relative;
    font-size: 1rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    cursor: pointer;
  }

  .search_addr ul li label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    cursor: pointer;
  }

  .search_addr ul li label:hover,
  .search_addr ul li.addr_on label {
    background-color: #fff;
    color: #31A182;
  }

  .search_addr ul li .text {
    flex: 1;
    overflow: hidden;
    white-space: nowrap;
    position: relative;
    text-overflow: ellipsis;
    cursor: pointer;
    padding: 0.5rem 1rem;
    padding-left: 2rem;
  }

  .search_addr ul li input[type="checkbox"] {
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    position: absolute;
    width: 1.25rem;
    height: 1.25rem;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    opacity: 0;
    z-index: 2;
    cursor: pointer;
  }

  .search_addr ul li label::before {
    content: "";
    display: block;
    position: absolute;
    left: 5px;
    width: 1.25rem;
    height: 1.25rem;
    background: url(/resource/shop/mobile/img/ic_chkbox2025_off.svg) no-repeat 0 0;
    background-size: contain;
    border-radius: 100%;
    z-index: 1;
  }

  .search_addr ul li.addr_on label::before {
    background: url(/resource/shop/mobile/img/ic_chkbox2025_on.svg) no-repeat 0 0;
    background-size: contain;
  }

  .addr_list_sel_box {
    flex: 0 0 auto;
    max-height: 150px;
    overflow-y: auto;
    padding: 10px;
    box-sizing: border-box;
    border: 1px solid #E8E8E8;
    border-radius: 0 0 5px 5px;
  }

  .addr_dept1 ul li,
  .addr_dept2 ul li,
  .addr_dept3 ul li {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0;
    position: relative;
    font-size: 1rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    cursor: pointer;
  }

  .addr_dept1 ul li label,
  .addr_dept2 ul li label,
  .addr_dept3 ul li label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    cursor: pointer;
  }

  .addr_dept1 ul li label:hover,
  .addr_dept2 ul li label:hover,
  .addr_dept3 ul li label:hover,
  .addr_dept2 ul li.addr_on label,
  .addr_dept3 ul li.addr_on label {
    background-color: #fff;
    color: #31A182;
  }

  .addr_dept1 ul li .text,
  .addr_dept2 ul li .text,
  .addr_dept3 ul li .text {
    flex: 1;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
    cursor: pointer;
    padding: 0.5rem 1rem;
  }

  .addr_dept1 ul li input[type="checkbox"],
  .addr_dept2 ul li input[type="checkbox"],
  .addr_dept3 ul li input[type="checkbox"] {
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    position: absolute;
    width: 1.25rem;
    height: 1.25rem;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    opacity: 0;
    z-index: 2;
    cursor: pointer;
  }

  .addr_dept1 ul li label::after,
  .addr_dept2 ul li label::after,
  .addr_dept3 ul li label::after {
    content: "";
    position: absolute;
    right: 5px;
    top: 50%;
    transform: translateY(-50%);
    width: 1.25rem;
    height: 1.25rem;
    background: url(/resource/shop/mobile/img/ic_chkbox2025_off.svg) no-repeat center center;
    background-size: contain;
    border-radius: 100%;
    z-index: 1;
  }

  .addr_dept1 ul li.addr_on label::after,
  .addr_dept2 ul li.addr_on label::after,
  .addr_dept3 ul li.addr_on label::after {
    background: url(/resource/shop/mobile/img/ic_chkbox2025_on.svg) no-repeat center center;
    background-size: contain;
  }

  .search-input {
    position: relative;
  }

  .form-text {
    width: 100%;
    padding-right: 36px;
    height: 40px;
    box-sizing: border-box;
  }

  .icon-btn {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    padding: 0;
    cursor: pointer;
  }

  .icon-btn img {
    width: 20px;
    height: 20px;
  }

  .hidden {
    height: 0 !important;
    overflow: hidden !important;
    padding: 0 !important;
    margin: 0 !important;
    border: none !important;
    flex: 0 0 0 !important;
    opacity: 0;
    pointer-events: none;
  }

  .visible {
    height: auto;
    opacity: 1;
    flex: 1 1 auto;
    pointer-events: auto;
  }

  .search-option2 {
    display: flex;
    width: 100%;
    height: 450px;
    flex-direction: column;
  }

  .search-list-wrap {
    border: 1px solid #E8E8E8;
    
    border-radius: 5px 5px 0 0;
    padding-top: 5px;
    padding-bottom: 8px;
  }

  .search-list {
    display: flex;
    flex-direction: row;
    position: relative;
    margin: 0;
    overflow: hidden;
  }

  .search-list-header {
    width: 100px;
    
  }

  .search-list-header .title {
    font-weight: 700;
    padding: 10px;
  }

  .search-list-body {
    flex: 1;
    
    box-sizing: border-box;
    overflow: auto;
  }

  .align-center {
    text-align: center !important;
  }

  .search-list-options ul {
    display: flex;
    flex-wrap: nowrap;
    list-style: none;
    padding: 0;
    margin: 0;
  }



  .search-list-options li {
    position: relative;
    margin: 10px 10px 5px 10px;
    margin-left: 0;
    white-space: nowrap;
  }

  /* 업·직종 한 줄에 6개 배치 */
  .search-list-options ul:not(.left-week) {
    max-width: 500px;
    /* 6개 * 60.26px + 여백을 더 넓게 */
  }

  /* 근무요일 체크박스 크기 고정 */
  .search-list-options .left-week li label {
    display: inline-block;
    width: 59.89px;
    height: 30.91px;
    box-sizing: border-box;
    line-height: 1.2;
  }

  .search-list-option {
    color: #ACACAC;
    line-height: 1.5;
  }

  input[type="checkbox"],
  input[type="radio"] {
    display: none;
  }

  .search-list-options li label {
    cursor: pointer;
    padding: 5px 16px;
    font-size: 16px;
    color: #999;
    line-height: 1.5;
    border: 1px solid #e8e8e8;
    border-radius: 5px;
    text-align: center;
    background-color: #ffffff;
  }

  .search-list-options li label.checked {
    border: 1px solid #31A182;
    background-color: #31A182;
    color: #fff;
  }

  .search-wrap-body .filter-empty {
    display: block;
    font-size: 16px;
    color: #ACACAC;
    line-height: 80px;
    text-align: center;
    border: 1px solid #E8E8E8;
    border-radius: 0 0 5px 5px;
    min-height: 82px;
  }

  .search-wrap-body .filter-empty.on {
    display: none;
  }

  .search-wrap-body .filter-box {
    display: none;
    border: 1px solid #E8E8E8;
    border-radius: 0 0 5px 5px;
    min-height: 82px;
    padding: 10px;
  }

  .search-wrap-body .filter-box.on {
    display: flex;
    gap: 5px;
  }

  .search-wrap-body.on .filter-empty,
  .search-wrap-body.on .filter-box {
    border-radius: 5px;
  }

  .filter-box .search-selected-filters {
    position: relative;
  }

  .filter-box .search-selected-filters:after {
    display: block;
    clear: both;
    content: ''
  }

  .filter-box .search-selected-filters .searchSelBtn {
    float: left;
    padding: 6px 3px 0 0;
    font-size: 12px;
    color: #333
  }

  .filter-box .search-selected-filters .searchAddrBtn,
  .filter-box .search-selected-filters .searchSelBtn {
    float: left;
    margin-right: 5px;
    margin-bottom: 5px;
    padding: 5px 10px 4px;
    font-size: var( --page-recruit-font-size-lg);
    border: 1px solid #eee;
    border-radius: 5px;
    line-height: 1;
    color: #333;
    background-color: #f9f9f9;
    transition: background-color .5s;
    cursor: pointer;
  }

  .filter-box .search-selected-filters .searchAddrBtn .selBtnclose,
  .filter-box .search-selected-filters .searchSelBtn .selBtnclose {
    display: inline-block;
    background-repeat: no-repeat;
    background-image: url("data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxNiIgaGVpZ2h0PSIxNiIgZmlsbD0iIzMzMyIgY2xhc3M9ImJpIGJpLXgiIHZpZXdCb3g9IjAgMCAxNiAxNiI+CiAgPHBhdGggZD0iTTQuNjQ2IDQuNjQ2YS41LjUgMCAwIDEgLjcwOCAwTDggNy4yOTNsMi42NDYtMi42NDdhLjUuNSAwIDAgMSAuNzA4LjcwOEw4LjcwNyA4bDIuNjQ3IDIuNjQ2YS41LjUgMCAwIDEtLjcwOC43MDhM OCA4LjcwN2wtMi42NDYgMi42NDdhLjUuNSAwIDAgMS0uNzA4LS43MDhMNy4yOTMgOCA0LjY0NiA1LjM1NGEuNS41IDAgMCAxIDAtLjcwOCIvPgo8L3N2Zz4=");
    overflow: hidden;
    width: 16px;
    height: 16px;
    margin: -2px 0 0 3px;
    font-size: 0;
    text-indent: -3000em;
    vertical-align: middle;
    background-position: center;
    background-size: contain;
    transition: transform ease 0.2s;
    cursor: pointer;
  }

  .filter-box .search-selected-filters .searchAddrBtn:hover,
  .filter-box .search-selected-filters .searchSelBtn:hover {
    background-color: #eee
  }

  .filter-box .search-selected-filters .searchAddrBtn:hover .selBtnclose,
  .filter-box .search-selected-filters .searchSelBtn:hover .selBtnclose {
    -ms-transform: rotate(90deg);
    transform: rotate(90deg)
  }

  .search-wrap {
    width: 100%;
    display: -webkit-box;
    display: -ms-flexbox;
    display: flex;
    position: relative;
    -webkit-box-orient: vertical;
    -webkit-box-direction: normal;
    -ms-flex-direction: column;
    flex-direction: column;
    border: 1px solid #E8E8E8;
    border-radius: 10px;
    background: #fff;
    margin-bottom: 15px;
  }

  .search-wrap-header {
    position: relative;
    padding: 10px 10px;
    background: #ffffff;
    border-radius: 10px 10px 0 0;
  }

  .search-wrap-title {
    font-weight: 700;
  }

  .search-wrap-title em {
    display: inline-block;
    font-style: normal;
    color: #1B9D7D;
  }

  .search-wrap-header:after {
    content: "";
    display: table;
    clear: both;
  }

  .search-wrap-body {
    position: relative;
    padding: 0 10px 10px 10px;
    margin-top: -10px;
    -webkit-box-flex: 1;
    -ms-flex: 1;
    flex: 1;
    overflow: hidden;
  }

  .search-wrap-body.on {
    padding: 10px;
    margin-top: 0px;
  }

  .search-wrap-reset {
    position: absolute;
    right: 10px;
    top: 7px;
  }

  .search-wrap-reset a {
    display: inline-block;
    padding: 5px 10px 4px;
    line-height: 1;
    color: #000 !important;
    font-size: var( --page-recruit-font-size-lg);
    transition: all .3s
  }

  .search-wrap-reset a span {
    display: inline-block;
    background-repeat: no-repeat;
    background-image: url("data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxNiIgaGVpZ2h0PSIxNiIgZmlsbD0iIzMzMyIgY2xhc3M9ImJpIGJpLXgiIHZpZXdCb3g9IjAgMCAxNiAxNiI+CiAgPHBhdGggZD0iTTQuNjQ2IDQuNjQ2YS41LjUgMCAwIDEgLjcwOCAwTDggNy4yOTNsMi42NDYtMi42NDdhLjUuNSAwIDAgMSAuNzA4LjcwOEw4LjcwNyA4bDIuNjQ3IDIuNjQ2YS41LjUgMCAwIDEtLjcwOC43MDhM OCA4LjcwN2wtMi42NDYgMi42NDdhLjUuNSAwIDAgMS0uNzA4LS43MDhMNy4yOTMgOCA0LjY0NiA1LjM1NGEuNS41IDAgMCAxIDAtLjcwOCIvPgo8L3N2Zz4=");
    overflow: hidden;
    width: 16px;
    height: 16px;
    margin: -2px 0 0 3px;
    font-size: 0;
    text-indent: -3000em;
    vertical-align: middle;
    background-position: center;
    background-size: contain;
    transition: transform ease 0.2s;
  }

  .search-wrap-reset a:hover span {
    -ms-transform: rotate(90deg);
    transform: rotate(90deg)
  }

  .search-wrap-part-reset {
    display: none;
    position: absolute;
    right: 10px;
    bottom: 14px;
    margin-right: 14px;
    margin-bottom: 12px;
    border: 1px solid #E8E8E8;
    border-radius: 5px;
    color: #333;
    cursor: pointer;
  }

  .search-wrap-part-reset.on {
    display: block;
  }

  .search-wrap-part-reset a {
    display: inline-block;
    padding: 5px 10px 4px;
    line-height: 1;
    color: #333;
    background-color: #fafafa;
    border-radius: 4px;
    font-size: var( --page-recruit-font-size-lg);
    transition: all .3s
  }

  .search-wrap-part-reset a span {
    display: inline-block;
    background-repeat: no-repeat;
    background-image: url("data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxNiIgaGVpZ2h0PSIxNiIgZmlsbD0iIzMzMyIgY2xhc3M9ImJpIGJpLXgiIHZpZXdCb3g9IjAgMCAxNiAxNiI+CiAgPHBhdGggZD0iTTQuNjQ2IDQuNjQ2YS41LjUgMCAwIDEgLjcwOCAwTDggNy4yOTNsMi42NDYtMi42NDdhLjUuNSAwIDAgMSAuNzA4LjcwOEw4LjcwNyA4bDIuNjQ3IDIuNjQ2YS41LjUgMCAwIDEtLjcwOC43MDhM OCA4LjcwN2wtMi42NDYgMi42NDdhLjUuNSAwIDAgMS0uNzA4LS43MDhMNy4yOTMgOCA0LjY0NiA1LjM1NGEuNS41IDAgMCAxIDAtLjcwOCIvPgo8L3N2Zz4=");
    overflow: hidden;
    width: 16px;
    height: 16px;
    margin: -2px 0 0 3px;
    font-size: 0;
    text-indent: -3000em;
    vertical-align: middle;
    background-position: center;
    background-size: contain;
    transition: transform ease 0.2s;
  }

  .search-wrap-part-reset a:hover span {
    -ms-transform: rotate(90deg);
    transform: rotate(90deg)
  }

  .search-option {
    display: none;
    padding: 10px;
  }
.search-option.search-option1.on {
  height: 388px;
}
  .search-option.on {
    display: flex;
    height: 295px;
  }

  .searchOptionBtnWrap {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    padding: 10px;
    height: 45px;
  }

  .searchOptionBtn {
    background-color: #ffffff;
    color: #222222;
    font-size: 16px;
    line-height: 1.5;
    text-align: center;
    padding: 7px 16px;
    border: 1px solid #E8E8E8;
    border-radius: 5px;
    position: relative;
    display: flex;
    align-items: center;
    gap: 5px;
    cursor: pointer;
    width: 110px;
   
  }

  .searchOptionBtn.on {
    border: 1px solid #ADAEB9;
  }

  .searchOptionBtn span {
    display: inline-block;
    background-repeat: no-repeat;
    background-image: url("data:image/svg+xml;utf8,%3Csvg%20width%3D%228%22%20height%3D%226%22%20viewBox%3D%220%200%208%206%22%20fill%3D%22none%22%20xmlns%3D%22http%3A//www.w3.org/2000/svg%22%3E%3Cpath%20opacity%3D%221%22%20d%3D%22M3.19%204.876a1%201%200%200%200%201.62%200l2.376-3.29A1%201%200%200%200%206.376%200H1.624a1%201%200%200%200-.811%201.585l2.375%203.291z%22%20fill%3D%22%23000%22/%3E%3C/svg%3E");
    overflow: hidden;
    width: 8px;
    height: 6px;
    margin-bottom: -2px;
    margin-left: auto;
    font-size: 0;
    text-indent: -3000em;
    vertical-align: middle;
    background-position: center;
    background-size: contain;
    transition: transform ease 0.2s;
  }

  .searchOptionBtn.on span {
    transform: rotate(180deg);
  }

  /* 나이 그룹 스타일 20250922*/
  .search-list-options .age-group li label {
    width: 59.89px;
    height: 30.91px;
    /* box-sizing: border-box; */
    line-height: 1.2;
    display: inline-block;
  }

  /* 나이 그룹 스타일 20250922*/
  .search-list-options .age-group li {
    width: 59.89px;
    height: 27.99px;
    /* box-sizing: border-box; */

    line-height: 1.2;
  }

  /* 나이 그룹 텍스트 가운데 정렬 */
  .search-list-options .age-group li label {
    text-align: center;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  /* 근무형태 스타일 20250923 */
  .search-list-options ul.work-type li label {
    display: inline-block;
    width: 60.26px;
    height: 31.11px;
    padding: 5px 8px;
    box-sizing: border-box;
    line-height: 1.2;
  }
</style>
<div class="search-wrap<?php echo isset($search_wrap_class) ? ' ' . $search_wrap_class : ''; ?>">

  <div class="search-wrap-header">
    <p class="search-wrap-title"><?php echo isset($search_wrap_title) ? $search_wrap_title : t('채용정보'); ?> <em><?= t('상세검색') ?></em></p>
    <div class="search-wrap-reset"><a href="#"><?= t('전체 초기화') ?><span></span></a></div>
  </div>

  <div class="searchOptionBtnWrap">
    <div class="searchOptionBtn" data-target="1">
      <?= t('지역') ?>
      <span>^</span>
    </div>
    <div class="searchOptionBtn" data-target="2">
      <?= t('상세조건') ?>
      <span>^</span>
    </div>
  </div>

  <div class="search-option search-option1">
    <div class="search-cont">
      <div class="search-input">
        <input type="text" id="txt_addr" name="txt_addr" placeholder="<?php echo isset($search_addr_placeholder) ? $search_addr_placeholder : t('예시 : 신림동, 관악구'); ?>" autocomplete="off" required class="form-text">
        <button id="iconBtn" type="button" class="icon-btn">
          <img id="iconImg" src="/resource/shop/mobile/img/ic_search2025.svg" alt="search icon">
        </button>
      </div>
      <div class="search-cnt">
        <span class="addr_sel_cnt">0</span> / 3
      </div>
    </div>

    <div class="addr_list">
      <div class="search_addr hidden">
        <div class="addr_title"><?= t('검색목록') ?></div>
        <ul>
        </ul>
      </div>
      <div class="addr_dept visible">
        <div class="addr_dept1">
          <div class="addr_title"><?= t('시·도') ?></div>
          <ul>
            <li data-step="1" data-addr="서울특별시" class="selectable"><span class="text">서울</span></li>
            <li data-step="1" data-addr="경기도" class="selectable"><span class="text">경기</span></li>
            <li data-step="1" data-addr="인천광역시" class="selectable"><span class="text">인천</span></li>
            <li data-step="1" data-addr="강원특별자치도" class="selectable"><span class="text">강원</span></li>
            <li data-step="1" data-addr="대전광역시" class="selectable"><span class="text">대전</span></li>
            <li data-step="1" data-addr="세종특별자치시" class="selectable"><span class="text">세종</span></li>
            <li data-step="1" data-addr="충청남도" class="selectable"><span class="text">충남</span></li>
            <li data-step="1" data-addr="충청북도" class="selectable"><span class="text">충북</span></li>
            <li data-step="1" data-addr="부산광역시" class="selectable"><span class="text">부산</span></li>
            <li data-step="1" data-addr="울산광역시" class="selectable"><span class="text">울산</span></li>
            <li data-step="1" data-addr="경상남도" class="selectable"><span class="text">경남</span></li>
            <li data-step="1" data-addr="경상북도" class="selectable"><span class="text">경북</span></li>
            <li data-step="1" data-addr="대구광역시" class="selectable"><span class="text">대구</span></li>
            <li data-step="1" data-addr="전남광주통합특별시" class="selectable"><span class="text">전남광주통합특별시</span></li>
            <li data-step="1" data-addr="전북특별자치도" class="selectable"><span class="text">전북</span></li>
            <li data-step="1" data-addr="제주특별자치도" class="selectable"><span class="text">제주</span></li>
          </ul>
        </div>
        <div class="addr_dept2">
          <div class="addr_title"><?= t('시·군·구') ?></div>
          <ul>
          </ul>
        </div>
        <div class="addr_dept3">
          <div class="addr_title"><?= t('읍·면·동') ?></div>
          <ul>
          </ul>
        </div>
      </div>
    </div>
  </div>

  <?php $search_hide = isset($search_hide_options) ? $search_hide_options : array(); ?>
  <div class="search-option search-option2">
    <div class="search-list-wrap">
      <div class="search-list">
        <div class="search-list-header">
          <p class="title"><?= t('업 · 직종') ?></p>
        </div>
        <div class="search-list-body">
          <div class="search-list-options">
            <!-- value(검색 조건)는 한국어 그대로, 표시 라벨만 t() -->
            <ul>
              <li><label><input type="checkbox" name="category" value="물류"><?= t('물류') ?></label></li>
              <li><label><input type="checkbox" name="category" value="생산"><?= t('생산') ?></label></li>
              <li><label><input type="checkbox" name="category" value="건설"><?= t('건설') ?></label></li>
              <li><label><input type="checkbox" name="category" value="식당"><?= t('식당') ?></label></li>
              <li><label><input type="checkbox" name="category" value="상담"><?= t('상담') ?></label></li>
              <li><label><input type="checkbox" name="category" value="서비스"><?= t('서비스') ?></label></li>
              <li><label><input type="checkbox" name="category" value="사무직"><?= t('사무직') ?></label></li>
              <li><label><input type="checkbox" name="category" value="운전배달"><?= t('운전직') ?></label></li>
              <?php if (!in_array('category:기타', $search_hide)) { ?><li><label><input type="checkbox" name="category" value="기타"><?= t('기타') ?></label></li><?php } ?>
            </ul>
          </div>
        </div>
      </div>
      <div class="search-list">
        <div class="search-list-header">
          <p class="title"><?= t('근무형태') ?></p>
        </div>
        <div class="search-list-body">
          <div class="search-list-options">
            <ul class="work-type">
              <li><label><input type="checkbox" name="work_type" value="주간"><?= t('주간') ?></label></li>
              <li><label><input type="checkbox" name="work_type" value="야간"><?= t('야간') ?></label></li>
              <li><label><input type="checkbox" name="work_type" value="2교대"><?= t('2교대') ?></label></li>
            </ul>
          </div>
        </div>
      </div>
      <div class="search-list">
        <div class="search-list-header">
          <p class="title"><?= t('급여형태') ?></p>
        </div>
        <div class="search-list-body">
          <div class="search-list-options">
            <ul>
              <?php if (!in_array('price_type:시급', $search_hide)) { ?><li><label><input type="checkbox" name="price_type" value="시급"><?= t('시급') ?></label></li><?php } ?>
              <li><label><input type="checkbox" name="price_type" value="일급"><?= t('일급') ?></label></li>
              <li><label><input type="checkbox" name="price_type" value="주급"><?= t('주급') ?></label></li>
              <li><label><input type="checkbox" name="price_type" value="월급"><?= t('월급') ?></label></li>
              <?php if (!in_array('price_type:협의', $search_hide)) { ?><li><label><input type="checkbox" name="price_type" value="협의"><?= t('협의') ?></label></li><?php } ?>
            </ul>
          </div>
        </div>
      </div>
      <div class="search-list">
        <div class="search-list-header">
          <p class="title"><?= t('근무요일') ?></p>
        </div>
        <div class="search-list-body">
          <div class="search-list-options">
            <ul class="form-group left-week week-day">
              <li><label><input type="checkbox" name="week" value="월"><?= t('월') ?></label></li>
              <li><label><input type="checkbox" name="week" value="화"><?= t('화') ?></label></li>
              <li><label><input type="checkbox" name="week" value="수"><?= t('수') ?></label></li>
              <li><label><input type="checkbox" name="week" value="목"><?= t('목') ?></label></li>
              <li><label><input type="checkbox" name="week" value="금"><?= t('금') ?></label></li>
              <li><label><input type="checkbox" name="week" value="토"><?= t('토') ?></label></li>
              <li><label><input type="checkbox" name="week" value="일"><?= t('일') ?></label></li>
            </ul>
          </div>
        </div>
      </div>
      <div class="search-list">
        <div class="search-list-header">
          <p class="title"><?= t('성별') ?></p>
        </div>
        <div class="search-list-body">
          <div class="search-list-options">
            <ul>
              <li><label><input type="checkbox" name="sex" value="남자"><?= t('남자') ?></label></li>
              <li><label><input type="checkbox" name="sex" value="여자"><?= t('여자') ?></label></li>
            </ul>
          </div>
        </div>
      </div>
      <?php if (!empty($search_show_nationality)) { ?>
      <div class="search-list">
        <div class="search-list-header">
          <p class="title"><?= t('국적') ?></p>
        </div>
        <div class="search-list-body">
          <div class="search-list-options">
            <ul>
              <li><label><input type="checkbox" name="nationality" value="내국인"><?= t('내국인') ?></label></li>
              <li><label><input type="checkbox" name="nationality" value="외국인"><?= t('외국인') ?></label></li>
            </ul>
          </div>
        </div>
      </div>
      <?php } ?>
      <div class="search-list">
        <div class="search-list-header">
          <p class="title"><?= t('나이') ?></p>
        </div>
        <div class="search-list-body">
          <div class="search-list-options">
            <ul class="age-group">
              <li><label><input type="checkbox" name="eage" value="20대"><?= t('20대') ?></label></li>
              <li><label><input type="checkbox" name="eage" value="30대"><?= t('30대') ?></label></li>
              <li><label><input type="checkbox" name="eage" value="40대"><?= t('40대') ?></label></li>
              <li><label><input type="checkbox" name="eage" value="50대"><?= t('50대') ?></label></li>
              <li><label><input type="checkbox" name="eage" value="60대"><?= t('60대') ?></label></li>
              <li><label><input type="checkbox" name="eage" value="70대"><?= t('70대') ?></label></li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="search-wrap-body on">
    <div class="filter-empty">
      <?= t('상세검색 조건을 설정해주세요.') ?>
    </div>
    <div class="filter-box">
      <div class="search-selected-filters">
      </div>
      <div class="search-wrap-part-reset"><a href="#"><?= t('초기화') ?><span></span></a></div>

    </div>
  </div>
</div>
<script>
  const $txtInput = $('#txt_addr');
  const $iconBtn = $('#iconBtn');
  const $iconImg = $('#iconImg');
  const $searchAddr = $('.search_addr');
  const $dept = $('.addr_dept');
  const $targetContainers = $('.search_addr, .addr_dept1, .addr_dept2, .addr_dept3');
  let debounceTimer = null;

  $(function() {
    $(document).on('click', '.searchAddrBtn', function() {
      const $btn = $(this);
      const step = $btn.data('step');
      const addr = $btn.data('addr');

      

      $(`li[data-step="${step}"][data-addr="${addr}"]`).removeClass('addr_on');
      $btn.remove();
      updateSelectedCount();
    });

    $('input[type="checkbox"]').on('click', function(e) {
      e.stopPropagation();
    });

    $(document).on('input', '#txt_addr', function() {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(() => {
        updateSearchView();
        fSearchKeyUp();
      }, 300);
    });

    $iconBtn.on('click', function() {
      if ($iconImg.attr('alt') === 'clear') {
        $txtInput.val('');
        updateSearchView();
        $txtInput.focus();
      }
    });
    // 주소 선택 시 다른 컨테이너의 동일한 주소도 스타일 업데이트
    $targetContainers.on('click', 'li[data-step][data-addr]', function(e) {
      const $li = $(this);
      const step = $li.data('step');
      const addr = $li.data('addr');
      const hasCheckbox = $li.find('input[type="checkbox"]').length > 0;

      if ($li.data('processing')) return;
      $li.data('processing', true);
      setTimeout(() => $li.removeData('processing'), 200);

      if (hasCheckbox) { // 체크박스가 있는 경우에는 검색 조건 선택으로 처리
        searchSelect(step, addr, $li);
      } else {
        searchLocation(step, addr, $li);
      }

      $targetContainers.each(function() { // 클릭한 요소가 속한 컨테이너를 제외한 나머지 컨테이너에서 동일한 주소를 찾아 스타일 업데이트
        const $targetContainer = $(this);
        const $targetLi = $targetContainer.find(`li[data-step="${step}"][data-addr="${addr}"]`).not($li);
        if (!$targetLi.length) return;

        const targetHasCheckbox = $targetLi.find('input[type="checkbox"]').length > 0;

        if (targetHasCheckbox === hasCheckbox) {
          if (hasCheckbox) {
            $targetLi.toggleClass('addr_on');
          } else {
            $targetContainer.find('li.addr_on').each(function() {
              if ($(this).find('input[type="checkbox"]').length === 0) {
                $(this).removeClass('addr_on');
              }
            });
            $targetLi.addClass('addr_on');
          }
        }
      });
    });

    $('.searchOptionBtn').on('click', function() {
      const $this = $(this);
      const target = $this.data('target');
      const $targetOption = $('.search-option' + target);
      const isActive = $this.hasClass('on');
      $('.searchOptionBtn').removeClass('on');
      $('.search-option').removeClass('on');
      $('.search-wrap-body').addClass('on');
      $('.search-wrap-part-reset').removeClass('on');
      if (!isActive) {
        $this.addClass('on');
        $targetOption.addClass('on');
        $('.search-wrap-body').removeClass('on');
        $('.search-wrap-part-reset').addClass('on');
      }
    });

    $('.search-selected-filters').on('click', '.searchSelBtn', function(e) {
      e.preventDefault();
      var $a = $(this);
      var type = $a.data('type');
      var key = $a.data('key');
      handleFilterAction(type, key, true);
      $a.remove();
      selectedFiltersCheck();
    });

    $('.search-wrap-reset a').on('click', function(e) {
      e.preventDefault();
      resetAddressFilters();
      resetCategoryFilters();
    });

    $('.search-wrap-part-reset a').on('click', function(e) {
      e.preventDefault();

      if ($('.search-option.search-option1').hasClass('on')) {
        resetAddressFilters();
      }

      if ($('.search-option.search-option2').hasClass('on')) {
        resetCategoryFilters();
      }
    });

    $('input[type="checkbox"][name="category"]').on('change', function() {
      handleCheckboxFilter('category', '업종무관');
    });

    $('input[type="checkbox"][name="work_type"]').on('change', function() {
      handleCheckboxFilter('work_type', '근무협의');
    });

    $('input[type="checkbox"][name="price_type"]').on('change', function() {
      handleCheckboxFilter('price_type', '급여무관');
    });

    $('input[type="checkbox"][name="sex"]').on('change', function() {
      handleCheckboxFilter('sex', '성별무관');
    });

    $('input[type="checkbox"][name="nationality"]').on('change', function() {
      handleCheckboxFilter('nationality', '국적무관');
    });

    $('input[type="checkbox"][name="week"]').on('change', function() {
      handleCheckboxFilter('week', '요일무관');
    });

    $('input[type="checkbox"][name="eage"]').on('change', function() {
      handleCheckboxFilter('eage', '나이무관');
    });

    // 검색 필터 영역의 체크박스만 대상으로 스타일 업데이트 (comp_info_popup.php와 충돌 방지)
    document.querySelectorAll('.search-list-options input[type="checkbox"]').forEach(function(input) {
      const label = input.closest('label');
      if (!label) {
        return; // label이 없는 체크박스는 무시
      }

      function updateLabelStyle() {
        if (input.checked) {
          label.classList.add('checked');
        } else {
          label.classList.remove('checked');
        }
      }
      updateLabelStyle();
      input.addEventListener('change', updateLabelStyle);
    });
  });

  function selectedFiltersCheck() {
    var divs = $('.search-selected-filters .searchAddrBtn').length +
      $('.search-selected-filters .searchSelBtn').length;
    if (divs === 0) {
      $('.filter-box').removeClass("on");
      $('.filter-empty').removeClass("on");
    } else {
      $('.filter-box').addClass("on");
      $('.filter-empty').addClass("on");
    }
  }

  function resetAddressFilters() {
    $('.addr_dept2 ul, .addr_dept3 ul').empty();
    $txtInput.val('');
    $('li.addr_on').removeClass('addr_on');
    $('.search-selected-filters .searchAddrBtn').remove();
    updateSelectedCount();
    updateSearchView();
  }

  function resetCategoryFilters() {
    $('.search-selected-filters .searchSelBtn').each(function() {
      var $a = $(this);
      var type = $a.data('type');
      var key = $a.data('key');
      if (typeof type !== 'undefined' && typeof key !== 'undefined') {
        handleFilterAction(type, key, false);
      }
      $a.remove();
    });
    //$(list_id).html("");
    initPage(true);
  }

  function updateAddr() {
    const count = $('.searchAddrBtn').length;
    var addrNames = [];

    if ($('.searchAddrBtn').length > 0) {
      $('.searchAddrBtn').each(function() {
        const text = $(this).clone().children().remove().end().text().trim();
        addrNames.push(text);
      });
      addrName = addrNames.join(', ');
      $('.addrName').text(addrName);
    } else {
      addrName = '전체';
      $('.addrName').text(addrName);
    }

    const searchArea = [];
    search_addr = [];

    $('.searchAddrBtn').each(function() {
      const addr = $(this).data('addr');
      const step = $(this).data('step');
      if (addr) {
        searchArea.push({
          addr: addr,
          step: step
        });
        search_addr.push(addr);
      }
    });
    searchAreaStr = JSON.stringify(searchArea);

    //$(list_id).html("");
    initPage(true);
  }

  function updateSearchView() {
    if ($.trim($txtInput.val()) !== '') {
      $iconImg.attr('src', '/resource/shop/mobile/img/ic_close2025.svg').attr('alt', 'clear');
      $searchAddr.removeClass('hidden').addClass('visible');
      $dept.removeClass('visible').addClass('hidden');
    } else {
      $iconImg.attr('src', '/resource/shop/mobile/img/ic_search2025.svg').attr('alt', 'search icon');
      $searchAddr.removeClass('visible').addClass('hidden');
      $dept.removeClass('hidden').addClass('visible');
      $('.search_addr ul').empty();
    }
  }

  function searchLocation(step, addr, $clickedLi) {
    const hasCheckbox = $clickedLi.find('input[type="checkbox"]').length > 0;
    if (hasCheckbox) return;

    const $parentDiv = $clickedLi.closest('.addr_dept1, .addr_dept2');
    if (!$parentDiv.length) return;

    $parentDiv.find('li.addr_on').each(function() {
      if ($(this).find('input[type="checkbox"]').length === 0) {
        $(this).removeClass('addr_on');
      }
    });

    $clickedLi.addClass('addr_on');
    get_location_data(step, addr);
  }

  function searchSelect(step, addr, $clickedLi) {
    const isSelected = $clickedLi.toggleClass('addr_on').hasClass('addr_on');
    const currentStep = parseInt(step, 10);
    const $addr_sel_list = $('.search-selected-filters');
    const text = $clickedLi.text().trim();
    var combinedText = getAddrBtnText(currentStep, text);
    //console.log("Combined Text:", combinedText);
    // combinedText: addr_dept3의 <span class="text">죽왕면</span>

    const existingBtnSelector = `.searchAddrBtn[data-step="${step}"][data-addr="${addr}"]`;
    if (isSelected) {
      const $existing = $addr_sel_list.find(existingBtnSelector);
      const alreadyExists = $existing.length > 0;
      const currentCount = $('.searchAddrBtn').length;
      let removeCount = 0;
      $('.searchAddrBtn[data-step][data-addr]').each(function() {
        const $btn = $(this);
        const btnStep = parseInt($btn.data('step'), 10);
        const btnAddr = $btn.data('addr');

        if (
          (currentStep === 1 && btnStep > 1 && btnAddr.startsWith(addr)) ||
          (currentStep === 2 &&
            ((btnStep === 1 && addr.startsWith(btnAddr)) || (btnStep === 3 && btnAddr.startsWith(addr)))) ||
          (currentStep === 3 &&
            ((btnStep === 1 && addr.startsWith(btnAddr)) || (btnStep === 2 && addr.startsWith(btnAddr))))
        ) {
          removeCount++;
        }
      });

      const projectedCount = currentCount + (alreadyExists ? 0 : 1) - removeCount;

      if (projectedCount > 3) {
        $clickedLi.removeClass('addr_on');
        return;
      }

      if (!alreadyExists) {
        const $searchAddrBtn = $('<div>')
          .addClass('searchAddrBtn')
          .attr('data-step', step)
          .attr('data-addr', addr)
          .attr('data-no', $clickedLi.attr('data-no') || '')
          .text(combinedText)
          .append(
            $('<div>')
            .addClass('selBtnclose')
            .text('x')
          );

        const $lastBtn = $addr_sel_list.find('.searchAddrBtn').last();
        if ($lastBtn.length > 0) {
          $searchAddrBtn.insertAfter($lastBtn);
        } else {
          $addr_sel_list.prepend($searchAddrBtn);
        }
        updateSelectedCount();
      }
    } else {
      $addr_sel_list.find(existingBtnSelector).remove();
      updateSelectedCount();
    }

    $('li[data-step][data-addr]').each(function() {
      const $li = $(this);
      if ($li.is($clickedLi)) return;

      const hasCheckbox = $li.find('input[type="checkbox"]').length > 0;
      if (!hasCheckbox) return;

      const liStep = parseInt($li.data('step'), 10);
      const liAddr = $li.data('addr');

      if (
        (currentStep === 1 && liStep > 1 && liAddr.startsWith(addr)) ||
        (currentStep === 2 &&
          ((liStep === 1 && addr.startsWith(liAddr)) || (liStep === 3 && liAddr.startsWith(addr)))) ||
        (currentStep === 3 &&
          ((liStep === 1 && addr.startsWith(liAddr)) || (liStep === 2 && addr.startsWith(liAddr))))
      ) {
        $li.removeClass('addr_on');
      }
    });

    $('.searchAddrBtn[data-step][data-addr]').each(function() {
      const $btn = $(this);
      const btnStep = parseInt($btn.data('step'), 10);
      const btnAddr = $btn.data('addr');

      if (
        (currentStep === 1 && btnStep > 1 && btnAddr.startsWith(addr)) ||
        (currentStep === 2 &&
          ((btnStep === 1 && addr.startsWith(btnAddr)) || (btnStep === 3 && btnAddr.startsWith(addr)))) ||
        (currentStep === 3 &&
          ((btnStep === 1 && addr.startsWith(btnAddr)) || (btnStep === 2 && addr.startsWith(btnAddr))))
      ) {
        $btn.remove();
        updateSelectedCount();
      }
    });
  }

  function get_location_data(step, addr) {
    const addrParts = addr.trim().split(" ");
    const sido_name = addrParts[0] || "";
    const gugun_name = addrParts[1] ? addrParts[1] + (addrParts[2] ? " " + addrParts[2] : "") : "";

    const currentStep = parseInt(step, 10);
    const searchStep = currentStep + 1;

    const params = {
      step: searchStep,
      sido_name: sido_name,
      gugun_name: gugun_name
    };

    $.ajax({
      url: "/common_proc/get_location_data",
      type: "post",
      data: params,
      traditional: true,
      dataType: "json",
      crossDomain: true,
      success: function(ret) {
        if (ret.code !== "00") return;

        if (currentStep === 1) {
          $('.addr_dept2 ul, .addr_dept3 ul').empty();

          const addr1 = addr;
          const isSelected = $(`.searchAddrBtn[data-step="1"][data-addr="${addr1}"]`).length > 0;

          const allLi = $('<li>')
            .attr('data-step', '1')
            .attr('data-addr', addr1)
            .attr('data-no', ret.data.length ? ret.data[0].parent_no : '')
            .toggleClass('addr_on', isSelected)
            .append(
              $('<label>').append(
                $('<span>').addClass('text').text(replaceRegionNames(sido_name) + ' 전체'),
                $('<input>').attr({
                  type: 'checkbox',
                  name: 'chk[]'
                })
              )
            );
          $('.addr_dept2 ul').append(allLi);

          $.each(ret.data, function(i, item) {
            const addr2 = addr + ' ' + item.gugun_name;
            const isSelected = $(`.searchAddrBtn[data-step="2"][data-addr="${addr2}"]`).length > 0;

            const newLi = $('<li>')
              .attr('data-step', '2')
              .attr('data-addr', addr2)
              .attr('data-no', item.no)
              .addClass('selectable')
              .toggleClass('addr_on', isSelected)
              .append(
                $('<span>').addClass('text').text(item.gugun_name)
              );
            $('.addr_dept2 ul').append(newLi);
          });

        } else if (currentStep === 2) {
          $('.addr_dept3 ul').empty();

          const addr2 = addr;
          const isSelected = $(`.searchAddrBtn[data-step="2"][data-addr="${addr2}"]`).length > 0;

          const allLi = $('<li>')
            .attr('data-step', '2')
            .attr('data-addr', addr2)
            .attr('data-no', ret.data.length ? ret.data[0].parent_no : '')
            .toggleClass('addr_on', isSelected)
            .append(
              $('<label>').append(
                $('<span>').addClass('text').text(gugun_name + ' 전체'),
                $('<input>').attr({
                  type: 'checkbox',
                  name: 'chk[]'
                })
              )
            );
          $('.addr_dept3 ul').append(allLi);

          $.each(ret.data, function(i, item) {
            const addr3 = addr + ' ' + item.b_dong_name;
            const isSelected = $(`.searchAddrBtn[data-step="3"][data-addr="${addr3}"]`).length > 0;

            const newLi = $('<li>')
              .attr('data-step', '3')
              .attr('data-addr', addr3)
              .attr('data-no', item.no)
              .toggleClass('addr_on', isSelected)
              .append(
                $('<label>').append(
                  $('<span>').addClass('text').text(item.b_dong_name),
                  $('<input>').attr({
                    type: 'checkbox',
                    name: 'chk[]'
                  })
                )
              );
            $('.addr_dept3 ul').append(newLi);
          });
        }
      },
      error: function(xhr, status, error) {
        console.error("데이터 가져오기 오류:", error);
      }
    });
  }

  function updateSelectedCount() {
    const count = $('.searchAddrBtn').length;

    $('.addr_sel_cnt').text(count);
    selectedFiltersCheck();
    updateAddr();
  }

  function fSearchKeyUp() {
    const search_keyword = $('#txt_addr').val().trim();
    if (search_keyword.length < 2) return;

    const params = {
      search_keyword: search_keyword
    };

    $.ajax({
      url: "/common_proc/get_location_search",
      type: "post",
      data: params,
      traditional: true,
      dataType: "json",
      crossDomain: true,
      success: function(ret) {
        if (ret.code !== "00") return;

        $('.search_addr ul').empty();

        if (ret.data) {
          $.each(ret.data, function(i, item) {
            const addr = item.search_b_dong;
            const step = item.step;
            const isSelected = $(`.searchAddrBtn[data-step="${step}"][data-addr="${addr}"]`).length > 0;

            const displayText = step < 3 ? addr + ' 전체' : addr;

            const newLi = $('<li>')
              .attr('data-step', step)
              .attr('data-addr', addr)
              .attr('data-no', (item.alt == 1 ? 's' : '') + item.no)
              .toggleClass('addr_on', isSelected)
              .append(
                $('<label>').append(
                  $('<span>').addClass('text').text(displayText),
                  $('<input>').attr({
                    type: 'checkbox',
                    name: 'chk[]'
                  })
                )
              );
            $('.search_addr ul').append(newLi);
          });

        }
      },
      error: function(xhr, status, error) {
        console.error("데이터 가져오기 오류:", error);
      }
    });
  }

  function getAddrBtnText(step, text) {
    const textParts = text.split(" ");
    if (textParts[textParts.length - 1] === "전체") {
      return step === 1 ? replaceRegionNames(text) : removeRegionNames(text);
    }
    return textParts[textParts.length - 1];
  }

  // 주소의 지역 번호로 선택 태그 복원
  function restoreAddrFilters(nos, done) {
    if (!nos) {
      done();
      return;
    }
    $.ajax({
      url: "/common_proc/get_location_by_no",
      type: "post",
      data: {
        nos: nos
      },
      dataType: "json",
      success: function(ret) {
        if (ret.code === "00" && ret.data) {
          const $addr_sel_list = $('.search-selected-filters');
          $.each(ret.data, function(i, item) {
            const step = parseInt(item.step, 10);
            if ($(`.searchAddrBtn[data-step="${step}"][data-addr="${item.addr}"]`).length) return;
            var text;
            if (item.is_search == 1) {
              text = step < 3 ? item.addr + ' 전체' : item.addr;
            } else if (step === 1) {
              text = replaceRegionNames(item.sido_name) + ' 전체';
            } else if (step === 2) {
              text = item.gugun_name + ' 전체';
            } else {
              text = item.b_dong_name;
            }
            const $btn = $('<div>')
              .addClass('searchAddrBtn')
              .attr('data-step', step)
              .attr('data-addr', item.addr)
              .attr('data-no', item.key)
              .text(getAddrBtnText(step, text))
              .append($('<div>').addClass('selBtnclose').text('x'));
            const $lastBtn = $addr_sel_list.find('.searchAddrBtn').last();
            if ($lastBtn.length > 0) {
              $btn.insertAfter($lastBtn);
            } else {
              $addr_sel_list.prepend($btn);
            }
          });
          $('.addr_sel_cnt').text($('.searchAddrBtn').length);
          selectedFiltersCheck();
          updateAddr();
        }
        done();
      },
      error: function() {
        done();
      }
    });
  }

  // 검색 조건 주소 연결
  var search_restoring = false;
  // 등록일 조건: 주소의 reg 값(YYYY-MM-DD)을 그대로 쓴다. 화면 UI는 없고 서버가 형식을 검사한다
  var search_reg_date = (new URLSearchParams(location.search)).get('reg') || '';
  var search_url_ready = false;
  var search_current_url = location.pathname + location.search;
  var search_url_params = [
    ['category', 'category'],
    ['work', 'work_type'],
    ['pay', 'price_type'],
    ['week', 'week'],
    ['sex', 'sex'],
    ['nation', 'nationality']
  ];

  function updateSearchUrl() {
    var qs = [];
    var nos = $('.searchAddrBtn').map(function() {
      return $(this).attr('data-no');
    }).get().filter(Boolean);
    if (nos.length) qs.push('area=' + nos.join(','));
    $.each(search_url_params, function(i, p) {
      var vals = $("[name='" + p[1] + "']:checked").map(function() {
        return encodeURIComponent(this.value);
      }).get();
      if (vals.length) qs.push(p[0] + '=' + vals.join(','));
    });
    var ages = $("[name='eage']:checked").map(function() {
      return parseInt(this.value, 10);
    }).get();
    if (ages.length) qs.push('age=' + ages.join(','));
    var sort = $("[name='order_by']:checked").val();
    if (search_reg_date) qs.push('reg=' + encodeURIComponent(search_reg_date));
    if (sort && sort !== 'recent') qs.push('sort=' + encodeURIComponent(sort));
    if (list_page > 1) qs.push('page=' + list_page);

    var url = location.pathname + (qs.length ? '?' + qs.join('&') : '');
    search_current_url = url;
    if (url !== location.pathname + location.search) {
      if (search_url_ready) {
        history.pushState(null, '', url);
      } else {
        history.replaceState(null, '', url);
      }
    }
    search_url_ready = true;
  }

  function restoreSearchFromUrl() {
    var params = {};
    $.each(location.search.replace(/^\?/, '').split('&'), function(i, pair) {
      if (!pair) return;
      var kv = pair.split('=');
      try {
        params[kv[0]] = decodeURIComponent((kv[1] || '').replace(/\+/g, ' '));
      } catch (e) {}
    });
    if ($.isEmptyObject(params)) {
      // PC 첫 화면을 서버가 이미 그렸으면(INITIAL_SSR) 첫 조회를 건너뛴다. 이후 변경을 pushState로 쌓도록 준비 상태만 켠다
      if (typeof INITIAL_SSR !== 'undefined' && INITIAL_SSR) {
        INITIAL_SSR = false;
        search_url_ready = true;
        return;
      }
      initPage(false);
      return;
    }

    search_restoring = true;
    var checkList = search_url_params.concat([['age', 'eage']]);
    $.each(checkList, function(i, p) {
      if (!params[p[0]]) return;
      var $first = null;
      $.each(params[p[0]].split(','), function(j, v) {
        if (p[1] === 'eage') v = v + '대';
        var $input = $("input[name='" + p[1] + "']").filter(function() {
          return this.value === v;
        });
        $input.prop('checked', true).closest('label').addClass('checked');
        if (!$first && $input.length) $first = $input;
      });
      if ($first) $first.trigger('change');
    });
    if (params.sort) {
      $("[name='order_by']").filter(function() {
        return this.value === params.sort;
      }).prop('checked', true);
    }

    var page = parseInt(params.page, 10) || 1;
    // 서버가 이 URL 조건으로 목록을 이미 그렸으면(INITIAL_LIST_SSR) 조건 UI만 맞추고 목록 AJAX는 건너뛴다
    // (INITIAL_LIST_SSR을 정의하지 않는 화면은 기존과 같이 항상 조회)
    var list_already_rendered = (typeof INITIAL_LIST_SSR !== 'undefined') && INITIAL_LIST_SSR;
    if (list_already_rendered) INITIAL_LIST_SSR = false;
    restoreAddrFilters(params.area || '', function() {
      search_restoring = false;
      list_page = page;
      if (list_already_rendered) {
        search_url_ready = true; // 이후 조건 변경은 pushState로 쌓는다
        return;
      }
      getBoardList(false);
    });
  }

  window.addEventListener('popstate', function() {
    if (search_url_ready && location.pathname + location.search !== search_current_url) location.reload();
  });

  function replaceRegionNames(text) {
    const regionMap = {
      "서울특별시": "서울",
      "부산광역시": "부산",
      "대구광역시": "대구",
      "인천광역시": "인천",
      "대전광역시": "대전",
      "울산광역시": "울산",
      "세종특별자치시": "세종",
      "경기도": "경기",
      "강원특별자치도": "강원",
      "충청북도": "충북",
      "충청남도": "충남",
      "전북특별자치도": "전북",
      "전라남도": "전남광주통합특별시",
      "전남광주통합특별시": "전남광주통합특별시",
      "경상북도": "경북",
      "경상남도": "경남",
      "제주특별자치도": "제주"
    };
    return text.replace(
      new RegExp(Object.keys(regionMap).join("|"), "g"),
      match => regionMap[match]
    );
  }

  function removeRegionNames(text) {
    const regionMap = {
      "서울특별시 ": "",
      "부산광역시 ": "",
      "대구광역시 ": "",
      "인천광역시 ": "",
      "대전광역시 ": "",
      "울산광역시 ": "",
      "세종특별자치시 ": "",
      "경기도 ": "",
      "강원특별자치도 ": "",
      "충청북도 ": "",
      "충청남도 ": "",
      "전북특별자치도 ": "",
      "전라남도 ": "",
      "전남광주통합특별시 ": "",
      "경상북도 ": "",
      "경상남도 ": "",
      "제주특별자치도 ": ""
    };
    return text.replace(
      new RegExp(Object.keys(regionMap).join("|"), "g"),
      match => regionMap[match]
    );
  }

  function handleFilterAction(type, key, re) {
    var filterName = type.replace('Filter', '');
    var $inputs = $('input[name="' + filterName + '"]');
    var isRadio = $inputs.is('[type="radio"]');
    var keyArray = key.split(',').map(k => k.trim());
    if (isRadio) {
      $inputs.each(function() {
        if (keyArray.includes(this.value)) {
          this.checked = false;
          const label = this.closest('label');
          if (label) label.classList.remove('checked');
        }
      });
    } else {
      if (key.includes('무관') || key.includes('협의')) {
        $inputs.each(function() {
          this.checked = false;
          const label = this.closest('label');
          if (label) label.classList.remove('checked');
        });
      } else {
        $inputs.each(function() {
          if (keyArray.includes(this.value)) {
            this.checked = false;
            const label = this.closest('label');
            if (label) label.classList.remove('checked');
          }
        });
      }
    }
    if (re == true) initPage(true);
  }

  function handleCheckboxFilter(filterName, allSelectedLabel) {
    var $checkboxes = $('input[type="checkbox"][name="' + filterName + '"]');

    if (filterName === "eage") {
      var checkedValues = $checkboxes.filter(':checked').map(function() {
        return parseInt($(this).val().replace('대', ''));
      }).get();

      if (checkedValues.length >= 2) {
        var min = Math.min(...checkedValues);
        var max = Math.max(...checkedValues);

        $checkboxes.each(function() {
          var val = parseInt($(this).val().replace('대', ''));
          if (val >= min && val <= max) {
            $(this).prop("checked", true);
            $(this).closest("label").addClass("checked");
          }
        });
        checkedValues = $checkboxes.filter(':checked').map(function() {
          return parseInt($(this).val().replace('대', ''));
        }).get();
      }
      $checkboxes.filter(':checked').each(function() {
        $(this).closest("label").addClass("checked");
      });

      $checkboxes.not(':checked').each(function() {
        $(this).closest("label").removeClass("checked");
      });
    }

    var checked = $checkboxes.filter(':checked').map(function() {
      return $(this).val();
    }).get();

    var $dd = $('.search-selected-filters');
    var filterType = filterName + 'Filter';
    var $filterTag = $dd.find('div[data-type="' + filterType + '"]');

    if (checked.length === 0) {
      if ($filterTag.length) {
        handleFilterAction(filterType, $filterTag.data('key'), true);
        $filterTag.remove();
      }
    } else {
      var label, label2;

      if (filterName === "eage") {
        var ageNums = $checkboxes.filter(':checked').map(function() {
          return parseInt($(this).val().replace('대', ''));
        }).get().sort(function(a, b) {
          return a - b;
        });

        if (ageNums.length >= 2) {
          var min = ageNums[0];
          var max = ageNums[ageNums.length - 1];

          $checkboxes.each(function() {
            var val = parseInt($(this).val().replace('대', ''));
            if (val >= min && val <= max) {
              $(this).prop("checked", true);
              $(this).closest("label").addClass("checked");
            }
          });
        }

        var finalChecked = $checkboxes.filter(':checked').map(function() {
          return parseInt($(this).val().replace('대', ''));
        }).get().sort(function(a, b) {
          return a - b;
        });

        label2 = finalChecked.map(function(n) {
          return n + "대";
        }).join(",");

        var minAge = finalChecked[0];
        var maxAge = finalChecked[finalChecked.length - 1];
        // 표시용 라벨만 번역 (label2/data-key는 한국어 값 유지)
        label = (minAge === maxAge) ? (minAge + t('대')) : (minAge + '~' + maxAge + t('대'));

        $checkboxes.each(function() {
          if ($(this).prop("checked")) {
            $(this).closest("label").addClass("checked");
          } else {
            $(this).closest("label").removeClass("checked");
          }
        });
        var checked = $checkboxes.filter(':checked').map(function() {
          return $(this).val();
        }).get();
        label = (checked.length === $checkboxes.length) ? t(allSelectedLabel) : label;
      } else {
        var checked = $checkboxes.filter(':checked').map(function() {
          return $(this).val();
        }).get();
        var checkedText = $checkboxes.filter(':checked').map(function() {
          return $.trim($(this).closest('label').text());
        }).get();
        label = (checked.length === $checkboxes.length) ? t(allSelectedLabel) : checkedText.join(', ');
        label2 = (checked.length === $checkboxes.length) ? allSelectedLabel : checked.join(', ');
      }

      if ($filterTag.length) {
        $filterTag.attr('data-key', label2).html(label + '<span class="selBtnclose">' + t('삭제') + '</span>');
      } else {
        var $newA = $('<div class="searchSelBtn" data-type="' + filterType + '" data-key="' + label2 + '">' + label + '<span class="selBtnclose">' + t('삭제') + '</span></div>');
        $newA.appendTo($dd);
      }

    }

    selectedFiltersCheck();

    initPage(true);
  }
</script>