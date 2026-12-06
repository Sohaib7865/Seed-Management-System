// Initialize cart items array
let cartItems = [];

// Initialize swiper
document.addEventListener('DOMContentLoaded', function() {
    // Initialize home slider
    var homeSwiper = new Swiper(".home-slider", {
        spaceBetween: 30,
        centeredSlides: true,
        autoplay: {
            delay: 7500,
            disableOnInteraction: false,
        },
        pagination: {
            el: ".swiper-pagination",
            clickable: true,
        },
        loop: true,
        navigation: {
            nextEl: ".swiper-button-next",
            prevEl: ".swiper-button-prev",
        },
    });

    // Initialize food slider
    var foodSwiper = new Swiper(".food-slider", {
        grabCursor: true,
        loop: true,
        centeredSlides: true,
        spaceBetween: 20,
        pagination: {
            el: ".swiper-pagination",
            clickable: true,
        },
        breakpoints: {
            0: {
                slidesPerView: 1,
            },
            700: {
                slidesPerView: 2,
            },
            1000: {
                slidesPerView: 3,
            },
        },
    });

    // Initialize menu slider
    var menuSwiper = new Swiper(".menu-slider", {
        grabCursor: true,
        loop: true,
        autoHeight: true,
        centeredSlides: true,
        spaceBetween: 20,
        pagination: {
            el: ".swiper-pagination",
            clickable: true,
        },
    });

    // Initialize team slider
    var teamSwiper = new Swiper(".team-slider", {
        grabCursor: true,
        loop: true,
        centeredSlides: true,
        spaceBetween: 20,
        pagination: {
            el: ".swiper-pagination",
            clickable: true,
        },
        breakpoints: {
            0: {
                slidesPerView: 1,
            },
            700: {
                slidesPerView: 2,
            },
            1000: {
                slidesPerView: 3,
            },
        },
    });

    // Initialize fancybox
    $('[data-fancybox="gallery"]').fancybox({
        buttons: [
            "slideShow",
            "thumbs",
            "zoom",
            "fullScreen",
            "share",
            "close",
        ],
        loop: true,
        protect: true,
    });

    // Load cart items from localStorage
    loadCartItems();

    // Add event listeners for add to cart buttons
    const addToCartButtons = document.querySelectorAll('.add-to-cart');
    addToCartButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            const price = parseFloat(this.getAttribute('data-price'));
            const image = this.getAttribute('data-image');
            addToCart(id, name, price, image);
        });
    });

    // Add event listener for checkout button
    const checkoutBtn = document.getElementById('checkout-btn');
    if (checkoutBtn) {
        checkoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (cartItems.length > 0) {
                populateCheckoutModal();
                $('#checkoutModal').modal('show');
            } else {
                alert('Your cart is empty!');
            }
        });
    }

    // Add event listener for checkout form submission
    const checkoutForm = document.getElementById('checkout-form');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            // Form will be submitted normally, but we need to set the hidden fields
            document.getElementById('cart_items').value = JSON.stringify(cartItems);
            document.getElementById('subtotal').value = calculateSubtotal();
            document.getElementById('tax').value = calculateTax();
            document.getElementById('total_amount').value = calculateTotal();
        });
    }
});

// Menu button functionality
document.querySelector('#menu-btn').onclick = () => {
    document.querySelector('.navbar').classList.toggle('active');
};

// Close navbar when clicking outside
document.addEventListener('click', function(event) {
    const navbar = document.querySelector('.navbar');
    const menuBtn = document.querySelector('#menu-btn');
    if (navbar.classList.contains('active') && !navbar.contains(event.target) && event.target !== menuBtn) {
        navbar.classList.remove('active');
    }
});

// Search form functionality
document.querySelector('#search-btn').onclick = () => {
    document.querySelector('.search-form').classList.toggle('active');
};

document.querySelector('#close-search').onclick = () => {
    document.querySelector('.search-form').classList.remove('active');
};

// Cart functionality
document.querySelector('#cart-btn').onclick = () => {
    document.querySelector('.cart-items-container').classList.toggle('active');
};

document.querySelector('#close-cart').onclick = () => {
    document.querySelector('.cart-items-container').classList.remove('active');
};

// Food preview functionality
let previewContainer = document.querySelector('.food-preview-container');
let previewBox = previewContainer.querySelectorAll('.food-preview');

document.querySelectorAll('.food-slider .slide').forEach(product => {
    product.onclick = () => {
        previewContainer.style.display = 'flex';
        let name = product.getAttribute('data-name');
        previewBox.forEach(preview => {
            let target = preview.getAttribute('data-target');
            if (name == target) {
                preview.classList.add('active');
            }
        });
    };
});

document.querySelectorAll('#close-preview').forEach(close => {
    close.onclick = () => {
        previewContainer.style.display = 'none';
        previewBox.forEach(preview => {
            preview.classList.remove('active');
        });
    };
});

// Cart functions
function addToCart(id, name, price, image) {
    // Check if item already exists in cart
    const existingItem = cartItems.find(item => item.id === id);
    
    if (existingItem) {
        // Increment quantity if item already exists
        existingItem.quantity += 1;
    } else {
        // Add new item to cart
        cartItems.push({
            id: id,
            name: name,
            price: price,
            image: image,
            quantity: 1
        });
    }
    
    // Save cart to localStorage
    saveCartItems();
    
    // Update cart display
    updateCartDisplay();
    
    // Show success message
    alert(`${name} added to cart!`);
}

function removeFromCart(id) {
    // Find index of item in cart
    const index = cartItems.findIndex(item => item.id === id);
    
    if (index !== -1) {
        // Remove item from cart
        cartItems.splice(index, 1);
        
        // Save cart to localStorage
        saveCartItems();
        
        // Update cart display
        updateCartDisplay();
    }
}

function updateCartDisplay() {
    const cartContainer = document.getElementById('cart-items-container');
    
    // Clear cart container
    cartContainer.innerHTML = '';
    
    if (cartItems.length === 0) {
        // Display empty cart message
        cartContainer.innerHTML = '<p class="empty">your cart is empty</p>';
    } else {
        // Display cart items
        cartItems.forEach(item => {
            const cartItem = document.createElement('div');
            cartItem.classList.add('cart-item');
            cartItem.innerHTML = `
                <span class="fas fa-times" onclick="removeFromCart('${item.id}')"></span>
                <img src="${item.image}" alt="${item.name}">
                <div class="content">
                    <h3>${item.name}</h3>
                    <div class="price">$${item.price.toFixed(2)} x ${item.quantity}</div>
                </div>
            `;
            cartContainer.appendChild(cartItem);
        });
    }
    
    // Update cart totals
    updateCartTotals();
}

function updateCartTotals() {
    const subtotal = calculateSubtotal();
    const tax = calculateTax();
    const deliveryFee = 5.00; // Fixed delivery fee
    const total = calculateTotal();
    
    document.getElementById('cart-subtotal').textContent = `$${subtotal.toFixed(2)}`;
    document.getElementById('cart-tax').textContent = `$${tax.toFixed(2)}`;
    document.getElementById('cart-delivery-fee').textContent = `$${deliveryFee.toFixed(2)}`;
    document.getElementById('cart-total').textContent = `$${total.toFixed(2)}`;
}

function calculateSubtotal() {
    return cartItems.reduce((total, item) => total + (item.price * item.quantity), 0);
}

function calculateTax() {
    return calculateSubtotal() * 0.1; // 10% tax
}

function calculateTotal() {
    return calculateSubtotal() + calculateTax() + 5.00; // Subtotal + Tax + Delivery Fee
}

function saveCartItems() {
    localStorage.setItem('cartItems', JSON.stringify(cartItems));
}

function loadCartItems() {
    const savedCartItems = localStorage.getItem('cartItems');
    if (savedCartItems) {
        cartItems = JSON.parse(savedCartItems);
        updateCartDisplay();
    }
}

function populateCheckoutModal() {
    const checkoutItems = document.getElementById('checkout-items');
    const subtotal = calculateSubtotal();
    const tax = calculateTax();
    const deliveryFee = 5.00;
    const total = calculateTotal();
    
    // Clear checkout items
    checkoutItems.innerHTML = '';
    
    // Add items to checkout
    cartItems.forEach(item => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>
                <div class="d-flex align-items-center">
                    <img src="${item.image}" alt="${item.name}" style="width: 50px; height: 50px; object-fit: cover;">
                    <span class="ml-2">${item.name}</span>
                </div>
            </td>
            <td>$${item.price.toFixed(2)}</td>
            <td>${item.quantity}</td>
            <td>$${(item.price * item.quantity).toFixed(2)}</td>
        `;
        checkoutItems.appendChild(row);
    });
    
    // Update checkout totals
    document.getElementById('checkout-subtotal').textContent = `$${subtotal.toFixed(2)}`;
    document.getElementById('checkout-tax').textContent = `$${tax.toFixed(2)}`;
    document.getElementById('checkout-delivery-fee').textContent = `$${deliveryFee.toFixed(2)}`;
    document.getElementById('checkout-total').textContent = `$${total.toFixed(2)}`;
}

// Clear cart after successful order
if (document.querySelector('.alert-success') && document.querySelector('.alert-success').textContent.includes('Your order has been placed successfully')) {
    cartItems = [];
    saveCartItems();
    updateCartDisplay();
}