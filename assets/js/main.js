/**
 * Giftora – Frontend Interactions (AJAX Cart, Wishlist, Toasts, Live Previews)
 */

(function () {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const baseUrl = (document.querySelector('meta[name="base-url"]')?.content || '').replace(/\/$/, '');

  function apiUrl(path) {
    return `${baseUrl}/${path.replace(/^\//, '')}`;
  }

  window.showGiftoraToast = function (message, type = 'dark') {
    const container = document.getElementById('giftoraToastContainer');
    if (!container) return;

    const bgClass =
      type === 'success' ? 'text-bg-success' :
      type === 'danger' ? 'text-bg-danger' :
      type === 'warning' ? 'text-bg-warning' : 'text-bg-dark';

    const el = document.createElement('div');
    el.className = `toast align-items-center ${bgClass} border-0 rounded-4 shadow`;
    el.setAttribute('role', 'alert');
    el.innerHTML = `
      <div class="d-flex">
        <div class="toast-body small fw-medium">${message}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    `;
    container.appendChild(el);
    const toast = new bootstrap.Toast(el, { delay: 2800 });
    toast.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
  };

  function updateBadge(id, count) {
    const el = document.getElementById(id);
    if (!el) return;
    el.textContent = count;
    el.style.display = count > 0 ? 'grid' : 'none';
  }

  // Quick Add to Cart buttons
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.quick-add-cart-btn');
    if (!btn) return;

    const productId = btn.dataset.productId;
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';

    try {
      const formData = new FormData();
      formData.append('action', 'add');
      formData.append('product_id', productId);
      formData.append('quantity', '1');
      formData.append('csrf_token', csrfToken);

      const res = await fetch(apiUrl('api/cart_action.php'), {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });
      const data = await res.json();

      if (data.success) {
        updateBadge('navCartCount', data.cart_count);
        showGiftoraToast(data.message || 'Added to your gift bag!', 'success');
      } else {
        showGiftoraToast(data.message || 'Could not add item.', 'danger');
      }
    } catch {
      showGiftoraToast('Network error. Please try again.', 'danger');
    } finally {
      btn.disabled = false;
      btn.innerHTML = originalHtml;
    }
  });

  // Wishlist Toggle buttons
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.wishlist-toggle-btn');
    if (!btn) return;

    const productId = btn.dataset.productId;
    try {
      const formData = new FormData();
      formData.append('product_id', productId);
      formData.append('csrf_token', csrfToken);

      const res = await fetch(apiUrl('api/wishlist_action.php'), {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });
      const data = await res.json();

      if (data.require_login) {
        showGiftoraToast('Please sign in to save gifts to your wishlist.', 'warning');
        setTimeout(() => {
          window.location.href = apiUrl('customer/login.php');
        }, 900);
        return;
      }

      if (data.success) {
        btn.classList.toggle('active', data.in_wishlist);
        const icon = btn.querySelector('i');
        if (icon) {
          icon.className = data.in_wishlist ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
        }
        updateBadge('navWishlistCount', data.wishlist_count);
        showGiftoraToast(data.message, data.in_wishlist ? 'success' : 'dark');
      } else {
        showGiftoraToast(data.message || 'Action failed.', 'danger');
      }
    } catch {
      showGiftoraToast('Could not update wishlist.', 'danger');
    }
  });

  // Product Detail Page: Live Gift Card Note Preview & Total Price Calculator
  const noteInput = document.getElementById('giftMessageInput');
  const notePreview = document.getElementById('giftNotePreview');
  if (noteInput && notePreview) {
    noteInput.addEventListener('input', () => {
      const text = noteInput.value.trim();
      notePreview.textContent = text ? `“${text}”` : 'Your heartfelt note will be printed on our cream linen card...';
    });
  }

  const wrapSelect = document.getElementById('giftWrapSelect');
  const cardSelect = document.getElementById('greetingCardSelect');
  const qtyInput = document.getElementById('productQtyInput');
  const liveTotalEl = document.getElementById('liveProductTotal');
  if (liveTotalEl && qtyInput) {
    const basePrice = parseFloat(liveTotalEl.dataset.basePrice || '0');
    const recalc = () => {
      const qty = Math.max(1, parseInt(qtyInput.value || '1', 10));
      const wrapFee = wrapSelect ? parseFloat(wrapSelect.selectedOptions[0]?.dataset.fee || '0') : 0;
      const cardFee = cardSelect ? parseFloat(cardSelect.selectedOptions[0]?.dataset.fee || '0') : 0;
      const total = (basePrice + wrapFee + cardFee) * qty;
      liveTotalEl.textContent = `₹${total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    };
    wrapSelect?.addEventListener('change', recalc);
    cardSelect?.addEventListener('change', recalc);
    qtyInput.addEventListener('input', recalc);
  }
})();
