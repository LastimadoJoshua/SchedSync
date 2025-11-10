  function loadSignin(role)
  {
        const hero = document.getElementById('hero');
        const wrapper = document.getElementById('signin-wrapper');
        const container = document.getElementById('signin-container');

        // hide hero, show wrapper
        hero.classList.add('d-none');
        wrapper.classList.remove('d-none');

        // clear existing card
        container.innerHTML = '';

        // clone template and inject
        const tpl = document.getElementById('signin-card-template');
        const clone = tpl.content.cloneNode(true);
        container.appendChild(clone);

        // find elements inside the injected card (search within container)
        const title = container.querySelector('#signin-title');
        const label = container.querySelector('#signin-label');
        const input = container.querySelector('#signinInput');
        const form = container.querySelector('#signin-form');

        // customize per role
        if (role === 'admin') {
            if (title) title.textContent = 'Administrator Login';
            if (label) label.textContent = 'Admin Email';
            if (input) { input.placeholder = 'Enter admin email'; input.type = 'email'; }
          //add this later after the prototype
          //  if (form) form.action = 'auth-admin.php';
        //redirect to page remove after the protype testing:
            form.onsubmit = (e) => {
                        e.preventDefault(); // stop actual submission
                        window.location.href = 'admin/pages/admin-dashboard.php'; // redirect instead
                    };
        } else if (role === 'faculty') {
            if (title) title.textContent = 'Instructor Login';
            if (label) label.textContent = 'Intructor ID';
            if (input) { input.placeholder = 'Enter Instructor ID'; input.type = 'text'; }
            if (form) form.action = 'auth-faculty.php';
        } else if (role === 'student') {
            if (title) title.textContent = 'Student Login';
            if (label) label.textContent = 'Student ID';
            if (input) { input.placeholder = 'Enter student ID'; input.type = 'text'; }
            if (form) form.action = 'auth-student.php';
        }

        // small UX: focus the first input after a tick
        setTimeout(() => {
            if (input) input.focus();
        }, 50);
        }

        document.addEventListener('DOMContentLoaded', function () {
        // Get the navbar collapse element (the menu that toggles on mobile)
        const navbarCollapse = document.getElementById('mainNavbar');

        // Create a Bootstrap Collapse instance without toggling it immediately
        const bsCollapse = new bootstrap.Collapse(navbarCollapse, { toggle: false });

        // Select all links inside the collapsed menu
        navbarCollapse.querySelectorAll('a.nav-link').forEach(link => {
            // Add a click event listener to each link
            link.addEventListener('click', function () {
                // Only collapse the menu on mobile screens (less than 'lg' breakpoint, 992px)
                if (window.innerWidth < 992) {
                    bsCollapse.hide(); // Close the hamburger menu
                }
            });
        });
    });