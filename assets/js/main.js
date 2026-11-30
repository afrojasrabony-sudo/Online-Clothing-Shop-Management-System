document.addEventListener('DOMContentLoaded', function () {
    // Ask before running dangerous actions (forms with data-confirm="message").
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // Hide success/info messages after a few seconds.
    setTimeout(function () {
        document.querySelectorAll('.auto-dismiss').forEach(function (alertBox) {
            if (window.bootstrap) {
                bootstrap.Alert.getOrCreateInstance(alertBox).close();
            }
        });
    }, 5000);

    // Password and confirm password must match (register / add admin pages).
    var pass = document.getElementById('password');
    var confirmPass = document.getElementById('confirm_password');
    if (pass && confirmPass) {
        var check = function () {
            confirmPass.setCustomValidity(
                confirmPass.value && pass.value !== confirmPass.value ? 'Passwords do not match' : ''
            );
        };
        pass.addEventListener('input', check);
        confirmPass.addEventListener('input', check);
    }
});
