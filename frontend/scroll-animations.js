/**
 * Intersection Observer Animations
 * Smooth scroll-triggered animations for sections and elements
 */

// Animation configuration
const ANIMATION_CONFIG = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

// Animation classes mapping
const ANIMATIONS = {
    'fade-up': 'animate-fade-up',
    'fade-down': 'animate-fade-down',
    'fade-left': 'animate-fade-left',
    'fade-right': 'animate-fade-right',
    'scale': 'animate-scale',
    'slide-up': 'animate-slide-up'
};

// Create Intersection Observer
const animationObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            const element = entry.target;
            const animationType = element.dataset.animate || 'fade-up';
            const delay = element.dataset.animateDelay || 0;

            // Add animation class after delay
            setTimeout(() => {
                element.classList.add('animated');
                element.classList.add(ANIMATIONS[animationType] || ANIMATIONS['fade-up']);
            }, delay);

            // Unobserve after animation to improve performance
            animationObserver.unobserve(element);
        }
    });
}, ANIMATION_CONFIG);

// Observe elements with data-animate attribute
function initScrollAnimations() {
    // Auto-detect sections
    const sections = document.querySelectorAll('.section');
    sections.forEach((section, index) => {
        if (!section.hasAttribute('data-animate')) {
            section.setAttribute('data-animate', 'fade-up');
            section.setAttribute('data-animate-delay', index * 100);
        }
        section.classList.add('will-animate');
        animationObserver.observe(section);
    });

    // Auto-detect cards
    const cards = document.querySelectorAll('.news-card, .program-card, .ecosystem-card');
    cards.forEach((card, index) => {
        if (!card.hasAttribute('data-animate')) {
            card.setAttribute('data-animate', 'fade-up');
            card.setAttribute('data-animate-delay', (index % 3) * 100);
        }
        card.classList.add('will-animate');
        animationObserver.observe(card);
    });

    // Observe custom elements
    const customElements = document.querySelectorAll('[data-animate]');
    customElements.forEach(element => {
        if (!element.classList.contains('will-animate')) {
            element.classList.add('will-animate');
            animationObserver.observe(element);
        }
    });
}

// Parallax effect for hero section
function initParallaxEffect() {
    const hero = document.querySelector('.hero-section');
    if (!hero) return;

    let ticking = false;

    window.addEventListener('scroll', () => {
        if (!ticking) {
            window.requestAnimationFrame(() => {
                const scrolled = window.pageYOffset;
                const heroHeight = hero.offsetHeight;

                // Only apply parallax if not scrolled past hero
                if (scrolled < heroHeight) {
                    const heroSlides = hero.querySelectorAll('.hero-slide img');
                    heroSlides.forEach(img => {
                        img.style.transform = `translateY(${scrolled * 0.5}px)`;
                    });
                }

                ticking = false;
            });

            ticking = true;
        }
    });
}

// Counter animation for stats
function initCounterAnimation() {
    const counters = document.querySelectorAll('.stat-number');

    const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const counter = entry.target;
                const target = parseInt(counter.dataset.target || counter.textContent);
                const duration = 2000; // 2 seconds
                const increment = target / (duration / 16); // 60fps
                let current = 0;

                const updateCounter = () => {
                    current += increment;
                    if (current < target) {
                        counter.textContent = Math.floor(current).toLocaleString('vi-VN');
                        requestAnimationFrame(updateCounter);
                    } else {
                        counter.textContent = target.toLocaleString('vi-VN');
                    }
                };

                updateCounter();
                counterObserver.unobserve(counter);
            }
        });
    }, { threshold: 0.5 });

    counters.forEach(counter => {
        counterObserver.observe(counter);
    });
}

// Stagger animation for lists
function initStaggerAnimation() {
    const lists = document.querySelectorAll('.about-values, .programs-grid, .news-grid, .ecosystem-grid');

    lists.forEach(list => {
        const items = list.children;
        Array.from(items).forEach((item, index) => {
            item.style.animationDelay = `${index * 100}ms`;
            item.classList.add('stagger-item');
        });
    });
}

// Image reveal animation
function initImageReveal() {
    const images = document.querySelectorAll('.about-image, .program-image, .news-image');

    const imageObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('image-revealed');
                imageObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.2 });

    images.forEach(img => {
        img.classList.add('image-reveal');
        imageObserver.observe(img);
    });
}

// Smooth scroll to anchor with offset
function initSmoothAnchors() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            if (href === '#') return;

            e.preventDefault();
            const target = document.querySelector(href);

            if (target) {
                const headerOffset = 104; // top-bar + nav
                const elementPosition = target.getBoundingClientRect().top;
                const offsetPosition = elementPosition + window.pageYOffset - headerOffset;

                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth'
                });
            }
        });
    });
}

// Back to top button with animation
function initBackToTop() {
    const backToTopBtn = document.getElementById('backToTop');
    if (!backToTopBtn) return;

    let lastScrollTop = 0;

    window.addEventListener('scroll', () => {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

        // Show/hide based on scroll position
        if (scrollTop > 300) {
            backToTopBtn.classList.add('visible');

            // Add bounce effect when scrolling down
            if (scrollTop > lastScrollTop) {
                backToTopBtn.classList.add('bounce');
                setTimeout(() => backToTopBtn.classList.remove('bounce'), 500);
            }
        } else {
            backToTopBtn.classList.remove('visible');
        }

        lastScrollTop = scrollTop;
    });
}

// Initialize all animations on DOM ready
document.addEventListener('DOMContentLoaded', function () {
    initScrollAnimations();
    initParallaxEffect();
    initCounterAnimation();
    initStaggerAnimation();
    initImageReveal();
    initSmoothAnchors();
    initBackToTop();
});

// Re-initialize animations after dynamic content loads
window.reinitAnimations = function () {
    initScrollAnimations();
};
