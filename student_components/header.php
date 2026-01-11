<!-- Fixed Top Header -->
<div class="top-header">
    <!-- Left side: logo and title -->
    <div class="d-flex align-items-center header-left">
        <img src="../images/BPC_logo.png" alt="BPC Logo">
        <span class="header-title">SchedSync: Bulacan Polytechnic College</span>
    </div>

    <!-- Right side: realtime clock -->
    <div id="headerClock" class="header-clock"></div>
</div>

<style>
    body {
        margin: 0;
        padding-top: 60px; /* Adjust if header height changes */
    }

    /* ✅ Base Header Styling */
    .top-header {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        background-color: #4d734f;
        color: white;
        margin: 0;
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.4rem 1rem;
        box-sizing: border-box;
        white-space: nowrap; /* Prevent wrapping */
        overflow: hidden;
    }

    .header-left {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .header-left img {
        width: 42px;
        height: 42px;
        display: block;
    }

    .header-title {
        color: #ffdd00;
        font-size: 1rem;
        font-weight: 600;
        line-height: 1;
        display: inline-block;
    }

    .header-clock {
        color: white;
        font-weight: 600;
        font-size: 0.9rem;
    }

    /* Responsive adjustments for mobile view */
    @media (max-width: 576px) {
        .header-left img {
            width: 28px !important;
            height: 28px !important;
        }

        .header-title {
            font-size: 0.75rem !important;
            line-height: 1;
        }

        .header-clock {
            font-size: 0.65rem !important;
            max-width: 45%;
            text-align: right;
        }

        /* Replace long title with short version */
        .header-title::after {
            content: "SchedSync: BPC";
        }
        .header-title {
            visibility: hidden;
            position: relative;
        }
        .header-title::after {
            visibility: visible;
            position: absolute;
            left: 0;
            top: 0;
            color: #ffdd00;
        }
    }
</style>

<script>
// Function to update the clock
function updateClock() {
    const now = new Date();

    // Default (desktop) date
    let dateStr = now.toLocaleDateString(undefined, {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year: 'numeric'
    });

    // Shorter date for mobile
    if (window.innerWidth <= 576) {
        dateStr = now.toLocaleDateString(undefined, {
            weekday: 'short',
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        });
    }

    // Format time
    let hours = now.getHours();
    const minutes = now.getMinutes().toString().padStart(2, '0');
    const seconds = now.getSeconds().toString().padStart(2, '0');
    const ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12 || 12; // convert 0 to 12

    const timeStr = `${hours}:${minutes}:${seconds} ${ampm}`;

    document.getElementById('headerClock').textContent = `${dateStr} | ${timeStr}`;
}

// Update every second
setInterval(updateClock, 1000);
updateClock(); // initial call

// Recheck when window resizes (to switch between full and short date)
window.addEventListener('resize', updateClock);
</script>