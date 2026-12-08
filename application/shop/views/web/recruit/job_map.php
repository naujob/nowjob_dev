<?php

$ad_addr = trim($ad_addr);
?>
<style>
  body {
    height: 100vh;
    overflow: hidden;
  }

  #content {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    min-height: 100vh;
    overflow: hidden;
  }

  #header {
    margin-bottom: 0;
  }

  .page-map .js-map-wrap {
    opacity: 1;
  }

  .page-map .result-wrap {
    width: 490px;
    padding: 22px 0 10px 10px;
    z-index: 2;
    overflow: visible;
    transition: transform 0.3s ease;
    box-shadow: 2px 0 8px rgba(0, 0, 0, 0.1);
  }

  .page-map .result-wrap.collapsed {
    transform: translateX(-490px);
  }

  .collapse-btn {
    position: absolute;
    right: -24px;
    top: 50%;
    transform: translateY(-50%);
    width: 24px;
    height: 100px;
    background: #eee;
    border: 0;
    border-left: none;
    cursor: pointer;
    font-size: 16px;
    line-height: 60px;
    text-align: center;
    border-radius: 0 10px 10px 0;
    box-shadow: 2px 0 8px rgba(0, 0, 0, 0.1);
  }

  .result-wrap-container {
    height: 100%;
    margin: 0 auto;
    padding: 0;
  }

 

  .btn-bookmark {
    display: block;
    position: absolute;
    top: 0px;
    right: 0px;
    width: 40px;
    height: 40px;
    border: 0;
    background: url("<?= RES_PATH ?>/web/img/ic_bookmark_on.svg") no-repeat 0 0;
    background-size: 0px;
    pointer-events: none;
    z-index: 1;
  }

  .btn-bookmark:before {
    content: "";
    display: block;
    position: absolute;
    top: 0;
    left: 0;
    border-top: 40px solid #f8f8f8;
    border-left: 40px solid transparent;
    z-index: -1;
  }

  .btn-bookmark:after {
    content: "";
    display: block;
    position: absolute;
    top: 3px;
    right: 3px;
    width: 16px;
    height: 16px;
    background: url("<?= RES_PATH ?>/web/img/ic_bookmark_off.svg") no-repeat 0 0;
    background-size: contain;
    pointer-events: all;
    z-index: 1;
  }

  .btn-bookmark.on:after {
    background-image: inherit;
  }

  .sr-text {
    display: block;
    position: absolute;
    width: 1px;
    height: 1px;
    margin: 0;
    padding: 0;
    font-size: 1px;
    color: transparent;
    pointer-events: none;
    white-space: nowrap;
    overflow: hidden;
    border: 0;
    outline: 0;
  }

  .reco-content .content-li2 {
    position: relative;
    width: 462px;
    height: 115px;
    overflow: hidden;
    font-size: 12px;
    line-height: 1.5;
    border-radius: 10px;
    border: 1px solid #EB5349;
    overflow: hidden;
    background: #fff;
    margin-bottom: 10px;
  }

  .scroll-content .content-li {
    position: relative;
    width: 462px;
    height: 115px;
    overflow: hidden;
    font-size: 12px;
    line-height: 1.5;
    border-radius: 10px;
    border: 1px solid #e0e0e0;
    overflow: hidden;
    background: #fff;
    margin-bottom: 10px;
    transition: background 0.2s ease;
    cursor: pointer;
  }

  .scroll-content .content-li:hover {
    background: #f8f8f8;
  }

  .content-li *,
  .content-li2 * {
    padding: 0;
    margin: 0;
  }

  .content-li .content-info,
  .content-li2 .content-info {
    width: 100%;
    height: 100%;
    padding: 10px;
  }

  .content-info .wicon img {
    height: 18px;
  }

  .content-info .title {
    font-size: 16px;
    font-weight: bold;
    margin: 4px 0px;
  }

  .content-info .gopost {
    position: absolute;
    top: 6px;
    right: 10px;
    color: #000;
    width: 56px;
    height: 17px;
    cursor: pointer;
  }

  .content-info .gopost:after {
    content: '';
    position: absolute;
    margin-left: -12px;
    right: 0;
    top: 0px;
    width: 16px;
    height: 16px;
    background-image: url("data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxNiIgaGVpZ2h0PSIxNiIgZmlsbD0iY3VycmVudENvbG9yIiBjbGFzcz0iYmkgYmktYXJyb3ctcmlnaHQtc2hvcnQiIHZpZXdCb3g9IjAgMCAxNiAxNiI+PHBhdGggZmlsbC1ydWxlPSJldmVub2RkIiBkPSJNNSA4YTAuNS41IDAgMCAxIC41LS41aDUuNzkzTDguMTQ2IDUuMzU0YTAuNS41IDAgMSAxIC43MDgtLjcwOGwzIDNhMC41LjUgMCAwIDEgMCAuNzA4bC0zIDNhMC41LjUgMCAxIDEtLjcwOC0uNzA4TDEwLjI5MyA4LjVINS41QTAuNS41IDAgMCAxIDUgOCIvPjwvc3ZnPg==");
  }

  .content-info .gopost:hover {
    color: #1b9d7d;
  }

  .content-info .gopost:hover:after {
    background-image: url("data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxNiIgaGVpZ2h0PSIxNiIgZmlsbD0iIzFiOWQ3ZCIgY2xhc3M9ImJpIGJpLWFycm93LXJpZ2h0LXNob3J0IiB2aWV3Qm94PSIwIDAgMTYgMTYiPjxwYXRoIGZpbGwtcnVsZT0iZXZlbm9kZCIgZD0iTSA1IDhhLjUuNSAwIDAgMSAuNS0uNWg1Ljc5M0w4LjE0NiA1LjM1NGEuNS41IDAgMSAxIC43MDgtLjcwOGwzIDNhLjUuNSAwIDAgMSAwIC43MDhsLTMgM2EuNS41IDAgMSAxLS43MDgtLjcwOEwxMC4yOTMgOC41SDUuNUFBLjUuNSAwIDAgMSA1IDgiLz48L3N2Zz4=");
  }

  .content-info .content-body {
    position: relative;
    overflow: hidden;
  }

  .content-info .desc {
    position: relative;
    margin: 0 0 0 110px;
  }

  .content-info .desc .ellipsis {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    width: 80%;
  }

  .content-info .img {
    position: absolute;
    width: 95px;
    height: 95px;
    border: 0;
    border-radius: 5px;
    color: #888;
    overflow: hidden;
  }

  .content-info .img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    /* 이미지 비율 유지하며 박스를 꽉 채움 */
    display: block;
  }

  .content-info .link {
    color: #5085BB;
  }

  .content-info .summary {
    display: flex;
    font-size: 15px;
    gap: 5px;
    position: relative;
  }

  .content-info .summary p {
    position: relative;
    padding-right: 5px;
    margin: 0;
    color: #999;
  }

  .content-info .summary p:not(:last-child)::after {
    content: "";
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    width: 1px;
    height: 0.5em;
    margin: auto;
    border-right: 1px solid #ACACAC;
  }

  .content-info .summary>* {
    min-width: 0;
    max-width: 100%;
    margin-right: 4px;
    margin-bottom: -3px;
  }

  .content-info .summary.area p {
    color: #000;
    font-weight: 600;
  }

  .content-info .summary.reco p {
    color: #1b9d7d;
    font-weight: 600;
  }

  .content-info .summary2 {
    position: absolute;
    right: 0px;
    bottom: 0px;
    font-size: 17px;
    font-weight: 700;
    letter-spacing: 0;
    color: #1b9d7d;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
  }

  .content-info .summary2 .summary2 p {
    margin: 0;
    text-align: right;
  }

  .content-info .summary2 .period {
    display: flex;
    gap: 5px;
    justify-content: flex-end;
    position: relative;
    font-size: 14px;
    font-weight: 600;
  }

  .content-info .summary2 .amount em {
    font-style: normal;
  }

  .content-info .summary2 .period em {
    position: relative;
   
  }

  .content-info .summary2 .period em:not(:last-child) {
    padding-right: 5px;
  }

  .content-info .summary2 .period em.on {
    color: #1b9d7d;
  }

  .content-info .summary2 .period em:not(:last-child)::after {
    content: "";
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    width: 1px;
    height: 0.5em;
    margin: auto;
    border-right: 1px solid #777;
  }

  .content-info .summary3 {
    position: absolute;
    top: 0px;
    right: 0px;
    color: #000;
    height: 17px;
    text-align: right;
    font-size: 14px;
    font-weight: 600;
  }

  .content-info .summary3 em {
    position: relative;
    display: inline-block;
    font-style: normal;
    padding-left: 5px;
  }

  .content-info .summary3 em:not(:last-child) {
    padding-right: 5px;
  }

  .content-info .summary3 em:not(:last-child)::after {
    content: "";
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    width: 1px;
    height: 0.5em;
    margin: auto;
    border-right: 1px solid #777777;
  }

  .content-info .summary3 em.wtype1 {
    color: #000;
  }

  .content-info .summary3 em.wtype2 {
    color: #000;
  }

  .content-info .summary3 em.wtype3 {
    color: #000;
  }

  .centerAddr {
    position: absolute;
    left: 10px;
    top: 10px;
    border-radius: 2px;
    background: #fff;
    background: rgba(255, 255, 255, 0.8);
    z-index: 1;
    padding: 5px;
  }

  #centerAddr {
    display: block;
    margin-top: 2px;
    font-weight: normal;
  }

  .centerMarkerAddr {
    padding: 5px;
    text-overflow: ellipsis;
    overflow: hidden;
    white-space: nowrap;
  }

  /* 주소 로딩 상태 */
  #myLocation[data-loading="true"] {
    min-height: 0;
    visibility: hidden;
  }
  /* 위치 사용 안내창: 브라우저 권한 팝업 전에 목적을 설명한다 */
  .location-consent[hidden] { display: none; }
  .location-consent { position: fixed; inset: 0; z-index: 1000; display: flex; align-items: center; justify-content: center; background: rgba(0, 0, 0, 0.45); }
  .location-consent-box { width: calc(100% - 32px); max-width: 440px; padding: 30px 28px; border-radius: 14px; background: #fff; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2); }
  .location-consent-title { margin: 0 0 12px; font-size: 21px; font-weight: 700; line-height: 1.4; color: #222; }
  .location-consent-desc { margin: 0 0 28px; font-size: 16px; line-height: 1.6; color: #555; }
  .location-consent-actions { display: flex; gap: 10px; justify-content: flex-end; }
  .location-consent-btn { min-width: 120px; height: 48px; padding: 0 20px; border: 1px solid #ddd; border-radius: 10px; background: #fff; color: #333; font-size: 16px; font-weight: 600; cursor: pointer; }
  .location-consent-btn.primary { border-color: #1b9d7d; background: #1b9d7d; color: #fff; }
</style>
<div id="content" class="page page-map">
  <main class="page-content">
    <div class="map-wrap">
      <div class="result-wrap-container">
        <div class="result-wrap">
          <p class="current-area" style="">
            <span id="myLocation" class="myLocationBtn" data-loading="true"></span>
          </p>
          <div class="list" style="margin-top: 20px;">
            <div class="reco-content">
            </div>
            <div class="scroll-content">
            </div>
          </div>
          <button class="collapse-btn">〈</button>
        </div>
        <div class="js-map-wrap">
          <div id="jsMap" class="js-map"></div>
        </div>
        <script type="text/javascript" src="//dapi.kakao.com/v2/maps/sdk.js?appkey=<?= $kakao_key["인증키"] ?>&libraries=clusterer,services"></script>
        <script>
          var data = [];
          var recruitlist = [];
          var currentLatitude = <?= $ad_gps_y > 1 ? $ad_gps_y : 37.5665 ?>;
          var currentLongitude = <?= $ad_gps_x > 1 ? $ad_gps_x : 126.9780 ?>;
          var currentLevel = <?= $search_txt["mapLevel"] ? $search_txt["mapLevel"] : 6 ?>;
          var pins = [];

          // 브라우저 위치 권한으로 현재 위치를 한 번 받는다. 저장하지 않고 지도 기준 좌표로만 쓴다.
          // 허용 → {lat, lng}, 거부·미지원·시간 초과 → null. callback은 어떤 경우에도 한 번만 호출된다.
          function requestBrowserLocation(callback) {
            var finished = false;
            function finish(pos) {
              if (finished) return;
              finished = true;
              callback(pos);
            }
            // 안내창 표시: "위치 사용"을 누르면 브라우저 권한 팝업이 뜬다
            function showLocationConsent(onAllow) {
              $('#locationConsent').prop('hidden', false);
              $('#locationConsentAllow').off('click').on('click', function() {
                $('#locationConsent').prop('hidden', true);
                onAllow();
              });
              $('#locationConsentLater').off('click').on('click', function() {
                $('#locationConsent').prop('hidden', true);
                finish(null);
              });
            }
            function requestPosition() {
              setTimeout(function() {
                finish(null);
              }, 15000); // 안전장치: 권한 팝업에 응답이 없어도 15초 뒤에는 목록을 불러온다
              navigator.geolocation.getCurrentPosition(
              function(position) {
                finish({ lat: position.coords.latitude, lng: position.coords.longitude });
              },
              function() {
                finish(null);
              }, {
                enableHighAccuracy: false,
                maximumAge: 0,
                timeout: 10000
              }
            );
            }

            if (!navigator.geolocation) {
              finish(null);
              return;
            }
            // 이미 허용·거부한 상태면 안내창 없이 진행한다 (권한 조회를 지원하지 않는 브라우저는 안내창을 띄운다)
            if (navigator.permissions && navigator.permissions.query) {
              navigator.permissions.query({ name: 'geolocation' }).then(function(status) {
                if (status.state === 'granted') {
                  requestPosition();
                } else if (status.state === 'denied') {
                  finish(null);
                } else {
                  showLocationConsent(requestPosition);
                }
              }, function() {
                showLocationConsent(requestPosition);
              });
            } else {
              showLocationConsent(requestPosition);
            }
          }

          window.addEventListener('DOMContentLoaded', function() {
            kakao.maps.load(function() {
              var map = new kakao.maps.Map(document.getElementById('jsMap'), {
                center: new kakao.maps.LatLng(currentLatitude, currentLongitude),
                level: currentLevel,
                minLevel: 3,
                maxLevel: 10,
              });
              var geocoder = new kakao.maps.services.Geocoder();
              var clusterer = new kakao.maps.MarkerClusterer({
                map: map,
                averageCenter: true,
                minLevel: 1,
                gridSize: 80,
                disableClickZoom: true,
                minClusterSize: 1,
                styles: [{
                  width: '40px',
                  height: '40px',
                  background: 'rgba(87, 204, 175, 0.8)',
                  borderRadius: '50%',
                  color: '#fff',
                  textAlign: 'center',
                  lineHeight: '40px',
                  fontWeight: 'bold',
                  boxShadow: '0 0 0 5px rgba(87, 204, 175, 0.4)'
                }]
              });
              if (!data) return;
              var markers = new Array();
              var selectedCluster = null;

              function clearMarkers() {
                for (let marker of markers) {
                  marker.setMap(null);
                }
                markers.length = 0;
              }

              window.drawPin = function() {
                clearMarkers();
                data.forEach(function(d) {
                  var marker = new kakao.maps.Marker({
                    position: new kakao.maps.LatLng(d.ad_gps_y, d.ad_gps_x)
                  });
                  marker.uid = d.rc_idx;
                  markers.push(marker);
                });
                clusterer.addMarkers(markers);
                selectClusterByCoordinates();
              };

              function resetClusterStyle(cluster) {
                if (!cluster) return;
                const marker = cluster.getClusterMarker();
                if (!marker) return;
                const content = marker.getContent();
                if (!content) return;
                content.style.background = 'rgba(87, 204, 175, 0.8)';
                content.style.boxShadow = '0 0 0 5px rgba(87, 204, 175, 0.4)';
              }

              function highlightClusterStyle(cluster) {
                if (!cluster) return;
                const marker = cluster.getClusterMarker();
                if (!marker) return;
                const content = marker.getContent();
                if (!content) return;
                content.style.background = 'rgba(255, 70, 70, 0.9)';
                content.style.boxShadow = '0 0 0 5px rgba(255, 70, 70, 0.4)';
              }
              // 페이지 로드: 브라우저 위치로 기준 좌표를 맞춘 뒤 공고 목록을 불러온다 (위치는 저장하지 않음)
              requestBrowserLocation(function(pos) {
                if (pos) {
                  currentLatitude = pos.lat;
                  currentLongitude = pos.lng;
                  map.setCenter(new kakao.maps.LatLng(pos.lat, pos.lng));
                }
                fetchResumePin();
              });

              kakao.maps.event.addListener(map, 'idle', function() {
                currentLevel = map.getLevel();
              });
              kakao.maps.event.addListener(clusterer, 'clusterclick', function(cluster) {
                const markerList = cluster.getMarkers();
                const uidList = markerList.map(m => m.uid);
                pins = [...uidList];
                map.setCenter(cluster.getCenter());
                resetClusterStyle(selectedCluster);
                highlightClusterStyle(cluster);
                selectedCluster = cluster;
                var latlng = map.getCenter();
                currentLatitude = latlng.getLat();
                currentLongitude = latlng.getLng();
                requestCenterInfo(map.getCenter(), true);
                fetchResumeList();
              });

              // 좌표 → 동 이름(coord2RegionCode) + 지번·도로명(coord2Address)을 함께 받는다
              // persist가 true면 서버에 저장하고(지도 클릭), false면 화면 표시만 한다(자동 선택)
              function requestCenterInfo(coords, persist) {
                var lng = coords.getLng();
                var lat = coords.getLat();
                geocoder.coord2RegionCode(lng, lat, function(regionResult, regionStatus) {
                  geocoder.coord2Address(lng, lat, function(addrResult, addrStatus) {
                    applyCenterInfo(regionResult, regionStatus, addrResult, addrStatus, lat, lng, persist);
                  });
                });
              }

              function applyCenterInfo(result, status, addrResult, addrStatus, lat, lng, persist) {
                if (status === kakao.maps.services.Status.OK) {
                  var centerSearchDiv = document.getElementById('centerSearch');
                  var tmp = "";
                  for (var i = 0; i < result.length; i++) {
                    if (result[i].region_type === 'B') {
                      tmp = result[i].region_1depth_name ? result[i].region_1depth_name + " " : "";
                      tmp += result[i].region_2depth_name ? result[i].region_2depth_name + " " : "";
                      tmp += result[i].region_3depth_name ? result[i].region_3depth_name : "";
                      currentDong = tmp;
                      break;
                    }
                  }
                  // 지번·도로명은 coord2Address 응답에서 가져온다 (coord2RegionCode 응답에는 없음)
                  var jibun = '';
                  var doro = '';
                  if (addrStatus === kakao.maps.services.Status.OK && addrResult && addrResult[0]) {
                    jibun = addrResult[0].address ? addrResult[0].address.address_name : '';
                    doro = addrResult[0].road_address ? addrResult[0].road_address.address_name : '';
                  }
                  if (persist) {
                    updateAddrInfo('', doro, jibun, currentDong, lng, lat);
                  } else {
                    $('#myLocation').text(fRemoveBigAdrJS(currentDong));
                  }
                }
              }

              function getDistanceKm(lat1, lng1, lat2, lng2) {
                const R = 6371;
                const dLat = (lat2 - lat1) * Math.PI / 180;
                const dLng = (lng2 - lng1) * Math.PI / 180;

                const a =
                  Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                  Math.cos(lat1 * Math.PI / 180) *
                  Math.cos(lat2 * Math.PI / 180) *
                  Math.sin(dLng / 2) * Math.sin(dLng / 2);

                const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                return R * c;
              }

              function selectClusterByCoordinates() {
                if (typeof currentLatitude !== 'number' || typeof currentLongitude !== 'number') {
                  return;
                }

                const targetLatLng = new kakao.maps.LatLng(currentLatitude, currentLongitude);
                const clusters = clusterer._clusters;

                if (!clusters || clusters.length === 0) {
                  return;
                }

                let matchedCluster = null;
                let minDistance = Infinity;
                const toleranceKm = 3; // 3km 반경 이내에서 탐색

                for (let i = 0; i < clusters.length; i++) {
                  const cluster = clusters[i];
                  const center = cluster.getCenter();

                  const distance = getDistanceKm(
                    targetLatLng.getLat(), targetLatLng.getLng(),
                    center.getLat(), center.getLng()
                  );

                  if (distance <= toleranceKm && distance < minDistance) {
                    matchedCluster = cluster;
                    minDistance = distance;
                  }
                }

                if (!matchedCluster) {
                  return;
                }

                const markerList = matchedCluster.getMarkers();
                const uidList = markerList.map(m => m.uid);

                pins = [...uidList];
                map.setCenter(matchedCluster.getCenter());

                resetClusterStyle(selectedCluster);
                highlightClusterStyle(matchedCluster);
                selectedCluster = matchedCluster;

                requestCenterInfo(map.getCenter(), false);
                fetchResumeList();
              }

              kakao.maps.event.addListener(clusterer, 'clustered', function(clusters) {
                clusters.forEach(function(cluster) {
                  resetClusterStyle(cluster);
                });
                if (selectedCluster) {
                  const isSelectedClusterVisible = clusters.some(c => c === selectedCluster);
                  if (isSelectedClusterVisible) {
                    highlightClusterStyle(selectedCluster);
                  } else {
                    selectedCluster = null;
                  }
                }
              });
            });
          });
        </script>

      </div>
    </div>
  <!-- 위치 사용 안내창: 브라우저 권한 팝업 전에 목적을 설명한다 -->
  <div id="locationConsent" class="location-consent" hidden>
    <div class="location-consent-box" role="dialog" aria-modal="true" aria-labelledby="locationConsentTitle">
      <p id="locationConsentTitle" class="location-consent-title">내 주변 공고를 먼저 보여드릴까요?</p>
      <p class="location-consent-desc">지도 화면을 현재 위치 근처로 맞추는 데만 사용합니다. 위치 정보는 저장하지 않습니다.</p>
      <div class="location-consent-actions">
        <button type="button" id="locationConsentLater" class="location-consent-btn">나중에 하기</button>
        <button type="button" id="locationConsentAllow" class="location-consent-btn primary">위치 사용</button>
      </div>
    </div>
  </div>
  </main>
</div>

<script>
  // 추천 순서 seed: 페이지를 열 때 한 번 만들고, 언어 전환 때도 같은 값을 보내 추천 목록이 바뀌지 않게 한다
  var reco_seed = Math.floor(Math.random() * 2147483646) + 1;

  // 위쪽 추천 카드에 나온 공고 번호 목록: 아래 목록(.scroll-content)에서는 중복으로 보여주지 않는다
  var recoRcIdxList = [];

  function getRecoList() {

    var params = {
      "addr1": "",
      "addr2": "",
      "addr3": "",
      "limit": "2",
      "hide_origin": "Y",
      "seed": reco_seed
    };
    $.ajax({
      url: "/recruit_proc/getRecruitRecoList",
      type: "post",
      data: params,
      traditional: true,
      dataType: "json",
      crossDomain: true,
      success: function(ret) {
        if (ret.code == "00") {
          var list = ret.data.list;
          var tmpContent = '';
          recoRcIdxList = list.map(function(d) { return String(d.rc_idx); });
          document.querySelector('.reco-content').innerHTML = '';
          ret.data.list.forEach(function(d) {
            tmpContent += '<div class="content-li2" data-rc_idx="' + d.rc_idx + '">' +
              '	<div class="content-info">' +
              '	  <div class="content-body">' +
              '		<div class="img">' +
              '		  <img src="' + d.rt_recruit_img + '">' +
              '		</div>' +
              '		<div class="desc">' +
              '		  <div class="wicon">' + (d.rt_work_badge || d.rt_work_img) + '</div>' +
              '		  <div class="title ellipsis">' + d.rc_name + '</div>' +
              '		  <div class="summary">' +
              '			<p>' + ((d.rc_nation_nm == '무관' || d.rc_nation_nm == '내국인,외국인') ? t('국적무관') : t(d.rc_nation_nm)) + '</p>' +
              '			<p>' + d.rc_age_nm + '</p>' +
              '		  </div>' +
              '		  <div class="summary reco">' +
              '			<p>' + t('지금뜨는 공고') + '</p>' +
              '		  </div>' +
              '		  <div class="summary2">' +
              '			<p class="period">' + getConvertPriceType(d.rc_price_type, d.rc_price_rep) + '</p>' +
              '			<p class="amount">' + getConvertPrice(d.rc_price_pay) + '</p>' +
              '		  </div>' +
              '  	  <div class="summary3">' + (d.rt_work_type) + '</div>' +
              '		</div>' +
              '	  </div>' +
              '	</div>' +
              '</div>';
          });
          document.querySelector('.reco-content').insertAdjacentHTML('beforeend', tmpContent);
          // 목록을 먼저 그린 뒤 추천 응답이 온 경우, 이미 그려진 목록 카드 중 추천과 겹치는 것을 뺀다
          // (목록 전체를 다시 그리지 않아서 접힌 패널이 펼쳐지지 않는다)
          document.querySelectorAll('.scroll-content .content-li').forEach(function(el) {
            if (recoRcIdxList.indexOf(String(el.getAttribute('data-rc_idx'))) !== -1) {
              el.remove();
            }
          });
        }
      },
      error: function(xhr, status, error) {
        console.error("데이터 가져오기 오류:", error);
      }
    });
  }

  // 언어 스위치: 새로고침 없이 하단 공고 목록·추천공고만 새 언어로 다시 받는다 (_layout/basic.php 가 쿠키·주소·사전을 바꾼 뒤 호출)
  // 지도·마커·선택된 클러스터는 그대로 둔다
  window.onLangSwitch = function(newLang, done) {
    var finished = false;
    function finish() {
      if (finished) return;
      finished = true;
      if (typeof done === 'function') done();
    }
    setTimeout(finish, 5000); // 안전장치: 응답이 없어도 5초 뒤 완료 처리
    getRecoList();
    if (!pins || pins.length === 0) {
      finish();
      return;
    }
    $.ajax({
      url: "/recruit_proc/getPinsMapList",
      type: "post",
      data: { "pins[]": pins, "hide_origin": "Y" },
      traditional: true,
      dataType: "json",
      crossDomain: true,
      success: function(json) {
        if (json.code === "00" && json.data && Array.isArray(json.data.list)) {
          recruitlist.length = 0;
          json.data.list.forEach(function(item) {
            recruitlist.push(item);
          });
          insertList(); // 카드 문구는 t()로 그리므로 사전이 바뀐 뒤 다시 그린다
        }
      },
      error: function(xhr, status, error) {
        console.error("언어 전환 목록 오류:", error);
      },
      complete: finish
    });
  };

  window.fetchResumePin = function() {
    $.ajax({
      url: "/recruit_proc/getPins",
      data: { "hide_origin": "Y" },
      type: "post",
      traditional: true,
      dataType: "json",
      crossDomain: true,
      success: function(json) {
        if (json.code === "00" && json.data && Array.isArray(json.data)) {
          data.length = 0;
          json.data.forEach(function(item) {
            data.push(item);
          });
          drawPin();
        }
      },
      error: function(xhr, status, error) {
        console.error("데이터 가져오기 오류:", error);
      }
    });
  }

  window.fetchResumeList = function() {

    var params = {
      mapLevel: currentLevel,
    };

    $.ajax({
      url: "/recruit_proc/search_save_params2025",
      type: "post",
      data: params,
      traditional: false,
      dataType: "json",
      crossDomain: true,
      success: function(ret) {
        if (ret.code === "00") {}
      },
      error: function(xhr, status, error) {
        console.error("데이터 저장 오류:", error);
      }
    });

    var params = {
      "pins[]": pins,
      "hide_origin": "Y"
    };
    $.ajax({
      url: "/recruit_proc/getPinsMapList",
      type: "post",
      data: params,
      traditional: true,
      dataType: "json",
      crossDomain: true,
      success: function(json) {
        if (json.code === "00" && json.data && Array.isArray(json.data.list)) {
          recruitlist.length = 0;
          json.data.list.forEach(function(item) {
            recruitlist.push(item);
          });
          getRecoList();
          insertList();
        }
      },
      error: function(xhr, status, error) {
        console.error("데이터 가져오기 오류:", error);
      }
    });
  }

  window.insertList = function() {
    var tmpContent = '';
    var listNo = 0;
    document.querySelector('.scroll-content').innerHTML = '';
    // 위쪽 추천 카드와 겹치는 공고는 목록에서 뺀다
    recruitlist.filter(function(d) {
      return recoRcIdxList.indexOf(String(d.rc_idx)) === -1;
    }).forEach(function(d) {
      tmpContent += '<div class="content-li" data-rc_idx="' + d.rc_idx + '" id="content-li-' + listNo + '">' +
        '	<div class="content-info">' +
        '	  <div class="content-body">' +
        '		<div class="img">' +
        '		  <img src="' + d.rt_recruit_img + '">' +
        <?php if ($mm_type === "MEM") { ?> '		  <button type="button" data-bk_type="RECRUIT" data-bk_key="' + d.rc_idx + '" class="btnBookMark btn-bookmark js-toggle-bookmark ' + (d.book_yn == 'Y' ? 'on' : '') + '"><span class="sr-text">' + t('즐겨찾기 추가') + '</span></button>' +
        <?php } ?> '		</div>' +
        '		<div class="desc">' +
        '		  <div class="wicon">' + (d.rt_work_badge || d.rt_work_img) + '</div>' +
        '		  <div class="title ellipsis">' + d.rc_name + '</div>' +
        '		  <div class="summary">' +
        '			<p>' + ((d.rc_nation_nm == '무관' || d.rc_nation_nm == '내국인,외국인') ? t('국적무관') : t(d.rc_nation_nm)) + '</p>' +
        '			<p>' + d.rc_age_nm + '</p>' +
        '		  </div>' +
        '		  <div class="summary area">' +
        '			<p>' + fRemoveBigAdrJS(d.ad_addr) + '</p>' +
        '			<!-- p>' + ((d.distance == '' || d.distance > 500) ? '' : d.distance + 'Km') + '</p -->' +
        '		  </div>' +
        '		  <div class="summary2">' +
        '			<p class="period">' + getConvertPriceType(d.rc_price_type, d.rc_price_rep) + '</p>' +
        '			<p class="period">' + getConvertPrice(d.rc_price_pay) + '</p>' +
        '		  </div>' +
        '  	<div class="summary3">' + (d.rt_work_type) + '</div>' +
        '		</div>' +
        '	  </div>' +
        '	</div>' +
        '</div>';
      listNo++;
    });

    document.querySelector('.scroll-content').insertAdjacentHTML('beforeend', tmpContent);
    const $wrap = $('.result-wrap');
    if ($wrap.hasClass('collapsed')) {
      $wrap.removeClass('collapsed');
      $wrap.find('.collapse-btn').text('〈');
    }
  };





  function getConvertAgeLabel(age) {
    let cleaned = age.replaceAll(" 이상", "").replaceAll(" 이하", "");
    if (!age.includes("나이무관")) {
      if (!age.includes("이상")) {
        cleaned = "~ " + cleaned;
      }
      if (!age.includes("이하")) {
        cleaned = cleaned + " ~";
      }
    }
    return cleaned;
  }

  function getConvertPrice(rc_price_pay) {
    if (!rc_price_pay) {
      return t('급여협의');
    }
    return Number(rc_price_pay).toLocaleString() + t("원");
  }

  function updateAddrInfo(zipcode, doro, jibun, addr, x, y) {
    var params = {};
    params["ad_zipcode"] = zipcode;
    params["ad_jibun"] = jibun;
    params["ad_doro"] = doro;
    params["ad_addr"] = addr;
    params["ad_gps_x"] = x;
    params["ad_gps_y"] = y;
    $.ajax({
      url: "/common_proc/set_addr_info",
      type: "post",
      data: params,
      dataType: "json",
      crossDomain: true,
      success: function(json) {
        searchDong = [];
        if (json.code === "00") {
          $('#myLocation').html(fRemoveBigAdrJS(addr));
        }
      },
      error: function(xhr, status, error) {
        console.error("주소 업데이트 오류:", error);
      }
    });
  }





  $(document).on('click', '.desc', function() {
    var rcIdx = $(this).closest('.content-li, .content-li2').data('rc_idx');
    if (rcIdx) {
      var url = '/recruit/job_post/' + rcIdx;
      window.open(url, '_blank');
    }
  });

  $(function() {
    $('.collapse-btn').on('click', function() {
      const $wrap = $(this).closest('.result-wrap');
      $wrap.toggleClass('collapsed');
      $(this).text($wrap.hasClass('collapsed') ? '〉' : '〈');
    });
  });

  function loadInitialAddress() {
    $.ajax({
      url: "/common_proc/get_addr_info",
      type: "post",
      dataType: "json",
      crossDomain: true,
      success: function(json) {
        if (json.code === "00" && json.data && json.data.ad_addr) {
          var addr = json.data.ad_addr;
          $('#myLocation')
            .text(fRemoveBigAdrJS(addr))
            .removeAttr('data-loading');
        } else {
          $('#myLocation')
            .text("")
            .removeAttr('data-loading');
        }
      },
      error: function(xhr, status, error) {
        $('#myLocation')
          .text("")
          .removeAttr('data-loading');
      }
    });
  }

  $(document).ready(function() {
    loadInitialAddress();
    getRecoList();
    // 공고 목록(fetchResumePin)은 브라우저 위치 확인 후 kakao 지도 로드 콜백에서 호출한다
  });
</script>