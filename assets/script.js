/**
 * Generic AJAX/Fetch function for BuySphere
 * @param {string} url - The endpoint URL
 * @param {string} method - GET, POST, etc.
 * @param {object} data - Data to send (optional)
 * @returns {Promise<any>} - Resolves with JSON response
 */
async function ajaxRequest(url, method = 'GET', data = null) {
  const options = {
    method,
    headers: {
      'Content-Type': 'application/json',
      'X-Requested-With': 'XMLHttpRequest'
    }
  };

  if (data && (method === 'POST' || method === 'PUT')) {
    options.body = JSON.stringify(data);
  }

  try {
    const response = await fetch(url, options);
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }
    return await response.json();
  } catch (error) {
    console.error('AJAX Request Failed:', error);
    throw error;
  }
}

// Wait for DOM to load before attaching event listeners
document.addEventListener('DOMContentLoaded', function() {
  
  // --- Navigation Toggle ---
  const navToggle = document.getElementById('nav-toggle');
  const navMenu = document.getElementById('nav-menu');
  const navAuth = document.getElementById('nav-auth');
  
  if (navToggle && navMenu && navAuth) {
    navToggle.addEventListener('click', function() {
      const isOpen = navMenu.classList.toggle('open');
      navAuth.classList.toggle('open');
      if (isOpen) {
        const h = navMenu.offsetHeight;
        document.documentElement.style.setProperty('--menu-height', h + 'px');
      }
    });
  }

  // --- Live Product Search ---
  const searchInput = document.getElementById('product-search');
  const clearBtn = document.getElementById('search-clear');
  const productGrid = document.getElementById('product-grid');
  const searchStats = document.getElementById('search-stats');
  const noResults = document.getElementById('no-results');
  const noResultsQuery = document.getElementById('no-results-query');

  if (searchInput && productGrid) {
    const cards = productGrid.querySelectorAll('.cards');
    const total = cards.length;

    searchInput.addEventListener('input', function() {
      const q = this.value.trim().toLowerCase();
      if (clearBtn) clearBtn.classList.toggle('visible', q.length > 0);

      let visible = 0;
      cards.forEach(function(card) {
        const name = card.getAttribute('data-name') || '';
        const match = !q || name.indexOf(q) !== -1;
        card.style.display = match ? '' : 'none';
        if (match) visible++;
      });

      if (searchStats) {
        if (q.length > 0) {
          searchStats.textContent = `${visible} of ${total} products`;
          searchStats.style.opacity = '1';
        } else {
          searchStats.textContent = '';
          searchStats.style.opacity = '0';
        }
      }

      if (noResults && noResultsQuery) {
        if (visible === 0 && q.length > 0) {
          productGrid.style.display = 'none';
          noResults.style.display = 'block';
          noResultsQuery.textContent = this.value.trim();
        } else {
          productGrid.style.display = '';
          noResults.style.display = 'none';
        }
      }
    });

    if (clearBtn) {
      clearBtn.addEventListener('click', function() {
        searchInput.value = '';
        searchInput.dispatchEvent(new Event('input'));
        searchInput.focus();
      });
    }
  }

  // --- Scroll To Top Button ---
  const scrollTopBtn = document.getElementById('scroll-top-btn');

  if (scrollTopBtn) {
    // Show/hide on scroll
    window.addEventListener('scroll', function() {
      if (window.scrollY > 320) {
        scrollTopBtn.classList.add('visible');
      } else {
        scrollTopBtn.classList.remove('visible');
      }
    }, { passive: true });

    // Smooth scroll to top on click
    scrollTopBtn.addEventListener('click', function() {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // --- Cart Icon: data-has-items attribute & pulse ring ---
  const cartBtn = document.getElementById('cart-nav-btn');
  const cartBadge = document.getElementById('cart-badge');

  if (cartBtn && cartBadge) {
    const count = parseInt(cartBadge.textContent, 10) || 0;
    if (count > 0) {
      cartBtn.setAttribute('data-has-items', 'true');
    }
  }

  // --- Cart Shake on page load if items are in cart ---
  if (cartBtn && cartBadge) {
    const count = parseInt(cartBadge.textContent, 10) || 0;
    if (count > 0) {
      // Brief delay so animation is visible after page paint
      setTimeout(function() {
        cartBtn.classList.add('cart-shake');
        cartBtn.addEventListener('animationend', function() {
          cartBtn.classList.remove('cart-shake');
        }, { once: true });
      }, 600);
    }
  }

});

