let currentSortColumn = 'client_id';
let currentSortDirection = 'DESC';
let currentServiceFilter = 'all';
let currentPage = 1;

// --- UTILITY/PAGINATION/FILTERING FUNCTIONS ---

function updatePaginationLinks(totalPages) {
    const urlParams = new URLSearchParams(window.location.search);
    currentPage = parseInt(urlParams.get('page') || 1); 

    urlParams.delete('page');
    const baseQuery = urlParams.toString();
    const baseQueryPrefix = baseQuery ? `&${baseQuery}` : '';
    
    const backLink = document.querySelector('a[href*="Back"]'); 
    const nextLink = document.querySelector('a[href*="Next"]'); 
    const firstLink = document.querySelector('a[href*="First"]'); 
    const lastLink = document.querySelector('a[href*="Last"]'); 

    if (backLink) {
        backLink.href = `?page=${currentPage - 1}${baseQueryPrefix}`;
        backLink.classList.toggle('opacity-50', currentPage === 1);
        backLink.classList.toggle('pointer-events-none', currentPage === 1);
    }
    
    if (nextLink) {
        nextLink.href = `?page=${currentPage + 1}${baseQueryPrefix}`;
        nextLink.classList.toggle('opacity-50', currentPage >= totalPages);
        nextLink.classList.toggle('pointer-events-none', currentPage >= totalPages);
    }

    if (firstLink) {
        firstLink.href = `?page=1${baseQueryPrefix}`;
    }

    if (lastLink) {
        lastLink.href = `?page=${totalPages}${baseQueryPrefix}`;
    }
}

function applyFilters(direction = null) {
    const serviceFilter = document.getElementById('serviceFilter').value;
    const sortColumn = document.getElementById('sortColumn').value;

    currentServiceFilter = serviceFilter;
    currentSortColumn = sortColumn;
    
    if (direction) {
        currentSortDirection = direction;
    } else {
        const urlParams = new URLSearchParams(window.location.search);
        currentSortDirection = urlParams.get('dir') || 'DESC';
    }

    const newParams = new URLSearchParams({ 
        page: 1, 
        service: currentServiceFilter,
        sort: currentSortColumn,
        dir: currentSortDirection
    });
    
    window.history.pushState(null, '', `?${newParams.toString()}`);
    updateClientTable();
}

function updateClientTable() {
    const tableBody = document.getElementById('clientTableBody');
    const loadingSpinner = document.getElementById('loadingSpinner');
    
    const currentQueryString = window.location.search;
    
    loadingSpinner.classList.remove('hidden');
    tableBody.innerHTML = '<tr class="h-20"><td colspan="7" class="text-center px-6 py-4 text-gray-500 italic bg-white/95">Refreshing data...</td></tr>';

    fetch('table_renderer.php' + currentQueryString) 
        .then(response => response.text())
        .then(html => {
            tableBody.innerHTML = html;
            loadingSpinner.classList.add('hidden');
            
            const currentSearchQuery = document.getElementById('searchInput').value;
            if (currentSearchQuery) {
                filterTable(); 
            }
            
            const urlParams = new URLSearchParams(window.location.search);
            const currentPageFromURL = parseInt(urlParams.get('page') || 1);
            
            fetch('total_count.php' + currentQueryString)
                .then(res => res.json())
                .then(data => {
                    const totalPages = Math.ceil(data.total / 10);
                    updatePaginationLinks(totalPages);
                })
                .catch(() => {
                    updatePaginationLinks(1); 
                });
        })
        .catch(error => {
            console.error('Error fetching table data:', error);
            loadingSpinner.classList.add('hidden');
            tableBody.innerHTML = '<tr class="h-20"><td colspan="6" class="text-center px-6 py-4 text-red-500 italic bg-white/95">Error loading data. Please refresh the page.</td></tr>';
        });
}

document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const sort = urlParams.get('sort');
    const dir = urlParams.get('dir');
    const service = urlParams.get('service'); 

    if (sort) document.getElementById('sortColumn').value = sort;
    
    const effectiveService = service || 'all'; 
    document.getElementById('serviceFilter').value = effectiveService; 
    
    currentSortDirection = dir || 'DESC';
    currentSortColumn = sort || 'client_id';
    currentServiceFilter = effectiveService;

    updateClientTable();
});

// --- TIME AVAILABILITY CHECK FUNCTION ---

async function checkTimeAvailability() {
    const dateInput = document.getElementById('date');
    const timeInput = document.getElementById('time');
    
    if (!dateInput.value || !timeInput.value) return;

    const formData = new FormData();
    formData.append('action', 'check_time');
    formData.append('date', dateInput.value);
    formData.append('time', timeInput.value);
    
    // If editing, include the ID to exclude current appointment
    const itemId = document.getElementById('itemId').value;
    if (itemId) {
        formData.append('id', itemId);
    }

    try {
        const response = await fetch('crud.php', {
            method: 'POST',
            body: formData
        });
        const message = await response.text();
        
        if (message.includes('unavailable')) {
            timeInput.style.borderColor = '#E63435';
            timeInput.style.borderWidth = '2px';
            // Don't show toast here, it's just a preview
        } else {
            timeInput.style.borderColor = '#2DD743';
            timeInput.style.borderWidth = '2px';
        }
    } catch (error) {
        console.error('Time check error:', error);
    }
}

// --- CRUD EXECUTION FUNCTIONS ---

document.getElementById('codingForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const id = document.getElementById('itemId').value;
    const action = id ? 'edit' : 'add';

    const formData = new FormData(this);
    formData.append('action', action);

    submitCrudAction(formData, action);
});

function submitCrudAction(formData, action) {
    closeModal();

    fetch('crud.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(message => {
        const type = message.toLowerCase().includes('successfully') ? 'success' : 'error';
        toastNotif(message, type);
        
        if (type === 'success') {
            // Reload page to refresh data with current search/filter parameters
            setTimeout(() => {
                window.location.reload();
            }, 1000); // Small delay to show toast
        }
    })
    .catch(error => {
        console.error('CRUD operation error:', error);
        toastNotif("An unexpected error occurred during the operation.", "error");
    });
}
function deleteItem(id) {
    closeDeleteModal();

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);

    fetch('crud.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(message => {
        const type = message.toLowerCase().includes('successfully') ? 'success' : 'error';
        toastNotif(message, type);

        if (type === 'success') {
            // Reload page to refresh data
            setTimeout(() => {
                window.location.reload();
            }, 1000); // Small delay to show toast
        }
    })
    .catch(error => {
        console.error('Delete operation error:', error);
        toastNotif("An unexpected error occurred during the delete operation.", "error");
    });
}

// --- MODAL FUNCTIONS ---

function closeModal() {
    const modal = document.getElementById("modalForm");
    const content = modal.firstElementChild;
    modal.classList.add("opacity-0");
    content.classList.add("scale-95");
    
    // Reset border colors
    document.getElementById('time').style.borderColor = '';
    document.getElementById('time').style.borderWidth = '';
    
    setTimeout(() => {
        modal.classList.add("hidden");
    }, 300);
}

function closeDeleteModal() {
    const modal = document.getElementById("modalDelete");
    const content = modal.firstElementChild;
    modal.classList.add("opacity-0");
    content.classList.add("scale-95");
    setTimeout(() => {
        modal.classList.add("hidden");
    }, 300);
}

function openAddModal() {
    const modal = document.getElementById("modalForm");
    const content = modal.firstElementChild;

    document.getElementById("modalTitle").innerText = "Add Client Appointment";
    document.getElementById("codingForm").reset();
    document.getElementById("itemId").value = "";

    modal.classList.remove("hidden");
    setTimeout(() => {
        modal.classList.remove("opacity-0");
        content.classList.remove("scale-95");
    }, 10);
    
    // Attach event listeners for time validation
    attachTimeValidationListeners();
}

function openEditModal(id, name, email, service, date, time) {
    const modal = document.getElementById("modalForm");
    const content = modal.firstElementChild;

    document.getElementById("modalTitle").innerText = "Edit Client Appointment";

    document.getElementById("itemId").value = id;
    document.getElementById("name").value = name;
    document.getElementById("email").value = email;
    document.getElementById("service").value = service;
    document.getElementById("date").value = date;
    document.getElementById("time").value = time;

    modal.classList.remove("hidden");
    setTimeout(() => {
        modal.classList.remove("opacity-0");
        content.classList.remove("scale-95");
    }, 10);
    
    // Attach event listeners for time validation
    attachTimeValidationListeners();
}

function openDeleteModal(id) {
    const modal = document.getElementById("modalDelete");
    const content = modal.firstElementChild;

    modal.classList.remove("hidden");
    setTimeout(() => {
        modal.classList.remove("opacity-0");
        content.classList.remove("scale-95");
    }, 10);

    document.getElementById("confirmDeleteBtn").onclick = function () {
        deleteItem(id);
    };
}

// Attach time validation listeners (called when modal opens)
function attachTimeValidationListeners() {
    const timeInput = document.getElementById('time');
    const dateInput = document.getElementById('date');
    
    // Remove old listeners to prevent duplicates
    timeInput.removeEventListener('change', checkTimeAvailability);
    dateInput.removeEventListener('change', checkTimeAvailability);
    
    // Add fresh listeners
    timeInput.addEventListener('change', checkTimeAvailability);
    dateInput.addEventListener('change', checkTimeAvailability);
}