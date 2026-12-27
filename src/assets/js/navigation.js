document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-navigation]').forEach(initNavigation);
});

function initNavigation(shell) {
  if (!window.L) {
    showNavigationMessage(shell, 'Không tải được Leaflet. Kiểm tra kết nối mạng rồi tải lại trang.');
    return;
  }

  let destination;
  try {
    destination = JSON.parse(shell.dataset.destination || '{}');
  } catch (error) {
    showNavigationMessage(shell, 'Không đọc được thông tin điểm đến.');
    return;
  }

  if (!validLatLng(destination.latitude, destination.longitude)) {
    showNavigationMessage(shell, 'Tọa độ điểm đến không hợp lệ.');
    return;
  }

  const mapElement = shell.querySelector('[data-navigation-map]');
  const center = readNavigationCenter(mapElement);
  const map = L.map(mapElement).setView(center, 13);
  attachTileLayer(map, mapElement);

  const userIcon = L.divIcon({
    className: '',
    html: '<div class="navigation-user-marker" style="width:18px;height:18px"></div>',
    iconSize: [18, 18],
    iconAnchor: [9, 9]
  });
  const destinationIcon = L.divIcon({
    className: '',
    html: '<div class="navigation-destination-marker" style="width:22px;height:22px"></div>',
    iconSize: [22, 22],
    iconAnchor: [11, 11]
  });

  const destinationMarker = L.marker([destination.latitude, destination.longitude], { icon: destinationIcon })
    .addTo(map)
    .bindPopup(escapeNavigationHtml(destination.name));
  let userMarker = null;
  let routeLayer = null;
  let watchId = null;
  let currentPosition = null;
  let routeCoordinates = [];
  let routeSteps = [];
  let routeDuration = null;
  let routeDistance = null;
  let lastReroutePosition = null;
  let rerouting = false;
  let journeyState = 'ready';
  let arrived = false;

  const startButton = shell.querySelector('[data-navigation-start]');
  const pauseButton = shell.querySelector('[data-navigation-pause]');
  const resumeButton = shell.querySelector('[data-navigation-resume]');
  const endButton = shell.querySelector('[data-navigation-end]');
  const distanceElement = shell.querySelector('[data-navigation-distance]');
  const durationElement = shell.querySelector('[data-navigation-duration]');
  const stepElement = shell.querySelector('[data-navigation-step]');

  startButton.addEventListener('click', () => {
    if (!navigator.geolocation) {
      showNavigationMessage(shell, 'Trình duyệt không hỗ trợ GPS. Hãy dùng trình duyệt hiện đại và truy cập qua HTTPS hoặc localhost.');
      return;
    }

    if (currentPosition) {
      beginWatching();
    } else {
      navigator.geolocation.getCurrentPosition(
        (position) => handlePosition(position, true),
        handleGeolocationError,
        geolocationOptions()
      );
    }
  });

  pauseButton.addEventListener('click', () => {
    clearNavigationWatch();
    journeyState = 'paused';
    pauseButton.hidden = true;
    resumeButton.hidden = false;
    stepElement.textContent = 'Đã tạm dừng theo dõi vị trí.';
  });

  resumeButton.addEventListener('click', beginWatching);

  endButton.addEventListener('click', () => {
    clearNavigationWatch();
    journeyState = 'ended';
    window.location.href = shell.dataset.detailUrl;
  });

  window.addEventListener('pagehide', clearNavigationWatch);

  navigator.geolocation?.getCurrentPosition(
    (position) => handlePosition(position, true),
    handleGeolocationError,
    geolocationOptions()
  );

  function geolocationOptions() {
    return {
      enableHighAccuracy: true,
      timeout: 15000,
      maximumAge: 5000
    };
  }

  function handleGeolocationError(error) {
    const messages = {
      1: 'Bạn đã từ chối quyền truy cập vị trí. Hãy bật quyền định vị trong trình duyệt để bắt đầu dẫn đường.',
      2: 'GPS không khả dụng. Hãy kiểm tra vị trí thiết bị và kết nối.',
      3: 'Hết thời gian chờ GPS. Hãy thử lại hoặc di chuyển ra nơi có tín hiệu tốt hơn.'
    };
    showNavigationMessage(shell, messages[error.code] || 'Không xác định được vị trí hiện tại.');
  }

  function handlePosition(position, shouldRoute) {
    const latitude = position.coords.latitude;
    const longitude = position.coords.longitude;
    if (!validLatLng(latitude, longitude)) {
      showNavigationMessage(shell, 'Tọa độ GPS nhận được không hợp lệ.');
      return;
    }

    hideNavigationMessage(shell);
    currentPosition = { latitude, longitude };
    if (!userMarker) {
      userMarker = L.marker([latitude, longitude], { icon: userIcon, zIndexOffset: 1000 }).addTo(map);
    } else {
      userMarker.setLatLng([latitude, longitude]);
    }

    const distanceToDestination = haversineMeters(latitude, longitude, destination.latitude, destination.longitude);
    if (distanceToDestination <= 35 && !arrived) {
      arrived = true;
      clearNavigationWatch();
      journeyState = 'arrived';
      stepElement.textContent = 'Bạn đã đến điểm đến';
      distanceElement.textContent = '0 m';
      showNavigationMessage(shell, 'Bạn đã đến điểm đến');
      startButton.hidden = true;
      pauseButton.hidden = true;
      resumeButton.hidden = true;
      endButton.hidden = false;
    }

    if (arrived) return;

    if (shouldRoute || !routeCoordinates.length) {
      calculateRoute(latitude, longitude);
      return;
    }

    if (journeyState === 'navigating') {
      const offRouteMeters = nearestRouteDistanceMeters(latitude, longitude);
      const movedSinceReroute = lastReroutePosition
        ? haversineMeters(latitude, longitude, lastReroutePosition.latitude, lastReroutePosition.longitude)
        : Infinity;
      if (offRouteMeters > 80 || movedSinceReroute >= 300) {
        calculateRoute(latitude, longitude);
      } else {
        updateRouteRemaining(latitude, longitude);
      }
    }
  }

  async function calculateRoute(fromLatitude, fromLongitude) {
    if (rerouting) return;
    rerouting = true;
    showNavigationMessage(shell, 'Đang tính tuyến đường giao thông...');

    const params = new URLSearchParams({
      from_lat: String(fromLatitude),
      from_lng: String(fromLongitude),
      to_lat: String(destination.latitude),
      to_lng: String(destination.longitude)
    });

    try {
      const response = await fetch(`${shell.dataset.routeApi}?${params.toString()}`, {
        headers: { Accept: 'application/json' },
        cache: 'no-store'
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Không thể tính tuyến đường.');

      const route = data.route;
      routeDistance = Number.isFinite(Number(route.distance)) ? Number(route.distance) : null;
      routeDuration = Number.isFinite(Number(route.duration)) ? Number(route.duration) : null;
      routeCoordinates = route.geometry?.coordinates?.map((coordinate) => [coordinate[1], coordinate[0]]) || [];
      routeSteps = route.legs?.flatMap((leg) => leg.steps || []) || [];
      if (!routeCoordinates.length) throw new Error('OSRM không trả về hình dạng tuyến đường.');

      if (routeLayer) map.removeLayer(routeLayer);
      routeLayer = L.polyline(routeCoordinates, {
        color: '#087f68',
        weight: 7,
        opacity: 0.92
      }).addTo(map);

      lastReroutePosition = { latitude: fromLatitude, longitude: fromLongitude };
      updateRouteDisplay(routeDistance, routeDuration);
      updateInstruction(route);
      map.fitBounds(L.featureGroup([routeLayer, userMarker, destinationMarker]).getBounds().pad(0.18), {
        maxZoom: 16
      });
      hideNavigationMessage(shell);
    } catch (error) {
      showNavigationMessage(shell, error.message || 'Lỗi kết nối dịch vụ định tuyến.');
    } finally {
      rerouting = false;
    }
  }

  function beginWatching() {
    if (arrived) return;
    if (watchId !== null) navigator.geolocation.clearWatch(watchId);
    journeyState = 'navigating';
    startButton.hidden = true;
    pauseButton.hidden = false;
    endButton.hidden = false;
    resumeButton.hidden = true;

    watchId = navigator.geolocation.watchPosition(
      (position) => handlePosition(position, false),
      handleGeolocationError,
      geolocationOptions()
    );

    if (currentPosition) {
      calculateRoute(currentPosition.latitude, currentPosition.longitude);
    } else {
      navigator.geolocation.getCurrentPosition(
        (position) => handlePosition(position, true),
        handleGeolocationError,
        geolocationOptions()
      );
    }
  }

  function clearNavigationWatch() {
    if (watchId !== null) {
      navigator.geolocation.clearWatch(watchId);
      watchId = null;
    }
  }

  function updateInstruction(route) {
    const step = route.legs?.[0]?.steps?.[0];
    if (!step) {
      stepElement.textContent = 'Tiếp tục di chuyển theo tuyến đường xanh.';
      return;
    }
    const maneuver = step.maneuver?.modifier;
    const type = step.maneuver?.type;
    const roadName = step.name ? ` trên ${step.name}` : '';
    const instruction = step.maneuver?.instruction || maneuverInstruction(type, maneuver);
    stepElement.textContent = `${instruction}${roadName}`;
  }

  function maneuverInstruction(type, modifier) {
    if (type === 'depart') return 'Xuất phát theo tuyến đường';
    if (type === 'arrive') return 'Tiến tới điểm đến';
    if (modifier === 'left') return 'Rẽ trái';
    if (modifier === 'right') return 'Rẽ phải';
    if (modifier?.includes('slight left')) return 'Đi nhẹ sang trái';
    if (modifier?.includes('slight right')) return 'Đi nhẹ sang phải';
    if (modifier === 'straight') return 'Đi thẳng';
    return 'Tiếp tục di chuyển';
  }

  function updateRouteDisplay(distance, duration) {
    if (distanceElement) {
      distanceElement.textContent = distance === null ? '--' : formatDistance(distance);
    }
    if (durationElement) {
      durationElement.textContent = duration === null ? '--' : formatDuration(duration);
    }
  }

  function updateRouteRemaining(latitude, longitude) {
    if (!routeCoordinates.length) return;
    const nearest = nearestRoutePoint(latitude, longitude);
    let remaining = 0;
    for (let index = nearest.segmentIndex + 1; index < routeCoordinates.length - 1; index += 1) {
      remaining += haversineMeters(
        routeCoordinates[index][0],
        routeCoordinates[index][1],
        routeCoordinates[index + 1][0],
        routeCoordinates[index + 1][1]
      );
    }
    if (nearest.segmentIndex < routeCoordinates.length - 1) {
      remaining += haversineMeters(
        nearest.projectedLatitude,
        nearest.projectedLongitude,
        routeCoordinates[nearest.segmentIndex + 1][0],
        routeCoordinates[nearest.segmentIndex + 1][1]
      );
    }
    remaining = Math.max(0, remaining);
    if (distanceElement) distanceElement.textContent = formatDistance(remaining);
    updateInstructionAtPosition(nearest.segmentIndex);
  }

  function updateInstructionAtPosition(segmentIndex) {
    if (!routeSteps.length) return;
    let selectedStep = routeSteps[0];
    for (let index = 0; index < routeSteps.length; index += 1) {
      const location = routeSteps[index].maneuver?.location;
      if (!location || location.length !== 2) continue;
      const stepPoint = [location[1], location[0]];
      const stepRoutePoint = nearestRoutePoint(stepPoint[0], stepPoint[1]);
      if (stepRoutePoint.segmentIndex >= segmentIndex) {
        selectedStep = routeSteps[index];
        break;
      }
    }
    const maneuver = selectedStep.maneuver?.modifier;
    const type = selectedStep.maneuver?.type;
    const roadName = selectedStep.name ? ` trên ${selectedStep.name}` : '';
    const instruction = selectedStep.maneuver?.instruction || maneuverInstruction(type, maneuver);
    stepElement.textContent = `${instruction}${roadName}`;
  }

  function nearestRouteDistanceMeters(latitude, longitude) {
    return nearestRoutePoint(latitude, longitude).distanceMeters;
  }

  function nearestRoutePoint(latitude, longitude) {
    let best = { distanceMeters: Infinity, segmentIndex: 0, distanceFromSegmentStart: 0 };
    for (let index = 0; index < routeCoordinates.length - 1; index += 1) {
      const projected = projectPointToSegment(
        latitude,
        longitude,
        routeCoordinates[index][0],
        routeCoordinates[index][1],
        routeCoordinates[index + 1][0],
        routeCoordinates[index + 1][1]
      );
      if (projected.distanceMeters < best.distanceMeters) {
        best = {
          distanceMeters: projected.distanceMeters,
          segmentIndex: index,
          distanceFromSegmentStart: projected.distanceFromStart,
          projectedLatitude: projected.projectedLatitude,
          projectedLongitude: projected.projectedLongitude
        };
      }
    }
    return best;
  }

  requestAnimationFrame(() => map.invalidateSize({ pan: false }));
  if ('ResizeObserver' in window) {
    new ResizeObserver(() => map.invalidateSize({ pan: false })).observe(mapElement);
  }
}

function projectPointToSegment(latitude, longitude, lat1, lng1, lat2, lng2) {
  const pointX = longitude;
  const pointY = latitude;
  const x1 = lng1;
  const y1 = lat1;
  const x2 = lng2;
  const y2 = lat2;
  const dx = x2 - x1;
  const dy = y2 - y1;
  const lengthSquared = dx * dx + dy * dy;
  const t = lengthSquared === 0
    ? 0
    : Math.max(0, Math.min(1, ((pointX - x1) * dx + (pointY - y1) * dy) / lengthSquared));
  const projectedLng = x1 + t * dx;
  const projectedLat = y1 + t * dy;
  return {
    distanceMeters: haversineMeters(latitude, longitude, projectedLat, projectedLng),
    distanceFromStart: haversineMeters(lat1, lng1, projectedLat, projectedLng),
    projectedLatitude: projectedLat,
    projectedLongitude: projectedLng
  };
}

function haversineMeters(lat1, lng1, lat2, lng2) {
  const earthRadius = 6371000;
  const toRadians = (degrees) => degrees * Math.PI / 180;
  const dLat = toRadians(lat2 - lat1);
  const dLng = toRadians(lng2 - lng1);
  const a = Math.sin(dLat / 2) ** 2
    + Math.cos(toRadians(lat1)) * Math.cos(toRadians(lat2)) * Math.sin(dLng / 2) ** 2;
  return earthRadius * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

function formatDistance(meters) {
  if (meters < 1000) return `${Math.round(meters)} m`;
  return `${(meters / 1000).toFixed(meters >= 10000 ? 0 : 1)} km`;
}

function formatDuration(seconds) {
  if (seconds < 60) return '< 1 phút';
  const minutes = Math.round(seconds / 60);
  if (minutes < 60) return `${minutes} phút`;
  const hours = Math.floor(minutes / 60);
  const rest = minutes % 60;
  return rest ? `${hours} giờ ${rest} phút` : `${hours} giờ`;
}

function validLatLng(latitude, longitude) {
  return Number.isFinite(Number(latitude))
    && Number.isFinite(Number(longitude))
    && Number(latitude) >= -90
    && Number(latitude) <= 90
    && Number(longitude) >= -180
    && Number(longitude) <= 180;
}

function readNavigationCenter(element) {
  try {
    const center = JSON.parse(element.dataset.mapCenter || '[]');
    if (Array.isArray(center) && validLatLng(center[0], center[1])) return center;
  } catch (error) {
    console.error(error);
  }
  return [9.9347, 106.3453];
}

function showNavigationMessage(shell, message) {
  const element = shell.querySelector('[data-navigation-message]');
  if (!element) return;
  element.textContent = message;
  element.classList.add('is-visible');
}

function hideNavigationMessage(shell) {
  const element = shell.querySelector('[data-navigation-message]');
  if (element) element.classList.remove('is-visible');
}

function escapeNavigationHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  }[char]));
}
