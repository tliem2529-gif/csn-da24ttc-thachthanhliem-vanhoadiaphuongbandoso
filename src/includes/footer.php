</main>
<footer class="site-footer">
  <div class="container footer-inner">
    <div><a class="footer-brand" href="index.php">Local Service Map</a><p>Nền tảng số hóa dịch vụ địa phương tích hợp bản đồ số tại Trà Vinh.</p></div>
    <div class="footer-source">Bản đồ © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap contributors</a></div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="assets/js/main.js" defer></script>
<script src="assets/js/map.js?v=<?= (int) filemtime(__DIR__ . '/../assets/js/map.js') ?>" defer></script>
<script src="assets/js/navigation.js?v=<?= (int) filemtime(__DIR__ . '/../assets/js/navigation.js') ?>" defer></script>
</body>
</html>