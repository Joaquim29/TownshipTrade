let currentCategory = '';
let currentSearch   = '';

document.addEventListener('DOMContentLoaded', () => {
    updateCartCount();
    updateUserMenu();
    
    if (document.getElementById('productGrid')) {
        loadProducts({ featured: true });
    }

    document.querySelectorAll('.category-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.category-btn')
                    .forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            currentCategory = btn.dataset.cat || '';
            const title = btn.dataset.cat
                ? btn.textContent.trim()
                : 'All Listings';
            document.getElementById('sectionTitle').textContent = title;
            loadProducts({ category: currentCategory, search: currentSearch });
        });
    });

    const searchForm = document.getElementById('searchForm');
    if (searchForm) {
        searchForm.addEventListener('submit', (e) => {
            e.preventDefault();
            currentSearch = document.getElementById('searchInput').value.trim();
            loadProducts({ category: currentCategory, search: currentSearch });
        });
    }
});

async function loadProducts(params = {}) {
    const grid    = document.getElementById('productGrid');
    const spinner = document.getElementById('loadingSpinner');
    const noRes   = document.getElementById('noResults');
    const count   = document.getElementById('resultCount');

    if (!grid) return;

    grid.innerHTML = '';
    if (spinner) spinner.style.removeProperty('display');
    if (noRes)   noRes.style.display = 'none';

    const qs = new URLSearchParams();
    qs.append('action', 'get_products');
    if (params.category) qs.append('category', params.category);
    if (params.search)   qs.append('search',   params.search);
    if (params.featured) qs.append('featured', '1');

    try {
        const res  = await fetch(`php/products.php?${qs.toString()}`);
        const data = await res.json();

        if (spinner) spinner.style.display = 'none';

        if (data.status === 'success' && data.data.length > 0) {
            if (count) count.textContent = `${data.data.length} item(s) found`;
            grid.innerHTML = data.data.map(renderProductCard).join('');
        } else {
            if (count) count.textContent = '0 items found';
            if (noRes) noRes.style.display = 'block';
        }
    } catch (err) {
        if (spinner) spinner.style.display = 'none';
        grid.innerHTML = `
            <div class="col-12 text-center py-4">
                <i class="fas fa-wifi-slash fa-2x text-muted mb-2"></i>
                <p class="text-muted">Could not load listings. Check your connection.</p>
                <button class="btn btn-outline-success btn-sm" onclick="loadProducts()">
                    <i class="fas fa-redo me-1"></i>Retry
                </button>
            </div>`;
    }
}

function renderProductCard(product) {
    const badge = product.status === 'available'
        ? (product.is_hot_deal ? '<span class="product-badge badge-hot-deal">Hot Deal</span>'
                                : '<span class="product-badge badge-available">Available</span>')
        : '<span class="product-badge badge-sold">Sold</span>';

    const stars = renderStars(product.avg_rating);
    const img   = product.image
        ? `uploads/${product.image}`
        : 'https://c8.alamy.com/comp/ERYAEX/classic-second-hand-store-interior-ERYAEX.jpg';

    return `
    <div class="product-card" data-id="${product.id}">
        ${badge}
        <img src="${img}" alt="${escapeHtml(product.title)}" loading="lazy">
        <div class="product-card-body">
            <div class="product-title">${escapeHtml(product.title)}</div>
            <div class="product-location">
                <i class="fas fa-map-marker-alt me-1"></i>${escapeHtml(product.township || '')}
            </div>
            <div class="product-price">R ${parseFloat(product.price).toFixed(2)}</div>
            <div class="seller-info">
                <i class="fas fa-user me-1"></i>
                <span>${escapeHtml(product.seller_name)}</span>
                <span class="stars ms-1">${stars}</span>
                <span class="ms-1">${parseFloat(product.avg_rating).toFixed(1)}</span>
            </div>
        </div>
        <div class="card-actions">
            <a href="product-detail.html?id=${product.id}" class="btn-view">
                <i class="fas fa-eye me-1"></i>View
            </a>
            ${product.status === 'available'
                ? `<button class="btn-cart" onclick="addToCart(event, ${JSON.stringify(product).replace(/"/g, '&quot;')})">
                    i class="fas fa-cart-plus"></i>
                </button>`
                : `<button class="btn-cart" disabled style="opacity:.5;cursor:not-allowed;">
                    Sold
                </button>`
            }
        </div>
    </div>`;
}

function renderStars(rating) {
    const full  = Math.floor(rating);
    const half  = rating % 1 >= 0.5 ? 1 : 0;
    const empty = 5 - full - half;
    return '★'.repeat(full) + (half ? '½' : '') + '☆'.repeat(empty);
}

function addToCart(e, product) {
    e.stopPropagation();

    const cart = JSON.parse(localStorage.getItem('tt_cart') || '[]');
    const idx  = cart.findIndex(i => i.id === product.id);

    if (idx >= 0) {
        cart[idx].quantity = (cart[idx].quantity || 1) + 1;
    } else {
        cart.push({ ...product, quantity: 1 });
    }

    localStorage.setItem('tt_cart', JSON.stringify(cart));
    updateCartCount();
    showToast(`"${product.title}" added to cart!`);
}

function updateCartCount() {
    const cart    = JSON.parse(localStorage.getItem('tt_cart') || '[]');
    const total   = cart.reduce((s, i) => s + (i.quantity || 1), 0);
    const badges  = document.querySelectorAll('#cartCount');
    badges.forEach(b => {
        b.textContent = total;
        b.style.display = total > 0 ? 'flex' : 'none';
    });
}

function updateUserMenu() {
    const userName = localStorage.getItem('tt_user_name');
    const userRole = localStorage.getItem('tt_user_role');
    const dropdown = document.getElementById('userDropdown');

    if (userName && dropdown) {
        dropdown.innerHTML = `
            <li class="dropdown-header">
                <strong>${escapeHtml(userName)}</strong>
                <br><small class="text-muted">${escapeHtml(userRole || 'buyer')}</small>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="profile.html">
                <i class="fas fa-user me-2"></i>My Profile</a></li>
            ${userRole === 'seller' || userRole === 'admin' || userRole === 'super_admin'
                ? `<li><a class="dropdown-item" href="sell.html">
                    <i class="fas fa-plus me-2"></i>List Item</a></li>`
                : ''}
            ${['admin','super_admin','moderator'].includes(userRole)
                ? `<li><a class="dropdown-item text-warning" href="admin/dashboard.php">
                    <i class="fas fa-cog me-2"></i>Admin Panel</a></li>`
                : ''}
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="php/auth.php?action=logout"
                onclick="localStorage.clear()">
                <i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
        `;
    }
}

function showToast(message, type = 'success') {
    document.querySelectorAll('.tt-toast').forEach(t => t.remove());

    const toast = document.createElement('div');
    toast.className = 'tt-toast';
    toast.style.cssText = `
        position: fixed; bottom: 20px; right: 20px;
        background: ${type === 'success' ? '#1a7a4a' : '#dc3545'};
        color: #fff; padding: 12px 20px; border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.2); z-index: 9999;
        font-size: 14px; max-width: 300px;
        animation: slideIn 0.3s ease;
    `;
    toast.innerHTML = `<i class="fas fa-check-circle me-2"></i>${message}`;
    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

function filterCategory(cat) {
    currentCategory = cat;
    document.querySelectorAll('.category-btn').forEach(b => {
        b.classList.toggle('active', b.dataset.cat === cat);
    });
    if (document.getElementById('productGrid')) {
        loadProducts({ category: cat });
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100px); opacity: 0; }
        to   { transform: translateX(0);     opacity: 1; }
    }
`;
document.head.appendChild(style);