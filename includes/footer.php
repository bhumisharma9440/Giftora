<!-- Footer -->
<footer class="giftora-footer mt-5 pt-5 pb-4">
  <div class="container">
    <div class="row g-4 pb-4 border-bottom border-lavender">
      <div class="col-lg-4">
        <div class="d-flex align-items-center gap-2 mb-3">
          <span class="brand-emblem"><i class="fa-solid fa-gift"></i></span>
          <span class="brand-name fs-4">Giftora</span>
        </div>
        <p class="text-muted small mb-3">
          A curated online gifting boutique crafting unforgettable celebrations with artisan hampers, preserved blooms, personalized keepsakes, and signature lavender-cream packaging.
        </p>
        <div class="d-flex gap-2">
          <a href="<?= e(url('shop.php')) ?>" class="social-pill" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
          <a href="<?= e(url('shop.php')) ?>" class="social-pill" aria-label="Pinterest"><i class="fa-brands fa-pinterest-p"></i></a>
          <a href="<?= e(url('shop.php')) ?>" class="social-pill" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
        </div>
      </div>

      <div class="col-6 col-lg-2">
        <h6 class="footer-heading">Shop</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="<?= e(url('shop.php?category=birthday-gifts')) ?>">Birthday Gifts</a></li>
          <li><a href="<?= e(url('shop.php?category=anniversary-gifts')) ?>">Anniversary Gifts</a></li>
          <li><a href="<?= e(url('shop.php?category=personalized-gifts')) ?>">Personalized</a></li>
          <li><a href="<?= e(url('shop.php?category=flowers-and-bouquets')) ?>">Flowers &amp; Bouquets</a></li>
          <li><a href="<?= e(url('shop.php?category=chocolates-and-hampers')) ?>">Hampers</a></li>
        </ul>
      </div>

      <div class="col-6 col-lg-2">
        <h6 class="footer-heading">Account</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="<?= e(url('customer/profile.php')) ?>">My Profile</a></li>
          <li><a href="<?= e(url('customer/orders.php')) ?>">Track Orders</a></li>
          <li><a href="<?= e(url('wishlist.php')) ?>">Wishlist</a></li>
          <li><a href="<?= e(url('cart.php')) ?>">Shopping Bag</a></li>
          <li><a href="<?= e(url('admin/login.php')) ?>">Admin Portal</a></li>
        </ul>
      </div>

      <div class="col-lg-4">
        <h6 class="footer-heading">Gifting Concierge</h6>
        <p class="text-muted small mb-2"><i class="fa-regular fa-envelope me-2 text-lavender-dark"></i>care@giftora.com</p>
        <p class="text-muted small mb-3"><i class="fa-solid fa-phone me-2 text-lavender-dark"></i>+91 1800-123-GIFT (9 AM – 9 PM IST)</p>
        <div class="p-3 rounded-4 bg-white border border-lavender">
          <div class="small fw-semibold mb-1"><i class="fa-solid fa-tag me-1 text-lavender-dark"></i>Active Offers</div>
          <div class="small text-muted">Use <code>GIFTORA10</code> (10% off), <code>FESTIVE20</code> (20% off), or <code>WELCOME250</code> (₹250 off).</div>
        </div>
      </div>
    </div>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-3 small text-muted gap-2">
      <div>&copy; <?= date('Y') ?> <strong>Giftora</strong> – Online Gift Shop Management System. All rights reserved.</div>
      <div>Crafted with PHP, MySQL &amp; Bootstrap 5</div>
    </div>
  </div>
</footer>

<!-- Live Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="giftoraToastContainer" style="z-index: 1080;"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>
