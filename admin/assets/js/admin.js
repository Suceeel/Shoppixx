// Toggle Sidebar on Mobile
document.addEventListener('DOMContentLoaded', function() {
    const sidebarToggle = document.querySelector('.navbar-toggler');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('show');
        });
    }
});

// Confirm Delete Actions
function confirmDelete(message = 'Are you sure you want to delete this item?') {
    return confirm(message);
}

// Handle Form Submissions
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        const submitBtn = form.querySelector('[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        }
    });
});

// Image Preview
function previewImage(input, previewElement) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.querySelector(previewElement).src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// Toast Notifications
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast show bg-${type} text-white`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="toast-body">
            ${message}
            <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    const container = document.querySelector('.toast-container') || document.body;
    container.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

// Format Currency
function formatCurrency(amount) {
    return 'NPR ' + parseFloat(amount).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
}

// Handle Status Changes
function updateStatus(orderId, status) {
    fetch('update-status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ orderId, status })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Status updated successfully');
            // Update UI if needed
        } else {
            showToast(data.message || 'Failed to update status', 'danger');
        }
    })
    .catch(error => {
        showToast('An error occurred', 'danger');
        console.error('Error:', error);
    });
}

// Handle Bulk Actions
function handleBulkAction(action, items) {
    if (!items.length) {
        showToast('Please select items first', 'warning');
        return;
    }
    
    if (!confirmDelete('Are you sure you want to perform this action on selected items?')) {
        return;
    }
    
    fetch('bulk-action.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ action, items })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(data.message || 'Action completed successfully');
            // Refresh page or update UI
            window.location.reload();
        } else {
            showToast(data.message || 'Failed to complete action', 'danger');
        }
    })
    .catch(error => {
        showToast('An error occurred', 'danger');
        console.error('Error:', error);
    });
}

// Search Functionality
const searchInput = document.querySelector('.search-input');
if (searchInput) {
    searchInput.addEventListener('input', debounce(function(e) {
        const searchTerm = e.target.value.trim();
        // Implement your search logic here
    }, 300));
}

// Debounce Function
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Date Range Picker Initialization
if (typeof flatpickr !== 'undefined') {
    flatpickr('.date-range', {
        mode: 'range',
        dateFormat: 'Y-m-d'
    });
} 