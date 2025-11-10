<div class="navbar-brand d-flex align-items-center justify-content-between px-4" 
     style="height: 50px; background-color:#4d734f; color:white;">
     
    <!-- Left side: logo and title -->
    <div class="d-flex align-items-center">
        <img src="../images/BPC_logo.png" alt="BPC Logo" class="me-3" width="32" height="32">
        <span class="fw-bold" style="color:#ffdd00;">SchedSync: Bulacan Polytechnic College</span>
    </div>

    <!-- Right side: realtime clock -->
    <div id="headerClock" style="color:white; font-weight:600;"></div>
</div>

<script>
// Function to update the clock
function updateClock() {
    const now = new Date();

    // Format date
    const options = { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' };
    const dateStr = now.toLocaleDateString(undefined, options);

    // Format time
    let hours = now.getHours();
    const minutes = now.getMinutes().toString().padStart(2,'0');
    const seconds = now.getSeconds().toString().padStart(2,'0');
    const ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12 || 12; // convert 0 to 12

    const timeStr = `${hours}:${minutes}:${seconds} ${ampm}`;

    document.getElementById('headerClock').textContent = `${dateStr} | ${timeStr}`;
}

// Update every second
setInterval(updateClock, 1000);
updateClock(); // initial call
</script>
