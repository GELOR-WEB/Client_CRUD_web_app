// filter.js

// New server-side search function
function performSearch() {
    const searchQuery = document.getElementById('searchInput').value;
    const urlParams = new URLSearchParams(window.location.search);
    
    if (searchQuery.trim() !== '') {
        urlParams.set('search', searchQuery);
    } else {
        urlParams.delete('search');
    }
    
    // Reset to page 1 when searching
    urlParams.set('page', '1');
    
    // Update URL and reload
    window.location.search = urlParams.toString();
}

// Add event listener with debounce for better performance
let searchTimeout;
const searchInput = document.getElementById('searchInput');

searchInput.addEventListener('keyup', function(e) {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        performSearch();
    }, 500); // Wait 500ms after user stops typing
});

// Optional: Search on Enter key
searchInput.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        clearTimeout(searchTimeout);
        performSearch();
    }
});

// Preserve search value on page load
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const searchValue = urlParams.get('search');
    if (searchValue) {
        document.getElementById('searchInput').value = searchValue;
    }
});