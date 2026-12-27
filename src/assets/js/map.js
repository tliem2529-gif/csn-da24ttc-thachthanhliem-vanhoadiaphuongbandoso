const mapTileSources = [
  {
    url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
    name: 'tile.openstreetmap.org',
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
  },
  {
    url: 'https://tile.openstreetmap.de/{z}/{x}/{y}.png',
    name: 'tile.openstreetmap.de',
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a> &middot; Tiles by <a href="https://tile.openstreetmap.de/">OpenStreetMap.de</a>'
  }
];

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-service-map]').forEach((element) => {
    if (!window.L) {
      showMapMessage(element, 'Không tải được thư viện Leaflet. Kiểm tra kết nối mạng rồi tải lại trang.');
      return;
    }

    const mapCenter = readMapCenter(element);
    if (!mapCenter) {
      showMapMessage(element, 'Tọa độ trung tâm bản đồ chưa được cấu hình hợp lệ.');
      return;
    }

    const map = L.map(element).setView(mapCenter, 12);
    attachTileLayer(map, element);
    addMapControls(map, mapCenter);
    const markers = new Map();
    let services;
    try {
      services = JSON.parse(element.dataset.services || '[]');
    } catch (error) {
      console.error('Không đọc được danh sách dịch vụ trên bản đồ.', error);
      showMapMessage(element, 'Không đọc được dữ liệu dịch vụ để hiển thị trên bản đồ.');
      return;
    }

    services.filter(hasValidCoordinates).forEach((service) => {
      const marker = L.marker([service.latitude, service.longitude]).addTo(map);
      const demoLabel = service.isDemo ? '<small class="map-popup__demo">Dữ liệu minh họa</small>' : '';
      const image = service.image ? `<img src="${escapeAttribute(service.image)}" alt="">` : '';
      const hours = service.hours ? `<small>${escapeHtml(service.hours)}</small>` : '';
      const navigationUrl = service.navigationUrl
        || `navigation.php?id=${encodeURIComponent(String(service.id))}`;
      marker.bindPopup(
        `<div class="map-popup">${image}<strong>${escapeHtml(service.name)}</strong><small>${escapeHtml(service.category)}</small><small>${escapeHtml(service.address)}</small>${hours}${demoLabel}<div class="map-popup__actions"><a href="${escapeAttribute(service.url)}">Xem chi tiết</a><a href="${escapeAttribute(navigationUrl)}">Chỉ đường</a></div></div>`
      );
      markers.set(String(service.id), marker);
    });

    if (markers.size > 1) map.fitBounds(L.featureGroup([...markers.values()]).getBounds().pad(0.12));
    else if (markers.size === 1) map.setView(markers.values().next().value.getLatLng(), 14);

    document.querySelectorAll('[data-focus-service]').forEach((button) => {
      button.addEventListener('click', () => {
        const marker = markers.get(button.dataset.focusService || '');
        if (!marker) return;
        map.flyTo(marker.getLatLng(), 16, { duration: 0.6 });
        marker.openPopup();
        element.scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
    });

    requestAnimationFrame(() => map.invalidateSize({ pan: false }));
    if ('ResizeObserver' in window) {
      new ResizeObserver(() => map.invalidateSize({ pan: false })).observe(element);
    }
  });

  document.querySelectorAll('[data-location-picker]').forEach((element) => {
    if (!window.L) {
      showMapMessage(element, 'Không tải được thư viện Leaflet để chọn tọa độ.');
      return;
    }
    const latField = document.querySelector('[name="latitude"]');
    const lngField = document.querySelector('[name="longitude"]');
    if (!latField || !lngField) {
      console.error('Thiếu trường latitude hoặc longitude trong biểu mẫu bản đồ.');
      showMapMessage(element, 'Không tìm thấy các trường tọa độ của biểu mẫu.');
      return;
    }

    const mapCenter = readMapCenter(element);
    if (!mapCenter) {
      showMapMessage(element, 'Tọa độ trung tâm bản đồ chưa được cấu hình hợp lệ.');
      return;
    }

    const latitudeInput = latField.value.trim();
    const longitudeInput = lngField.value.trim();
    const initialLat = Number(latitudeInput);
    const initialLng = Number(longitudeInput);
    const hasValidPosition = latitudeInput !== '' && longitudeInput !== ''
      && Number.isFinite(initialLat) && initialLat >= -90 && initialLat <= 90
      && Number.isFinite(initialLng) && initialLng >= -180 && initialLng <= 180;
    const position = hasValidPosition ? [initialLat, initialLng] : mapCenter;
    const map = L.map(element).setView(position, 13);
    attachTileLayer(map, element);
    const marker = L.marker(position, { draggable: true }).addTo(map);
    const updateFields = (latlng) => {
      latField.value = latlng.lat.toFixed(7);
      lngField.value = latlng.lng.toFixed(7);
    };
    map.on('click', (event) => {
      marker.setLatLng(event.latlng);
      updateFields(event.latlng);
    });
    marker.on('dragend', () => updateFields(marker.getLatLng()));
    const updateMarker = () => {
      const lat = Number(latField.value);
      const lng = Number(lngField.value);
      if (Number.isFinite(lat) && lat >= -90 && lat <= 90
        && Number.isFinite(lng) && lng >= -180 && lng <= 180) {
        const point = [lat, lng];
        marker.setLatLng(point);
        map.panTo(point);
      }
    };
    latField.addEventListener('change', updateMarker);
    lngField.addEventListener('change', updateMarker);
    requestAnimationFrame(() => map.invalidateSize({ pan: false }));
    if ('ResizeObserver' in window) {
      new ResizeObserver(() => map.invalidateSize({ pan: false })).observe(element);
    }
  });
});

function attachTileLayer(map, element) {
  let sourceIndex = 0;
  let tileLayer;
  let errorMessage;

  const setErrorMessage = (message) => {
    if (!errorMessage) {
      errorMessage = document.createElement('div');
      errorMessage.className = 'map-load-message';
      errorMessage.setAttribute('role', 'status');
      element.append(errorMessage);
    }
    errorMessage.textContent = message;
  };

  const removeErrorMessage = () => {
    errorMessage?.remove();
    errorMessage = null;
  };

  const loadSource = (index) => {
    const source = mapTileSources[index];
    tileLayer = L.tileLayer(source.url, {
      maxZoom: 19,
      attribution: source.attribution
    });
    tileLayer.on('tileerror', () => {
      if (sourceIndex !== index) return;
      if (index < mapTileSources.length - 1) {
        console.warn(`Không tải được tile từ ${source.name}; đang thử máy chủ OpenStreetMap dự phòng.`);
        sourceIndex = index + 1;
        map.removeLayer(tileLayer);
        loadSource(sourceIndex);
        return;
      }
      console.error(`Không tải được tile bản đồ từ ${source.name}; kiểm tra DNS, mạng hoặc Network của trình duyệt.`);
      setErrorMessage(`Không kết nối được máy chủ bản đồ (${source.name}). Kiểm tra DNS hoặc kết nối Internet.`);
    });
    tileLayer.on('tileload', removeErrorMessage);
    tileLayer.addTo(map);
  };

  loadSource(sourceIndex);
}

function addMapControls(map, mapCenter) {
  const homeControl = L.control({ position: 'topright' });
  homeControl.onAdd = () => {
    const button = L.DomUtil.create('button', 'leaflet-bar map-reset-control');
    button.type = 'button';
    button.title = 'Đưa bản đồ về khu vực Trà Vinh';
    button.setAttribute('aria-label', button.title);
    button.textContent = '⌂';
    L.DomEvent.disableClickPropagation(button);
    L.DomEvent.on(button, 'click', () => map.setView(mapCenter, 12, { animate: true }));
    return button;
  };
  homeControl.addTo(map);
}

function hasValidCoordinates(service) {
  return Number.isFinite(service.latitude)
    && Number.isFinite(service.longitude)
    && service.latitude >= -90 && service.latitude <= 90
    && service.longitude >= -180 && service.longitude <= 180;
}

function showMapMessage(element, message) {
  element.textContent = message;
  element.setAttribute('role', 'status');
}

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  }[char]));
}

function escapeAttribute(value) {
  return escapeHtml(value);
}

function readMapCenter(element) {
  try {
    const center = JSON.parse(element.dataset.mapCenter || '[9.9347,106.3453]');
    if (Array.isArray(center) && center.length === 2
      && Number.isFinite(center[0]) && center[0] >= -90 && center[0] <= 90
      && Number.isFinite(center[1]) && center[1] >= -180 && center[1] <= 180) {
      return center;
    }
  } catch (error) {
    console.error('Không đọc được tọa độ trung tâm bản đồ.', error);
  }
  return null;
}
