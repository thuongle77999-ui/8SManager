/**
 * Loading States & Skeleton Screens
 * Provides visual feedback during async operations
 */

// Loading spinner component
const LoadingSpinner = {
    create: function (size = 'medium') {
        const spinner = document.createElement('div');
        spinner.className = `loading-spinner loading-spinner-${size}`;
        spinner.innerHTML = `
            <div class="spinner-ring"></div>
            <span class="spinner-text">Đang tải...</span>
        `;
        return spinner;
    },

    show: function (container, size = 'medium') {
        const spinner = this.create(size);
        container.appendChild(spinner);
        return spinner;
    },

    remove: function (spinner) {
        if (spinner && spinner.parentNode) {
            spinner.parentNode.removeChild(spinner);
        }
    }
};

// Skeleton screen for news cards
function createNewsCardSkeleton() {
    const skeleton = document.createElement('div');
    skeleton.className = 'news-card skeleton-loading';
    skeleton.innerHTML = `
        <div class="news-image skeleton-box"></div>
        <div class="news-content">
            <div class="skeleton-line skeleton-date"></div>
            <div class="skeleton-line skeleton-title"></div>
            <div class="skeleton-line skeleton-title" style="width: 60%;"></div>
        </div>
    `;
    return skeleton;
}

// Skeleton screen for program cards
function createProgramCardSkeleton() {
    const skeleton = document.createElement('div');
    skeleton.className = 'program-card skeleton-loading';
    skeleton.innerHTML = `
        <div class="program-image skeleton-box"></div>
        <div class="program-content">
            <div class="skeleton-line skeleton-tag"></div>
            <div class="skeleton-line skeleton-title"></div>
            <div class="skeleton-line" style="width: 80%;"></div>
            <div class="skeleton-line" style="width: 40%;"></div>
        </div>
    `;
    return skeleton;
}

// Show skeleton loaders for news grid
function showNewsSkeletons(container, count = 6) {
    container.innerHTML = '';
    for (let i = 0; i < count; i++) {
        container.appendChild(createNewsCardSkeleton());
    }
}

// Enhanced API fetch with loading states
async function fetchWithLoading(url, options = {}) {
    const {
        containerSelector,
        loadingType = 'spinner', // 'spinner' or 'skeleton'
        skeletonCount = 3,
        onSuccess,
        onError
    } = options;

    const container = containerSelector ? document.querySelector(containerSelector) : null;
    let loadingElement = null;

    // Show loading state
    if (container) {
        if (loadingType === 'spinner') {
            loadingElement = LoadingSpinner.show(container);
        } else if (loadingType === 'skeleton') {
            if (url.includes('news_api')) {
                showNewsSkeletons(container, skeletonCount);
            }
        }
    }

    try {
        const response = await fetch(url);

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const data = await response.json();

        // Remove loading state
        if (loadingElement) {
            LoadingSpinner.remove(loadingElement);
        } else if (container && loadingType === 'skeleton') {
            container.innerHTML = '';
        }

        // Call success callback
        if (onSuccess) {
            onSuccess(data);
        }

        return data;

    } catch (error) {
        console.error('Fetch error:', error);

        // Remove loading state
        if (loadingElement) {
            LoadingSpinner.remove(loadingElement);
        } else if (container) {
            container.innerHTML = '';
        }

        // Show error message
        if (container) {
            const errorDiv = document.createElement('div');
            errorDiv.className = 'fetch-error';
            errorDiv.innerHTML = `
                <span class="material-symbols-outlined">error</span>
                <p>Không thể tải dữ liệu. Vui lòng thử lại sau.</p>
                <button onclick="location.reload()" class="retry-button">Thử lại</button>
            `;
            container.appendChild(errorDiv);
        }

        // Call error callback
        if (onError) {
            onError(error);
        }

        throw error;
    }
}

// Button loading state helper
const ButtonLoading = {
    start: function (button, text = 'Đang xử lý...') {
        button.dataset.originalText = button.textContent;
        button.disabled = true;
        button.classList.add('button-loading');
        button.innerHTML = `<span class="button-spinner"></span> ${text}`;
    },

    stop: function (button) {
        button.disabled = false;
        button.classList.remove('button-loading');
        button.textContent = button.dataset.originalText || 'Submit';
    },

    success: function (button, text = 'Thành công!', duration = 2000) {
        button.classList.remove('button-loading');
        button.classList.add('button-success');
        button.innerHTML = `<span class="material-symbols-outlined">check_circle</span> ${text}`;

        setTimeout(() => {
            button.classList.remove('button-success');
            this.stop(button);
        }, duration);
    },

    error: function (button, text = 'Lỗi!', duration = 2000) {
        button.classList.remove('button-loading');
        button.classList.add('button-error');
        button.innerHTML = `<span class="material-symbols-outlined">error</span> ${text}`;

        setTimeout(() => {
            button.classList.remove('button-error');
            this.stop(button);
        }, duration);
    }
};

// Image lazy loading with placeholder
function setupLazyLoadingPlaceholders() {
    const images = document.querySelectorAll('img[loading="lazy"]');

    images.forEach(img => {
        // Add placeholder background
        if (!img.complete) {
            img.style.backgroundColor = '#f3f4f6';
            img.classList.add('lazy-loading');
        }

        // Remove placeholder when loaded
        img.addEventListener('load', function () {
            this.style.backgroundColor = '';
            this.classList.remove('lazy-loading');
            this.classList.add('lazy-loaded');
        });

        // Handle error
        img.addEventListener('error', function () {
            this.style.backgroundColor = '#fee2e2';
            this.classList.add('lazy-error');
            this.alt = 'Không thể tải hình ảnh';
        });
    });
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function () {
    setupLazyLoadingPlaceholders();
});

// Export for use in other scripts
window.LoadingSpinner = LoadingSpinner;
window.ButtonLoading = ButtonLoading;
window.fetchWithLoading = fetchWithLoading;
