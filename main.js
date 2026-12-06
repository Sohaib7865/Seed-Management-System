// Wait for document to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM fully loaded');
    // Initialize cart functionality
    initializeCart();
    // Initialize customer profile UI
    initializeCustomerProfile();
});

$(document).ready(function ($) {
    console.log('jQuery ready');
    "use strict";

    var book_table = new Swiper(".book-table-img-slider", {
        slidesPerView: 1,
        spaceBetween: 20,
        loop: true,
        autoplay: {
            delay: 3000,
            disableOnInteraction: false,
        },
        speed: 2000,
        effect: "coverflow",
        coverflowEffect: {
            rotate: 3,
            stretch: 2,
            depth: 100,
            modifier: 5,
            slideShadows: false,
        },
        loopAdditionSlides: true,
        navigation: {
            nextEl: ".swiper-button-next",
            prevEl: ".swiper-button-prev",
        },
        pagination: {
            el: ".swiper-pagination",
            clickable: true,
        },
    });

    var team_slider = new Swiper(".team-slider", {
        slidesPerView: 3,
        spaceBetween: 30,
        loop: true,
        autoplay: {
            delay: 3000,
            disableOnInteraction: false,
        },
        speed: 2000,

        navigation: {
            nextEl: ".swiper-button-next",
            prevEl: ".swiper-button-prev",
        },
        pagination: {
            el: ".swiper-pagination",
            clickable: true,
        },
        breakpoints: {
            0: {
                slidesPerView: 1.2,
            },
            768: {
                slidesPerView: 2,
            },
            992: {
                slidesPerView: 3,
            },
            1200: {
                slidesPerView: 3,
            },
        },
    });

    jQuery(".filters").on("click", function () {
        jQuery("#menu-dish").removeClass("bydefault_show");
    });
    $(function () {
        var filterList = {
            init: function () {
                $("#menu-dish").mixItUp({
                    selectors: {
                        target: ".seed-box-wp",
                        filter: ".filter",
                    },
                    animation: {
                        effects: "fade",
                        easing: "ease-in-out",
                    },
                    load: {
                        filter: "all",
                    },
                });
            },
        };
        filterList.init();
    });

    jQuery(".menu-toggle").click(function () {
        jQuery(".main-navigation").toggleClass("toggled");
    });

    jQuery(".header-menu ul li a").click(function () {
        jQuery(".main-navigation").removeClass("toggled");
    });

    gsap.registerPlugin(ScrollTrigger);

    var elementFirst = document.querySelector('.site-header');
    ScrollTrigger.create({
        trigger: "body",
        start: "30px top",
        end: "bottom bottom",

        onEnter: () => myFunction(),
        onLeaveBack: () => myFunction(),
    });

    function myFunction() {
        elementFirst.classList.toggle('sticky_head');
    }

    var scene = $(".js-parallax-scene").get(0);
    var parallaxInstance = new Parallax(scene);
});

$(window).on('load', function () {
    console.log('Window loaded');
    $('body').removeClass('body-fixed');

    //activating tab of filter
    let targets = document.querySelectorAll(".filter");
    let activeTab = 0;
    let old = 0;
    let dur = 0.4;
    let animation;

    for (let i = 0; i < targets.length; i++) {
        targets[i].index = i;
        targets[i].addEventListener("click", moveBar);
    }

    // initial position on first === All 
    gsap.set(".filter-active", {
        x: targets[0].offsetLeft,
        width: targets[0].offsetWidth
    });

    function moveBar() {
        if (this.index != activeTab) {
            if (animation && animation.isActive()) {
                animation.progress(1);
            }
            animation = gsap.timeline({
                defaults: {
                    duration: 0.4
                }
            });
            old = activeTab;
            activeTab = this.index;
            animation.to(".filter-active", {
                x: targets[activeTab].offsetLeft,
                width: targets[activeTab].offsetWidth
            });

            animation.to(targets[old], {
                color: "#0d0d25",
                ease: "none"
            }, 0);
            animation.to(targets[activeTab], {
                color: "#fff",
                ease: "none"
            }, 0);
        }
    }
});

// Global cart variables
let cart = [];
let isCartOpen = false;

// Initialize cart functionality
function initializeCart() {
    console.log('Initializing cart...');
    
    // Load cart items from localStorage
    loadCartItems();
    
    // Setup cart UI event listeners
    const cartBtn = document.querySelector('.header-cart');
    const closeCartBtn = document.querySelector('.close-cart');
    const cartOverlay = document.querySelector('.cart-overlay');
    const checkoutBtn = document.querySelector('.checkout-btn');
    
    console.log('Cart elements:', {
        cartBtn: !!cartBtn,
        closeCartBtn: !!closeCartBtn,
        cartOverlay: !!cartOverlay,
        checkoutBtn: !!checkoutBtn
    });
    
    if (cartBtn) {
        cartBtn.addEventListener('click', function(e) {
            console.log('Cart button clicked');
            e.preventDefault();
            e.stopPropagation();
            toggleCart();
        });
        console.log('Cart button listener added');
    } else {
        console.error('Cart button not found');
    }
    
    if (closeCartBtn) {
        closeCartBtn.addEventListener('click', function(e) {
            console.log('Close cart button clicked');
            e.preventDefault();
            e.stopPropagation();
            toggleCart();
        });
        console.log('Close cart button listener added');
    } else {
        console.error('Close cart button not found');
    }
    
    if (cartOverlay) {
        cartOverlay.addEventListener('click', function(e) {
            console.log('Cart overlay clicked');
            if (e.target === cartOverlay) {
                toggleCart();
            }
        });
        console.log('Cart overlay listener added');
    } else {
        console.error('Cart overlay not found');
    }
    
    if (checkoutBtn) {
        checkoutBtn.addEventListener('click', function(e) {
            console.log('Checkout button clicked');
            checkout();
        });
        console.log('Checkout button listener added');
    } else {
        console.error('Checkout button not found');
    }
    
    // Setup add to cart buttons
    const addButtons = document.querySelectorAll('.seed-add-btn');
    console.log(`Found ${addButtons.length} add buttons`);
    
    if (addButtons.length > 0) {
        addButtons.forEach((button, index) => {
            button.addEventListener('click', function(e) {
                console.log(`Add button ${index} clicked`);
                e.preventDefault();
                e.stopPropagation();
                
                const seedBox = this.closest('.seed-box');
                if (seedBox) {
                    const title = seedBox.querySelector('.h3-title').textContent;
                    const priceText = seedBox.querySelector('.seed-bottom-row b').textContent;
                    // Extract only the numeric part from the price text (e.g., "Rs. 499" -> 499)
                    // Remove currency symbol and any non-numeric characters except decimal point
                    const priceMatch = priceText.match(/\d+(\.\d+)?/);
                    const price = priceMatch ? parseFloat(priceMatch[0]) : 0;
                    console.log('Extracted price:', price, 'from text:', priceText);
                    const image = seedBox.querySelector('.seed-img img').src;
                    
                    console.log('Adding item:', { title, price, image });
                    addToCart(title, price, image);
                    toggleCart(); // Open cart when item is added
                } else {
                    console.error('Could not find parent seed-box');
                }
            });
        });
        console.log(`Added listeners to ${addButtons.length} add buttons`);
    } else {
        console.error('No add buttons found');
    }
    
    // Initialize cart display
    updateCartDisplay();
    console.log('Cart display initialized');
}

function toggleCart() {
    console.log('Toggling cart, current state:', isCartOpen);
    isCartOpen = !isCartOpen;
    const cartSidebar = document.querySelector('.cart-sidebar');
    const cartOverlay = document.querySelector('.cart-overlay');
    
    if (!cartSidebar || !cartOverlay) {
        console.error('Cart elements not found:', {
            cartSidebar: !!cartSidebar,
            cartOverlay: !!cartOverlay
        });
        return;
    }
    
    if (isCartOpen) {
        console.log('Opening cart');
        cartSidebar.classList.add('active');
        cartOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    } else {
        console.log('Closing cart');
        cartSidebar.classList.remove('active');
        cartOverlay.classList.remove('active');
        document.body.style.overflow = 'auto';
    }
}

function addToCart(title, price, image) {
    console.log('Adding to cart:', title, price, image);
    if (window.ENFORCE_AUTH && !window.isAuthenticated) {
        console.log('Auth required before adding to cart');
        openAuthModal();
        return;
    }
    // Check if item already exists in cart
    const existingItemIndex = cart.findIndex(item => item.title === title);
    
    if (existingItemIndex !== -1) {
        // Item exists, increase quantity
        cart[existingItemIndex].quantity += 1;
        console.log('Increased quantity for existing item');
    } else {
        // Add new item to cart
        cart.push({
            title: title,
            price: price,
            image: image,
            quantity: 1
        });
        console.log('Added new item to cart');
    }
    
    updateCartDisplay();
    saveCartItems();
    showNotification(`${title} added to cart!`);
}

function removeFromCart(index) {
    console.log('Removing from cart at index:', index);
    if (index >= 0 && index < cart.length) {
        const item = cart[index];
        cart.splice(index, 1);
        updateCartDisplay();
        saveCartItems();
        showNotification(`${item.title} removed from cart!`);
    }
}

function updateQuantity(index, change) {
    console.log('Updating quantity at index:', index, 'change:', change);
    if (index >= 0 && index < cart.length) {
        cart[index].quantity += change;
        
        if (cart[index].quantity <= 0) {
            removeFromCart(index);
        } else {
            updateCartDisplay();
            saveCartItems();
        }
    }
}

function saveCartItems() {
    console.log('Saving cart items to localStorage');
    localStorage.setItem('cartItems', JSON.stringify(cart));
}

function loadCartItems() {
    console.log('Loading cart items from localStorage');
    const savedCart = localStorage.getItem('cartItems');
    if (savedCart) {
        cart = JSON.parse(savedCart);
        console.log('Loaded cart items:', cart.length);
    }
}

function updateCartDisplay() {
    console.log('Updating cart display');
    const cartItems = document.querySelector('.cart-items');
    const cartSubtotal = document.querySelector('.cart-subtotal');
    const cartTotal = document.querySelector('.cart-total');
    const cartNumber = document.querySelector('.cart-number');
    
    if (!cartItems || !cartSubtotal || !cartTotal || !cartNumber) {
        console.error('Cart elements not found:', {
            cartItems: !!cartItems,
            cartSubtotal: !!cartSubtotal,
            cartTotal: !!cartTotal,
            cartNumber: !!cartNumber
        });
        return;
    }
    
    // Update cart count
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    cartNumber.textContent = totalItems;
    console.log('Total items in cart:', totalItems);
    
    // Update cart items
    if (cart.length === 0) {
        cartItems.innerHTML = '<p class="empty-cart">Your cart is empty</p>';
        cartSubtotal.textContent = 'Rs. 0';
        cartTotal.textContent = 'Rs. 0';
        console.log('Cart is empty');
    } else {
        let subtotal = 0;
        let itemsHtml = '';
        
        cart.forEach((item, index) => {
            const itemTotal = item.price * item.quantity;
            subtotal += itemTotal;
            
            itemsHtml += `
                <div class="cart-item">
                    <img src="${item.image}" alt="${item.title}" class="cart-item-img">
                    <div class="cart-item-info">
                        <h4>${item.title}</h4>
                        <p>Rs. ${item.price.toFixed(2)} x ${item.quantity}</p>
                    </div>
                    <div class="cart-item-quantity">
                        <button class="quantity-btn" onclick="window.updateQuantity(${index}, -1)">-</button>
                        <span>${item.quantity}</span>
                        <button class="quantity-btn" onclick="window.updateQuantity(${index}, 1)">+</button>
                    </div>
                    <button class="cart-item-remove" onclick="window.removeFromCart(${index})">×</button>
                </div>
            `;
        });
        
        cartItems.innerHTML = itemsHtml;
        cartSubtotal.textContent = `Rs. ${subtotal.toFixed(2)}`;
        cartTotal.textContent = `Rs. ${subtotal.toFixed(2)}`;
        console.log('Cart updated with items, subtotal:', subtotal);
    }
}

function showNotification(message) {
    console.log('Showing notification:', message);
    const notification = document.getElementById('notification');
    if (!notification) {
        console.error('Notification element not found');
        return;
    }
    
    notification.textContent = message;
    notification.classList.add('show');
    
    setTimeout(() => {
        notification.classList.remove('show');
    }, 3000);
}

function checkout() {
    console.log('Checkout initiated');
    if (cart.length === 0) {
        console.log('Cart is empty, cannot checkout');
        showNotification('Your cart is empty. Please add items before checkout.');
        return;
    }
    // Save cart items to localStorage before redirecting
    saveCartItems();
    
    // Determine the correct checkout path based on current location
    const currentPath = window.location.pathname;
    let checkoutPath = 'checkout.php';
    
    // If we're in buyer directory, use relative path 'checkout.php'
    // If we're at root or elsewhere, use 'buyer/checkout.php'
    if (!currentPath.includes('/buyer/') && !currentPath.includes('\\buyer\\')) {
        checkoutPath = 'buyer/checkout.php';
    }
    
    // Since buyer/index.php already checks authentication via PHP session,
    // we can redirect directly to checkout. The checkout.php page will also verify authentication.
    console.log('Redirecting to checkout page:', checkoutPath);
    window.location.href = checkoutPath;
}

// Make functions globally accessible
window.toggleCart = toggleCart;
window.addToCart = addToCart;
window.removeFromCart = removeFromCart;
window.updateQuantity = updateQuantity;
window.checkout = checkout;
// Track auth state globally for enforcement
window.isAuthenticated = false;


function initializeCustomerProfile() {
    const container = document.getElementById('customer-profile');
    if (!container) return;

    // Fetch current profile
    fetch('api/customer-auth.php?action=profile', { credentials: 'same-origin' })
        .then(res => res.json())
        .then(data => {
            window.isAuthenticated = !!(data.success && data.profile);
            if (data.success && data.profile) {
                renderProfile(container, data.profile);
            } else {
                renderGuest(container);
            }
        })
        .catch(() => { window.isAuthenticated = false; renderGuest(container); });
}

function renderProfile(container, profile) {
    container.innerHTML = `
        <div class="profile-dropdown">
            <button class="profile-btn"><i class="uil uil-user"></i> ${profile.name || profile.email} ${profile.status ? (profile.status === 'active' ? '<span style="background:#28a745;color:#fff;border-radius:12px;padding:2px 8px;font-size:12px;margin-left:8px;">Active</span>' : '<span style="background:#6c757d;color:#fff;border-radius:12px;padding:2px 8px;font-size:12px;margin-left:8px;">Inactive</span>') : ''}</button>
            <div class="profile-menu">
                <div class="profile-info">
                    <div><strong>${profile.name || ''}</strong></div>
                    <div class="text-muted">${profile.email || ''}</div>
                </div>
                <button id="logout-btn" class="btn btn-sm btn-outline-danger w-100">Logout</button>
            </div>
        </div>
    `;
    setupProfileDropdown(container);
}

const ENFORCE_AUTH = true;
function renderGuest(container) {
    container.innerHTML = `
        <button class="profile-login-btn"><i class="uil uil-user"></i> Login / Signup</button>
    `;
    const btn = container.querySelector('.profile-login-btn');
    btn.addEventListener('click', openAuthModal);
    if (window.ENFORCE_AUTH) {
        setTimeout(openAuthModal, 0);
    }
}

function setupProfileDropdown(container) {
    const btn = container.querySelector('.profile-btn');
    const menu = container.querySelector('.profile-menu');
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        menu.classList.toggle('show');
    });
    document.addEventListener('click', function() {
        menu.classList.remove('show');
    });
    const logoutBtn = container.querySelector('#logout-btn');
    logoutBtn.addEventListener('click', function() {
        fetch('api/customer-auth.php', { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ action: 'logout' }) })
            .then(() => { window.isAuthenticated = false; initializeCustomerProfile(); });
    });
}

function openAuthModal() {
    // Build minimal modal overlay
    let modal = document.getElementById('auth-modal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'auth-modal';
        modal.className = 'auth-modal-overlay';
        modal.innerHTML = `
            <div class="auth-modal">
                <button class="auth-close">×</button>
                <div class="auth-tabs">
                    <button class="auth-tab active" data-tab="login">Login</button>
                    <button class="auth-tab" data-tab="signup">Signup</button>
                </div>
                <div class="auth-content">
                    <form id="login-form" class="auth-form">
                        <div class="mb-3">
                            <label>Email</label>
                            <input type="email" name="email" required />
                        </div>
                        <div class="mb-3">
                            <label>Password</label>
                            <input type="password" name="password" required />
                        </div>
                        <button type="submit" class="btn sec-btn w-100">Login</button>
                    </form>
                    <form id="signup-form" class="auth-form d-none">
                        <div class="mb-2"><small>Fields marked * are required</small></div>
                        <div class="mb-3">
                            <label>Full Name *</label>
                            <input type="text" name="name" required />
                        </div>
                        <div class="mb-3">
                            <label>Email *</label>
                            <input type="email" name="email" required />
                        </div>
                        <div class="mb-3">
                            <label>Phone *</label>
                            <input type="text" name="phone" required />
                        </div>
                        <div class="mb-3">
                            <label>Address *</label>
                            <textarea name="address" rows="2" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label>City</label>
                            <input type="text" name="city" />
                        </div>
                        <div class="mb-3">
                            <label>State</label>
                            <input type="text" name="state" />
                        </div>
                        <div class="mb-3">
                            <label>Postal Code</label>
                            <input type="text" name="postal_code" />
                        </div>
                        <div class="mb-3">
                            <label>Country</label>
                            <input type="text" name="country" value="India" />
                        </div>
                        <div class="mb-3">
                            <label>Password *</label>
                            <input type="password" name="password" required />
                        </div>
                        <button type="submit" class="btn sec-btn w-100">Create Account</button>
                    </form>
                </div>
                <div class="auth-message text-danger mt-2"></div>
            </div>
        `;
        document.body.appendChild(modal);
        // Styles for modal
        const style = document.createElement('style');
        style.textContent = `
            .auth-modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.6);display:flex;align-items:center;justify-content:center;z-index:1000}
            .auth-modal{background:#fff;border-radius:8px;max-width:420px;width:95%;padding:16px;position:relative}
            .auth-close{position:absolute;right:8px;top:8px;border:none;background:transparent;font-size:20px}
            .auth-tabs{display:flex;gap:8px;margin-bottom:12px}
            .auth-tab{flex:1;padding:8px;border:1px solid #ddd;background:#f8f8f8}
            .auth-tab.active{background:#ffcc00;border-color:#ffcc00}
            .auth-form .mb-3{margin-bottom:10px}
            .auth-form input, .auth-form textarea{width:100%;border:1px solid #ddd;padding:8px;border-radius:4px}
            .auth-form.d-none{display:none}
            .profile-dropdown{position:relative}
            .profile-btn{border:none;background:transparent}
            .profile-menu{position:absolute;right:0;top:100%;background:#fff;border:1px solid #ddd;padding:10px;border-radius:6px;display:none;min-width:200px}
            .profile-menu.show{display:block}
        `;
        document.head.appendChild(style);
        setupAuthModal(modal);
    }
    modal.style.display = 'flex';
    if (window.ENFORCE_AUTH) {
        document.body.style.overflow = 'hidden';
    }
}

function setupAuthModal(modal) {
    const close = modal.querySelector('.auth-close');
    close.addEventListener('click', () => { if (window.ENFORCE_AUTH) return; modal.style.display = 'none'; document.body.style.overflow = ''; });
    modal.addEventListener('click', (e) => { if (e.target === modal) { if (window.ENFORCE_AUTH) return; modal.style.display = 'none'; document.body.style.overflow = ''; } });

    const tabs = modal.querySelectorAll('.auth-tab');
    const loginForm = modal.querySelector('#login-form');
    const signupForm = modal.querySelector('#signup-form');
    const messageBox = modal.querySelector('.auth-message');

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            tabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            const target = tab.dataset.tab;
            if (target === 'login') {
                loginForm.classList.remove('d-none');
                signupForm.classList.add('d-none');
            } else {
                signupForm.classList.remove('d-none');
                loginForm.classList.add('d-none');
            }
            messageBox.textContent = '';
        });
    });

    loginForm.addEventListener('submit', function(e) {
        e.preventDefault();
        messageBox.textContent = '';
        const formData = new FormData(loginForm);
        formData.append('action', 'login');
        fetch('api/customer-auth.php', { method: 'POST', credentials: 'same-origin', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.isAuthenticated = true;
                    modal.style.display = 'none';
                    document.body.style.overflow = '';
                    initializeCustomerProfile();
                } else {
                    messageBox.textContent = data.message || 'Login failed';
                }
            })
            .catch(() => { messageBox.textContent = 'Network error'; });
    });

    signupForm.addEventListener('submit', function(e) {
        e.preventDefault();
        messageBox.textContent = '';
        const formData = new FormData(signupForm);
        formData.append('action', 'signup');
        fetch('api/customer-auth.php', { method: 'POST', credentials: 'same-origin', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.isAuthenticated = true;
                    modal.style.display = 'none';
                    document.body.style.overflow = '';
                    initializeCustomerProfile();
                } else {
                    messageBox.textContent = data.message || 'Signup failed';
                }
            })
            .catch(() => { messageBox.textContent = 'Network error'; });
    });
}

// Checkout auto-fill when logged in
if (window.location.pathname.endsWith('/checkout.php') || window.location.pathname.endsWith('checkout.php')) {
    document.addEventListener('DOMContentLoaded', function() {
        fetch('api/customer-last-info.php', { credentials: 'same-origin' })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.info) {
                    const m = data.info;
                    const setVal = (id, val) => { const el = document.getElementById(id); if (el && !el.value) el.value = val || ''; };
                    setVal('name', m.name);
                    setVal('email', m.email);
                    setVal('phone', m.phone);
                    setVal('address', m.address);
                    setVal('city', m.city);
                    setVal('state', m.state);
                    setVal('postal_code', m.postal_code);
                }
            })
            .catch(() => {});
    });
}
