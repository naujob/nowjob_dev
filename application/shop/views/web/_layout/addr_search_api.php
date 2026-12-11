<script language="javascript">
    //검색처리
    function getSearchApi(keyword, type, xpos, ypos, callback) {
        $("#searchApiFrm").find("[name=keyword]").val(keyword);

        getAddr(type, xpos, ypos, callback);

    }

    function getAddr(type, xpos, ypos, callback) {
        // 적용예 (api 호출 전에 검색어 체크)
        if (!checkSearchedWord(document.searchApiFrm.keyword)) {
            return;
        }

        $.ajax({
            url: "https://business.juso.go.kr/addrlink/addrLinkApiJsonp.do" //인터넷망
                ,
            type: "post",
            data: $("#searchApiFrm").serialize(),
            dataType: "jsonp",
            crossDomain: true,
            success: function(jsonStr) {
                $("#list").html("");
                //$('.search-input').html(jsonStr); //test
                var errCode = jsonStr.results.common.errorCode;
                var errDesc = jsonStr.results.common.errorMessage;
                if (errCode != "0") {
                    commonAlert(errCode + ":" + errDesc, function() {
                        callback("");
                    });
                } else {
                    if (jsonStr != null && jsonStr.results.juso.length > 0) { //false
                        makeListJson(type, jsonStr, callback);
                    } else if (jsonStr != null && jsonStr.results.juso.length == 0 && isNvAddrPopup()) {
                        callback(nvAddrNone(document.searchApiFrm.keyword.value));
                    } else if (jsonStr != null && jsonStr.results.juso.length == 0) { // true
                        //alert(xpos);
                        //alert(ypos);
                        var item_var = " data-doro='" + document.searchApiFrm.keyword.value + "' ";
                        item_var += " data-jibun='" + document.searchApiFrm.keyword.value + "' ";
                        item_var += " data-zipcode='' ";
                        item_var += " data-admCd='' ";
                        item_var += " data-rnMgtSn='' ";
                        item_var += " data-udrtYn='' ";
                        item_var += " data-buldMnnm='' ";
                        item_var += " data-buldSlno='' ";
                        item_var += " data-xpos='" + xpos + "' ";
                        item_var += " data-ypos='" + ypos + "' ";
                        item_var += " data-addrshort='" + document.searchApiFrm.keyword.value + "' ";

                        var htmlStr = "";
                        htmlStr += "<li class='post-item btnItem' style='cursor:pointer;' " + item_var + " >";
                        htmlStr += "<dl class='post-info'>";
                        htmlStr += "<dt class='sr-text'>" + t('상세주소') + "</dt>";
                        htmlStr += "<dd>";
                        htmlStr += "    <dl class='address'>";
                        htmlStr += "        <dt>" + t('주소') + "</dt>";
                        htmlStr += "        <dd>";
                        htmlStr += "            <button type='button' class='btn' style='padding-left: 10px;'> " + document.searchApiFrm.keyword.value + "</button>";
                        htmlStr += "        </dd>";
                        htmlStr += "    </dl>";
                        htmlStr += "</dd>";
                        htmlStr += "</dl>";
                        htmlStr += "</li>";
                        callback(htmlStr);

                    } else {
                        commonAlert(t('현재 위치로 주소 찾기에 실패하였습니다.직접 검색해주세요..'), function() {});
                    }
                }
            },
            error: function(xhr, status, error) {
                commonAlert(error, function() {
                    callback("");
                });
            }
        });
    }


    function makeListJson(type, jsonStr, callback) {
        var htmlStr = "";
        //$('#txt_addr').html(window.location.pathname);//test
        let addrDong = new Set();
        $(jsonStr.results.juso).each(function() {
            var item_var = " data-doro='" + this.roadAddr + "' ";
            item_var += " data-jibun='" + this.jibunAddr + "' ";
            item_var += " data-zipcode='" + this.zipNo + "' ";
            item_var += " data-admCd='" + this.admCd + "' ";
            item_var += " data-rnMgtSn='" + this.rnMgtSn + "' ";
            item_var += " data-udrtYn='" + this.udrtYn + "' ";
            item_var += " data-buldMnnm='" + this.buldMnnm + "' ";
            item_var += " data-buldSlno='" + this.buldSlno + "' ";
            item_var += " data-addrshort='" + this.siNm + " " + this.sggNm + " " + this.emdNm + "' ";

            if (window.location.pathname == '/resume/index_map' || window.location.pathname == '/recruit/index_map') {
            //    console.log(this);
                if (!addrDong.has(this.siNm + " " + this.sggNm + " " + this.emdNm)) {
                    addrDong.add(this.siNm + " " + this.sggNm + " " + this.emdNm);

                    htmlStr += "<li class='post-item btnItem' style='cursor:pointer;' " + item_var + " >";
                    htmlStr += "<dl class='post-info'>";
                    htmlStr += "<dt class='sr-text'>" + t('읍면동까지만') + "</dt>";
                    htmlStr += "<dt class='sr-text'>" + t('상세주소') + "</dt>";
                    htmlStr += "<dd>";
                    htmlStr += "    <dl class='address'>";
                    htmlStr += "        <dt>" + t('읍면동 단위') + "</dt>";
                    htmlStr += "        <dd>";
                    htmlStr += "            <button type='button' class='btn' style='padding-left: 10px;'> " + this.siNm + " " + this.sggNm + " " + this.emdNm + "</button>";
                    htmlStr += "        </dd>";
                    htmlStr += "    </dl>";
                    htmlStr += "</dd>";
                    htmlStr += "</dl>";
                    htmlStr += "</li>";

                }

            } else if (isNvAddrPopup()) {
                htmlStr += "<li class='post-item btnItem' " + item_var + " >";
                htmlStr += "<button type='button' class='btn gps_search nv-ar'>";
                htmlStr += "<span class='zp'>" + nvEsc(this.zipNo) + "</span>";
                htmlStr += "<span class='tx'><span class='dr'>" + nvMark(this.roadAddr, document.searchApiFrm.keyword.value) + "</span>";
                htmlStr += "<span class='jb'><i>" + t('지번') + "</i>" + nvEsc(this.jibunAddr) + "</span>";
                if (this.bdNm) htmlStr += "<span class='bd'>" + nvEsc(this.bdNm) + "</span>";
                htmlStr += "</span><span class='pk'>" + t('선택') + "</span></button>";
                htmlStr += "</li>";
            } else {
                htmlStr += "<li class='post-item btnItem' style='cursor:pointer;' " + item_var + " >";
                htmlStr += "<dl class='post-info'>";
                htmlStr += "<dt class='sr-text'>" + t('기초구역번호(새 우편번호)') + "</dt>";
                htmlStr += "<dd class='post-code'>";
                htmlStr += "    <button type='button' class='btn'>" + this.zipNo + "</button>";
                htmlStr += "</dd>";
                htmlStr += "<dt class='sr-text'>" + t('상세주소') + "</dt>";
                htmlStr += "<dd>";
                htmlStr += "    <dl class='address'>";
                htmlStr += "        <dt>" + t('도로명') + "</dt>";
                htmlStr += "        <dd>";
                htmlStr += "            <button type='button' class='btn gps_search'>" + this.roadAddr + "</button>";
                htmlStr += "        </dd>";
                htmlStr += "        <dt>" + t('지번') + "</dt>";
                htmlStr += "        <dd>";
                htmlStr += "            <button type='button' class='btn'>" + this.jibunAddr + "</button>";
                htmlStr += "        </dd>";
                htmlStr += "    </dl>";
                htmlStr += "</dd>";
                htmlStr += "</dl>";
                htmlStr += "</li>";
            }

        });

        if (htmlStr == "") {
            if (type == "gps") {
                commonAlert(t('현재 위치로 주소 찾기에 실패하였습니다.직접 검색해주세요.'), function() {
                    $("#txt_addr_popup").focus();
                });
            } else {
                commonAlert(t('주소를 상세히 입력해 주시기 바랍니다.'), function() {
                    $("#txt_addr_popup").focus();
                    callback(htmlStr);
                });
            }
        } else {
            callback(htmlStr);
        }
    }

    //받아줄 함수 상단에서 선언해야함. : selectAddrInfo
    // 도로명 또는 지번 버튼 클릭 시 해당 주소를 전달
    $(document).on("click", ".btnItem .btn", function(e) {
        e.stopPropagation(); // 부모 요소의 클릭 이벤트 방지

        var $btnItem = $(this).closest(".btnItem");
        var $clickedBtn = $(this);
        var clickedBtnText = $clickedBtn.text().trim();

        // 도로명 버튼인지 확인: gps_search 클래스가 있거나, 부모 dt가 "도로명"이거나, 버튼 텍스트가 도로명 주소와 일치
        var doro = $btnItem.attr("data-doro");
        var jibun = $btnItem.attr("data-jibun");
        var isDoro = $clickedBtn.hasClass("gps_search") ||
            $clickedBtn.closest("dt").text().trim() === "도로명" ||
            (doro && clickedBtnText === doro);

      //  console.log("[주소선택] 주소 버튼 클릭됨");
       // console.log("  - 클릭한 버튼 텍스트:", clickedBtnText);
       // console.log("  - 버튼 타입:", isDoro ? "도로명" : "지번");

        var post = $btnItem.attr("data-zipcode");
        var admCd = $btnItem.attr("data-admCd");
        var rnMgtSn = $btnItem.attr("data-rnMgtSn");
        var udrtYn = $btnItem.attr("data-udrtYn");
        var buldMnnm = $btnItem.attr("data-buldMnnm");
        var buldSlno = $btnItem.attr("data-buldSlno");
        var addrshort = $btnItem.attr("data-addrshort");
        var xpos = $btnItem.attr("data-xpos");
        var ypos = $btnItem.attr("data-ypos");

        // 도로명을 클릭하든 지번을 클릭하든 항상 지번을 선택하는 페이지들
        var currentPath = window.location.pathname;
        var isResumeWritePage = currentPath.indexOf('/mypage/resume_write') !== -1 ||
                                 currentPath.indexOf('/mypage/resume_write1') !== -1;
        var isRecruitWritePage = currentPath.indexOf('/compage/recruit_write') !== -1;
        // 광고구매(포인트 홍보) 위치 선택 페이지
        var isPointPromotionBuyPage = currentPath.indexOf('/compage/point_promotion_buy') !== -1;

        // 지번을 선택해야 하는 페이지
        var useJibunOnly = isResumeWritePage || isRecruitWritePage || isPointPromotionBuyPage;

        // 클릭한 버튼에 따라 전체 주소 선택 (지번만 선택 페이지에서는 항상 지번)
        var selectedAddr = (useJibunOnly) ? jibun : (isDoro ? doro : jibun);
     
/**
addrshort
: 
"서울특별시 강남구 역삼동"
doro
: 
"서울특별시 강남구 강남대로 430 (역삼동)"
isDoro
: 
true
jibun
: 
"서울특별시 강남구 역삼동 815-2 에이비씨마트빌딩"
selectedAddr
: 
"서울특별시 강남구 강남대로 430 (역삼동)"
xpos
: 
undefined
ypos
: 
undefined
zipcode
: 
"06129"

*/
        $("#gpsApiFrm").find("[name=admCd]").val(admCd);
        $("#gpsApiFrm").find("[name=rnMgtSn]").val(rnMgtSn);
        $("#gpsApiFrm").find("[name=udrtYn]").val(udrtYn);
        $("#gpsApiFrm").find("[name=buldMnnm]").val(buldMnnm);
        $("#gpsApiFrm").find("[name=buldSlno]").val(buldSlno);

        if ($btnItem.attr("data-xpos") != undefined && $btnItem.attr("data-xpos") != '') {
           
            comAjax("/common_proc/get_addr_name", {
                query: jibun
            }, function(ret) {
               // console.log("[주소선택] get_addr_name 응답:", ret);
                if (ret.code == "00") {

                    $(".btnItem").css("background-color", "");
                    $btnItem.css("background-color", "#eee");
                    //alert(xpos);
                    //alert(ypos);
                   
                    if (typeof selectAddrInfo === 'function') {
                        // 8번째 인자: juso 법정동코드(admCd) 10자리
                        selectAddrInfo(post, doro, jibun, selectedAddr, xpos, ypos, "", admCd || "");
                    } else {
                        
                    }

                } else {
                  
                    commonAlert(t('GPS - 주소정보가 정확하지 않습니다. 위치를 검색하여 선택해주세요..'), function() {});
                }
                return;
            });
            return;
        }

        $.ajax({
            url: "https://business.juso.go.kr/addrlink/addrCoordApiJsonp.do" // 좌표검색 OPEN API URL
                ,
            type: "post",
            data: $("#gpsApiFrm").serialize(),
            dataType: "jsonp" // 크로스도메인으로 인한 jsonp 이용, 검색결과형식 JSON
                ,
            crossDomain: true,
            success: function(jsonStr) { // jsonStr : 주소 검색 결과 JSON 데이터
               // console.log(jsonStr);

                var errCode = jsonStr.results.common.errorCode;
                var errDesc = jsonStr.results.common.errorMessage;
                if (errCode != "0") {
                    commonAlert(t('GPS 정보 검색오류:') + errCode + "=" + errDesc, function() {});
                } else {
                    if (jsonStr != null) {
                        //위도 경도로 변환
                        var entX = (jsonStr.results.juso[0].entX);
                        var entY = (jsonStr.results.juso[0].entY);

                        //소수점 자르고 시작
                        var coord_X = Math.round(entX * 1000000) / 1000000;
                        var coord_Y = Math.round(entY * 1000000) / 1000000;
                        var point = [coord_X, coord_Y];

                        proj4.defs["EPSG:5179"] = "+proj=tmerc +lat_0=38 +lon_0=127.5 +k=0.9996 +x_0=1000000 +y_0=2000000 +ellps=GRS80 +units=m +no_defs"; //제공되는 좌표

                        let grs80 = proj4.Proj(proj4.defs["EPSG:5179"])
                        let wgs84 = proj4.Proj(proj4.defs["EPSG:4326"]); //경위도

                        let p = proj4.toPoint(point);
                        p = proj4.transform(grs80, wgs84, p);

                        //쇼트 주소 검색
                        //console.log("[주소선택] GPS 좌표 변환 완료, get_addr_name 호출");
                        comAjax("/common_proc/get_addr_name", {
                            query: jibun
                        }, function(ret) {
                          //  console.log("[주소선택] get_addr_name 응답:", ret); ret.data.addr:"서울 강남구 역삼동"
                            if (ret.code == "00") {
                                $(".btnItem").css("background-color", "");
                                $btnItem.css("background-color", "#eee");

                             
                                   // zipcode: post, 06129"
                                  //  doro: doro,  서울특별시 강남구 강남대로 430 (역삼동)"
                                  //  jibun: jibun, 서울특별시 강남구 역삼동 815-2 에이비씨마트빌딩
                                  //  addr: selectedAddr ,: "서울특별시 강남구 강남대로 430 (역삼동)"
                                 //   x: p.x,     127.02667176519444
                                 //   y: p.y
                              
                                
                                //console.log("[주소선택] 현재 페이지 경로:", window.location.pathname); 현재 페이지 경로: /compage/recruit_write
                               // console.log("[주소선택] selectAddrInfo 함수 존재 여부:", typeof selectAddrInfo); selectAddrInfo 함수 존재 여부: function
                                //console.log("[주소선택] selectAddrInfoRecruit 함수 존재 여부:", typeof selectAddrInfoRecruit);: undefined
                                if (typeof selectAddrInfo === 'function') { 
                                    //selectAddrInfo(post,doro,jibun,ret.data.addr,p.x,p.y);
                                    // 8번째 인자: juso 법정동코드(admCd) 10자리
                                    selectAddrInfo(post, doro, jibun, selectedAddr, p.x, p.y, "", admCd || "");
                                } else {
                                    
                                }
                            } else {
                               
                                commonAlert(t('현재 선택하신 주소는 GPS정보를 제공하지 않습니다. 다른주소를 선택해주세요..'), function() {});
                            }
                        });
                    }
                }
            },
            error: function(xhr, status, error) {
                commonAlert(t('GPS 정보 검색시 오류가 발생하였습니다.'), function() {});
            }
        });
    });

    // 새 주소 찾기 팝업(addr_popup.php) 결과 카드용
    function isNvAddrPopup() {
        return $("#changeArea .nv-ap").length > 0;
    }

    function nvEsc(v) {
        return String(v == null ? "" : v).replace(/[&<>"']/g, function(c) {
            return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
        });
    }

    function nvMark(addr, keyword) {
        var out = nvEsc(addr);
        String(keyword || "").split(" ").forEach(function(w) {
            var e = nvEsc(w), i = out.indexOf(e);
            if (e.length < 2 || i < 0) return;
            out = out.slice(0, i) + "<em>" + e + "</em>" + out.slice(i + e.length);
        });
        return out;
    }

    function nvAddrNone(keyword) {
        return "<b>“" + nvEsc(keyword) + "” " + t('검색 결과가 없어요') + "</b><p>" + t('도로명과 건물번호를 띄어서 적거나,') + "<br>" + t('동 이름과 번지로 다시 찾아보세요.') + "</p>";
    }

    //특수문자, 특정문자열(sql예약어의 앞뒤공백포함) 제거
    function checkSearchedWord(obj) {
        if (obj.value.length > 0) {
            //특수문자 제거
            var expText = /[%=><]/;
            if (expText.test(obj.value) == true) {
                commonAlert(t("특수문자를 입력 할수 없습니다."), function() {});
                obj.value = obj.value.split(expText).join("");
                return false;
            }

            //특정문자열(sql예약어의 앞뒤공백포함) 제거
            var sqlArray = new Array(
                //sql 예약어
                "OR", "SELECT", "INSERT", "DELETE", "UPDATE", "CREATE", "DROP", "EXEC",
                "UNION", "FETCH", "DECLARE", "TRUNCATE"
            );

            var regex;
            for (var i = 0; i < sqlArray.length; i++) {
                regex = new RegExp(sqlArray[i], "gi");
                if (regex.test(obj.value)) {
                    commonAlert("\"" + sqlArray[i] + "\"" + t("와(과) 같은 특정문자로 검색할 수 없습니다."), function() {});
                    obj.value = obj.value.replace(regex, "");
                    return false;
                }
            }
        }
        return true;
    }
</script>
<form name="searchApiFrm" id="searchApiFrm" method="post">
    <input type="hidden" name="currentPage" value="1" /> <!-- 요청 변수 설정 (현재 페이지. currentPage : n > 0) -->
    <input type="hidden" name="countPerPage" value="100" /><!-- 요청 변수 설정 (페이지당 출력 개수. countPerPage 범위 : 0 < n <= 100) -->
    <input type="hidden" name="resultType" value="json" /> <!-- 요청 변수 설정 (검색결과형식 설정, json) -->
    <input type="hidden" name="confmKey" value="<?= $g_setting["addr_doro"] ?>" /><!-- 요청 변수 설정 (승인키) -->
    <input type="hidden" name="keyword" value="" /><!-- 요청 변수 설정 (키워드) -->
</form>

<form name="gpsApiFrm" id="gpsApiFrm" method="post">
    <input type="hidden" name="confmKey" value="<?= $g_setting["addr_gps"] ?>" /><!-- 요청 변수 설정 (승인키) -->
    <input type="hidden" name="resultType" value="json" /> <!-- 요청 변수 설정 (검색결과형식 설정, json) -->
    <input type="hidden" name="admCd" value="" /> <!-- 요청 변수 설정 (행정구역코드) -->
    <input type="hidden" name="rnMgtSn" value="" /><!-- 요청 변수 설정 (도로명코드) -->
    <input type="hidden" name="udrtYn" value="" /> <!-- 요청 변수 설정 (지하여부) -->
    <input type="hidden" name="buldMnnm" value="" /><!-- 요청 변수 설정 (건물본번) -->
    <input type="hidden" name="buldSlno" value="" /><!-- 요청 변수 설정 (건물부번) -->

</form>