/* Certificate Verification Site Visit Assistant - Global JS */
document.addEventListener('DOMContentLoaded', function() {
    // Confirm delete / destructive actions if needed
    document.querySelectorAll('[data-confirm]').forEach(function(el) {
        el.addEventListener('click', function(e) {
            if (!confirm(this.getAttribute('data-confirm'))) e.preventDefault();
        });
    });

    // Responsive navigation toggle
    var navToggle = document.querySelector('.nav-toggle');
    var navLinks = document.querySelector('.nav-links');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', function() {
            navLinks.classList.toggle('is-open');
        });
    }

    // Registration role -> district toggle
    var roleSelect = document.getElementById('role');
    var districtGroup = document.getElementById('district-group');
    if (roleSelect && districtGroup) {
        var updateDistrictVisibility = function() {
            if (roleSelect.value === 'officer') {
                districtGroup.style.display = '';
            } else {
                districtGroup.style.display = 'none';
                var districtSelect = document.getElementById('district');
                if (districtSelect) {
                    districtSelect.value = '';
                }
            }
        };
        roleSelect.addEventListener('change', updateDistrictVisibility);
        updateDistrictVisibility();
    }
});
