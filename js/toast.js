const toast = document.querySelector("#toast");
const toastTimer = document.querySelector("#timer");
const closeToastBtn = document.querySelector("#toast-close");
const toastTitle = document.querySelector("#toast-title");
const toastText = document.querySelector("#toast-text");
const iconWrapper = document.querySelector("#icon-wrapper");
let countdown;

const closeToast = () => {
    toast.style.animation = "close 0.3s ease forwards";
    toastTimer.classList.remove("timer-animation");
    clearTimeout(countdown);
    
    // After animation, reset visibility
    setTimeout(() => {
        toast.classList.add("opacity-0", "invisible");
    }, 300);
}

const openToast = (type) => {
    const colors = {
        success: { primary: "#2DD743", secondary: "#E3FEE6" },
        error:   { primary: "#E63435", secondary: "#FFEAEC" },
        warning: { primary: "#F29208", secondary: "#FFEEDF" },
        info:    { primary: "#42C0F2", secondary: "#CFEFFC" }
    };
    const c = colors[type];
    toast.style.setProperty("--primary", c.primary);
    toast.style.setProperty("--secondary", c.secondary);
    iconWrapper.className = "w-8 h-8 rounded flex items-center justify-center mr-3";
    iconWrapper.style.background = c.secondary;
    iconWrapper.innerHTML = `
        <div class="w-4 h-4 rounded-full" style="background: ${c.primary};"></div>
    `;
    toast.classList.remove("opacity-0", "invisible");
    toast.style.animation = "open 0.3s ease forwards";
    toastTimer.className = "absolute bottom-0 left-0 h-1 rounded-b-lg timer-animation";
    toastTimer.style.background = c.primary;
    clearTimeout(countdown);
    countdown = setTimeout(closeToast, 3000);
}

function toastNotif(message, type = 'info') {
    const titles = { success: 'Success', error: 'Error', warning: 'Warning', info: 'Info' };
    if (!titles[type]) {
        console.warn(`Invalid notification type: ${type}`);
        return;
    }
    toastTitle.textContent = titles[type];
    toastText.textContent = message;
    openToast(type);
}

// Add event listener for close button
if (closeToastBtn) {
    closeToastBtn.addEventListener("click", closeToast);
}